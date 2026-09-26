{{-- resources/views/layouts/demo.blade.php --}}
{{-- "Try the demo": the teacher app's shell with sample data, a slim banner, and four screens. Read-only: every
     save opens the sign-up sheet (#teos-demo-signup) instead; without JavaScript it goes to the sign-up page. --}}
@php
    $demoNav = [
        ['route' => 'demo', 'icon' => 'today', 'label' => __('site.demo.today')],
        ['route' => 'demo.attendance', 'icon' => 'attendance', 'label' => __('site.demo.attendance')],
        ['route' => 'demo.rubric', 'icon' => 'assessments', 'label' => __('site.demo.rubric')],
        ['route' => 'demo.progress', 'icon' => 'progress', 'label' => __('site.demo.progress')],
    ];
    $current = collect($demoNav)->first(fn ($item) => request()->routeIs($item['route']));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ __('site.meta.demo_title') }}</title>
    <meta name="description" content="{{ __('site.meta.demo_description') }}">
    <meta property="og:title" content="{{ __('site.meta.demo_title') }}">
    <meta property="og:description" content="{{ __('site.meta.demo_description') }}">
    <meta property="og:image" content="{{ asset('og-image.jpg') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @vite(['resources/sass/app.scss', 'resources/sass/public.scss', 'resources/js/app.js'])
</head>
<body class="teos-has-sidebar teos-demo">
    <a class="teos-skip-link" href="#main">{{ __('ui.skip_to_content') }}</a>

    <aside class="teos-sidebar" aria-label="{{ __('site.demo.nav_label') }}">
        @include('partials.brand')
        <nav aria-label="{{ __('site.demo.nav_label') }}">
            <div class="teos-menu-group">
                <p class="teos-menu-label">{{ __('nav.groups.menu') }}</p>
                <ul class="teos-menu-list">
                    @foreach ($demoNav as $item)
                        @php
                            $active = request()->routeIs($item['route']);
                        @endphp
                        <li>
                            <a href="{{ route($item['route']) }}" @class(['teos-menu-link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                                <x-icon :name="$item['icon']" class="teos-icon-line" /><x-icon :name="$item['icon']" :fill="true" class="teos-icon-fill" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </nav>
        <div class="teos-demo-side-cta">
            <p class="small mb-2">{{ __('site.demo.signup_text') }}</p>
            <a href="{{ route('signup') }}" class="btn btn-primary w-100">{{ __('site.demo.signup_action') }}</a>
        </div>
    </aside>

    <div class="teos-app">
        <div class="teos-demo-banner" role="note">
            <span>{{ __('site.demo.banner') }} <a href="{{ route('signup') }}">{{ __('site.demo.banner_action') }}</a> {{ __('site.demo.banner_long') }}</span>
        </div>
        <header class="teos-topbar">
            <p class="teos-topbar-title">
                <a href="{{ url('/') }}" aria-label="{{ __('ui.app_name') }} {{ __('ui.home') }}">@include('partials.brand-mark')</a>
                <span>{{ $current['label'] ?? __('site.nav.demo') }}</span>
            </p>
            <div class="teos-topbar-actions">
                <a href="{{ route('signup') }}" class="btn btn-sm btn-primary">{{ __('site.nav.start') }}</a>
            </div>
        </header>

        <main id="main" class="teos-main" tabindex="-1">
            <div class="teos-container">
                @yield('content')
                <p class="small text-muted mt-4 mb-0">{{ __('site.demo.sample_note') }}</p>
            </div>
        </main>
    </div>

    <nav class="teos-bottomnav" aria-label="{{ __('site.demo.nav_label') }}">
        <ul class="teos-tabbar">
            @foreach ($demoNav as $item)
                @php
                    $active = request()->routeIs($item['route']);
                @endphp
                <li>
                    <a href="{{ route($item['route']) }}" @class(['teos-tab', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                        <span class="teos-tab-pill"><x-icon :name="$item['icon']" :size="22" class="teos-icon-line" /><x-icon :name="$item['icon']" :fill="true" :size="22" class="teos-icon-fill" /></span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <dialog class="teos-sheet" id="teos-demo-signup" aria-labelledby="demo-signup-title">
        <span class="teos-sheet-handle" aria-hidden="true"></span>
        <div class="teos-sheet-body text-center">
            <span class="teos-empty-state-icon"><x-icon name="success" :size="28" /></span>
            <h2 id="demo-signup-title" class="h4">{{ __('site.demo.signup_title') }}</h2>
            <p class="text-muted">{{ __('site.demo.signup_text') }}</p>
            <div class="d-grid gap-2">
                <a href="{{ route('signup') }}" class="btn btn-lg btn-primary">{{ __('site.demo.signup_action') }}</a>
                <button type="button" class="btn btn-lg btn-outline-secondary" data-teos-sheet-close>{{ __('site.demo.signup_stay') }}</button>
            </div>
        </div>
    </dialog>
</body>
</html>
