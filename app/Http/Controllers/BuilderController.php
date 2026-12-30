<?php

namespace App\Http\Controllers;

use App\Helper\PageCleaner;
use App\Helper\PageRenderer;
use App\Helper\Upload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The drag and drop editor of a member's project. SiteTemplateController answers the same calls for templates. */
class BuilderController extends Controller
{
    public function edit($project)
    {
        $project = $this->find($project);
        $url = function ($name, $extra = []) use ($project) { return route($name, array_merge([$project->id], $extra)); };

        return view('studio.editor', [
            'title' => $project->name,
            'locale' => $project->locale,
            'theme' => PageRenderer::theme($project->theme),
            'pages' => $project->pages->map(function ($page) {
                return $page->only('id', 'title', 'slug', 'html', 'css', 'is_home');
            })->values(),
            'urls' => [
                'back' => $url('studio.project.show'),
                'preview' => $url('studio.preview'),
                'pages' => $url('studio.page.store'),
                'page' => $url('studio.page.update', ['__id__']),
                'theme' => $url('studio.theme'),
                'upload' => $url('studio.upload'),
                'publish' => $url('studio.project.publish'),
            ],
            'images' => $this->images($project->id),
        ]);
    }

    public function preview($project, $page = null)
    {
        $project = $this->find($project);
        $current = $page ? $project->pages->firstWhere('slug', $page) : $project->pages->first();
        abort_unless($current, 404);

        $links = $project->pages->mapWithKeys(function ($p) use ($project) {
            return [$p->slug => route('studio.preview', [$project->id, $p->slug])];
        })->all();

        return PageRenderer::response($current->only('title', 'html', 'css'), $project->theme, $project->locale, $links);
    }

    public function addPage(Request $request, $project)
    {
        $project = $this->find($project);
        $data = $this->pageData($request, $project);

        if ($project->pages()->count() >= auth()->guard('member')->user()->currentPlan()->max_pages) {
            return $request->expectsJson()
                ? response()->json(['message' => trans('main.st_page_limit'), 'status' => 422], 422)
                : back()->with('error', trans('main.st_page_limit'));
        }
        $page = $project->pages()->create($data + ['html' => '', 'css' => '']);
        if (!$request->expectsJson()) {
            return back()->with('message', trans('main.inserted_successfully'));
        }

        return response()->json(['message' => 'success', 'status' => 200, 'data' => $page->only('id', 'title', 'slug', 'html', 'css', 'is_home')]);
    }

    // Saves the design (html, css) or the page's name and address
    public function updatePage(Request $request, $project, $page)
    {
        $project = $this->find($project);
        $page = $project->pages()->findOrFail($page);

        if ($request->has('title')) {
            $data = $this->pageData($request, $project, $page->id);
            if ($page->is_home) {
                unset($data['slug']);
            }
        } else {
            $request->validate(['html' => 'present|nullable|string|max:500000', 'css' => 'present|nullable|string|max:300000']);
            $data = ['html' => PageCleaner::html($request->html), 'css' => PageCleaner::css($request->css)];
        }
        $page->update($data);
        $project->touch();
        if (!$request->expectsJson()) {
            return back()->with('message', trans('main.updated_successfully'));
        }

        return response()->json(['message' => 'success', 'status' => 200, 'data' => $page->only('id', 'title', 'slug')]);
    }

    public function deletePage(Request $request, $project, $page)
    {
        $this->find($project)->pages()->where('is_home', false)->findOrFail($page)->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'success', 'status' => 200])
            : back()->with('message', trans('main.deleted_successfully'));
    }

    public function setHome($project, $page)
    {
        $project = $this->find($project);
        $page = $project->pages()->findOrFail($page);
        $project->pages()->where('id', '!=', $page->id)->update(['is_home' => false]);
        $page->update(['is_home' => true]);

        return back()->with('message', trans('main.updated_successfully'));
    }

    public function theme(Request $request, $project)
    {
        $this->find($project)->update(['theme' => $request->validate(PageRenderer::themeRules())]);

        return response()->json(['message' => 'success', 'status' => 200]);
    }

    public function upload(Request $request, $project)
    {
        $project = $this->find($project);
        $request->validate(['files' => 'required|array|max:10', 'files.*' => 'file|max:2048']);

        if (count($this->images($project->id)) + count($request->file('files')) > 100) {
            return response()->json(['message' => trans('main.st_image_limit'), 'status' => 422], 422);
        }
        $urls = [];
        foreach ($request->file('files') as $file) {
            $urls[] = asset('studio/uploads/' . $project->id . '/' . Upload::image($file, public_path('studio/uploads/' . $project->id), 'files'));
        }

        // "data" is what the editor's asset manager reads
        return response()->json(['message' => 'success', 'status' => 200, 'data' => $urls]);
    }

    private function images($projectId)
    {
        $files = glob(public_path('studio/uploads/' . $projectId . '/*')) ?: [];

        return array_map(function ($path) use ($projectId) {
            return asset('studio/uploads/' . $projectId . '/' . basename($path));
        }, $files);
    }

    private function pageData(Request $request, $project, $ignore = null)
    {
        return $request->validate([
            'title' => 'required|string|max:80',
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('project_pages')->where('project_id', $project->id)->ignore($ignore)],
        ]);
    }

    private function find($id)
    {
        return auth()->guard('member')->user()->projects()->findOrFail($id);
    }
}
