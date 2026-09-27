{{-- resources/views/layouts/app.blade.php --}}
{{-- The signed-in app: sidebar (desktops), top bar, content, bottom bar + More sheet (phones), toasts. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if (\App\Support\Appearance::forcedTheme()) data-theme="{{ \App\Support\Appearance::forcedTheme() }}" @endif>
<head>
    @include('layouts.partials.head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>
        @hasSection('title')
            @yield('title') ·
        @endif
        {{ __('ui.app_name') }}
    </title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('head')
</head>
<body @auth @class(['teos-has-sidebar', 'teos-rail' => \App\Support\NavState::isRail(auth()->user())]) @endauth>
    <a class="teos-skip-link" href="#main">{{ __('ui.skip_to_content') }}</a>

    @include('layouts.partials.sidebar')

    <div class="teos-app">
        @include('layouts.partials.support-banner')
        @include('layouts.partials.topbar')

        <main id="main" class="teos-main" tabindex="-1">
            <div class="teos-container">
                @yield('content')
            </div>
        </main>
    </div>

    @include('layouts.partials.bottom-nav')

    <div class="teos-toasts" data-teos-toasts data-close-label="{{ __('ui.close') }}" aria-live="polite">
        @include('layouts.partials.flash')
    </div>
</body>
</html>
