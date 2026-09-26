{{-- resources/views/attendance/index.blade.php --}}
{{-- The teacher's classes with today's register state: one card per class, the register one tap away. --}}
@extends('layouts.app')

@section('title', __('attendance.title'))

@section('content')
    <x-page-header :title="__('attendance.title')" :subtitle="now()->translatedFormat('l j F')" />

    @if ($todayProblem)
        <x-alert type="info">{{ $todayProblem }}</x-alert>
    @endif

    @if ($classes->isEmpty())
        <x-empty-state icon="attendance" :title="__('attendance.no_classes')" :text="__('attendance.no_classes_help')">
            <x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button>
        </x-empty-state>
    @else
        <div class="teos-class-grid">
            @foreach ($classes as $class)
                @php($isMarked = $marked->has($class->id))
                <article class="teos-class-card">
                    <div class="teos-class-card-head">
                        <span class="teos-todo-icon {{ $isMarked ? 'is-success' : ($todayProblem ? '' : 'is-warning') }}"><x-icon name="{{ $isMarked ? 'success' : 'attendance' }}" :size="20" /></span>
                        <h2 class="teos-card-title">{{ $class->name }}</h2>
                        @if ($isMarked)
                            <span class="badge text-bg-success">{{ __('attendance.marked') }}</span>
                        @elseif (! $todayProblem)
                            <span class="badge text-bg-warning">{{ __('attendance.not_marked') }}</span>
                        @endif
                    </div>
                    <div class="teos-class-card-actions">
                        <a href="{{ route('attendance.show', $class) }}" @class(['btn', 'btn-primary' => ! $isMarked && ! $todayProblem, 'btn-outline-secondary' => $isMarked || $todayProblem])>
                            {{ $isMarked ? __('attendance.open_register') : __('attendance.mark') }}
                        </a>
                        <a href="{{ route('attendance.summary', $class) }}" class="btn btn-ghost"><x-icon name="chart-bar" :size="18" />{{ __('attendance.totals_link') }}</a>
                        <a href="{{ route('attendance.print', $class) }}" class="btn btn-ghost" aria-label="{{ __('attendance.print_link') }} {{ $class->name }}"><x-icon name="print" :size="18" /><span class="d-none d-sm-inline" aria-hidden="true">{{ __('attendance.print_link') }}</span></a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
