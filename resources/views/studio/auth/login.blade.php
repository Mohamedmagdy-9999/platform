@extends('studio.layout')
@section('title', trans('main.st_login'))

@section('content')
<div class="st-narrow">
    <div class="st-card">
        <h1>{{ trans('main.st_login') }}</h1>
        <form method="POST" action="{{ route('studio.login.store') }}">
            @csrf
            <label class="form-label" for="email">{{ trans('main.st_email') }}</label>
            <input class="form-control mb-3" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            <label class="form-label" for="password">{{ trans('main.st_password') }}</label>
            <input class="form-control mb-3" type="password" id="password" name="password" required>
            <label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="remember" value="1"> {{ trans('main.st_remember') }}</label>
            <button class="btn btn-primary w-100">{{ trans('main.st_login') }}</button>
        </form>
        <p class="mt-3 mb-0 text-center"><a href="{{ route('studio.register') }}">{{ trans('main.st_register') }}</a></p>
    </div>
</div>
@endsection
