@extends('studio.layout')
@section('title', trans('main.st_register'))

@section('content')
<div class="st-narrow">
    <div class="st-card">
        <h1>{{ trans('main.st_register') }}</h1>
        <form method="POST" action="{{ route('studio.register.store') }}">
            @csrf
            @foreach(['name' => 'text', 'email' => 'email', 'phone' => 'tel', 'password' => 'password'] as $field => $type)
                <label class="form-label" for="{{ $field }}">{{ trans('main.st_' . $field) }}</label>
                <input class="form-control mb-3" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ $type === 'password' ? '' : old($field) }}" {{ $field === 'phone' ? '' : 'required' }}>
            @endforeach
            <label class="form-label" for="password_confirmation">{{ trans('main.st_password_confirm') }}</label>
            <input class="form-control mb-3" type="password" id="password_confirmation" name="password_confirmation" required>
            <button class="btn btn-primary w-100">{{ trans('main.st_register') }}</button>
        </form>
        <p class="mt-3 mb-0 text-center"><a href="{{ route('studio.login') }}">{{ trans('main.st_have_account') }}</a></p>
    </div>
</div>
@endsection
