{{-- resources/views/home.blade.php --}}
{{-- Today: the date and term, the numbers that matter as a bento (present today with the last five school days;
     scans, SBA gaps and tasks with their trends), the lesson on now, getting started or quick actions, and what's
     waiting (each with its action). Notices go last. --}}
@extends('layouts.app')

@section('title', __('today.nav'))

@section('content')
    {{-- The page title is in the top bar; here only the date and term, and the main action. --}}
    <header class="teos-page-header teos-today-head">
        <h1 class="visually-hidden">{{ __('today.nav') }}</h1>
        <p class="teos-page-subtitle">{{ now()->translatedFormat('l j F') }}@include('partials.calendar-line', ['inline' => true])</p>
        @if ($stats && $stats['attendance']['classes'] > 0)
            <x-button :href="route('attendance.index')"><x-icon name="attendance" :size="18" />{{ __('today.take_attendance') }}</x-button>
        @endif
    </header>

    <div class="teos-dashboard">
        @if ($stats)
            <div class="teos-dashboard-stats">
                @include('home.partials.stats')
            </div>
        @endif

        <div class="teos-dashboard-side">
            @include('home.partials.lesson-card')

            @if ($setupSteps)
                @include('home.partials.setup-checklist', ['steps' => $setupSteps])
            @endif

            @unless ($setupSteps)
                @include('home.partials.quick-actions')
            @endunless
        </div>

        <div class="teos-dashboard-main">
            @include('home.partials.today')

            @include('home.partials.notices')
        </div>
    </div>
@endsection
