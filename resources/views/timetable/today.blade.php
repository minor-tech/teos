{{-- resources/views/timetable/today.blade.php --}}
{{-- Today's lessons with their times, like a day planner: times on the left, the lesson on the right; the
     lesson on now and the next one are marked; breaks are thin separators. --}}
@extends('layouts.app')

@section('title', __('timetable.title'))

@section('content')
    <div class="teos-planner">
        <x-page-header :title="__('timetable.title')" :subtitle="now()->translatedFormat('l j F')" :compact-actions="true">
            <x-slot:actions>
                <x-button variant="outline-secondary" :href="route('school-day.edit')"><x-icon name="clock" :size="18" />{{ __('timetable.school_day.link') }}</x-button>
            </x-slot:actions>
        </x-page-header>
        @include('timetable.partials.links', ['active' => 'today'])

        @if (! $hasOptions)
            <x-empty-state icon="timetable" :title="__('timetable.no_assignments')" :text="__('timetable.no_assignments_help')">
                <x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button>
            </x-empty-state>
        @elseif (! $hasSlots)
            <x-empty-state icon="timetable" :title="__('timetable.empty')" :text="__('timetable.empty_help')">
                <x-button :href="route('timetable.edit')">{{ __('timetable.set_up') }}</x-button>
            </x-empty-state>
        @elseif (! $today['school_day'])
            <x-empty-state icon="calendar" :title="__('timetable.no_school_today')" :text="$nextSchoolDay ? __('timetable.next_school_day', ['day' => $nextSchoolDay]) : null" />
        @else
            <ol class="teos-day">
                @foreach ($today['periods'] as $period)
                    @if ($period['lesson'] === null)
                        <li class="teos-period-break">{{ $period['starts'] }}–{{ $period['ends'] }} · {{ __('timetable.break.'.$period['kind']) }}</li>
                    @else
                        @php
                            $isNow = $today['current'] && $today['current']['lesson'] === $period['lesson'];
                            $isNext = $today['next'] && $today['next']['lesson'] === $period['lesson'];
                        @endphp
                        <li @class(['teos-day-lesson', 'is-now' => $isNow, 'is-free' => ! $period['slot']])>
                            <span class="teos-day-time"><strong>{{ $period['starts'] }}</strong><span>{{ $period['ends'] }}</span></span>
                            <span class="teos-day-body">
                                <span class="teos-day-meta">
                                    {{ __('timetable.lesson', ['number' => $period['lesson']]) }}
                                    @if ($isNow)
                                        <span class="badge text-bg-primary">{{ __('timetable.now') }}</span>
                                    @elseif ($isNext)
                                        <span class="badge text-bg-secondary">{{ __('timetable.next') }}</span>
                                    @endif
                                </span>
                                <span class="teos-day-title">{{ $period['slot']?->label() ?? __('timetable.free') }}</span>
                            </span>
                        </li>
                    @endif
                @endforeach
            </ol>
        @endif
    </div>
@endsection
