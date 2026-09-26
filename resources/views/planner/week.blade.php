{{-- resources/views/planner/week.blade.php --}}
{{-- The week, a day at a time: that day's lessons (from the timetable) beside its tasks. --}}
@extends('layouts.app')

@section('title', __('planner.tabs.week'))

@section('content')
    <div class="teos-planner">
        <x-page-header :title="__('planner.title')" />
        @include('planner.partials.links', ['active' => 'week'])

        <div class="teos-card teos-daypicker">
            <a href="{{ route('planner.week', ['week' => $previous]) }}" class="teos-icon-btn" aria-label="{{ __('planner.previous_week') }}"><x-icon name="back" /></a>
            <span class="teos-daypicker-field"><span class="teos-daypicker-label">{{ __('planner.week_of', ['date' => $start->translatedFormat('j M')]) }}</span></span>
            <a href="{{ route('planner.week', ['week' => $next]) }}" class="teos-icon-btn" aria-label="{{ __('planner.next_week') }}"><x-icon name="next" /></a>
        </div>

        @foreach ($days as $day)
            <section @class(['teos-week-day', 'is-today' => $day['date']->isToday()])>
                <h2 class="teos-group-label">{{ $day['date']->translatedFormat('l j M') }}</h2>

                @if ($day['lessons'] !== [])
                    <ul class="teos-lesson-chips">
                        @foreach ($day['lessons'] as $lesson)
                            <li><span class="teos-num">{{ $lesson['time'] }}</span> {{ $lesson['slot']->label() }}</li>
                        @endforeach
                    </ul>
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
