{{-- resources/views/layouts/partials/topbar.blade.php --}}
<header class="teos-topbar">
    <div class="container">
        <a href="{{ route('home') }}" class="teos-wordmark">{{ __('ui.app_name') }}</a>

        {{-- On tablets and desktops the main navigation sits here instead of the bottom bar. --}}
        <nav class="teos-topbar-nav" aria-label="{{ __('ui.nav.main') }}">
            @include('layouts.partials.nav-slots')
        </nav>
    </div>
</header>
