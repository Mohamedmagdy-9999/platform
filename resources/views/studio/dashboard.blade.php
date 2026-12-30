@extends('studio.layout')
@section('title', trans('main.st_dashboard'))

@section('content')
<div class="st-container st-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h1 class="m-0">{{ trans('main.st_hello', ['name' => $member->name]) }}</h1>
        <a href="{{ route('studio.project.index') }}#new" class="btn btn-primary">{{ trans('main.st_new_project') }}</a>
    </div>

    <div class="st-stats mb-3">
        @foreach([
            'st_projects' => $projects->count() . ' / ' . $plan->max_projects,
            'st_published_count' => $projects->where('is_published', true)->count(),
            'st_views_30' => number_format($views->sum()),
            'st_unread' => $projects->sum('unread_count'),
        ] as $label => $value)
            <div class="st-card"><span class="text-muted">{{ trans('main.' . $label) }}</span><b dir="ltr">{{ $value }}</b></div>
        @endforeach
    </div>

    <div class="st-card mb-4">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
                <b>{{ $subscription ? $plan->localName() : trans('main.st_on_free') }}</b>
                @if($subscription)<span class="text-muted">— {{ trans('main.st_ends_at') }} {{ $subscription->ends_at->format('Y-m-d') }}</span>@endif
                @if($pending)<span class="badge bg-warning text-dark">{{ trans('main.st_state_pending') }}</span>@endif
            </div>
            <a href="{{ route('studio.billing') }}">{{ trans('main.st_my_plan') }}</a>
        </div>
    </div>

    <h2>{{ trans('main.st_my_projects') }}</h2>
    <div class="st-grid mb-4">
        @forelse($projects as $project)
            <div class="st-card">
                <h3>{{ $project->name }}</h3>
                <p>
                    <span class="badge bg-light text-dark">{{ trans('main.st_type_' . $project->type) }}</span>
                    <span class="badge {{ $project->is_published ? 'bg-success' : 'bg-secondary' }}">{{ trans($project->is_published ? 'main.st_online' : 'main.st_draft') }}</span>
                </p>
                <ul class="st-list">
                    <li>{{ trans('main.st_pages') }}: <b>{{ $project->pages_count }}</b></li>
                    <li>{{ trans('main.st_views_30') }}: <b>{{ number_format($views[$project->id] ?? 0) }}</b></li>
                    <li>{{ trans('main.st_unread') }}: <b>{{ $project->unread_count }}</b></li>
                </ul>
                <div class="d-flex flex-wrap gap-2 mt-auto">
                    <a href="{{ route('studio.editor', $project->id) }}" class="btn btn-primary btn-sm">{{ trans('main.st_design') }}</a>
                    <a href="{{ route('studio.project.show', $project->id) }}" class="btn btn-light btn-sm">{{ trans('main.st_manage') }}</a>
                    @if($project->isLive())<a href="{{ $project->url }}" target="_blank" class="btn btn-light btn-sm">{{ trans('main.st_visit') }}</a>@endif
                </div>
            </div>
        @empty
            <div class="st-card">
                <p>{{ trans('main.st_no_projects') }}</p>
                <a href="{{ route('studio.project.index') }}#new" class="btn btn-primary">{{ trans('main.st_new_project') }}</a>
            </div>
        @endforelse
    </div>

    @if($messages->isNotEmpty())
        <div class="st-card">
            <h2>{{ trans('main.st_latest_messages') }}</h2>
            @foreach($messages as $item)
                @php($site = $projects->firstWhere('id', $item->project_id))
                <a class="st-message" href="{{ route('studio.project.messages', $item->project_id) }}">
                    <span dir="auto">@if(!$item->read_at)<span class="badge bg-primary">{{ trans('main.st_new') }}</span>@endif {{ \Illuminate\Support\Str::limit(implode(' · ', (array) $item->data), 90) }}</span>
                    <small class="text-muted">{{ $site->name }} — {{ $item->created_at->diffForHumans() }}</small>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
