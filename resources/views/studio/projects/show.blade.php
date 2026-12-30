@extends('studio.layout')
@section('title', $project->name)

@section('content')
<div class="st-container st-page">
    @include('studio.projects._head')

    @if($project->is_published && $project->isLive())
        <div class="alert alert-success">{{ trans('main.st_online_at') }} <a href="{{ $project->url }}" target="_blank" dir="ltr">{{ $project->url }}</a></div>
    @endif

    <div class="st-stats mb-3">
        @foreach(['st_views_30' => number_format($daily->sum()), 'st_pages' => $project->pages()->count(), 'st_unread' => $project->messages()->whereNull('read_at')->count()] as $label => $value)
            <div class="st-card"><span class="text-muted">{{ trans('main.' . $label) }}</span><b>{{ $value }}</b></div>
        @endforeach
    </div>

    <div class="st-card mb-4">
        <h2>{{ trans('main.st_views_14') }}</h2>
        <div class="st-chart" dir="ltr">
            @foreach($daily->slice(-14) as $day => $count)
                <div title="{{ $day }}: {{ $count }}"><small>{{ $count }}</small><i style="height: {{ round($count / max(1, $daily->max()) * 100) }}px"></i><small>{{ substr($day, 5) }}</small></div>
            @endforeach
        </div>
    </div>

    @if($project->type === 'app')
        <div class="st-card mb-4">
            <h2>{{ trans('main.st_android_app') }}</h2>
            @if(!$plan->allow_apk)
                <p>{{ trans('main.st_apk_plan') }} <a href="{{ route('studio.billing') }}">{{ trans('main.st_my_plan') }}</a></p>
            @elseif(!$apkReady)
                <p class="text-muted">{{ trans('main.st_apk_unavailable') }}</p>
            @else
                <p>{{ trans('main.st_apk_note') }}</p>
                <form method="POST" action="{{ route('studio.project.build', $project->id) }}">@csrf<button class="btn btn-primary">{{ trans('main.st_build_apk') }}</button></form>
            @endif
            @foreach($builds as $build)
                <p class="mt-2 mb-0">
                    1.{{ $build->version_code }} — {{ $build->created_at->format('Y-m-d H:i') }} —
                    @if($build->status === 'done')
                        <a href="{{ route('studio.project.download', [$project->id, $build->id]) }}">{{ trans('main.st_download') }}</a>
                    @else
                        <span class="text-danger">{{ trans('main.st_state_' . $build->status) }}</span>
                    @endif
                </p>
            @endforeach
        </div>
    @endif
</div>
@endsection
