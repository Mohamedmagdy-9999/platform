@extends('studio.layout')

@section('content')
<section class="st-hero">
    <div class="st-container">
        <h1>{{ trans('main.st_hero_title') }}</h1>
        <p>{{ trans('main.st_hero_text') }}</p>
        <a href="{{ route('studio.register') }}" class="btn btn-primary btn-lg">{{ trans('main.st_start_free') }}</a>
        <a href="#templates" class="btn btn-light btn-lg">{{ trans('main.st_see_templates') }}</a>
    </div>
</section>

<section class="st-section" id="features">
    <div class="st-container">
        <h2>{{ trans('main.st_features') }}</h2>
        <div class="st-grid">
            @foreach(['build', 'design', 'templates', 'dashboard', 'publish', 'android'] as $feature)
                <div class="st-card">
                    <h3>{{ trans('main.st_feature_' . $feature) }}</h3>
                    <p>{{ trans('main.st_feature_' . $feature . '_text') }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="st-section st-section--soft">
    <div class="st-container">
        <h2>{{ trans('main.st_how') }}</h2>
        <div class="st-grid">
            @foreach([1, 2, 3] as $step)
                <div class="st-card"><span class="st-step">{{ $step }}</span><h3>{{ trans('main.st_step_' . $step) }}</h3></div>
            @endforeach
        </div>
    </div>
</section>

@if($templates->isNotEmpty())
<section class="st-section" id="templates">
    <div class="st-container">
        <h2>{{ trans('main.st_templates') }}</h2>
        <div class="st-grid">
            @foreach($templates as $template)
                <a class="st-card st-template" href="{{ route('studio.template.preview', $template->id) }}" target="_blank" rel="noopener">
                    <span class="st-thumb"><iframe src="{{ route('studio.template.preview', $template->id) }}" sandbox="" loading="lazy" tabindex="-1" title="{{ $template->localName() }}"></iframe></span>
                    <h3>{{ $template->localName() }}</h3>
                    <span class="badge bg-light text-dark">{{ trans('main.st_type_' . $template->type) }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="st-section st-section--soft" id="pricing">
    <div class="st-container">
        <h2>{{ trans('main.st_pricing') }}</h2>
        <div class="st-grid">
            @foreach($plans as $plan)
                <div class="st-card">
                    @include('studio.partials.plan', ['plan' => $plan])
                    <a href="{{ auth()->guard('member')->check() ? route('studio.billing') : route('studio.register') }}" class="btn btn-primary w-100 mt-auto">{{ trans('main.st_choose') }}</a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
