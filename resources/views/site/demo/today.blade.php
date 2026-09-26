{{-- resources/views/site/demo/today.blade.php --}}
{{-- Demo Today: the real dashboard layout (bento numbers, the lesson on now, what's waiting) with sample numbers
     (App\Support\Site\GuestDemo::today). --}}
@extends('layouts.demo')

@section('title', __('site.demo.today'))

@section('content')
    <header class="teos-page-header teos-today-head">
        <h1 class="visually-hidden">{{ __('site.demo.today') }}</h1>
        <p class="teos-page-subtitle">{{ now()->translatedFormat('l j F') }} · {{ $today['teacher'] }} · {{ $today['school'] }}</p>
        <x-button :href="route('demo.attendance')"><x-icon name="attendance" :size="18" />{{ __('today.take_attendance') }}</x-button>
    </header>

    <div class="teos-dashboard">
        <div class="teos-dashboard-stats">
            @include('home.partials.stats', [
                'stats' => $today['stats'],
                'history' => $today['history'],
                'links' => ['attendance' => route('demo.attendance'), 'scans' => null, 'sba' => route('demo.rubric'), 'tasks' => null],
            ])
        </div>

        <div class="teos-dashboard-side">
            <section class="teos-lesson-card" aria-label="{{ __('timetable.title') }}">
                <p class="teos-lesson-card-label"><x-icon name="clock" :size="16" />{{ __('timetable.now') }}</p>
                <p class="teos-lesson-card-title">{{ $today['lesson']['label'] }}</p>
                <p class="teos-lesson-card-meta">{{ __('timetable.lesson', ['number' => $today['lesson']['number']]) }} · {{ $today['lesson']['starts'] }}–{{ $today['lesson']['ends'] }}</p>
                <div class="teos-lesson-card-next">
                    <span><span class="teos-lesson-card-then">{{ __('timetable.next') }}</span> {{ $today['lesson']['next'] }} · {{ $today['lesson']['next_starts'] }}</span>
                </div>
            </section>
        </div>

        <div class="teos-dashboard-main">
            <section class="teos-card" aria-labelledby="todo-title">
                <div class="teos-card-head">
                    <div>
                        <h2 id="todo-title" class="teos-card-title">{{ __('today.to_do') }}</h2>
                        <p class="teos-card-subtitle">{{ __('today.to_do_help') }}</p>
                    </div>
                    <span class="teos-card-count">{{ count($today['pending']) }}</span>
                </div>
                <ul class="teos-todo">
                    @foreach ($today['pending'] as $item)
                        <li>
                            <span class="teos-todo-icon {{ $item['tone'] }}"><x-icon :name="$item['icon']" :size="20" /></span>
                            <span class="teos-todo-text">{{ $item['text'] }}</span>
                            @if ($item['url'])
                                <a href="{{ $item['url'] }}" class="btn btn-sm btn-{{ $item['button'] }}">{{ $item['action'] }}</a>
                            @else
                                <a href="{{ route('signup') }}" class="btn btn-sm btn-{{ $item['button'] }}" data-teos-sheet-open="teos-demo-signup">{{ $item['action'] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

        </div>
    </div>
@endsection
