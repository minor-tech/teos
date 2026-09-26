{{-- resources/views/layouts/public.blade.php --}}
{{-- The public website (landing, and in Sprint D2 the demo, about and contact pages). Always the light theme. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
    <title>@yield('title', __('site.meta.home_title'))</title>
    <meta name="description" content="@yield('description', __('site.meta.home_description'))">
    <meta property="og:title" content="@yield('title', __('site.meta.home_title'))">
    <meta property="og:description" content="@yield('description', __('site.meta.home_description'))">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @vite(['resources/sass/app.scss', 'resources/sass/public.scss', 'resources/js/app.js'])
</head>
<body class="teos-site">
    <a class="teos-skip-link" href="#main">{{ __('ui.skip_to_content') }}</a>

    <header class="teos-site-header">
        <div class="teos-site-container teos-site-header-row">
            @include('partials.brand')
            <nav class="teos-site-nav" aria-label="{{ __('site.nav.label') }}">
                <a href="{{ url('/') }}#features">{{ __('site.nav.features') }}</a>
            </nav>
            <div class="teos-site-actions">
                <a href="{{ route('login') }}" class="btn btn-ghost">{{ __('site.nav.sign_in') }}</a>
                <a href="{{ route('signup') }}" class="btn btn-primary">{{ __('site.nav.start') }}</a>
            </div>
        </div>
    </header>

    <main id="main" tabindex="-1">
        @yield('content')
    </main>

    <footer class="teos-site-footer">
        <div class="teos-site-container teos-site-footer-row">
            <div>
                @include('partials.brand')
                <p class="small text-muted mb-0">{{ __('site.footer.tagline') }}</p>
            </div>
            <nav class="teos-site-footer-links" aria-label="{{ __('site.nav.label') }}">
                <a href="{{ route('login') }}">{{ __('site.nav.sign_in') }}</a>
                <a href="{{ route('legal.terms') }}">{{ __('site.footer.terms') }}</a>
                <a href="{{ route('legal.privacy') }}">{{ __('site.footer.privacy') }}</a>
            </nav>
            <p class="small text-muted mb-0">&copy; {{ now()->year }} {{ __('ui.app_name') }}</p>
        </div>
    </footer>
</body>
</html>
