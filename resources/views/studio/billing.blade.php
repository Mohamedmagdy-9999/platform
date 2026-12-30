@extends('studio.layout')
@section('title', trans('main.st_my_plan'))

@section('content')
<div class="st-container st-page">
    <h1>{{ trans('main.st_my_plan') }}</h1>
    <div class="st-card mb-3">
        @if($current)
            <p class="mb-0"><b>{{ $current->plan->localName() }}</b> — {{ trans('main.st_ends_at') }} {{ $current->ends_at->format('Y-m-d') }}</p>
        @else
            <p class="mb-0">{{ trans('main.st_on_free') }}</p>
        @endif
    </div>

    <div class="st-grid mb-4">
        @foreach($plans as $plan)
            <div class="st-card">@include('studio.partials.plan', ['plan' => $plan])</div>
        @endforeach
    </div>

    @if($plans->where('price', '>', 0)->isNotEmpty())
        <div class="st-card mb-4">
            <h2>{{ trans('main.st_subscribe') }}</h2>
            @if($instructions)<p class="st-pre">{{ $instructions }}</p>@endif
            <form method="POST" action="{{ route('studio.billing.store') }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="plan_id">{{ trans('main.st_plan') }}</label>
                    <select class="form-select" id="plan_id" name="plan_id" required>
                        @foreach($plans->where('price', '>', 0) as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->localName() }} — {{ number_format($plan->price, 0) }} {{ trans('main.st_currency') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="payment_method">{{ trans('main.st_payment_method') }}</label>
                    <select class="form-select" id="payment_method" name="payment_method">
                        @foreach(config('platform.payment_methods') as $method)
                            <option value="{{ $method }}">{{ trans('main.st_method_' . $method) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="reference">{{ trans('main.st_reference') }}</label>
                    <input class="form-control" id="reference" name="reference" maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="receipt">{{ trans('main.st_receipt') }}</label>
                    <input class="form-control" type="file" id="receipt" name="receipt" accept="image/*,application/pdf" required>
                </div>
                <div class="col-12"><button class="btn btn-primary">{{ trans('main.st_send_request') }}</button></div>
            </form>
        </div>
    @endif

    @if($history->isNotEmpty())
        <div class="st-card">
            <h2>{{ trans('main.st_history') }}</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>{{ trans('main.st_plan') }}</th><th>{{ trans('main.st_price') }}</th><th>{{ trans('main.st_status') }}</th><th>{{ trans('main.st_ends_at') }}</th><th></th></tr></thead>
                    <tbody>
                        @foreach($history as $item)
                            <tr>
                                <td>{{ $item->plan->localName() }}</td>
                                <td>{{ number_format($item->price, 2) }}</td>
                                <td>{{ trans('main.st_state_' . $item->state()) }}@if($item->note)<small class="d-block text-muted">{{ $item->note }}</small>@endif</td>
                                <td>{{ optional($item->ends_at)->format('Y-m-d') }}</td>
                                <td>
                                    @if($item->status === 'pending')
                                        <form method="POST" action="{{ route('studio.billing.destroy', $item->id) }}" data-confirm="{{ trans('main.are_you_sure') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-light">{{ trans('main.cancel') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
