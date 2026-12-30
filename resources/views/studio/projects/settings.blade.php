@extends('studio.layout')
@section('title', $project->name)

@section('content')
<div class="st-container st-page">
    @include('studio.projects._head')

    <form method="POST" action="{{ route('studio.project.update', $project->id) }}" enctype="multipart/form-data" class="st-card mb-4">
        @csrf
        @method('PUT')
        <h2>{{ trans('main.settings') }}</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="name">{{ trans('main.st_project_name') }}</label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $project->name) }}" maxlength="60" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="slug">{{ trans('main.st_address') }}</label>
                <input class="form-control" id="slug" name="slug" value="{{ old('slug', $project->slug) }}" dir="ltr" pattern="[a-z0-9]+(-[a-z0-9]+)*" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="locale">{{ trans('main.st_content_language') }}</label>
                <select class="form-select" id="locale" name="locale">
                    <option value="ar" @if($project->locale === 'ar') selected @endif>العربية</option>
                    <option value="en" @if($project->locale === 'en') selected @endif>English</option>
                </select>
            </div>
            @if($project->type === 'app')
                <div class="col-12">
                    <label class="form-label" for="icon">{{ trans('main.st_app_icon') }} <small class="text-muted">{{ trans('main.st_icon_rules') }}</small></label>
                    <input class="form-control" type="file" id="icon" name="icon" accept="image/png">
                </div>
            @endif
            <div class="col-12"><button class="btn btn-primary">{{ trans('main.save') }}</button></div>
        </div>
    </form>

    <div class="st-card">
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('studio.project.duplicate', $project->id) }}">
                @csrf
                <button class="btn btn-light">{{ trans('main.st_duplicate') }}</button>
            </form>
            <form method="POST" action="{{ route('studio.project.destroy', $project->id) }}" data-confirm="{{ trans('main.confirm_delete') }} {{ $project->name }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger">{{ trans('main.st_delete_project') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
