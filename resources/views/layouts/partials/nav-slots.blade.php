{{-- resources/views/layouts/partials/nav-slots.blade.php --}}
{{-- Main navigation: five places at most, drawn in the bottom bar (phones) and the sidebar (larger screens). --}}
@php
    $user = auth()->user();
    $items = once(fn () => $user?->isSuperAdmin()
        ? [
            ['route' => 'admin.home', 'active' => 'admin.home', 'icon' => 'today', 'label' => __('admin.nav.home')],
            ['route' => 'admin.schools.index', 'active' => 'admin.schools.*', 'icon' => 'school', 'label' => __('admin.nav.schools')],
            [
                'route' => 'admin.claims.index',
                'active' => 'admin.claims.*',
                'icon' => 'claims',
                'label' => __('admin.nav.claims'),
                'count' => \App\Models\SchoolClaim::acrossSchools()->where('status', \App\Enums\ClaimStatus::Pending->value)->count(),
            ],
            ['route' => 'admin.calendar.index', 'active' => ['admin.calendar.*', 'admin.sba-deadlines.*'], 'icon' => 'calendar', 'label' => __('calendar.nav')],
            ['route' => 'admin.curriculum.index', 'active' => 'admin.curriculum.*', 'icon' => 'curriculum', 'label' => __('curriculum.nav')],
        ]
        : ($user && ($user->checkPermissionTo(\App\Enums\Permission::ClassesManageOwn->value) || $user->checkPermissionTo(\App\Enums\Permission::ClassesManage->value))
            ? array_values(array_filter([
                ['route' => 'home', 'active' => 'home', 'icon' => 'today', 'label' => __('today.nav')],
                $user->checkPermissionTo(\App\Enums\Permission::AttendanceMark->value)
                    ? ['route' => 'attendance.index', 'active' => 'attendance.*', 'icon' => 'attendance', 'label' => __('attendance.nav')]
                    : null,
                $user->checkPermissionTo(\App\Enums\Permission::AssessmentsManage->value)
                    ? ['route' => 'assessments.index', 'active' => ['assessments.*', 'sba.*', 'progress.*'], 'icon' => 'assessments', 'label' => __('assessments.nav')]
                    : ['route' => 'classes.index', 'active' => 'classes.*', 'icon' => 'classes', 'label' => __('classes.nav')],
                $user->checkPermissionTo(\App\Enums\Permission::PlannerOwn->value)
                    ? ['route' => 'planner.index', 'active' => 'planner.*', 'icon' => 'planner', 'label' => __('planner.nav')]
                    : null,
                ['route' => 'more', 'active' => ['more', 'settings', 'classes.*', 'assignments.*', 'learners.*', 'curriculum.*', 'scans.*', 'reminders.*', 'timetable.*', 'school-day.*'], 'icon' => 'more', 'label' => __('more.nav')],
            ]))
            : []));
@endphp

<ul class="teos-nav-list">
    @foreach ($items as $item)
        @php($active = request()->routeIs($item['active']))
        <li class="teos-nav-slot">
            <a href="{{ route($item['route']) }}" @class(['teos-nav-link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                <span class="teos-nav-pill">
                    <span class="teos-nav-icon">
                        <x-icon :name="$item['icon']" :size="22" class="teos-icon-line" />
                        <x-icon :name="$item['icon']" :fill="true" :size="22" class="teos-icon-fill" />
                        @if (($item['count'] ?? 0) > 0)
                            <span class="teos-nav-count" aria-label="{{ trans_choice('admin.nav.waiting', $item['count'], ['count' => $item['count']]) }}">{{ $item['count'] }}</span>
                        @endif
                    </span>
                </span>
                <span class="teos-nav-label">{{ $item['label'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
