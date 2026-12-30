<?php

namespace App\Http\Controllers;

use App\Helper\ApkBuilder;
use App\Helper\PageRenderer;
use App\Helper\Upload;
use App\Models\AppBuild;
use App\Models\Project;
use App\Models\ProjectVisit;
use App\Models\SiteTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** A member's projects: create, settings, publishing and Android builds. */
class ProjectController extends Controller
{
    public function index()
    {
        $member = auth()->guard('member')->user();

        return view('studio.projects.index', [
            'projects' => $member->projects()->latest('id')->get(),
            'templates' => SiteTemplate::where('is_active', true)->where('locale', app()->getLocale())->get(),
            'plan' => $member->currentPlan(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'type' => 'required|in:website,app',
            'template_id' => 'nullable|integer',
        ]);
        $member = auth()->guard('member')->user();

        if ($member->projects()->count() >= $member->currentPlan()->max_projects) {
            return back()->with('error', trans('main.st_project_limit'));
        }

        $template = empty($data['template_id']) ? null
            : SiteTemplate::where('is_active', true)->where('type', $data['type'])->findOrFail($data['template_id']);

        $project = DB::transaction(function () use ($member, $data, $template) {
            $project = $member->projects()->create([
                'name' => $data['name'],
                'type' => $data['type'],
                'slug' => $this->freeSlug($data['name']),
                'locale' => $template ? $template->locale : app()->getLocale(),
                'theme' => PageRenderer::theme($template ? $template->theme : []),
            ]);

            $pages = $template && $template->pages
                ? array_slice($template->pages, 0, max(1, $member->currentPlan()->max_pages))
                : [['title' => trans('main.st_home_page'), 'slug' => 'home', 'html' => '', 'css' => '', 'is_home' => true]];
            foreach ($pages as $page) {
                $project->pages()->create([
                    'title' => $page['title'], 'slug' => $page['slug'], 'html' => $page['html'] ?? '',
                    'css' => $page['css'] ?? '', 'is_home' => !empty($page['is_home']),
                ]);
            }

            return $project;
        });

        return redirect()->route('studio.editor', $project->id);
    }

    public function show($project)
    {
        $project = $this->find($project);
        $views = ProjectVisit::where('project_id', $project->id)->where('day', '>', now()->subDays(30)->toDateString())->get()
            ->mapWithKeys(function ($visit) { return [substr($visit->day, 0, 10) => $visit->views]; });

        return view('studio.projects.show', [
            'project' => $project,
            'plan' => auth()->guard('member')->user()->currentPlan(),
            // Every one of the last 30 days, oldest first, with zero where nobody came
            'daily' => collect(range(29, 0))->mapWithKeys(function ($ago) use ($views) {
                $day = now()->subDays($ago)->toDateString();

                return [$day => (int) ($views[$day] ?? 0)];
            }),
            'builds' => $project->builds()->latest('id')->take(10)->get(),
            'apkReady' => $project->type === 'app' && !ApkBuilder::missing(),
        ]);
    }

    public function pages($project)
    {
        $project = $this->find($project);

        return view('studio.projects.pages', [
            'project' => $project,
            'pages' => $project->pages,
            'plan' => auth()->guard('member')->user()->currentPlan(),
        ]);
    }

    // Opening the list marks what is shown on it as read
    public function messages($project)
    {
        $project = $this->find($project);
        $messages = $project->messages()->latest('id')->paginate(30);
        $project->messages()->whereIn('id', $messages->pluck('id'))->whereNull('read_at')->update(['read_at' => now()]);

        return view('studio.projects.messages', compact('project', 'messages'));
    }

    public function export($project)
    {
        $project = $this->find($project);
        $messages = $project->messages()->latest('id')->get();
        $fields = $messages->flatMap(function ($message) { return array_keys((array) $message->data); })->unique()->values();
        // A spreadsheet would run a cell that starts like a formula, and visitors write these
        $cell = function ($value) { return preg_match('~^[=+\-@\t\r]~', $value) ? "'" . $value : $value; };

        return response()->streamDownload(function () use ($messages, $fields, $cell) {
            $out = fopen('php://output', 'w');
            // Lets Excel read Arabic
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_merge(['date'], $fields->map($cell)->all()));
            foreach ($messages as $message) {
                $row = $fields->map(function ($field) use ($message, $cell) { return $cell((string) ($message->data[$field] ?? '')); });
                fputcsv($out, array_merge([$message->created_at->format('Y-m-d H:i')], $row->all()));
            }
            fclose($out);
        }, $project->slug . '-messages.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function settings($project)
    {
        return view('studio.projects.settings', ['project' => $this->find($project)]);
    }

    // A new unpublished copy with its pages and images
    public function duplicate($project)
    {
        $project = $this->find($project);
        $member = auth()->guard('member')->user();
        $plan = $member->currentPlan();

        if ($member->projects()->count() >= $plan->max_projects) {
            return back()->with('error', trans('main.st_project_limit'));
        }
        if ($project->pages->count() > $plan->max_pages) {
            return back()->with('error', trans('main.st_page_limit'));
        }

        $copy = DB::transaction(function () use ($member, $project) {
            $name = mb_substr($project->name, 0, 50) . ' (2)';
            $copy = $member->projects()->create([
                'name' => $name, 'type' => $project->type, 'slug' => $this->freeSlug($name),
                'locale' => $project->locale, 'theme' => $project->theme, 'icon' => $project->icon,
            ]);
            File::copyDirectory(public_path('studio/uploads/' . $project->id), public_path('studio/uploads/' . $copy->id));
            $moved = function ($text) use ($project, $copy) {
                return str_replace('studio/uploads/' . $project->id . '/', 'studio/uploads/' . $copy->id . '/', (string) $text);
            };
            foreach ($project->pages as $page) {
                $copy->pages()->create([
                    'title' => $page->title, 'slug' => $page->slug, 'is_home' => $page->is_home,
                    'html' => $moved($page->html), 'css' => $moved($page->css),
                ]);
            }

            return $copy;
        });

        return redirect()->route('studio.project.show', $copy->id)->with('message', trans('main.inserted_successfully'));
    }

    public function update(Request $request, $project)
    {
        $project = $this->find($project);
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'slug' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('projects')->ignore($project->id)],
            'locale' => 'required|in:ar,en',
            'icon' => 'nullable|file|max:1024',
        ]);

        if ($file = $request->file('icon')) {
            $size = @getimagesize($file->getRealPath());
            if (!$size || $size[2] !== IMAGETYPE_PNG || $size[0] !== $size[1] || $size[0] < 192 || $size[0] > 1024) {
                return back()->with('error', trans('main.st_icon_rules'));
            }
            $project->icon = Upload::image($file, public_path('studio/uploads/' . $project->id), 'icon');
        }

        $project->fill(['name' => $data['name'], 'slug' => $data['slug'], 'locale' => $data['locale']])->save();

        return back()->with('message', trans('main.updated_successfully'));
    }

    // Visitors see the copy taken here; later edits stay private until published again
    public function publish($project)
    {
        $project = $this->find($project);
        $plan = auth()->guard('member')->user()->currentPlan();

        if ($project->is_blocked) {
            return back()->with('error', trans('main.st_blocked'));
        }
        if ($project->pages()->count() > $plan->max_pages) {
            return back()->with('error', trans('main.st_page_limit'));
        }
        $project->is_published = true;
        if (!$project->isLive()) {
            return back()->with('error', trans('main.st_project_limit'));
        }

        DB::transaction(function () use ($project) {
            foreach ($project->pages as $page) {
                $page->update(['published_html' => (string) $page->html, 'published_css' => (string) $page->css]);
            }
            $project->published_at = now();
            $project->save();
        });

        return back()->with('message', trans('main.st_published'));
    }

    public function unpublish($project)
    {
        $this->find($project)->update(['is_published' => false]);

        return back()->with('message', trans('main.updated_successfully'));
    }

    public function destroy($project)
    {
        $this->find($project)->purge();

        return redirect()->route('studio.project.index')->with('message', trans('main.deleted_successfully'));
    }

    public function destroyMessage($project, $message)
    {
        $this->find($project)->messages()->findOrFail($message)->delete();

        return back()->with('message', trans('main.deleted_successfully'));
    }

    public function build($project)
    {
        $project = $this->find($project);
        abort_unless($project->type === 'app', 404);

        if (!auth()->guard('member')->user()->currentPlan()->allow_apk) {
            return back()->with('error', trans('main.st_apk_plan'));
        }
        if (!$project->isLive()) {
            return back()->with('error', trans('main.st_publish_first'));
        }
        if (ApkBuilder::missing()) {
            return back()->with('error', trans('main.st_apk_unavailable'));
        }

        @set_time_limit(300);
        $code = (int) $project->builds()->max('version_code') + 1;
        $build = AppBuild::create(['project_id' => $project->id, 'version_code' => $code]);

        try {
            $path = (new ApkBuilder())->build($project, $code);
            $build->update(['status' => 'done', 'file' => basename($path)]);
        } catch (\Throwable $e) {
            report($e);
            $build->update(['status' => 'failed', 'error' => $e->getMessage()]);

            return back()->with('error', trans('main.st_build_failed'));
        }

        return back()->with('message', trans('main.st_build_done'));
    }

    public function download($project, $build)
    {
        $project = $this->find($project);
        $build = $project->builds()->where('status', 'done')->findOrFail($build);
        $path = storage_path('app/studio/apps/' . $project->id . '/' . $build->file);
        abort_unless(is_file($path), 404);

        return response()->download($path, $build->file, ['Content-Type' => 'application/vnd.android.package-archive']);
    }

    // Only the signed-in member's own projects
    private function find($id)
    {
        return auth()->guard('member')->user()->projects()->findOrFail($id);
    }

    private function freeSlug($name)
    {
        $base = trim(substr(Str::slug($name), 0, 40), '-');
        $base = strlen($base) >= 3 ? $base : 'site-' . Str::lower(Str::random(6));

        $slug = $base;
        for ($i = 2; Project::where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
