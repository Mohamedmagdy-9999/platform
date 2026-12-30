@extends('studio.layout')
@section('title', $project->name)

@section('content')
<div class="st-container st-page">
    @include('studio.projects._head')

    <div class="st-card">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <h2>{{ trans('main.st_form_messages') }} <small class="text-muted">{{ $messages->total() }}</small></h2>
            @if($messages->total())<a href="{{ route('studio.project.export', $project->id) }}" class="btn btn-light btn-sm">{{ trans('main.st_export') }}</a>@endif
        </div>
        @forelse($messages as $item)
            <div class="st-message">
                <div>
                    <small class="text-muted">{{ $item->created_at->format('Y-m-d H:i') }}</small>
                    @if(!$item->read_at)<span class="badge bg-primary">{{ trans('main.st_new') }}</span>@endif
                    @foreach((array) $item->data as $key => $value)
                        <div><b>{{ $key }}:</b> <span dir="auto">{{ $value }}</span></div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('studio.project.message.destroy', [$project->id, $item->id]) }}" data-confirm="{{ trans('main.confirm_delete') }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-light">{{ trans('main.delete') }}</button>
                </form>
            </div>
        @empty
            <p class="text-muted mb-0">{{ trans('main.st_no_messages') }}</p>
        @endforelse
        <div class="mt-3">{{ $messages->links('pagination::bootstrap-4') }}</div>
    </div>
</div>
@endsection
