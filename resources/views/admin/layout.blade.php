@php
    $rtl = app()->isLocale('ar');
    $menu = [
        'platform_section' => [
            ['admin.platform.index', 'admin.platform.*', 'fa-rocket', 'platform'],
            ['admin.member.index', 'admin.member.*', 'fa-user-circle', 'members'],
            ['admin.subscription.index', 'admin.subscription.*', 'fa-credit-card', 'subscriptions'],
            ['admin.plan.index', 'admin.plan.*', 'fa-tags', 'plans'],
            ['admin.site-template.index', 'admin.site-template.*', 'fa-clone', 'site_templates'],
        ],
        'users' => [
            ['admin.team.index', 'admin.team.*', 'fa-id-badge', 'my_team'],
            ['admin.team_log.index', 'admin.team_log.*', 'fa-history', 'team_logs'],
        ],
        'settings' => [
            ['admin.position.index', 'admin.position.*', 'fa-briefcase', 'positions'],
            ['admin.permission.index', 'admin.permission.*', 'fa-lock', 'permissions'],
        ],
    ];
    $bootstrap = $rtl && file_exists(public_path('admin/assets/plugins/bootstrap/css/bootstrap.rtl.min.css')) ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css';

    // Each account sees only the pages it can open
    $me = auth()->guard('admin')->user();
    foreach ($menu as $group => $links) {
        $menu[$group] = array_filter($links, function ($link) use ($me) { return $me && $me->canRoute($link[0]); });
    }
    $menu = array_filter($menu);

@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('platform.name') }} | {{ trans('main.dashboard') }}</title>

    <link href="{{ asset('admin/assets/plugins/bootstrap/css/' . $bootstrap) }}" rel="stylesheet">
    <link href="{{ asset('admin/assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('admin/assets/plugins/icons/icons.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.5/css/select2.min.css" rel="stylesheet">
    <link href="{{ asset('admin/assets/plugins/datatable/css/dataTables.bootstrap5.css') }}" rel="stylesheet">
    <link href="{{ asset('admin/assets/plugins/datatable/css/buttons.bootstrap5.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin/assets/plugins/datatable/responsive.bootstrap5.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin/theme/admin.css') }}?v=15" rel="stylesheet">
    @stack('styles')

    <script>
        // Apply the saved theme before the page is drawn
        try { document.documentElement.setAttribute('data-theme', localStorage.getItem('studio-theme') || 'light'); } catch (e) {}
        // Keep the side menu closed if it was left closed
        try { if (localStorage.getItem('studio-menu') === 'closed') document.documentElement.classList.add('ad-collapsed'); } catch (e) {}
    </script>
</head>
@php
    $tableText = [];
    foreach (['search', 'export', 'columns', 'copy', 'info', 'info_empty', 'info_filtered', 'no_matches', 'no_data', 'per_page'] as $key) {
        $tableText[$key] = trans('main.dt_' . $key);
    }
@endphp
<body class="app" data-confirm="{{ trans('main.confirm_delete') }}" data-table-text="{{ json_encode($tableText) }}">

    <aside class="ad-sidebar">
        <a href="{{ route('admin.platform.index') }}" class="ad-brand">
            <i class="fa fa-rocket"></i> <span>{{ config('platform.name') }}</span>
        </a>
        <nav class="ad-nav">
            @foreach($menu as $title => $links)
                @if($title)
                    <div class="ad-nav-title">{{ trans('main.' . $title) }}</div>
                @endif
                @foreach($links as [$route, $pattern, $icon, $label])
                    <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}" title="{{ trans('main.' . $label) }}">
                        <i class="fa {{ $icon }}"></i> <span>{{ trans('main.' . $label) }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>
    </aside>
    <div class="ad-overlay" id="adOverlay"></div>

    <header class="ad-header">
        <button type="button" class="ad-icon-btn" id="adSidebarToggle" aria-label="Menu"><i class="fa fa-bars"></i></button>
        <div class="ad-header-end">
            @if($me)
                <div class="ad-signed-in">{{ $me->name }}@if($me->is_team && $me->position)<small>{{ $me->position->localName() }}</small>@endif</div>
            @endif
            <a href="{{ url('/') }}" target="_blank" class="ad-icon-btn" title="{{ trans('main.view_website') }}"><i class="fa fa-external-link"></i></a>
            <button type="button" class="ad-icon-btn" id="adThemeToggle" aria-label="Theme"><i class="fa fa-adjust"></i></button>
            <a href="{{ route('admin.switch_language', $rtl ? 'en' : 'ar') }}" class="ad-icon-btn">{{ $rtl ? 'English' : 'العربية' }}</a>
            <form action="{{ route('admin.logout_admin') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="ad-icon-btn" title="{{ trans('main.log_out') }}"><i class="fa fa-sign-out"></i></button>
            </form>
        </div>
    </header>

    <main class="ad-main">
        <div class="ad-content">
            @if(session('message'))
                <div class="ad-toast" role="status" data-autohide>
                    <i class="fa fa-check"></i>
                    <div><b>{{ trans('main.success_title') }}</b><p>{{ session('message') }}</p></div>
                    <button type="button" data-dismiss aria-label="{{ trans('main.close') }}">&times;</button>
                </div>
            @endif
            @if(session('error'))
                <div class="ad-alert ad-alert--error" role="alert">
                    <i class="fa fa-exclamation-circle"></i>
                    <div><b>{{ trans('main.error_title') }}</b><p>{{ session('error') }}</p></div>
                    <button type="button" data-dismiss aria-label="{{ trans('main.close') }}">&times;</button>
                </div>
            @endif
            @if(session('import_errors'))
                <div class="ad-alert ad-alert--warning" role="alert">
                    <i class="fa fa-exclamation-triangle"></i>
                    <div>
                        <b>{{ trans('main.warning_title') }}</b>
                        <ul dir="ltr">@foreach(session('import_errors') as $problem)<li>{{ $problem }}</li>@endforeach</ul>
                    </div>
                    <button type="button" data-dismiss aria-label="{{ trans('main.close') }}">&times;</button>
                </div>
            @endif
            @if($errors->any())
                <div class="ad-alert ad-alert--error" role="alert">
                    <i class="fa fa-exclamation-circle"></i>
                    <div>
                        <b>{{ trans('main.fix_errors') }}</b>
                        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                    <button type="button" data-dismiss aria-label="{{ trans('main.close') }}">&times;</button>
                </div>
            @endif

            @yield('content')
        </div>
        <footer class="ad-footer">&copy; {{ date('Y') }} {{ config('platform.name') }}</footer>
    </main>

    <dialog class="ad-dialog" id="adConfirm">
        <div class="ad-dialog__icon"><i class="fa fa-exclamation-triangle"></i></div>
        <h2>{{ trans('main.are_you_sure') }}</h2>
        <p></p>
        <div class="ad-dialog__actions">
            <button type="button" class="btn btn-light" data-cancel>{{ trans('main.cancel') }}</button>
            <button type="button" class="btn btn-primary" data-ok>{{ trans('main.confirm') }}</button>
        </div>
    </dialog>

    <script src="{{ asset('admin/assets/plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/bootstrap/js/popper.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/select2/select2.full.min.js') }}"></script>
    <script src="{{ asset('admin/assets/js/formelementadvnced.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/js/dataTables.bootstrap5.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/responsive.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/js/buttons.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/js/jszip.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/pdfmake/pdfmake.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/pdfmake/vfs_fonts.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('admin/assets/plugins/datatable/js/buttons.colVis.min.js') }}"></script>
    <script src="{{ asset('admin/theme/admin.js') }}?v=4"></script>
    @stack('scripts')
</body>
</html>
