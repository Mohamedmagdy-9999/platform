@extends('studio.layout')
@section('title', $project->name)

@section('content')
<div class="st-container st-page">
    @include('studio.projects._head')

    <div class="st-card mb-4">
        <h2>{{ trans('main.st_pages') }} <small class="text-muted">{{ $pages->count() }} / {{ $plan->max_pages }}</small></h2>
        @foreach($pages as $page)
            <div class="st-row">
                <form method="POST" action="{{ route('studio.page.update', [$project->id, $page->id]) }}" class="d-flex flex-wrap gap-2 flex-grow-1">
                    @csrf
                    @method('PUT')
                    <input class="form-control w-auto" name="title" value="{{ $page->title }}" maxlength="80" aria-label="{{ trans('main.st_page_name') }}" required>
                    <input class="form-control w-auto" name="slug" value="{{ $page->slug }}" maxlength="60" dir="ltr" pattern="[a-z0-9]+(-[a-z0-9]+)*" aria-label="{{ trans('main.st_page_address') }}" @if($page->is_home) readonly @endif required>
                    <button class="btn btn-light btn-sm">{{ trans('main.save') }}</button>
                </form>
                <a href="{{ route('studio.editor', [$project->id, 'page' => $page->slug]) }}" class="btn btn-primary btn-sm">{{ trans('main.st_design') }}</a>
                @if($page->is_home)
                    <span class="badge bg-light text-dark">{{ trans('main.st_home_page') }}</span>
                @else
                    <form method="POST" action="{{ route('studio.page.home', [$project->id, $page->id]) }}">
                        @csrf
                        @method('PUT')
                        <button class="btn btn-light btn-sm">{{ trans('main.st_make_home') }}</button>
                    </form>
                    <form method="POST" action="{{ route('studio.page.destroy', [$project->id, $page->id]) }}" data-confirm="{{ trans('main.st_delete_page') }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm">{{ trans('main.delete') }}</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>

    @if($pages->count() < $plan->max_pages)
        <form method="POST" action="{{ route('studio.page.store', $project->id) }}" class="st-card">
            @csrf
            <h2>{{ trans('main.st_add_page') }}</h2>
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="title">{{ trans('main.st_page_name') }}</label>
                    <input class="form-control" id="title" name="title" maxlength="80" value="{{ old('title') }}" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="slug">{{ trans('main.st_page_address') }}</label>
                    <input class="form-control" id="slug" name="slug" maxlength="60" dir="ltr" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug') }}" required>
                </div>
                <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">{{ trans('main.st_create') }}</button></div>
            </div>
        </form>
    @else
        <div class="alert alert-info">{{ trans('main.st_page_limit') }}</div>
    @endif
</div>
@endsection
