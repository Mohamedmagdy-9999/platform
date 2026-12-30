@extends('studio.layout')
@section('title', trans('main.st_my_projects'))

@section('content')
<div class="st-container st-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h1 class="m-0">{{ trans('main.st_my_projects') }}</h1>
        <span class="text-muted">{{ $projects->count() }} / {{ $plan->max_projects }} — <a href="{{ route('studio.billing') }}">{{ $plan->localName() }}</a></span>
    </div>

    <div class="st-grid mb-4">
        @forelse($projects as $project)
            <div class="st-card">
                <h3>{{ $project->name }}</h3>
                <p>
                    <span class="badge bg-light text-dark">{{ trans('main.st_type_' . $project->type) }}</span>
                    <span class="badge {{ $project->is_published ? 'bg-success' : 'bg-secondary' }}">{{ trans($project->is_published ? 'main.st_online' : 'main.st_draft') }}</span>
                </p>
                <div class="d-flex gap-2 mt-auto">
                    <a href="{{ route('studio.editor', $project->id) }}" class="btn btn-primary btn-sm">{{ trans('main.st_design') }}</a>
                    <a href="{{ route('studio.project.show', $project->id) }}" class="btn btn-light btn-sm">{{ trans('main.st_manage') }}</a>
                </div>
            </div>
        @empty
            <p class="text-muted">{{ trans('main.st_no_projects') }}</p>
        @endforelse
    </div>

    @if($projects->count() < $plan->max_projects)
        <form method="POST" action="{{ route('studio.project.store') }}" class="st-card" id="new">
            @csrf
            <h2>{{ trans('main.st_new_project') }}</h2>
            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label" for="name">{{ trans('main.st_project_name') }}</label>
                    <input class="form-control" id="name" name="name" maxlength="60" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="type">{{ trans('main.st_type') }}</label>
                    <select class="form-select" id="type" name="type">
                        <option value="website">{{ trans('main.st_type_website') }}</option>
                        <option value="app">{{ trans('main.st_type_app') }}</option>
                    </select>
                </div>
            </div>
            <div class="st-grid mb-3">
                <label class="st-pick"><input type="radio" name="template_id" value="" checked data-type=""> <span>{{ trans('main.st_blank') }}</span></label>
                @foreach($templates as $template)
                    <label class="st-pick" data-type="{{ $template->type }}">
                        <input type="radio" name="template_id" value="{{ $template->id }}">
                        <span>{{ $template->localName() }}</span>
                        <a href="{{ route('studio.template.preview', $template->id) }}" target="_blank" rel="noopener">{{ trans('main.st_preview') }}</a>
                    </label>
                @endforeach
            </div>
            <button class="btn btn-primary">{{ trans('main.st_create') }}</button>
        </form>
        <script>
            (function () {
                var type = document.getElementById('type');
                function filter() {
                    document.querySelectorAll('.st-pick[data-type]').forEach(function (card) {
                        card.hidden = card.dataset.type !== type.value;
                        var input = card.querySelector('input');
                        if (card.hidden && input.checked) document.querySelector('input[name="template_id"][value=""]').checked = true;
                    });
                }
                type.addEventListener('change', filter);
                filter();
            })();
        </script>
    @else
        <div class="alert alert-info">{{ trans('main.st_project_limit') }} <a href="{{ route('studio.billing') }}">{{ trans('main.st_my_plan') }}</a></div>
    @endif
</div>
@endsection
