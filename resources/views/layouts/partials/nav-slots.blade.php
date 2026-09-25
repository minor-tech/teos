{{-- resources/views/layouts/partials/nav-slots.blade.php --}}
{{-- Main navigation. Empty slots are placeholders for features still to come. --}}
@php
    $user = auth()->user();
    $items = $user?->isSuperAdmin()
        ? [
            ['route' => 'admin.home', 'active' => 'admin.home', 'icon' => 'home', 'label' => __('admin.nav.home')],
            ['route' => 'admin.schools.index', 'active' => 'admin.schools.*', 'icon' => 'school', 'label' => __('admin.nav.schools')],
            [
                'route' => 'admin.claims.index',
                'active' => 'admin.claims.*',
                'icon' => 'claims',
                'label' => __('admin.nav.claims'),
                // once(): the nav is drawn twice (top bar and bottom bar) but counts once per request.
                'count' => once(fn () => \App\Models\SchoolClaim::acrossSchools()->where('status', \App\Enums\ClaimStatus::Pending->value)->count()),
            ],
            ['route' => 'admin.calendar.index', 'active' => 'admin.calendar.*', 'icon' => 'calendar', 'label' => __('calendar.nav')],
            ['route' => 'admin.curriculum.index', 'active' => 'admin.curriculum.*', 'icon' => 'curriculum', 'label' => __('curriculum.nav')],
        ]
        : ($user && once(fn () => $user->checkPermissionTo(\App\Enums\Permission::ClassesManageOwn->value) || $user->checkPermissionTo(\App\Enums\Permission::ClassesManage->value))
            ? array_values(array_filter([
                ['route' => 'home', 'active' => 'home', 'icon' => 'home', 'label' => __('today.nav')],
                once(fn () => $user->checkPermissionTo(\App\Enums\Permission::AttendanceMark->value))
                    ? ['route' => 'attendance.index', 'active' => 'attendance.*', 'icon' => 'attendance', 'label' => __('attendance.nav')]
                    : null,
                once(fn () => $user->checkPermissionTo(\App\Enums\Permission::AssessmentsManage->value))
                    ? ['route' => 'assessments.index', 'active' => ['assessments.*'], 'icon' => 'curriculum', 'label' => __('assessments.nav')]
                    : ['route' => 'classes.index', 'active' => 'classes.*', 'icon' => 'classes', 'label' => __('classes.nav')],
                once(fn () => $user->checkPermissionTo(\App\Enums\Permission::PlannerOwn->value))
                    ? ['route' => 'planner.index', 'active' => 'planner.*', 'icon' => 'planner', 'label' => __('planner.nav')]
                    : null,
                ['route' => 'more', 'active' => ['more', 'classes.*', 'assignments.*', 'learners.*', 'curriculum.*', 'scans.*', 'reminders.*', 'timetable.*', 'school-day.*'], 'icon' => 'more', 'label' => __('more.nav')],
            ]))
            : []);
@endphp

<ul class="teos-nav-list">
    @foreach ($items as $item)
        <li class="teos-nav-slot">
            <a
                href="{{ route($item['route']) }}"
                @class(['teos-nav-link', 'is-active' => request()->routeIs($item['active'])])
                @if (request()->routeIs($item['active'])) aria-current="page" @endif
            >
                <span class="teos-nav-icon">
                    <x-icon :name="$item['icon']" />
                    @if (($item['count'] ?? 0) > 0)
                        <span class="teos-nav-count" aria-label="{{ trans_choice('admin.nav.waiting', $item['count'], ['count' => $item['count']]) }}">{{ $item['count'] }}</span>
                    @endif
                </span>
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
