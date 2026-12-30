<?php

namespace App\Helper;

use DOMDocument;
use DOMElement;

/**
 * Cleans the HTML and CSS built in the editor before it is stored: no scripts, event handlers,
 * frames, password or file fields, or script URLs. Published pages are also sandboxed.
 */
class PageCleaner
{
    const TAGS = ['a', 'abbr', 'address', 'article', 'aside', 'b', 'blockquote', 'br', 'button', 'caption', 'cite', 'code',
        'col', 'colgroup', 'dd', 'details', 'div', 'dl', 'dt', 'em', 'fieldset', 'figcaption', 'figure', 'footer', 'form',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'i', 'img', 'input', 'label', 'legend', 'li', 'main', 'mark',
        'nav', 'ol', 'option', 'p', 'pre', 'q', 's', 'section', 'select', 'small', 'span', 'strong', 'sub', 'summary',
        'sup', 'table', 'tbody', 'td', 'textarea', 'tfoot', 'th', 'thead', 'time', 'tr', 'u', 'ul'];

    // Removed together with their content; any other unknown tag keeps its content
    const DROP = ['script', 'style', 'iframe', 'frame', 'object', 'embed', 'applet', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'base'];

    const ATTRIBUTES = ['id', 'class', 'style', 'href', 'src', 'alt', 'title', 'name', 'type', 'placeholder', 'required',
        'value', 'rows', 'target', 'rel', 'for', 'width', 'height', 'colspan', 'rowspan', 'dir', 'lang', 'open',
        'aria-label', 'data-studio-form'];

    const INPUT_TYPES = ['text', 'email', 'tel', 'number', 'date', 'time', 'checkbox', 'radio', 'submit'];

    public static function html($html)
    {
        if (trim((string) $html) === '') {
            return '';
        }

        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);
        if (!$body) {
            return '';
        }
        self::walk($body);

        $clean = '';
        foreach ($body->childNodes as $node) {
            $clean .= $document->saveHTML($node);
        }

        return $clean;
    }

    public static function css($css)
    {
        // Backslashes could spell out the words removed below
        $css = str_replace(['<', '\\'], '', preg_replace('~/\*.*?\*/~s', '', (string) $css));

        return preg_replace('~@import[^;]*;?|expression\s*\(|javascript\s*:|-moz-binding|behavior\s*:~i', '', $css);
    }

    private static function walk($parent)
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if (!$node instanceof DOMElement) {
                if ($node->nodeType !== XML_TEXT_NODE) {
                    $parent->removeChild($node);
                }
                continue;
            }

            $tag = strtolower($node->nodeName);
            if (in_array($tag, self::DROP, true)) {
                $parent->removeChild($node);
                continue;
            }

            self::walk($node);

            if (!in_array($tag, self::TAGS, true)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            self::attributes($node, $tag);
        }
    }

    private static function attributes(DOMElement $node, $tag)
    {
        foreach (iterator_to_array($node->attributes) as $attribute) {
            $name = strtolower($attribute->nodeName);
            $value = $attribute->nodeValue;

            $allowed = in_array($name, self::ATTRIBUTES, true)
                && (!in_array($name, ['href', 'src'], true) || self::safeUrl($value));

            if (!$allowed) {
                $node->removeAttributeNode($attribute);
            } elseif ($name === 'style') {
                $node->setAttribute('style', self::css($value));
            }
        }

        if ($tag === 'input' && !in_array(strtolower($node->getAttribute('type') ?: 'text'), self::INPUT_TYPES, true)) {
            $node->setAttribute('type', 'text');
        }
        if ($node->getAttribute('target') === '_blank') {
            $node->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function safeUrl($url)
    {
        $url = preg_replace('~[\x00-\x20]+~', '', (string) $url);

        return !preg_match('~^([a-z][a-z0-9+.\-]*):~i', $url, $scheme)
            || in_array(strtolower($scheme[1]), ['http', 'https', 'mailto', 'tel'], true);
    }
}
