{{-- resources/views/home.blade.php --}}
{{-- Today: greeting and date, the numbers that matter (attendance, scans, SBA gaps, tasks), the lesson on now,
     getting started, what's waiting (each with its action) and this week's attendance. Notices go last. --}}
@extends('layouts.app')

@section('title', __('today.nav'))

@section('content')
    <x-page-header :title="__('home.greeting', ['name' => auth()->user()->name])">
        <p class="teos-page-subtitle">{{ now()->translatedFormat('l j F') }}@include('partials.calendar-line', ['inline' => true])</p>
        @if ($stats && $stats['attendance']['classes'] > 0)
            <x-slot:actions>
                <x-button :href="route('attendance.index')"><x-icon name="attendance" :size="18" />{{ __('today.take_attendance') }}</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="teos-dashboard">
        <div class="teos-dashboard-side">
            @include('home.partials.lesson-card')

            @if ($setupSteps)
                @include('home.partials.setup-checklist', ['steps' => $setupSteps])
            @endif

            @if ($stats && $stats['attendance']['classes'] > 0)
                @include('home.partials.week-progress', ['progress' => $stats['progress']])
            @endif

            @unless ($setupSteps)
                @include('home.partials.quick-actions')
            @endunless
        </div>

        @if ($stats)
            <div class="teos-dashboard-stats">
                @include('home.partials.stats')
            </div>
        @endif

        <div class="teos-dashboard-main">
            @include('home.partials.today')

            @if ($stats)
                @include('home.partials.week-chart', ['week' => $stats['week']])
            @endif

            @include('home.partials.notices')
        </div>
    </div>
@endsection
