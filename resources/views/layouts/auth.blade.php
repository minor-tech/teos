{{-- resources/views/layouts/auth.blade.php --}}
{{-- Sign in, sign up, verification, password reset and school setup (from the sign-in reference).
     Phones: a white page, a small picture on top, the form full width. Desktops: one white card on the light
     background, the form on the left and a blue brand side (the TEOS promise and a simple picture) on the right. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if (\App\Support\Appearance::forcedTheme()) data-theme="{{ \App\Support\Appearance::forcedTheme() }}" @endif>
<head>
    @include('layouts.partials.head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ __('ui.app_name') }}</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="teos-auth-page">
    <a class="teos-skip-link" href="#main">{{ __('ui.skip_to_content') }}</a>

    <div class="teos-auth">
        <div class="teos-auth-form-side">
            <header class="teos-auth-top">
                @include('partials.brand')
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-ghost">{{ __('auth.logout') }}</button>
                    </form>
                @endauth
            </header>

            <main id="main" class="teos-auth-main" tabindex="-1">
                <div class="teos-auth-art-small" aria-hidden="true">@include('partials.auth-art')</div>
                @yield('content')
            </main>

            <footer class="teos-auth-foot">
                <span>&copy; {{ now()->year }} {{ __('ui.app_name') }}</span>
                <a href="{{ route('legal.terms') }}">{{ __('legal.terms_link') }}</a>
                <a href="{{ route('legal.privacy') }}">{{ __('legal.privacy_link') }}</a>
            </footer>
        </div>

        <aside class="teos-auth-aside" aria-label="{{ __('auth.side.label') }}">
            <div class="teos-auth-aside-copy">
                <p class="teos-auth-promise">{{ __('auth.side.promise') }}</p>
                <ul class="teos-auth-points">
                    <li><x-icon name="tap" :size="18" />{{ __('auth.side.point_attendance') }}</li>
                    <li><x-icon name="camera" :size="18" />{{ __('auth.side.point_scan') }}</li>
                    <li><x-icon name="sba" :size="18" />{{ __('auth.side.point_sba') }}</li>
                </ul>
            </div>
            <div class="teos-auth-art" aria-hidden="true">@include('partials.auth-art', ['large' => true])</div>
        </aside>
    </div>

    <div class="teos-toasts" data-teos-toasts data-close-label="{{ __('ui.close') }}" aria-live="polite">
        @include('layouts.partials.flash')
    </div>
</body>
</html>
