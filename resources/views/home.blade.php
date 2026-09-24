{{-- resources/views/home.blade.php --}}
{{-- Temporary placeholder until the shared layout is built in Sprint 0.1 Batch 2. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('home.title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('home.title') }}</h1>
        <p>{{ __('home.tagline') }}</p>
        <p>{{ __('home.coming_soon') }}</p>
    </main>
</body>
</html>
