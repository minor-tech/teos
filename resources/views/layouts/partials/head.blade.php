{{-- resources/views/layouts/partials/head.blade.php --}}
{{-- Shared <head> tags for every layout. Light unless the teacher chose dark in Settings; colours from the design tokens. --}}
@php($forcedTheme = \App\Support\Appearance::forcedTheme())
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="{{ $forcedTheme ?? 'light' }}">
<meta name="theme-color" content="{{ \App\Support\DesignTokens::get('browser.theme-color-'.($forcedTheme ?? 'light')) }}">
<meta name="teos-icons" content="{{ asset('icons.svg') }}?v={{ once(fn () => @filemtime(public_path('icons.svg')) ?: 1) }}">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
