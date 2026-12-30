<?php

namespace App\Http\Controllers;

use App\Helper\PageCleaner;
use App\Helper\PageRenderer;
use App\Helper\Upload;
use App\Models\SiteTemplate;
use Illuminate\Http\Request;

/** Ready-made templates. Their pages are kept in one JSON column, so a page's id is its position. */
class SiteTemplateController extends Controller
{
    use Concerns\WritesAdminLog;

    public function index()
    {
        $templates = SiteTemplate::latest('id')->get();

        return view('admin.site-template.index', compact('templates'));
    }

    public function store(Request $request)
    {
        $template = SiteTemplate::create($this->data($request) + [
            'theme' => PageRenderer::THEME,
            'pages' => [['title' => 'Home', 'slug' => 'home', 'html' => '', 'css' => '', 'is_home' => true]],
            'is_active' => false,
        ]);
        $this->log('اضافة قالب ' . $template->name_ar);

        return redirect()->route('admin.site-template.design', $template->id);
    }

    public function edit($id)
    {
        $template = SiteTemplate::findOrFail($id);

        return view('admin.site-template.edit', compact('template'));
    }

    public function update(Request $request, $id)
    {
        $template = SiteTemplate::findOrFail($id);
        $template->update($this->data($request) + ['is_active' => $request->boolean('is_active')]);
        $this->log('تعديل قالب ' . $template->name_ar);

        return redirect()->route('admin.site-template.index')->with('message', trans('main.updated_successfully'));
    }

    public function destroy($id)
    {
        // Projects made from it keep their own copy
        $template = SiteTemplate::findOrFail($id);
        $this->log('حذف قالب ' . $template->name_ar);
        $template->delete();

        return back()->with('message', trans('main.deleted_successfully'));
    }

    public function design($id)
    {
        $template = SiteTemplate::findOrFail($id);
        $url = function ($name, $extra = []) use ($template) { return route('admin.site-template.' . $name, array_merge([$template->id], $extra)); };

        return view('studio.editor', [
            'title' => $template->localName(),
            'locale' => $template->locale,
            'theme' => PageRenderer::theme($template->theme),
            'pages' => collect($template->pages)->map(function ($page, $index) {
                return ['id' => $index] + $page;
            })->values(),
            'urls' => [
                'back' => route('admin.site-template.index'),
                'preview' => $url('preview'),
                'pages' => $url('page_store'),
                'page' => $url('page_update', ['__id__']),
                'theme' => $url('theme'),
                'upload' => $url('upload'),
                'publish' => null,
            ],
            'images' => [],
        ]);
    }

    public function preview($id, $page = null)
    {
        $template = SiteTemplate::findOrFail($id);
        $pages = collect($template->pages);
        $current = $page ? $pages->firstWhere('slug', $page) : $pages->first();
        abort_unless($current, 404);

        $links = $pages->mapWithKeys(function ($p) use ($template) {
            return [$p['slug'] => route('admin.site-template.preview', [$template->id, $p['slug']])];
        })->all();

        return PageRenderer::response($current, $template->theme, $template->locale, $links);
    }

    public function addPage(Request $request, $id)
    {
        $template = SiteTemplate::findOrFail($id);
        $pages = $template->pages ?: [];
        abort_if(count($pages) >= 20, 422);

        $page = $this->pageData($request, $pages) + ['html' => '', 'css' => '', 'is_home' => false];
        $pages[] = $page;
        $template->update(['pages' => $pages]);

        return response()->json(['message' => 'success', 'status' => 200, 'data' => ['id' => count($pages) - 1] + $page]);
    }

    public function updatePage(Request $request, $id, $page)
    {
        $template = SiteTemplate::findOrFail($id);
        $pages = $template->pages ?: [];
        abort_unless(isset($pages[$page]), 404);

        if ($request->has('title')) {
            $data = $this->pageData($request, $pages, $page);
            if (!empty($pages[$page]['is_home'])) {
                unset($data['slug']);
            }
        } else {
            $request->validate(['html' => 'present|nullable|string|max:500000', 'css' => 'present|nullable|string|max:300000']);
            $data = ['html' => PageCleaner::html($request->html), 'css' => PageCleaner::css($request->css)];
        }
        $pages[$page] = array_merge($pages[$page], $data);
        $template->update(['pages' => $pages]);

        return response()->json(['message' => 'success', 'status' => 200, 'data' => ['id' => (int) $page] + $pages[$page]]);
    }

    public function deletePage($id, $page)
    {
        $template = SiteTemplate::findOrFail($id);
        $pages = $template->pages ?: [];
        abort_unless(isset($pages[$page]) && empty($pages[$page]['is_home']), 404);

        array_splice($pages, (int) $page, 1);
        $template->update(['pages' => $pages]);

        return response()->json(['message' => 'success', 'status' => 200]);
    }

    public function theme(Request $request, $id)
    {
        SiteTemplate::findOrFail($id)->update(['theme' => $request->validate(PageRenderer::themeRules())]);

        return response()->json(['message' => 'success', 'status' => 200]);
    }

    public function upload(Request $request, $id)
    {
        SiteTemplate::findOrFail($id);
        $request->validate(['files' => 'required|array|max:10', 'files.*' => 'file|max:2048']);

        $urls = [];
        foreach ($request->file('files') as $file) {
            $urls[] = asset('studio/uploads/templates/' . Upload::image($file, public_path('studio/uploads/templates'), 'files'));
        }

        return response()->json(['message' => 'success', 'status' => 200, 'data' => $urls]);
    }

    private function data(Request $request)
    {
        return $request->validate([
            'name_ar' => 'required|string|max:100',
            'name_en' => 'required|string|max:100',
            'type' => 'required|in:website,app',
            'locale' => 'required|in:ar,en',
        ]);
    }

    private function pageData(Request $request, array $pages, $ignore = null)
    {
        $taken = [];
        foreach ($pages as $index => $page) {
            if ($ignore === null || $index != $ignore) {
                $taken[] = $page['slug'];
            }
        }

        return $request->validate([
            'title' => 'required|string|max:80',
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'not_in:' . implode(',', $taken)],
        ]);
    }
}
