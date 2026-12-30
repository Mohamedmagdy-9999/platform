@php
    $rtl = app()->isLocale('ar');
    $text = [];
    foreach (['saved', 'saving', 'save_failed', 'page_name', 'page_address', 'delete_page', 'unsaved'] as $key) {
        $text[$key] = trans('main.st_' . $key);
    }
    $config = [
        'csrf' => csrf_token(),
        'uiLocale' => app()->getLocale(),
        'locale' => $locale,
        'theme' => $theme,
        'pages' => $pages,
        'urls' => $urls,
        'images' => $images,
        'canvasStyles' => [asset('studio/blocks.css') . '?v=1', \App\Helper\PageRenderer::fontsUrl()],
        'fonts' => config('platform.fonts'),
        'text' => $text,
    ];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | {{ config('platform.name') }}</title>
    <link rel="stylesheet" href="https://unpkg.com/grapesjs@0.21.13/dist/css/grapes.min.css">
    <link rel="stylesheet" href="{{ asset('studio/editor.css') }}?v=1">
</head>
<body>
    {{-- The editor itself stays left to right; page content follows the project's language --}}
    <header class="ed-bar">
        <a href="{{ $urls['back'] }}" class="ed-btn">{{ trans('main.st_back') }}</a>
        <b class="ed-title">{{ $title }}</b>
        <select id="edPages" class="ed-btn" aria-label="{{ trans('main.st_pages') }}"></select>
        <button type="button" class="ed-btn" id="edAdd">+ {{ trans('main.st_page') }}</button>
        <button type="button" class="ed-btn" id="edRename">{{ trans('main.st_rename') }}</button>
        <button type="button" class="ed-btn" id="edDelete">{{ trans('main.delete') }}</button>
        <span class="ed-space"></span>
        <span id="edStatus" role="status"></span>
        <button type="button" class="ed-btn" id="edTheme">{{ trans('main.st_theme') }}</button>
        <a href="{{ $urls['preview'] }}" class="ed-btn" id="edPreview" target="_blank">{{ trans('main.st_preview') }}</a>
        <button type="button" class="ed-btn ed-btn--main" id="edSave">{{ trans('main.save') }}</button>
        @if($urls['publish'])
            <form method="POST" action="{{ $urls['publish'] }}" id="edPublishForm">
                @csrf
                <button class="ed-btn ed-btn--go">{{ trans('main.st_publish') }}</button>
            </form>
        @endif
    </header>
    <div class="ed-canvas" dir="ltr"><div id="gjs"></div></div>

    <dialog id="edThemeDialog">
        <h2>{{ trans('main.st_theme') }}</h2>
        @foreach(['primary', 'accent', 'bg', 'text'] as $key)
            <label>{{ trans('main.st_color_' . $key) }} <input type="color" data-theme="{{ $key }}" value="{{ $theme[$key] }}"></label>
        @endforeach
        @foreach(['heading_font', 'font'] as $key)
            <label>{{ trans('main.st_' . $key) }}
                <select data-theme="{{ $key }}">
                    @foreach(config('platform.fonts') as $font)
                        <option @if($theme[$key] === $font) selected @endif>{{ $font }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <button type="button" class="ed-btn ed-btn--main" id="edThemeSave">{{ trans('main.save') }}</button>
    </dialog>

    <script>window.STUDIO = @json($config);</script>
    <script src="https://unpkg.com/grapesjs@0.21.13/dist/grapes.min.js"></script>
    <script src="{{ asset('studio/blocks.js') }}?v=1"></script>
    <script src="{{ asset('studio/editor.js') }}?v=2"></script>
</body>
</html>
