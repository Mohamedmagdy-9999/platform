<?php

namespace App\Http\Controllers;

use App\Helper\PageRenderer;
use App\Models\FormMessage;
use App\Models\Project;
use App\Models\ProjectVisit;
use Illuminate\Http\Request;

/** What visitors of a published project see. */
class PublishedSiteController extends Controller
{
    public function show(Request $request, $slug, $page = null)
    {
        $project = $this->live($slug);
        $pages = $project->pages->whereNotNull('published_html');
        $current = $page ? $pages->firstWhere('slug', $page) : ($pages->firstWhere('is_home', true) ?: $pages->first());
        abort_unless($current, 404);
        if (!$request->query('sent')) {
            ProjectVisit::count_view($project->id);
        }

        $links = $pages->mapWithKeys(function ($p) use ($project) {
            return [$p->slug => $p->is_home ? $project->url : $project->url . '/' . $p->slug];
        })->all();

        return PageRenderer::response(
            ['title' => $current->title, 'html' => $current->published_html, 'css' => $current->published_css],
            $project->theme, $project->locale, $links, route('site.submit', $project->slug),
            $request->query('sent') ? trans('main.st_message_sent', [], $project->locale) : null
        );
    }

    // Contact and booking forms. Anyone can post here, so everything is capped.
    public function submit(Request $request, $slug)
    {
        $project = $this->live($slug);

        $data = collect($request->post())->except(['_hp'])->filter(function ($value) {
            return is_string($value) && $value !== '';
        })->take(20)->mapWithKeys(function ($value, $key) {
            return [mb_substr($key, 0, 50) => mb_substr($value, 0, 2000)];
        })->all();

        // Bots fill the hidden field
        if ($data && !$request->filled('_hp') && $project->messages()->count() < 2000) {
            FormMessage::create(['project_id' => $project->id, 'data' => $data, 'ip' => $request->ip()]);
        }

        return redirect()->to($project->url . '?sent=1');
    }

    private function live($slug)
    {
        $project = Project::where('slug', $slug)->firstOrFail();
        abort_unless($project->isLive(), 404);

        return $project;
    }
}
