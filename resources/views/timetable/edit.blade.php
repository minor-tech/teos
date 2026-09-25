{{-- resources/views/timetable/edit.blade.php --}}
{{-- One day at a time: pick what you teach in each lesson, save, then copy the day to other days. --}}
@extends('layouts.app')

@section('title', __('timetable.tabs.edit'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('timetable.title') }}</h1>
        @include('timetable.partials.links', ['active' => 'edit'])

        @if ($options === [])
            <x-empty-state :title="__('timetable.no_assignments')" :text="__('timetable.no_assignments_help')">
                <div class="d-grid"><x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button></div>
            </x-empty-state>
        @else
            <nav class="teos-day-tabs mb-3" aria-label="{{ __('timetable.choose_day') }}">
                @foreach ($days as $option)
                    <a
                        href="{{ route('timetable.edit', ['day' => $option]) }}"
                        @class(['btn btn-sm', 'btn-primary' => $option === $day, 'btn-outline-primary' => $option !== $day])
                        @if ($option === $day) aria-current="page" @endif
                    >{{ \App\Support\Timetable\SchoolDay::dayName($option, short: true) }}</a>
                @endforeach
            </nav>

            <h2 class="h5">{{ \App\Support\Timetable\SchoolDay::dayName($day) }}</h2>

            <x-safe-form :action="route('timetable.days.update', $day)" method="PUT">
                @foreach ($periods as $period)
                    @if ($period['lesson'] === null)
                        <p class="small text-muted mb-2">{{ $period['starts'] }}–{{ $period['ends'] }} · {{ __('timetable.break.'.$period['kind']) }}</p>
                    @else
                        @php($selected = $period['slot'] ? \App\Support\Timetable\MyTimetable::key($period['slot']->school_class_id, $period['slot']->learning_area_id) : null)
                        <x-select
                            :name="'lessons['.$period['lesson'].']'"
                            :label="__('timetable.lesson', ['number' => $period['lesson']]).' · '.$period['starts'].'–'.$period['ends']"
                            :placeholder="__('timetable.free')"
                            :options="$options"
                            :selected="$selected"
                        />
                    @endif
                @endforeach
                <div class="teos-sticky-actions d-grid"><x-button>{{ __('timetable.save_day', ['day' => \App\Support\Timetable\SchoolDay::dayName($day)]) }}</x-button></div>
            </x-safe-form>

            @if (count($days) > 1)
                <x-safe-form :action="route('timetable.days.copy', $day)" class="mt-4">
                    <fieldset>
                        <legend class="h6">{{ __('timetable.copy_title', ['day' => \App\Support\Timetable\SchoolDay::dayName($day)]) }}</legend>
                        <p class="small text-muted">{{ __('timetable.copy_help', ['day' => \App\Support\Timetable\SchoolDay::dayName($day)]) }}</p>
                        <x-field-error for="days" class="d-block mb-2" />
                        <div class="d-flex flex-wrap gap-3 mb-3">
                            @foreach ($days as $option)
                                @continue($option === $day)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="days[]" value="{{ $option }}" id="copy-{{ $option }}">
                                    <label class="form-check-label" for="copy-{{ $option }}">{{ \App\Support\Timetable\SchoolDay::dayName($option) }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="d-grid"><x-button variant="outline-primary">{{ __('timetable.copy') }}</x-button></div>
                </x-safe-form>
            @endif
        @endif
    </div>
@endsection
