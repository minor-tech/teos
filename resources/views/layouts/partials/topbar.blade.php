{{-- resources/views/layouts/partials/topbar.blade.php --}}
{{-- Brand on phones (the sidebar shows it on larger screens), reminders, and settings. --}}
<header class="teos-topbar">
    @include('partials.brand')

    @auth
        <div class="teos-topbar-actions">
            @php($unreadReminders = once(fn () => auth()->user()->unreadNotifications()->count()))
            <a
                href="{{ route('reminders.index') }}"
                class="teos-icon-btn"
                aria-label="{{ $unreadReminders > 0 ? trans_choice('reminders.unread', $unreadReminders, ['count' => $unreadReminders]) : __('reminders.title') }}"
            >
                <span class="teos-nav-icon">
                    <x-icon name="bell" :size="22" />
                    @if ($unreadReminders > 0)
                        <span class="teos-nav-count" aria-hidden="true">{{ $unreadReminders }}</span>
                    @endif
                </span>
            </a>
            <a href="{{ route('settings') }}" class="teos-icon-btn" aria-label="{{ __('settings.title') }}">
                <x-icon name="settings" :size="22" />
            </a>
            @if (\App\Support\SupportMode::active())
                <form method="POST" action="{{ route('support.exit') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('admin.support.exit') }}</button>
                </form>
            @endif
        </div>
    @endauth
</header>
