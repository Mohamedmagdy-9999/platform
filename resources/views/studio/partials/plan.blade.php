<h3>{{ $plan->localName() }}</h3>
<p class="text-muted">{{ $plan->localDesc() }}</p>
<div class="st-price">
    @if($plan->price > 0)
        {{ number_format($plan->price, 0) }} <small>{{ trans('main.st_currency') }} / {{ $plan->period_days }} {{ trans('main.st_days') }}</small>
    @else
        {{ trans('main.st_free') }}
    @endif
</div>
<ul class="st-list">
    <li>{{ trans('main.st_max_projects') }}: <b>{{ $plan->max_projects }}</b></li>
    <li>{{ trans('main.st_max_pages') }}: <b>{{ $plan->max_pages }}</b></li>
    <li class="{{ $plan->allow_apk ? '' : 'st-off' }}">{{ trans('main.st_allow_apk') }}</li>
</ul>
