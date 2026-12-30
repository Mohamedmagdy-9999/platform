@extends('admin.layout')

@section('content')
    <div class="ad-head"><h1>{{ trans('main.edit') }}: {{ $plan->localName() }}</h1></div>
    <div class="ad-card">
        <form action="{{ route('admin.plan.update', $plan->id) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.plan._form')
        </form>
    </div>
@endsection
