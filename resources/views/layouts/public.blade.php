{{-- resources/views/layouts/public.blade.php --}}
{{-- The public website: landing, demo, about, contact, terms and privacy. Always the light theme.
     Its extra styles (resources/sass/public.scss) load only here. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('site.meta.home_title'))</title>
    <meta name="description" content="@yield('description', __('site.meta.home_description'))">
    <meta property="og:site_name" content="{{ __('ui.app_name') }}">
    <meta property="og:title" content="@yield('title', __('site.meta.home_title'))">
    <meta property="og:description" content="@yield('description', __('site.meta.home_description'))">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('og-image.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url()->current() }}">
    @vite(['resources/sass/app.scss', 'resources/sass/public.scss', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="teos-site">
    <a class="teos-skip-link" href="#main">{{ __('ui.skip_to_content') }}</a>

    <header class="teos-site-header">
        <div class="teos-site-container teos-site-header-row">
            @include('partials.brand')
            <nav class="teos-site-nav" aria-label="{{ __('site.nav.label') }}">
                @include('site.partials.nav-links')
            </nav>
            <div class="teos-site-actions">
                @auth
                    <a href="{{ route('home') }}" class="btn btn-primary">{{ __('site.nav.open_app') }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost">{{ __('site.nav.sign_in') }}</a>
                    <a href="{{ route('signup') }}" class="btn btn-primary">{{ __('site.nav.start') }}</a>
                @endauth
                <details class="teos-site-menu" data-teos-menu>
                    <summary class="teos-icon-btn" aria-label="{{ __('site.nav.menu') }}"><x-icon name="menu" :size="22" /></summary>
                    <nav class="teos-menu" aria-label="{{ __('site.nav.label') }}">
                        @include('site.partials.nav-links')
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main id="main" tabindex="-1">
        @yield('content')
    </main>

    <footer class="teos-site-footer">
        <div class="teos-site-container teos-site-footer-grid">
            <div>
                @include('partials.brand')
                <p class="small text-muted mb-0">{{ __('site.footer.tagline') }}</p>
            </div>
            <nav aria-labelledby="footer-product">
                <p id="footer-product" class="teos-site-footer-heading">{{ __('site.footer.product') }}</p>
                <a href="{{ url('/') }}#features">{{ __('site.nav.features') }}</a>
                <a href="{{ url('/') }}#how">{{ __('site.nav.how') }}</a>
                <a href="{{ route('demo') }}">{{ __('site.nav.demo') }}</a>
                <a href="{{ route('login') }}">{{ __('site.nav.sign_in') }}</a>
            </nav>
            <nav aria-labelledby="footer-company">
                <p id="footer-company" class="teos-site-footer-heading">{{ __('site.footer.company') }}</p>
                <a href="{{ route('about') }}">{{ __('site.nav.about') }}</a>
                <a href="{{ route('contact') }}">{{ __('site.nav.contact') }}</a>
                <a href="{{ route('legal.privacy') }}">{{ __('site.footer.privacy') }}</a>
                <a href="{{ route('legal.terms') }}">{{ __('site.footer.terms') }}</a>
            </nav>
        </div>
        <div class="teos-site-container">
            <p class="teos-site-copyright">&copy; {{ now()->year }} {{ __('ui.app_name') }}</p>
        </div>
    </footer>

    <div class="teos-toasts" data-teos-toasts data-close-label="{{ __('ui.close') }}" aria-live="polite">
        @include('layouts.partials.flash')
    </div>
    @stack('body')
</body>
</html>
