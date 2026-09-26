{{-- resources/views/home/partials/stats.blade.php --}}
{{-- Today's numbers as a bento: one big card (present today, the last five school days, change against the
     five before) and three small ones (scans to check, SBA gaps, tasks due), each with a sparkline and a
     trend when there are earlier days ($history from App\Actions\Today\RecordDailyStats). Each card opens
     the screen where the teacher acts on it. Phones: the big card first, then the three in a row.
     For the three small numbers fewer is better, so a drop is shown in green. $links (optional) replaces the
     card links (the guest demo). --}}
@php
    $attendance = $stats['attendance'];
    $history ??= null;
    $sinceText = function (?\Illuminate\Support\Carbon $since): string {
        if ($since === null) {
            return '';
        }

        return $since->isYesterday() ? __('today.trend.since_yesterday') : __('today.trend.since_day', ['day' => $since->translatedFormat('D')]);
    };
    $canSba = Route::has('sba.index') && auth()->user()?->checkPermissionTo(\App\Enums\Permission::AssessmentsManage->value);
    $links ??= [
        'attendance' => route('attendance.index'),
        'scans' => route('scans.index'),
        'sba' => $canSba ? route('sba.index') : null,
        'tasks' => route('planner.index'),
    ];
    $small = [
        ['key' => 'scans', 'icon' => 'scan', 'tone' => $stats['scans'] > 0 ? 'is-primary' : 'is-green', 'url' => $links['scans'], 'label' => __('today.stats.scans'), 'note' => trans_choice('today.stats.scans_note', $stats['scans'])],
        ['key' => 'sba', 'icon' => 'sba', 'tone' => $stats['sba'] > 0 ? 'is-danger' : 'is-green', 'url' => $links['sba'], 'label' => __('today.stats.sba'), 'note' => trans_choice('today.stats.sba_note', $stats['sba'])],
        ['key' => 'tasks', 'icon' => 'planner', 'tone' => $stats['tasks'] > 0 ? 'is-secondary' : 'is-green', 'url' => $links['tasks'], 'label' => __('today.stats.tasks'), 'note' => trans_choice('today.stats.tasks_note', $stats['tasks'])],
    ];
    $bars = array_values(array_filter(array_column($attendance['days'], 'rate'), fn ($rate) => $rate !== null));
@endphp

<div class="teos-stat-bento">
    <{{ $links['attendance'] ? 'a' : 'div' }} @if ($links['attendance']) href="{{ $links['attendance'] }}" @endif class="teos-stat-card teos-stat-hero">
        <span class="teos-stat-top">
            <span class="teos-stat-label">{{ __('today.stats.attendance') }}</span>
            <span class="teos-stat-icon is-green"><x-icon name="attendance" :size="18" /></span>
        </span>
        <span class="teos-stat-hero-main">
            <span class="teos-stat-value">{{ $attendance['rate'] !== null ? __('today.stats.attendance_value', ['rate' => $attendance['rate']]) : '–' }}</span>
            @if ($attendance['trend'] !== null)
                @include('home.partials.trend', ['change' => $attendance['trend'], 'better' => 'up', 'text' => __('today.trend.vs_last_week'), 'unit' => __('today.trend.points')])
            @endif
        </span>
        <span class="teos-stat-note">
            @if ($attendance['total'] > 0)
                {{ __('today.stats.attendance_note', ['present' => $attendance['present'], 'total' => $attendance['total']]) }} ·
            @endif
            {{ trans_choice('today.stats.registers', $attendance['classes'], ['marked' => $attendance['marked'], 'classes' => $attendance['classes']]) }}
        </span>

        @if ($bars !== [])
            <span class="teos-mini-bars" role="img" aria-label="{{ __('today.stats.days_label', ['days' => collect($attendance['days'])->map(fn ($day) => $day['label'].' '.($day['rate'] !== null ? $day['rate'].'%' : '–'))->implode(', ')]) }}">
                @foreach ($attendance['days'] as $day)
                    <span @class(['teos-mini-bar', 'is-today' => $day['today'], 'is-empty' => $day['rate'] === null])>
                        <span class="teos-mini-bar-value">{{ $day['rate'] !== null ? $day['rate'].'%' : '' }}</span>
                        <span class="teos-mini-bar-track"><span style="--teos-fill: {{ $day['rate'] ?? 0 }}%"></span></span>
                        <span class="teos-mini-bar-day">{{ $day['label'] }}</span>
                    </span>
                @endforeach
            </span>
        @else
            <span class="teos-stat-empty">{{ __('today.stats.no_days') }}</span>
        @endif
    </{{ $links['attendance'] ? 'a' : 'div' }}>

    <div class="teos-stat-bento-small">
        @foreach ($small as $card)
            @php
                $trend = $history[$card['key']] ?? null;
                $tag = $card['url'] ? 'a' : 'div';
            @endphp
            <{{ $tag }} @if ($card['url']) href="{{ $card['url'] }}" @endif class="teos-stat-card teos-stat-small">
                <span class="teos-stat-small-head">
                    <span class="teos-stat-icon {{ $card['tone'] }}"><x-icon :name="$card['icon']" :size="16" /></span>
                    <span class="teos-stat-label">{{ $card['label'] }}</span>
                </span>
                <span class="teos-stat-small-body">
                    <span class="teos-stat-value">{{ $stats[$card['key']] }}</span>
                    <span class="teos-stat-note">{{ $card['note'] }}</span>
                </span>
                @if ($trend && count($trend['points']) > 1)
                    <span class="teos-stat-small-trend">
                        @include('home.partials.sparkline', ['points' => $trend['points']])
                        @if ($trend['change'] !== null)
                            @include('home.partials.trend', ['change' => $trend['change'], 'better' => 'down', 'text' => $sinceText($trend['since']), 'unit' => ''])
                        @endif
                    </span>
                @endif
            </{{ $tag }}>
        @endforeach
    </div>
</div>
