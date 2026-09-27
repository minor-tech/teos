{{-- resources/views/layouts/partials/menu.blade.php --}}
{{-- The phone "More" sheet: the sidebar's sections, open, in the same order (App\Support\MoreMenu). --}}
@foreach ($sections as $section)
    <div class="teos-menu-group">
        @if ($section['title'])
            <p class="teos-menu-label">{{ $section['title'] }}</p>
        @endif
        <ul class="teos-menu-list">
            @foreach ($section['items'] as $item)
                @php
                    $active = isset($item['active']) && request()->routeIs($item['active']);
                @endphp
                <li>
                    <a href="{{ $item['url'] }}" @class(['teos-menu-link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                        <x-icon :name="$item['icon'] ?? 'next'" class="teos-icon-line" />
                        @if (in_array($item['icon'] ?? '', \App\Support\Navigation::FILLED, true))
                            <x-icon :name="$item['icon']" :fill="true" class="teos-icon-fill" />
                        @endif
                        <span>{{ $item['label'] }}</span>
                        @if (($item['count'] ?? 0) > 0)
                            <span class="teos-nav-count" aria-label="{{ trans_choice('admin.nav.waiting', $item['count'], ['count' => $item['count']]) }}">{{ $item['count'] }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endforeach
