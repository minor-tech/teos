{{-- resources/views/errors/layout.blade.php --}}
{{-- Standalone on purpose: no session, database or flash, so the 500 page works even when those fail. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if (\App\Support\Appearance::forcedTheme()) data-theme="{{ \App\Support\Appearance::forcedTheme() }}" @endif>
<head>
    @include('layouts.partials.head')
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ __('ui.app_name') }}</title>
    @vite(['resources/sass/app.scss'])
</head>
<body class="teos-auth-page">
    <div class="teos-auth-form-side">
        <div class="teos-auth-top">
            @include('partials.brand')
        </div>

        <main id="main" class="teos-error teos-auth-main">
            <span class="teos-error-art"><x-icon :name="trim($__env->yieldContent('icon')) ?: 'help'" :size="56" /></span>
            <p class="teos-error-code">@yield('code')</p>
            <h1 class="teos-auth-title">@yield('title')</h1>
            <p class="text-muted">@yield('message')</p>
            <div class="d-grid gap-2 mt-4">
                @yield('actions')
                <a href="{{ url('/') }}" class="btn btn-primary"><x-icon name="today" :size="18" />{{ __('errors.go_home') }}</a>
                <a href="javascript:history.back()" class="btn btn-outline-secondary"><x-icon name="arrow-left" :size="18" />{{ __('errors.go_back') }}</a>
            </div>
        </main>
    </div>
</body>
</html>
