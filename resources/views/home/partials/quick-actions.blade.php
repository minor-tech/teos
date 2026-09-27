{{-- resources/views/home/partials/quick-actions.blade.php --}}
{{-- Desktop only: the jobs a teacher starts most, one click away (phones have the bottom bar). --}}
@php
    $user = auth()->user();
    $actions = array_values(array_filter([
        $user->can('create', \App\Models\Scan::class) ? ['url' => route('scans.create'), 'icon' => 'camera', 'label' => __('today.quick.scan')] : null,
        $user->checkPermissionTo(\App\Enums\Permission::PlannerOwn->value) ? ['url' => route('planner.index'), 'icon' => 'plus', 'label' => __('today.quick.task')] : null,
        $user->can('viewAny', \App\Models\Learner::class) ? ['url' => route('learners.import'), 'icon' => 'learners', 'label' => __('today.quick.learners')] : null,
        $user->checkPermissionTo(\App\Enums\Permission::TimetableOwn->value) ? ['url' => route('timetable.today'), 'icon' => 'timetable', 'label' => __('today.quick.timetable')] : null,
    ]));
@endphp

@if ($actions !== [])
    <section class="teos-card d-none d-lg-block" aria-labelledby="quick-title">
        <div class="teos-card-head">
            <h2 id="quick-title" class="teos-card-title">{{ __('today.quick.title') }}</h2>
        </div>
        <div class="teos-quick">
            @foreach ($actions as $index => $action)
                <a href="{{ $action['url'] }}" class="teos-quick-link">
                    {{-- Light blue and light green in turn: green is the supporting accent. --}}
                    <span @class(['teos-todo-icon', 'is-green' => $index % 3 === 1])><x-icon :name="$action['icon']" :size="20" /></span>
                    <span>{{ $action['label'] }}</span>
                </a>
            @endforeach
        </div>
    </section>
@endif
