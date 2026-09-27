{{-- resources/views/layouts/partials/menu-list.blade.php --}}
{{-- One list of sidebar links ($items from App\Support\Navigation). An active item with sub-items shows
     them underneath; the label doubles as the icon rail's tooltip. --}}
<ul class="teos-menu-list">
    @foreach ($items as $item)
        @php
            $active = \App\Support\Navigation::isActive($item);
        @endphp
        <li>
            <a href="{{ $item['url'] }}" @class(['teos-menu-link', 'is-active' => $active]) @if ($active && $item['children'] === []) aria-current="page" @endif data-teos-tip="{{ $item['label'] }}">
                <x-icon :name="$item['icon']" class="teos-icon-line" />
                @if (in_array($item['icon'], \App\Support\Navigation::FILLED, true))
                    <x-icon :name="$item['icon']" :fill="true" class="teos-icon-fill" />
                @endif
                <span class="teos-menu-text">{{ $item['label'] }}</span>
                @if ($item['count'] > 0)
                    <span class="teos-nav-count" aria-label="{{ trans_choice('admin.nav.waiting', $item['count'], ['count' => $item['count']]) }}">{{ $item['count'] }}</span>
                @endif
            </a>
            @if ($active && $item['children'] !== [])
                <ul class="teos-menu-sub">
                    @foreach ($item['children'] as $child)
                        @php
                            $childActive = \App\Support\Navigation::isActive($child);
                        @endphp
                        <li>
                            <a href="{{ $child['url'] }}" @class(['teos-menu-sublink', 'is-active' => $childActive]) @if ($childActive) aria-current="page" @endif>{{ $child['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ul>
