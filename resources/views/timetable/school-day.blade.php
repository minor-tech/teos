{{-- resources/views/timetable/school-day.blade.php --}}
{{-- The school's lesson times, shared by its teachers. Editable by whoever SaveSchoolDay allows; read-only for others. --}}
@extends('layouts.app')

@section('title', __('timetable.school_day.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('timetable.today') }}">{{ __('timetable.back') }}</a></p>
        <h1 class="teos-page-title">{{ __('timetable.school_day.title') }}</h1>
        <p class="text-muted">{{ $canEdit ? __('timetable.school_day.intro_edit') : __('timetable.school_day.intro_view') }}</p>
        @if ($isDefault)
            <p class="small">{{ __('timetable.school_day.defaults') }}</p>
        @endif

        @if ($canEdit)
            <x-safe-form :action="route('school-day.update')" method="PUT">
                <x-input name="start" type="time" :label="__('timetable.school_day.start')" :value="$settings['start']" required />
                <x-input name="lesson_minutes" type="number" inputmode="numeric" min="20" max="90" :label="__('timetable.school_day.lesson_minutes')" :value="$settings['lesson_minutes']" required />
                <x-input name="lessons" type="number" inputmode="numeric" min="1" max="{{ \App\Support\Timetable\SchoolDay::MAX_LESSONS }}" :label="__('timetable.school_day.lessons')" :value="$settings['lessons']" required />

                @foreach (\App\Support\Timetable\SchoolDay::BREAK_KINDS as $kind)
                    <fieldset class="row g-2 mb-1">
                        <legend class="form-label col-12 mb-0">{{ __('timetable.break.'.$kind) }}</legend>
                        <div class="col-7">
                            <x-select
                                :name="'breaks['.$kind.'][after]'"
                                :label="__('timetable.school_day.after')"
                                :options="[0 => __('timetable.school_day.no_break')] + array_combine(range(1, \App\Support\Timetable\SchoolDay::MAX_LESSONS - 1), array_map(fn ($n) => __('timetable.school_day.after_lesson', ['number' => $n]), range(1, \App\Support\Timetable\SchoolDay::MAX_LESSONS - 1)))"
                                :selected="$settings['breaks'][$kind]['after']"
                            />
                        </div>
                        <div class="col-5">
                            <x-input :name="'breaks['.$kind.'][minutes]'" type="number" inputmode="numeric" min="0" max="120" :label="__('timetable.school_day.minutes')" :value="$settings['breaks'][$kind]['minutes']" />
                        </div>
                    </fieldset>
                @endforeach

                <fieldset class="mb-3">
                    <legend class="form-label">{{ __('timetable.school_day.days') }}</legend>
                    <x-field-error for="days" class="d-block" />
                    <div class="d-flex flex-wrap gap-3">
                        @foreach (range(1, 6) as $day)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="days[]" value="{{ $day }}" id="day-{{ $day }}" @checked(in_array($day, $settings['days'], true))>
                                <label class="form-check-label" for="day-{{ $day }}">{{ \App\Support\Timetable\SchoolDay::dayName($day, short: true) }}</label>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <div class="d-grid"><x-button>{{ __('timetable.school_day.save') }}</x-button></div>
            </x-safe-form>
        @endif

        <h2 class="h6 mt-4">{{ __('timetable.school_day.preview') }}</h2>
        <ul class="list-unstyled small">
            @foreach ($periods as $period)
                <li @class(['text-muted' => $period['lesson'] === null])>
                    {{ $period['starts'] }}–{{ $period['ends'] }} ·
                    {{ $period['lesson'] ? __('timetable.lesson', ['number' => $period['lesson']]) : __('timetable.break.'.$period['kind']) }}
                </li>
            @endforeach
        </ul>
        <p class="small text-muted">{{ implode(', ', \App\Support\Timetable\SchoolDay::dayNames($settings['days'])) }}</p>
    </div>
@endsection
