@php
    $rtl = app()->isLocale('ar');
    $member = auth()->guard('member')->user();
    $bootstrap = $rtl && file_exists(public_path('admin/assets/plugins/bootstrap/css/bootstrap.rtl.min.css')) ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css';
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@hasSection('title')@yield('title') | @endif{{ config('platform.name') }}</title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('admin/assets/plugins/bootstrap/css/' . $bootstrap) }}">
    <link rel="stylesheet" href="{{ asset('studio/studio.css') }}?v=2">
</head>
<body>
    <header class="st-header">
        <div class="st-container st-header__row">
            <a href="{{ route('studio.home') }}" class="st-logo">{{ config('platform.name') }}</a>
            @if(!$member || request()->routeIs('studio.home'))
                <nav class="st-nav">
                    @if($member)
                        <a href="{{ route('studio.dashboard') }}">{{ trans('main.st_dashboard') }}</a>
                    @else
                        <a href="{{ route('studio.home') }}#features">{{ trans('main.st_features') }}</a>
                        <a href="{{ route('studio.home') }}#templates">{{ trans('main.st_templates') }}</a>
                        <a href="{{ route('studio.home') }}#pricing">{{ trans('main.st_pricing') }}</a>
                    @endif
                </nav>
            @endif
            <div class="st-header__end">
                <a href="{{ route('studio.language', $rtl ? 'en' : 'ar') }}" class="btn btn-sm btn-light">{{ $rtl ? 'English' : 'العربية' }}</a>
                @if($member)
                    <form action="{{ route('studio.logout') }}" method="POST" class="m-0">
                        @csrf
                        <button class="btn btn-sm btn-light">{{ trans('main.log_out') }}</button>
                    </form>
                @else
                    <a href="{{ route('studio.login') }}" class="btn btn-sm btn-light">{{ trans('main.st_login') }}</a>
                    <a href="{{ route('studio.register') }}" class="btn btn-sm btn-primary">{{ trans('main.st_start_free') }}</a>
                @endif
            </div>
        </div>
    </header>

    <div class="{{ $member && !request()->routeIs('studio.home') ? 'st-app' : 'st-plain' }}">
    @if($member && !request()->routeIs('studio.home'))
        <nav class="st-side">
            @foreach([['studio.dashboard', 'studio.dashboard', 'st_dashboard'], ['studio.project.index', 'studio.project.*', 'st_my_projects'], ['studio.billing', 'studio.billing', 'st_my_plan'], ['studio.account', 'studio.account', 'st_account']] as [$to, $pattern, $label])
                <a href="{{ route($to) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}">{{ trans('main.' . $label) }}</a>
            @endforeach
        </nav>
    @endif
    <main>
        @if(session('message') || session('error') || $errors->any())
            <div class="st-container mt-3">
                @if(session('message'))<div class="alert alert-success" role="status">{{ session('message') }}</div>@endif
                @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
                @if($errors->any())
                    <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
            </div>
        @endif
        @yield('content')
    </main>
    </div>

    <footer class="st-footer">&copy; {{ date('Y') }} {{ config('platform.name') }}</footer>

    <script>
        document.addEventListener('submit', function (event) {
            var message = event.target.getAttribute('data-confirm');
            if (message && !window.confirm(message)) event.preventDefault();
        });
    </script>
</body>
</html>
