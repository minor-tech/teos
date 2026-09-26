{{-- resources/views/layouts/partials/sidebar.blade.php --}}
{{-- Tablets and desktops: the white sidebar (App\Support\Navigation). The main list, then the collapsible
     groups (open when chosen or when the page is inside them), then Settings and Collapse pinned at the
     bottom. Shrinks to an icon rail on tablets, or on desktops when collapsed (App\Support\NavState). --}}
@auth
    @php
        $navUser = auth()->user();
        $rail = \App\Support\NavState::isRail($navUser);
    @endphp
    <aside class="teos-sidebar" aria-label="{{ __('ui.nav.sections') }}" data-teos-sidebar data-user="{{ $navUser->id }}">
        <div class="teos-sidebar-head">
            @include('partials.brand')
        </div>

        <div class="teos-sidebar-body" data-teos-sidebar-body>
            <nav class="teos-sidebar-scroll" aria-label="{{ __('ui.nav.main') }}" data-teos-sidebar-scroll>
                @foreach (\App\Support\Navigation::sections($navUser) as $section)
                    @if ($section['collapsible'])
                        @php
                            $open = \App\Support\Navigation::containsCurrent($section) || \App\Support\NavState::isOpen($navUser, $section['key']);
                        @endphp
                        <div @class(['teos-menu-group', 'is-closed' => ! $open]) data-teos-nav-group="{{ $section['key'] }}">
                            <button type="button" class="teos-menu-toggle" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="teos-nav-{{ $section['key'] }}">
                                <span class="teos-menu-label">{{ $section['title'] }}</span>
                                <x-icon name="down" :size="16" class="teos-menu-chevron" />
                            </button>
                            <div class="teos-menu-collapse" id="teos-nav-{{ $section['key'] }}">
                                <div>@include('layouts.partials.menu-list', ['items' => $section['items']])</div>
                            </div>
                        </div>
                    @else
                        <div class="teos-menu-group">
                            @include('layouts.partials.menu-list', ['items' => $section['items']])
                        </div>
                    @endif
                @endforeach
            </nav>
        </div>

        <div class="teos-sidebar-foot">
            @include('layouts.partials.menu-list', ['items' => [\App\Support\Navigation::settings()]])
            <button type="button" class="teos-menu-link teos-collapse-btn" data-teos-rail-toggle aria-pressed="{{ $rail ? 'true' : 'false' }}" data-teos-tip="{{ __('nav.expand') }}">
                <x-icon name="sidebar" />
                <span class="teos-menu-text"><span class="teos-when-full">{{ __('nav.collapse') }}</span><span class="teos-when-rail">{{ __('nav.expand') }}</span></span>
            </button>
        </div>
    </aside>
@endauth
