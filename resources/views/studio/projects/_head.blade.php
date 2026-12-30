{{-- Title, main actions and tabs shared by the pages that manage one project --}}
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="m-0">{{ $project->name }}
        <span class="badge {{ $project->is_published ? 'bg-success' : 'bg-secondary' }}">{{ trans($project->is_published ? 'main.st_online' : 'main.st_draft') }}</span>
    </h1>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('studio.editor', $project->id) }}" class="btn btn-primary">{{ trans('main.st_design') }}</a>
        <a href="{{ route('studio.preview', $project->id) }}" target="_blank" class="btn btn-light">{{ trans('main.st_preview') }}</a>
        <form method="POST" action="{{ route('studio.project.publish', $project->id) }}">@csrf<button class="btn btn-success">{{ trans('main.st_publish') }}</button></form>
        @if($project->is_published)
            <form method="POST" action="{{ route('studio.project.unpublish', $project->id) }}">@csrf<button class="btn btn-light">{{ trans('main.st_unpublish') }}</button></form>
        @endif
    </div>
</div>
@if($project->is_blocked)<div class="alert alert-danger">{{ trans('main.st_blocked') }}</div>@endif
<nav class="st-tabs">
    @foreach(['show' => 'st_overview', 'pages' => 'st_pages', 'messages' => 'st_form_messages', 'settings' => 'settings'] as $route => $label)
        <a href="{{ route('studio.project.' . $route, $project->id) }}" class="{{ request()->routeIs('studio.project.' . $route) ? 'active' : '' }}">{{ trans('main.' . $label) }}</a>
    @endforeach
</nav>
