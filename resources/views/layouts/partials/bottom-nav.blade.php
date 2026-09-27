{{-- resources/views/layouts/partials/bottom-nav.blade.php --}}
{{-- Phones and tablets: four main places and "More" (a sheet with everything else; the /more page without JavaScript). --}}
@auth
    @php($primary = \App\Support\Navigation::primary(auth()->user()))
    <nav class="teos-bottomnav" aria-label="{{ __('ui.nav.main') }}">
        <ul class="teos-tabbar">
            @foreach ($primary as $item)
                @php($active = request()->routeIs($item['active']))
                <li>
                    <a href="{{ $item['url'] }}" @class(['teos-tab', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                        <span class="teos-tab-pill">
                            <span class="teos-nav-icon">
                                <x-icon :name="$item['icon']" :size="22" class="teos-icon-line" />
                                <x-icon :name="$item['icon']" :fill="true" :size="22" class="teos-icon-fill" />
                                @if ($item['count'] > 0)
                                    <span class="teos-nav-count" aria-label="{{ trans_choice('admin.nav.waiting', $item['count'], ['count' => $item['count']]) }}">{{ $item['count'] }}</span>
                                @endif
                            </span>
                        </span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
            @php($moreActive = request()->routeIs('more') || (\App\Support\Navigation::current(auth()->user()) !== null && ! collect($primary)->contains(fn ($item) => request()->routeIs($item['active']))))
            <li>
                <a href="{{ route('more') }}" @class(['teos-tab', 'is-active' => $moreActive]) data-teos-sheet-open="teos-more-sheet" aria-haspopup="dialog">
                    <span class="teos-tab-pill">
                        <x-icon name="more" :size="22" class="teos-icon-line" />
                        <x-icon name="more" :fill="true" :size="22" class="teos-icon-fill" />
                    </span>
                    <span>{{ __('nav.more') }}</span>
                </a>
            </li>
        </ul>
    </nav>

    <dialog class="teos-sheet" id="teos-more-sheet" aria-labelledby="teos-more-title">
        <span class="teos-sheet-handle" aria-hidden="true"></span>
        <div class="teos-sheet-head">
            <h2 id="teos-more-title" class="teos-sheet-title">{{ __('nav.more_title') }}</h2>
            <button type="button" class="teos-icon-btn" data-teos-sheet-close aria-label="{{ __('nav.close') }}"><x-icon name="close" /></button>
        </div>
        <div class="teos-sheet-body">
            @include('layouts.partials.menu', ['sections' => \App\Support\MoreMenu::for(auth()->user())])
        </div>
    </dialog>
@endauth
