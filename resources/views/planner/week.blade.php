{{-- resources/views/planner/week.blade.php --}}
{{-- The week, a day at a time: that day's lessons (from the timetable) beside its tasks. --}}
@extends('layouts.app')

@section('title', __('planner.tabs.week'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('planner.title') }}</h1>
        @include('planner.partials.links', ['active' => 'week'])

        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="{{ route('planner.week', ['week' => $previous]) }}" class="btn btn-outline-secondary btn-sm" aria-label="{{ __('planner.previous_week') }}">‹</a>
            <span class="fw-semibold">{{ __('planner.week_of', ['date' => $start->translatedFormat('j M')]) }}</span>
            <a href="{{ route('planner.week', ['week' => $next]) }}" class="btn btn-outline-secondary btn-sm" aria-label="{{ __('planner.next_week') }}">›</a>
        </div>

        @foreach ($days as $day)
            <section @class(['teos-week-day', 'is-today' => $day['date']->isToday()])>
                <h2 class="h6 mb-2">{{ $day['date']->translatedFormat('l j M') }}</h2>

                @if ($day['lessons'] !== [])
                    <p class="small text-muted mb-2">
                        {{ implode(' · ', array_map(fn ($lesson) => $lesson['time'].' '.$lesson['slot']->label(), $day['lessons'])) }}
                    </p>
                @endif

                @foreach ($day['tasks'] as $task)
                    @include('planner.partials.task-row', ['task' => $task, 'back' => 'week'])
                @endforeach

                @if ($day['lessons'] === [] && $day['tasks']->isEmpty())
                    <p class="small text-muted mb-0">{{ __('planner.nothing') }}</p>
                @endif
            </section>
        @endforeach
    </div>
@endsection
