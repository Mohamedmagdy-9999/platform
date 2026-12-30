@extends('studio.layout')
@section('title', trans('main.st_account'))

@section('content')
<div class="st-narrow">
    <div class="st-card">
        <h1>{{ trans('main.st_account') }}</h1>
        <form method="POST" action="{{ route('studio.account.update') }}">
            @csrf
            @method('PUT')
            @foreach(['name' => 'text', 'email' => 'email', 'phone' => 'tel'] as $field => $type)
                <label class="form-label" for="{{ $field }}">{{ trans('main.st_' . $field) }}</label>
                <input class="form-control mb-3" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $member->$field) }}" {{ $field === 'phone' ? '' : 'required' }}>
            @endforeach
            <hr>
            @foreach(['current_password' => 'st_current_password', 'password' => 'st_new_password', 'password_confirmation' => 'st_password_confirm'] as $field => $label)
                <label class="form-label" for="{{ $field }}">{{ trans('main.' . $label) }}</label>
                <input class="form-control mb-3" type="password" id="{{ $field }}" name="{{ $field }}">
            @endforeach
            <button class="btn btn-primary w-100">{{ trans('main.save') }}</button>
        </form>
    </div>
</div>
@endsection
