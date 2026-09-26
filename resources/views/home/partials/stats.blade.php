{{-- resources/views/home/partials/stats.blade.php --}}
{{-- Four small number cards; each opens the screen where the teacher acts on it. --}}
@php
    $attendance = $stats['attendance'];
    $cards = [
        [
            'icon' => 'attendance', 'tone' => 'primary', 'url' => route('attendance.index'), 'ring' => $attendance['rate'],
            'label' => __('today.stats.attendance'),
            'value' => $attendance['rate'] !== null ? __('today.stats.attendance_value', ['rate' => $attendance['rate']]) : '–',
            'note' => $attendance['total'] > 0
                ? __('today.stats.attendance_note', ['present' => $attendance['present'], 'total' => $attendance['total']])
                : trans_choice('today.stats.registers', $attendance['classes'], ['marked' => $attendance['marked'], 'classes' => $attendance['classes']]),
        ],
        [
            'icon' => 'scan', 'tone' => $stats['scans'] > 0 ? 'warning' : 'primary', 'url' => route('scans.index'),
            'label' => __('today.stats.scans'), 'value' => $stats['scans'],
            'note' => trans_choice('today.stats.scans_note', $stats['scans']),
        ],
        [
            'icon' => 'sba', 'tone' => $stats['sba'] > 0 ? 'danger' : 'primary', 'url' => Route::has('sba.index') && auth()->user()->checkPermissionTo(\App\Enums\Permission::AssessmentsManage->value) ? route('sba.index') : null,
            'label' => __('today.stats.sba'), 'value' => $stats['sba'],
            'note' => trans_choice('today.stats.sba_note', $stats['sba']),
        ],
        [
            'icon' => 'planner', 'tone' => $stats['tasks'] > 0 ? 'warning' : 'primary', 'url' => route('planner.index'),
            'label' => __('today.stats.tasks'), 'value' => $stats['tasks'],
            'note' => trans_choice('today.stats.tasks_note', $stats['tasks']),
        ],
    ];
@endphp

<div class="teos-stat-grid">
    @foreach ($cards as $card)
        @if ($card['url'])
            <a href="{{ $card['url'] }}" class="teos-stat-card">@include('home.partials.stat-body')</a>
        @else
            <div class="teos-stat-card">@include('home.partials.stat-body')</div>
        @endif
    @endforeach
</div>
