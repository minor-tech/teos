{{-- resources/views/timetable/week.blade.php --}}
{{-- The week at a glance: lessons down, days across. Short names so it fits a phone. --}}
@extends('layouts.app')

@section('title', __('timetable.tabs.week'))

@section('content')
    <x-page-header :title="__('timetable.title')" />
    @include('timetable.partials.links', ['active' => 'week'])

    <div class="teos-grid-scroll" tabindex="0" role="region" aria-label="{{ __('ui.table') }}">
        <table class="table table-sm table-bordered teos-week">
            <thead>
                <tr>
                    <th scope="col"><span class="visually-hidden">{{ __('timetable.lesson_column') }}</span></th>
                    @foreach ($days as $day)
                        <th scope="col" @class(['teos-week-today' => $day === $today])>
                            <a href="{{ route('timetable.edit', ['day' => $day]) }}" title="{{ __('timetable.edit_day', ['day' => \App\Support\Timetable\SchoolDay::dayName($day)]) }}">{{ \App\Support\Timetable\SchoolDay::dayName($day, short: true) }}</a>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($lessonTimes as $lesson => $time)
                    <tr>
                        <th scope="row" class="small">{{ $lesson }}<span class="d-block text-muted fw-normal">{{ $time['starts'] }}</span></th>
                        @foreach ($days as $day)
                            @php($slot = $grid[$day][$lesson] ?? null)
                            <td @class(['teos-week-today' => $day === $today])>
                                @if ($slot)
                                    <span class="d-block fw-semibold">{{ $slot->schoolClass?->grade->value }}{{ $slot->schoolClass?->stream ? ' '.$slot->schoolClass->stream->name : '' }}</span>
                                    <span class="d-block teos-week-area">{{ $slot->learningArea?->name }}</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="small text-muted">{{ __('timetable.week_help') }}</p>
@endsection
