{{-- resources/views/reminders/settings.blade.php --}}
{{-- Which reminders, how early, quiet hours, and where the morning email goes. --}}
@extends('layouts.app')

@section('title', __('reminders.settings.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('reminders.index') }}">{{ __('reminders.back') }}</a></p>
        <h1 class="teos-page-title">{{ __('reminders.settings.title') }}</h1>

        <x-safe-form :action="route('reminders.settings.update')" method="PUT">
            @foreach ($types as $type)
                <div class="teos-list-row mb-2">
                    <div class="form-check form-switch mb-0">
                        <input type="hidden" name="{{ $type->value }}" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="{{ $type->value }}" value="1" id="reminder-{{ $type->value }}" @checked($settings->enabled($type))>
                        <label class="form-check-label fw-semibold" for="reminder-{{ $type->value }}">{{ $type->label() }}</label>
                    </div>
                    <span class="small text-muted">{{ $type->help() }}</span>

                    @if ($type === \App\Enums\ReminderType::NextLesson)
                        <x-select
                            name="next_lesson_minutes"
                            :label="__('reminders.settings.how_early')"
                            :options="array_combine($lessonMinutes, array_map(fn ($minutes) => __('reminders.settings.minutes_before', ['minutes' => $minutes]), $lessonMinutes))"
                            :selected="$settings->nextLessonMinutes()"
                            class="mt-2"
                        />
                    @elseif ($type === \App\Enums\ReminderType::Attendance)
                        <x-input name="attendance_time" type="time" :label="__('reminders.settings.attendance_time')" :value="$settings->attendanceTime()" class="mt-2" />
                    @elseif ($type === \App\Enums\ReminderType::MorningSummary)
                        <x-input name="morning_summary_time" type="time" :label="__('reminders.settings.summary_time')" :value="$settings->morningSummaryTime()" class="mt-2" />
                        <x-input
                            name="email"
                            type="email"
                            :label="__('reminders.settings.email')"
                            :value="$settings->values['email']"
                            :placeholder="$accountEmail"
                            :help="$accountEmail ? __('reminders.settings.email_help_account', ['email' => $accountEmail]) : __('reminders.settings.email_help_none')"
                            autocomplete="email"
                        />
                    @endif
                </div>
            @endforeach

            <fieldset class="row g-2 mt-2">
                <legend class="form-label col-12 mb-0">{{ __('reminders.settings.quiet') }}</legend>
                <div class="col-6"><x-input name="quiet_start" type="time" :label="__('reminders.settings.quiet_from')" :value="$settings->values['quiet_start']" /></div>
                <div class="col-6"><x-input name="quiet_end" type="time" :label="__('reminders.settings.quiet_to')" :value="$settings->values['quiet_end']" /></div>
                <p class="small text-muted col-12">{{ __('reminders.settings.quiet_help') }}</p>
            </fieldset>

            <div class="d-grid"><x-button>{{ __('reminders.settings.save') }}</x-button></div>
        </x-safe-form>
    </div>
@endsection
