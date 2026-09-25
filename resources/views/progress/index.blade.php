{{-- resources/views/progress/index.blade.php --}}
{{-- Who needs help in a class and learning area: learners below a level in each strand, and falling results. --}}
@extends('layouts.app')

@section('title', __('progress.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('assessments.index') }}">{{ __('assessments.back') }}</a></p>
        <h1 class="teos-page-title">{{ __('progress.title') }}</h1>

        @if ($subjects === [])
            <x-empty-state :title="__('timetable.no_assignments')" :text="__('assessments.no_subjects_help')" />
        @else
            <form method="GET" action="{{ route('progress.index') }}" class="row g-2">
                <div class="col-12 col-sm-8"><x-select name="subject" :label="__('assessments.subject')" :options="$subjects" :selected="$subject" data-teos-submit-on-change /></div>
                <div class="col-12 col-sm-4"><x-select name="below" :label="__('progress.show')" :options="$belowChoices" :selected="$below->value" data-teos-submit-on-change /></div>
                <noscript><button class="btn btn-outline-primary btn-sm mb-3">{{ __('progress.go') }}</button></noscript>
            </form>

            @if ($progress['rubric_assessments'] === 0 && $progress['marks_assessments'] === 0)
                <x-empty-state :title="__('progress.no_results')" :text="__('progress.no_results_help')" />
            @else
                <h2 class="h6 mt-2">{{ __('progress.by_strand', ['level' => $below->label()]) }}</h2>
                @if ($progress['rubric_assessments'] === 0)
                    <p class="small text-muted">{{ __('progress.no_rubric') }}</p>
                @endif
                @foreach ($progress['strands'] as $row)
                    @continue($row['assessed'] === 0)
                    <div class="teos-list-row">
                        <span class="d-flex justify-content-between gap-2">
                            <span class="fw-semibold">{{ $row['strand']->number }} {{ $row['strand']->name }}</span>
                            <span @class(['badge', 'text-bg-warning' => $row['below'] !== [], 'text-bg-success' => $row['below'] === []])>{{ trans_choice('progress.below_count', count($row['below']), ['count' => count($row['below'])]) }}</span>
                        </span>
                        @foreach ($row['below'] as $entry)
                            <a href="{{ route('progress.learner', $entry['learner']) }}" class="small d-flex justify-content-between">
                                <span>{{ $entry['learner']->full_name }}</span>
                                <span class="teos-level-text teos-level-text-{{ strtolower($entry['level']->value) }}">{{ $entry['level']->value }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach

                <h2 class="h6 mt-4">{{ __('progress.falling_title') }}</h2>
                <p class="small text-muted">{{ __('progress.falling_help', ['points' => \App\Support\Assessment\LearnerProgress::FALLING_POINTS]) }}</p>
                @forelse ($progress['falling'] as $entry)
                    <a href="{{ route('progress.learner', $entry['learner']) }}" class="teos-list-row">
                        <span class="fw-semibold">{{ $entry['learner']->full_name }}</span>
                        <span class="small text-danger">{{ __('progress.falling_row', ['latest' => $entry['latest'], 'earlier' => $entry['earlier']]) }}</span>
                    </a>
                @empty
                    <p class="small">{{ $progress['marks_assessments'] < 2 ? __('progress.falling_needs_two') : __('progress.falling_none') }}</p>
                @endforelse

                <h2 class="h6 mt-4">{{ __('progress.everyone') }}</h2>
                @foreach ($progress['learners'] as $learner)
                    <a href="{{ route('progress.learner', $learner) }}" class="teos-list-row">
                        <span>{{ $learner->full_name }} <span class="small text-muted">· {{ $learner->admission_number }}</span></span>
                    </a>
                @endforeach
            @endif
        @endif
    </div>
@endsection
