{{-- resources/views/layouts/partials/topbar.blade.php --}}
<header class="teos-topbar">
    <div class="container">
        <a href="{{ auth()->check() ? route('home') : route('login') }}" class="teos-wordmark">{{ __('ui.app_name') }}</a>

        @auth
            {{-- On tablets and desktops the main navigation sits here instead of the bottom bar. --}}
            <nav class="teos-topbar-nav" aria-label="{{ __('ui.nav.main') }}">
                @include('layouts.partials.nav-slots')
            </nav>

            @if (\App\Support\SupportMode::active())
                <form method="POST" action="{{ route('support.exit') }}" class="teos-topbar-signout">
                    @csrf
                    <button type="submit" class="btn btn-sm teos-topbar-btn">{{ __('admin.support.exit') }}</button>
                </form>
            @else
                <form method="POST" action="{{ route('logout') }}" class="teos-topbar-signout">
                    @csrf
                    <button type="submit" class="btn btn-sm teos-topbar-btn">{{ __('auth.logout') }}</button>
                </form>
            @endif
        @endauth
    </div>
</header>
