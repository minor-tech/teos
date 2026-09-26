{{-- resources/views/layouts/partials/head.blade.php --}}
{{-- Shared <head> tags for every layout. Colours for the browser bar come from the design tokens. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="{{ \App\Support\Appearance::forcedTheme() ?? 'light dark' }}">
@if (\App\Support\Appearance::forcedTheme())
    <meta name="theme-color" content="{{ \App\Support\DesignTokens::get('browser.theme-color-'.\App\Support\Appearance::forcedTheme()) }}">
@else
    <meta name="theme-color" content="{{ \App\Support\DesignTokens::get('browser.theme-color-light') }}" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="{{ \App\Support\DesignTokens::get('browser.theme-color-dark') }}" media="(prefers-color-scheme: dark)">
@endif
<meta name="teos-icons" content="{{ asset('icons.svg') }}?v={{ once(fn () => @filemtime(public_path('icons.svg')) ?: 1) }}">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
