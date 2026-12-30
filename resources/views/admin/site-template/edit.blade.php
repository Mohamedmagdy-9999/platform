@extends('admin.layout')

@section('content')
    <div class="ad-head"><h1>{{ trans('main.edit') }}: {{ $template->localName() }}</h1></div>
    <div class="ad-card">
        <form action="{{ route('admin.site-template.update', $template->id) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.site-template._form')
            <label class="form-check mt-3"><input type="checkbox" class="form-check-input" name="is_active" value="1" @if($template->is_active) checked @endif> {{ trans('main.st_visible') }}</label>
            <div class="ad-actions justify-content-end mt-3"><button class="btn btn-primary px-4">{{ trans('main.save') }}</button></div>
        </form>
    </div>
@endsection
