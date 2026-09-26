{{-- resources/views/layouts/partials/menu.blade.php --}}
{{-- Grouped menu links (sidebar and the More sheet). $groups: title => items from App\Support\Navigation. --}}
@foreach ($groups as $title => $items)
    <div class="teos-menu-group">
        <p class="teos-menu-label">{{ $title }}</p>
        <ul class="teos-menu-list">
            @foreach ($items as $item)
                @php($active = isset($item['active']) && request()->routeIs($item['active']))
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
