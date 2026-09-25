{{-- resources/views/layouts/partials/nav-slots.blade.php --}}
{{-- Main navigation. The super admin gets real items; other roles keep placeholders until their features exist. --}}
@php
    $items = auth()->user()?->isSuperAdmin()
        ? [
            ['route' => 'admin.home', 'active' => 'admin.home', 'icon' => 'home', 'label' => __('admin.nav.home')],
            ['route' => 'admin.schools.index', 'active' => 'admin.schools.*', 'icon' => 'school', 'label' => __('admin.nav.schools')],
        ]
        : [];
@endphp

<ul class="teos-nav-list">
    @foreach ($items as $item)
        <li class="teos-nav-slot">
            <a
                href="{{ route($item['route']) }}"
                @class(['teos-nav-link', 'is-active' => request()->routeIs($item['active'])])
                @if (request()->routeIs($item['active'])) aria-current="page" @endif
            >
                <x-icon :name="$item['icon']" />
                <span>{{ $item['label'] }}</span>
            </a>
        </li>
    @endforeach

    @for ($i = count($items) + 1; $i <= 4; $i++)
        <li class="teos-nav-slot" aria-hidden="true">
            <span class="teos-nav-slot-icon"></span>
            <span class="teos-nav-slot-label"></span>
        </li>
    @endfor
</ul>
