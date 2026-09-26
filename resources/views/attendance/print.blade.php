{{-- resources/views/attendance/print.blade.php --}}
{{-- One class, one month, on A4 landscape: learners down, days across, totals per learner and per day. --}}
@extends('layouts.print')

@section('title', __('attendance.print.title', ['class' => $class->name, 'month' => $from->translatedFormat('F Y')]))

@section('content')
    <div class="teos-no-print d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('attendance.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('attendance.back') }}</a>
        <a href="{{ route('attendance.print', [$class, 'month' => $from->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-outline-secondary btn-sm"><x-icon name="back" :size="16" />{{ $from->copy()->subMonth()->translatedFormat('M') }}</a>
        <a href="{{ route('attendance.print', [$class, 'month' => $from->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-outline-secondary btn-sm">{{ $from->copy()->addMonth()->translatedFormat('M') }}<x-icon name="next" :size="16" /></a>
        <button type="button" class="btn btn-primary btn-sm" data-teos-print>{{ __('attendance.print.print') }}</button>
        <a href="{{ route('attendance.export', [$class, 'month' => $from->format('Y-m')]) }}" class="btn btn-outline-primary btn-sm">{{ __('attendance.print.export') }}</a>
    </div>

    <h1 class="h5 mb-1">{{ $school?->name }}</h1>
    <p class="mb-2">
        <strong>{{ __('attendance.print.title', ['class' => $class->name, 'month' => $from->translatedFormat('F Y')]) }}</strong>
        @if ($class->classTeacher)
            · {{ __('attendance.print.class_teacher', ['name' => $class->classTeacher->name]) }}
        @endif
    </p>

    @if ($totals['days'] === [])
        <p>{{ __('attendance.print.no_days') }}</p>
    @else
        <div class="teos-print-scroll" tabindex="0" role="region" aria-label="{{ __('ui.table') }}">
        <table class="teos-print-table">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">{{ __('attendance.print.adm') }}</th>
                    <th scope="col" class="teos-print-name">{{ __('attendance.print.name') }}</th>
                    @foreach ($totals['days'] as $day)
                        <th scope="col">{{ $day->format('j') }}<br>{{ mb_substr($day->translatedFormat('D'), 0, 2) }}</th>
                    @endforeach
                    @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                        <th scope="col">{{ $status->letter() }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($totals['learners'] as $learner)
                    @php
                        $counts = $totals['per_learner'][$learner->id];
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $learner->admission_number }}</td>
                        <td class="teos-print-name">{{ $learner->full_name }}</td>
                        @foreach ($totals['days'] as $day)
                            @php
                                $mark = $totals['marks'][$day->toDateString()][$learner->id] ?? null;
                            @endphp
                            <td @class(['is-absent' => $mark === \App\Enums\AttendanceStatus::Absent])>{{ $mark?->letter() }}</td>
                        @endforeach
                        <td>{{ $counts['present'] }}</td>
                        <td>{{ $counts['absent'] }}</td>
                        <td>{{ $counts['late'] }}</td>
                        <td>{{ $counts['excused'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                @foreach (['present', 'absent'] as $key)
                    <tr>
                        <th scope="row" colspan="3" class="teos-print-name">{{ __('attendance.print.total_'.$key) }}</th>
                        @foreach ($totals['days'] as $day)
                            <td>{{ $totals['per_day'][$day->toDateString()][$key] ?? '' }}</td>
                        @endforeach
                        <td colspan="4"></td>
                    </tr>
                @endforeach
            </tfoot>
        </table>
        </div>
        <p class="small mt-2">{{ __('attendance.print.key') }}</p>
    @endif
@endsection
