{{-- resources/views/layouts/partials/topbar.blade.php --}}
<header class="teos-topbar">
    <div class="container">
        <a href="{{ auth()->check() ? route('home') : route('login') }}" class="teos-wordmark">{{ __('ui.app_name') }}</a>

        @auth
            {{-- On tablets and desktops the main navigation sits here instead of the bottom bar. --}}
            <nav class="teos-topbar-nav" aria-label="{{ __('ui.nav.main') }}">
                @include('layouts.partials.nav-slots')
            </nav>

            {{-- In-app reminders, with the number not yet read. --}}
            @php($unreadReminders = once(fn () => auth()->user()->unreadNotifications()->count()))
            <a
                href="{{ route('reminders.index') }}"
                class="teos-topbar-bell"
                aria-label="{{ $unreadReminders > 0 ? trans_choice('reminders.unread', $unreadReminders, ['count' => $unreadReminders]) : __('reminders.title') }}"
            >
                <span class="teos-nav-icon">
                    <x-icon name="bell" />
                    @if ($unreadReminders > 0)
                        <span class="teos-nav-count" aria-hidden="true">{{ $unreadReminders }}</span>
                    @endif
                </span>
            </a>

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
