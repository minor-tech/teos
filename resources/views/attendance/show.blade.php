{{-- resources/views/attendance/show.blade.php --}}
{{-- One register (a class and learning area, or the Class register), like the paper book. First the main action:
     mark today by listing only who is absent, late or excused. Then the register itself, four weeks at a time,
     where a tap on a marked cell changes that mark and a tap on an unmarked past day marks that day. --}}
@extends('layouts.app')

@section('title', $register->title())

@section('content')
    @php
        $firstWeek = $grid['weeks'][0]['number'];
        $lastWeek = $grid['weeks'][count($grid['weeks']) - 1]['number'];
    @endphp
    <x-page-header
        :title="$register->class->name"
        :subtitle="$register->areaName()"
        :back="route('attendance.index')"
        :back-label="__('attendance.back')"
        :compact-actions="true"
    >
        <x-slot:actions>
            <x-button variant="outline-secondary" :href="route('attendance.summary', $register->params())"><x-icon name="chart-bar" :size="18" />{{ __('attendance.totals_link') }}</x-button>
            <x-button variant="outline-secondary" :href="route('attendance.print', $register->params(['block' => $grid['block']]))"><x-icon name="print" :size="18" />{{ __('attendance.print.button') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="teos-book-page">
        @include('attendance.partials.mark-today')

        <section class="teos-card teos-book-card" aria-labelledby="book-title">
            <h2 id="book-title" class="visually-hidden">{{ __('attendance.book.title') }}</h2>
            @include('attendance.partials.book-head')

            <nav class="teos-book-nav" aria-label="{{ __('attendance.book.weeks', ['from' => $firstWeek, 'to' => $lastWeek]) }}">
                @if ($grid['block'] > 1)
                    <a href="{{ route('attendance.show', $register->params(['block' => $grid['block'] - 1])) }}" class="teos-icon-btn" aria-label="{{ __('attendance.book.previous_weeks') }}"><x-icon name="back" /></a>
                @else
                    <span class="teos-icon-btn is-disabled" aria-hidden="true"><x-icon name="back" /></span>
                @endif
                <span class="teos-book-nav-label">{{ __('attendance.book.weeks', ['from' => $firstWeek, 'to' => $lastWeek]) }}</span>
                @if ($grid['block'] < $grid['blocks'])
                    <a href="{{ route('attendance.show', $register->params(['block' => $grid['block'] + 1])) }}" class="teos-icon-btn" aria-label="{{ __('attendance.book.next_weeks') }}"><x-icon name="next" /></a>
                @else
                    <span class="teos-icon-btn is-disabled" aria-hidden="true"><x-icon name="next" /></span>
                @endif
                @if ($grid['block'] !== $grid['current_block'])
                    <a href="{{ route('attendance.show', $register->params()) }}" class="btn btn-sm btn-ghost">{{ __('attendance.book.this_week') }}</a>
                @endif
            </nav>

            @include('attendance.partials.book-grid', ['interactive' => true])

            <p class="teos-book-key">{{ __('attendance.book.key') }}</p>
        </section>

        @if (Route::has('scans.create'))
            <a href="{{ route('scans.create', ['kind' => 'register', 'class' => $register->class->id, 'area' => $register->area?->id, 'date' => $date->toDateString()]) }}" class="teos-list-row teos-list-row-inline">
                <span class="teos-list-row-lead"><span class="teos-list-row-icon"><x-icon name="camera" /></span><span class="fw-semibold">{{ __('attendance.scan_link') }}</span></span>
            </a>
        @endif

        @if ($changes->isNotEmpty())
            <section class="teos-card" aria-labelledby="changes-title">
                <h2 id="changes-title" class="teos-card-title mb-2">{{ __('attendance.changes_title') }}</h2>
                <ul class="list-unstyled small mb-0">
                    @foreach ($changes as $change)
                        <li class="py-1">{{ __('attendance.change_line', [
                            'learner' => $change->learner?->full_name,
                            'from' => $change->from_status?->label() ?? '—',
                            'to' => $change->to_status->label(),
                            'name' => $change->user?->name,
                            'time' => $change->created_at->format('j M, H:i'),
                        ]) }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    @include('attendance.partials.cell-sheet')
@endsection
