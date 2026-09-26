{{-- resources/views/layouts/partials/topbar.blade.php --}}
{{-- The section title (from the menu), scans waiting for review, reminders with an unread count, and the account
     menu (avatar, name, settings, school links, sign out). --}}
@php
    $user = auth()->user();
    $section = $user ? \App\Support\Navigation::current($user) : null;
@endphp
<header class="teos-topbar">
    <p class="teos-topbar-title">
        <a href="{{ $user ? route('home') : url('/') }}" aria-label="{{ __('ui.app_name') }} {{ __('ui.home') }}">@include('partials.brand-mark')</a>
        <span>{{ $section['label'] ?? $__env->yieldContent('title', __('ui.app_name')) }}</span>
    </p>

    @if ($user)
        <div class="teos-topbar-actions">
            @php
                $unreadReminders = once(fn () => $user->unreadNotifications()->count());
                $canScan = ! $user->isSuperAdmin() && \Illuminate\Support\Facades\Gate::forUser($user)->allows('create', \App\Models\Scan::class);
                $scansWaiting = $canScan ? \App\Support\Navigation::scansWaiting($user) : 0;
                $onScans = request()->routeIs('scans.*');
                $school = $user->school;
            @endphp
            @if ($canScan)
                <a
                    href="{{ route('scans.index') }}"
                    @class(['teos-icon-btn', 'is-active' => $onScans])
                    @if ($onScans) aria-current="page" @endif
                    aria-label="{{ trans_choice('nav.scans_waiting', $scansWaiting, ['count' => $scansWaiting]) }}"
                    data-teos-scans-waiting="{{ $scansWaiting }}"
                >
                    <span class="teos-nav-icon">
                        <x-icon name="scan" :size="22" />
                        @if ($scansWaiting > 0)
                            <span class="teos-nav-count" aria-hidden="true">{{ $scansWaiting }}</span>
                        @endif
                    </span>
                </a>
            @endif
            <a
                href="{{ route('reminders.index') }}"
                @class(['teos-icon-btn', 'is-active' => request()->routeIs('reminders.index')])
                @if (request()->routeIs('reminders.index')) aria-current="page" @endif
                aria-label="{{ $unreadReminders > 0 ? trans_choice('reminders.unread', $unreadReminders, ['count' => $unreadReminders]) : __('reminders.title') }}"
            >
                <span class="teos-nav-icon">
                    <x-icon name="bell" :size="22" />
                    @if ($unreadReminders > 0)
                        <span class="teos-nav-count" aria-hidden="true">{{ $unreadReminders }}</span>
                    @endif
                </span>
            </a>

            <details class="teos-account" data-teos-menu>
                <summary aria-label="{{ __('nav.account_menu') }}">
                    <span class="teos-avatar" aria-hidden="true">{{ \App\Support\Initials::of($user->name) }}</span>
                    <span class="teos-account-name">{{ $user->name }}</span>
                    <x-icon name="down" :size="16" class="teos-account-chevron" />
                </summary>
                <div class="teos-menu">
                    <div class="teos-menu-head">
                        <strong>{{ $user->name }}</strong>
                        <span>{{ $user->school?->name ?? __('ui.app_name') }}</span>
                    </div>
                    <a href="{{ route('settings') }}"><x-icon name="settings" :size="18" />{{ __('nav.settings') }}</a>
                    <a href="{{ route('password.change') }}"><x-icon name="lock" :size="18" />{{ __('nav.password') }}</a>
                    @if ($school !== null && \Illuminate\Support\Facades\Gate::forUser($user)->allows('create', [\App\Models\SchoolClaim::class, $school]))
                        <a href="{{ route('school.claim') }}"><x-icon name="claims" :size="18" />{{ __('nav.claim') }}</a>
                    @endif
                    @if ($school?->is_personal)
                        <a href="{{ route('school.join') }}"><x-icon name="school" :size="18" />{{ __('nav.join_school') }}</a>
                    @endif
                    <hr>
                    @if (\App\Support\SupportMode::active())
                        <form method="POST" action="{{ route('support.exit') }}">
                            @csrf
                            <button type="submit"><x-icon name="sign-out" :size="18" />{{ __('admin.support.exit') }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"><x-icon name="sign-out" :size="18" />{{ __('auth.logout') }}</button>
                        </form>
                    @endif
                </div>
            </details>
        </div>
    @endif
</header>
