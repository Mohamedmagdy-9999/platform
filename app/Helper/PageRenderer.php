<?php

namespace App\Helper;

/** Turns a stored page into a complete document, served sandboxed away from the site's cookies. */
class PageRenderer
{
    const THEME = [
        'primary' => '#4f46e5', 'accent' => '#f59e0b', 'bg' => '#ffffff', 'text' => '#1f2937',
        'font' => 'Cairo', 'heading_font' => 'Cairo',
    ];

    public static function theme($theme)
    {
        return array_merge(self::THEME, array_intersect_key((array) $theme, self::THEME));
    }

    public static function themeRules()
    {
        $hex = 'required|regex:/^#[0-9a-fA-F]{6}$/';
        $font = 'required|in:' . implode(',', config('platform.fonts'));

        return ['primary' => $hex, 'accent' => $hex, 'bg' => $hex, 'text' => $hex, 'font' => $font, 'heading_font' => $font];
    }

    public static function fontsUrl()
    {
        $families = array_map(function ($font) {
            return 'family=' . str_replace(' ', '+', $font) . ':wght@400;600;700';
        }, config('platform.fonts'));

        return 'https://fonts.googleapis.com/css2?' . implode('&', $families) . '&display=swap';
    }

    /**
     * $page: title, html, css. $links: page slug => URL. $form: where forms post, or null to disable them.
     */
    public static function response(array $page, $theme, $locale, array $links = [], $form = null, $notice = null)
    {
        $theme = self::theme($theme);
        $html = (string) $page['html'];

        // A link written as another page's name points to that page
        $html = preg_replace_callback('~href="([a-z0-9\-]+)"~', function ($match) use ($links) {
            return 'href="' . e($links[$match[1]] ?? $match[1]) . '"';
        }, $html);

        $html = preg_replace_callback('~<form\b([^>]*)>~', function ($match) use ($form) {
            return '<form' . $match[1] . ' method="post" action="' . e($form ?: '#') . '">'
                . '<input type="text" name="_hp" tabindex="-1" autocomplete="off" style="position:absolute;width:1px;height:1px;padding:0;opacity:0;clip:rect(0 0 0 0)" aria-hidden="true">';
        }, $html);

        $vars = ":root{--primary:{$theme['primary']};--accent:{$theme['accent']};--bg:{$theme['bg']};--text:{$theme['text']};"
            . "--font:'{$theme['font']}';--heading:'{$theme['heading_font']}'}";

        $document = '<!DOCTYPE html><html lang="' . e($locale) . '" dir="' . ($locale === 'ar' ? 'rtl' : 'ltr') . '"><head>'
            . '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . e($page['title']) . '</title>'
            . '<link rel="stylesheet" href="' . e(self::fontsUrl()) . '">'
            . '<style>' . $vars . file_get_contents(public_path('studio/blocks.css')) . '</style>'
            . '<style>' . PageCleaner::css($page['css']) . '</style></head><body>'
            . ($notice ? '<div class="s-notice">' . e($notice) . '</div>' : '')
            . $html . '</body></html>';

        return response($document, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Security-Policy' => "sandbox allow-forms allow-popups allow-popups-to-escape-sandbox allow-top-navigation-by-user-activation; script-src 'none'; object-src 'none'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
