{{-- resources/views/timetable/today.blade.php --}}
{{-- Today's lessons with their times; the lesson on now and the next one are marked. --}}
@extends('layouts.app')

@section('title', __('timetable.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('timetable.title') }}</h1>
    @include('timetable.partials.links', ['active' => 'today'])

    <p class="fw-semibold">{{ now()->translatedFormat('l j F') }}</p>

    @if (! $hasOptions)
        <x-empty-state :title="__('timetable.no_assignments')" :text="__('timetable.no_assignments_help')">
            <div class="d-grid"><x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button></div>
        </x-empty-state>
    @elseif (! $hasSlots)
        <x-empty-state :title="__('timetable.empty')" :text="__('timetable.empty_help')">
            <div class="d-grid"><x-button :href="route('timetable.edit')">{{ __('timetable.set_up') }}</x-button></div>
        </x-empty-state>
    @elseif (! $today['school_day'])
        <x-empty-state :title="__('timetable.no_school_today')" :text="$nextSchoolDay ? __('timetable.next_school_day', ['day' => $nextSchoolDay]) : null" />
    @else
        @foreach ($today['periods'] as $period)
            @if ($period['lesson'] === null)
                <p class="small text-muted my-2 ps-2">{{ $period['starts'] }}–{{ $period['ends'] }} · {{ __('timetable.break.'.$period['kind']) }}</p>
            @else
                @php
                    $isNow = $today['current'] && $today['current']['lesson'] === $period['lesson'];
                    $isNext = $today['next'] && $today['next']['lesson'] === $period['lesson'];
                @endphp
                <div @class(['teos-list-row', 'teos-lesson-now' => $isNow, 'text-muted' => ! $period['slot']])>
                    <span class="d-flex justify-content-between gap-2">
                        <span class="small">{{ __('timetable.lesson', ['number' => $period['lesson']]) }} · {{ $period['starts'] }}–{{ $period['ends'] }}</span>
                        @if ($isNow)
                            <span class="badge text-bg-accent">{{ __('timetable.now') }}</span>
                        @elseif ($isNext)
                            <span class="badge text-bg-secondary">{{ __('timetable.next') }}</span>
                        @endif
                    </span>
                    <span class="fw-semibold">{{ $period['slot']?->label() ?? __('timetable.free') }}</span>
                </div>
            @endif
        @endforeach
    @endif

    <p class="small mt-3"><a href="{{ route('school-day.edit') }}">{{ __('timetable.school_day.link') }}</a></p>
@endsection
