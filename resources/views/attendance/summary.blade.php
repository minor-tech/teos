{{-- resources/views/attendance/summary.blade.php --}}
{{-- Totals worked out from the registers: this week, month or term; per learner, with absence streaks. --}}
@extends('layouts.app')

@section('title', __('attendance.summary_title', ['class' => $class->name]))

@section('content')
    <p class="mb-1"><a href="{{ route('attendance.index') }}">{{ __('attendance.back') }}</a></p>
    <h1 class="teos-page-title">{{ __('attendance.summary_title', ['class' => $class->name]) }}</h1>

    <nav class="btn-group w-100 mb-3" aria-label="{{ __('attendance.period') }}">
        @foreach (['week', 'month', 'term'] as $option)
            <a
                href="{{ route('attendance.summary', [$class, 'period' => $option]) }}"
                @class(['btn', 'btn-primary' => $period === $option, 'btn-outline-primary' => $period !== $option])
                @if ($period === $option) aria-current="page" @endif
            >{{ __('attendance.periods.'.$option) }}</a>
        @endforeach
    </nav>

    <p class="small text-muted">{{ $from->translatedFormat('j M') }} – {{ $to->translatedFormat('j M Y') }}</p>

    <div class="row g-2 mb-3">
        <div class="col-6"><div class="teos-number"><span class="teos-number-value">{{ $totals['class']['rate'] !== null ? $totals['class']['rate'].'%' : '—' }}</span><span class="teos-number-label">{{ __('attendance.rate') }}</span></div></div>
        <div class="col-6"><div class="teos-number"><span class="teos-number-value">{{ $totals['class']['marked_days'] }}</span><span class="teos-number-label">{{ __('attendance.days_marked') }}</span>
            @if ($totals['class']['open_days'] > 0)
                <span class="teos-number-note">{{ trans_choice('attendance.days_open', $totals['class']['open_days'], ['count' => $totals['class']['open_days']]) }}</span>
            @endif
        </div></div>
    </div>

    @if ($totals['per_day'] !== [])
        <h2 class="h6">{{ __('attendance.by_day') }}</h2>
        <ul class="list-unstyled small mb-3">
            @foreach ($totals['per_day'] as $date => $counts)
                <li>
                    <a href="{{ route('attendance.show', [$class, 'date' => $date]) }}">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('D j M') }}</a>:
                    {{ __('attendance.day_line', $counts) }}
                </li>
            @endforeach
        </ul>
    @endif

    <h2 class="h6">{{ __('attendance.by_learner') }}</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th scope="col">{{ __('attendance.print.name') }}</th>
                    @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                        <th scope="col" class="text-center" title="{{ $status->label() }}">{{ $status->letter() }}</th>
                    @endforeach
                    <th scope="col" class="text-end">%</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($totals['learners'] as $learner)
                    @php
                        $counts = $totals['per_learner'][$learner->id];
                    @endphp
                    <tr @class(['table-danger' => $counts['streak'] >= \App\Support\Attendance\AttendanceTotals::STREAK])>
                        <td>
                            {{ $learner->full_name }}
                            @if ($counts['streak'] >= \App\Support\Attendance\AttendanceTotals::STREAK)
                                <span class="d-block small text-danger fw-semibold" data-teos-streak>{{ __('attendance.streak', ['count' => $counts['streak']]) }}</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $counts['present'] }}</td>
                        <td class="text-center">{{ $counts['absent'] }}</td>
                        <td class="text-center">{{ $counts['late'] }}</td>
                        <td class="text-center">{{ $counts['excused'] }}</td>
                        <td class="text-end">{{ $counts['rate'] !== null ? $counts['rate'] : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="small text-muted">{{ __('attendance.rate_help') }}</p>
@endsection
