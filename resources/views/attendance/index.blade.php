{{-- resources/views/attendance/index.blade.php --}}
{{-- The teacher's classes with today's register state; tap a class to mark it. --}}
@extends('layouts.app')

@section('title', __('attendance.title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('attendance.title') }}</h1>
        <p class="fw-semibold mb-2">{{ now()->translatedFormat('l j F') }}</p>

        @if ($todayProblem)
            <x-alert type="info">{{ $todayProblem }}</x-alert>
        @endif

        @forelse ($classes as $class)
            <div class="teos-list-row">
                <a href="{{ route('attendance.show', $class) }}" class="d-flex justify-content-between align-items-center gap-2 text-reset text-decoration-none">
                    <span class="fw-semibold">{{ $class->name }}</span>
                    @if ($marked->has($class->id))
                        <span class="badge text-bg-success">{{ __('attendance.marked') }}</span>
                    @elseif (! $todayProblem)
                        <span class="badge text-bg-accent">{{ __('attendance.not_marked') }}</span>
                    @endif
                </a>
                <span class="small">
                    <a href="{{ route('attendance.summary', $class) }}">{{ __('attendance.totals_link') }}</a>
                    · <a href="{{ route('attendance.print', $class) }}">{{ __('attendance.print_link') }}</a>
                </span>
            </div>
        @empty
            <x-empty-state :title="__('attendance.no_classes')" :text="__('attendance.no_classes_help')">
                <div class="d-grid"><x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button></div>
            </x-empty-state>
        @endforelse
    </div>
@endsection
