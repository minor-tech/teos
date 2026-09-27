{{-- resources/views/layouts/print.blade.php --}}
{{-- A page meant for paper: no navigation, always the light theme; the page itself sets its paper size (see .teos-print). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    @include('layouts.partials.head')
    <title>@yield('title') · {{ __('ui.app_name') }}</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="{{ trim('teos-print '.$__env->yieldContent('body_class')) }}">
    @yield('content')
</body>
</html>
