{{-- resources/views/attendance/summary.blade.php --}}
{{-- Totals worked out from one register for this week, month or term: the rate, attendance by day (chart and
     table), who is absent most, and every learner's counts with absence streaks. --}}
@extends('layouts.app')

@section('title', __('attendance.summary_title', ['class' => $register->title()]))

@section('content')
    @php
        $streak = \App\Support\Attendance\AttendanceTotals::STREAK;
        $days = collect($totals['per_day'])->map(function (array $counts) {
            $total = array_sum($counts);

            return $total > 0 ? (int) round((($counts['present'] ?? 0) + ($counts['late'] ?? 0)) / $total * 100) : null;
        });
        $dayChart = [
            'type' => 'line', 'unit' => '%', 'max' => 100,
            'labels' => $days->keys()->map(fn ($date) => \Illuminate\Support\Carbon::parse($date)->translatedFormat('j M'))->values(),
            'series' => [['label' => __('attendance.rate'), 'data' => $days->values(), 'tone' => 'primary']],
        ];
        $mostAbsent = collect($totals['learners'])
            ->map(fn ($learner) => ['name' => $learner->full_name, 'absent' => $totals['per_learner'][$learner->id]['absent']])
            ->filter(fn ($row) => $row['absent'] > 0)
            ->sortByDesc('absent')
            ->take(5)
            ->values();
        $absentChart = [
            'type' => 'bars', 'unit' => '', 'horizontal' => true,
            'labels' => $mostAbsent->pluck('name'),
            'series' => [['label' => __('attendance.status.absent'), 'data' => $mostAbsent->pluck('absent'), 'tone' => 'danger']],
        ];
        $lowest = $days->filter(fn ($rate) => $rate !== null)->sort()->keys()->first();
    @endphp

    <x-page-header
        :title="__('attendance.summary_title', ['class' => $register->title()])"
        :back="route('attendance.index')"
        :back-label="__('attendance.back')"
        :subtitle="$from->translatedFormat('j M').' - '.$to->translatedFormat('j M Y')"
        :compact-actions="true"
    >
        <x-slot:actions>
            <x-button variant="outline-secondary" :href="route('attendance.show', $register->params())"><x-icon name="attendance" :size="18" />{{ __('attendance.open_register') }}</x-button>
            <x-button variant="outline-secondary" :href="route('attendance.print', $register->params())"><x-icon name="print" :size="18" />{{ __('attendance.print.button') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <nav class="teos-tabs" aria-label="{{ __('attendance.period') }}">
        @foreach (['week', 'month', 'term'] as $option)
            <a href="{{ route('attendance.summary', $register->params(['period' => $option])) }}" @if ($period === $option) aria-current="page" @endif>{{ __('attendance.periods.'.$option) }}</a>
        @endforeach
    </nav>

    <div class="teos-stat-grid mb-4">
        <div class="teos-stat-card">
            <span class="teos-stat-top"><span class="teos-stat-label">{{ __('attendance.rate') }}</span><span class="teos-stat-icon"><x-icon name="attendance" :size="18" /></span></span>
            <span class="teos-stat-value">{{ $totals['class']['rate'] !== null ? $totals['class']['rate'].'%' : '–' }}</span>
        </div>
        <div class="teos-stat-card">
            <span class="teos-stat-top"><span class="teos-stat-label">{{ __('attendance.days_marked') }}</span><span class="teos-stat-icon"><x-icon name="calendar-check" :size="18" /></span></span>
            <span class="teos-stat-value">{{ $totals['class']['marked_days'] }}</span>
            @if ($totals['class']['open_days'] > 0)
                <span class="teos-stat-note">{{ trans_choice('attendance.days_open', $totals['class']['open_days'], ['count' => $totals['class']['open_days']]) }}</span>
            @endif
        </div>
    </div>

    @if ($totals['per_day'] !== [])
        <div class="teos-columns mb-4">
            <section class="teos-card" aria-labelledby="by-day-title">
                <div class="teos-card-head">
                    <div>
                        <h2 id="by-day-title" class="teos-card-title">{{ __('attendance.by_day') }}</h2>
                        <p class="teos-card-subtitle">
                            {{ $lowest ? __('attendance.chart.lowest', ['date' => \Illuminate\Support\Carbon::parse($lowest)->translatedFormat('l j M'), 'rate' => $days[$lowest]]) : __('attendance.chart.no_rate') }}
                        </p>
                    </div>
                </div>
                <div class="teos-chart"><canvas data-teos-chart="{{ json_encode($dayChart) }}" role="img" aria-label="{{ __('attendance.by_day') }}"></canvas></div>
                <details class="teos-chart-table">
                    <summary>{{ __('today.week.table') }}</summary>
                    <ul class="list-unstyled small mb-0 mt-2">
                        @foreach ($totals['per_day'] as $date => $counts)
                            <li class="py-1">
                                <a href="{{ route('attendance.show', $register->params(['date' => $date])) }}">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('D j M') }}</a>:
                                {{ __('attendance.day_line', $counts) }}
                            </li>
                        @endforeach
                    </ul>
                </details>
            </section>

            <section class="teos-card" aria-labelledby="absent-title">
                <div class="teos-card-head">
                    <div>
                        <h2 id="absent-title" class="teos-card-title">{{ __('attendance.chart.most_absent') }}</h2>
                        <p class="teos-card-subtitle">{{ $mostAbsent->isEmpty() ? __('attendance.chart.no_absences') : __('attendance.chart.most_absent_help', ['name' => $mostAbsent->first()['name'], 'count' => $mostAbsent->first()['absent']]) }}</p>
                    </div>
                </div>
                @if ($mostAbsent->isNotEmpty())
                    <div class="teos-chart teos-chart-short"><canvas data-teos-chart="{{ json_encode($absentChart) }}" role="img" aria-label="{{ __('attendance.chart.most_absent') }}"></canvas></div>
                @else
                    <div class="teos-chart-empty"><x-icon name="success" :size="28" /><span>{{ __('attendance.chart.no_absences') }}</span></div>
                @endif
            </section>
        </div>
    @endif

    <section aria-labelledby="by-learner-title">
        <h2 id="by-learner-title" class="teos-section-title">{{ __('attendance.by_learner') }}</h2>
        <div class="teos-grid-scroll" tabindex="0" role="region" aria-labelledby="by-learner-title">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">{{ __('attendance.print.name') }}</th>
                        @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                            <th scope="col" class="text-center" title="{{ $status->label() }}">{{ $status->letter() }}<span class="visually-hidden"> {{ $status->label() }}</span></th>
                        @endforeach
                        <th scope="col" class="text-end">%</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($totals['learners'] as $learner)
                        @php
                            $counts = $totals['per_learner'][$learner->id];
                        @endphp
                        <tr @class(['table-danger' => $counts['streak'] >= $streak])>
                            <th scope="row" class="fw-semibold">
                                {{ $learner->full_name }}
                                @if ($counts['streak'] >= $streak)
                                    <span class="d-block small text-danger fw-semibold" data-teos-streak>{{ __('attendance.streak', ['count' => $counts['streak']]) }}</span>
                                @endif
                            </th>
                            <td class="text-center">{{ $counts['present'] }}</td>
                            <td class="text-center">{{ $counts['absent'] }}</td>
                            <td class="text-center">{{ $counts['late'] }}</td>
                            <td class="text-center">{{ $counts['excused'] }}</td>
                            <td class="text-end fw-semibold">{{ $counts['rate'] ?? '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-2">{{ __('attendance.rate_help') }}</p>
    </section>
@endsection
