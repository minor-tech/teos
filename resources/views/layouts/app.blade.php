{{-- resources/views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>
        @hasSection('title')
            @yield('title') ·
        @endif
        {{ __('ui.app_name') }}
    </title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="teos-skip-link" href="#main">{{ __('ui.skip_to_content') }}</a>

    @include('layouts.partials.support-banner')
    @include('layouts.partials.topbar')

    <main id="main" class="teos-main">
        <div class="container">
            @include('layouts.partials.flash')
            @yield('content')
        </div>
    </main>

    @include('layouts.partials.bottom-nav')
</body>
</html>
