{{-- resources/views/errors/layout.blade.php --}}
{{-- Standalone on purpose: no session, database or flash, so the 500 page works even when those fail. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
    <title>@yield('title') · {{ __('ui.app_name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    <header class="teos-topbar">
        <div class="container">
            <a href="{{ url('/') }}" class="teos-wordmark">{{ __('ui.app_name') }}</a>
        </div>
    </header>

    <main class="teos-error">
        <p class="teos-error-code">@yield('code')</p>
        <h1 class="teos-page-title">@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="d-grid gap-2 mt-4">
            @yield('actions')
            <a href="{{ url('/') }}" class="btn btn-primary">{{ __('errors.go_home') }}</a>
        </div>
    </main>
</body>
</html>
