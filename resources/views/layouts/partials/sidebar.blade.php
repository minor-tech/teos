{{-- resources/views/layouts/partials/sidebar.blade.php --}}
{{-- Tablets: an icon rail. Desktops: the full sidebar with every section and the account at the bottom. --}}
@auth
    <aside class="teos-sidebar" aria-label="{{ __('ui.nav.sections') }}">
        @include('partials.brand')

        <nav aria-label="{{ __('ui.nav.main') }}">
            @include('layouts.partials.nav-slots')
        </nav>

        @unless (auth()->user()->isSuperAdmin())
            <nav class="teos-sidebar-extra" aria-label="{{ __('more.title') }}">
                @foreach (once(fn () => \App\Support\MoreMenu::for(auth()->user())) as $title => $links)
                    <h2 class="teos-sidebar-heading">{{ $title }}</h2>
                    @foreach ($links as $link)
                        <a href="{{ $link['url'] }}" @if (url()->current() === $link['url']) aria-current="page" @endif>{{ $link['label'] }}</a>
                    @endforeach
                @endforeach
            </nav>
        @endunless

        <div class="teos-sidebar-account">
            <div class="teos-sidebar-user">
                <span class="teos-avatar" aria-hidden="true">{{ \App\Support\Initials::of(auth()->user()->name) }}</span>
                <span class="teos-sidebar-name">{{ auth()->user()->name }}</span>
            </div>
            @if (\App\Support\SupportMode::active())
                <form method="POST" action="{{ route('support.exit') }}" class="d-grid">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('admin.support.exit') }}</button>
                </form>
            @else
                <form method="POST" action="{{ route('logout') }}" class="d-grid">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary"><x-icon name="sign-out" :size="18" />{{ __('auth.logout') }}</button>
                </form>
            @endif
        </div>
    </aside>
@endauth
