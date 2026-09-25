{{-- resources/views/layouts/print.blade.php --}}
{{-- A page meant for paper: no navigation; the page itself sets its paper size (see .teos-print). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
    <title>@yield('title') · {{ __('ui.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="teos-print">
    @yield('content')
</body>
</html>
