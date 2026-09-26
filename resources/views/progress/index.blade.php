{{-- resources/views/progress/index.blade.php --}}
{{-- Who needs help in a class and learning area: learners below a level in each strand, and falling results. --}}
@extends('layouts.app')

@section('title', __('progress.title'))

@section('content')
    <x-page-header :title="__('progress.title')" :back="route('assessments.index')" :back-label="__('assessments.back')" />
    @if ($subjects === [])
        <x-empty-state icon="progress" :title="__('timetable.no_assignments')" :text="__('assessments.no_subjects_help')" />
    @else
        <form method="GET" action="{{ route('progress.index') }}" class="teos-card mb-4">
            <div class="teos-filters teos-filters-2 mb-0">
                <x-select name="subject" :label="__('assessments.subject')" :options="$subjects" :selected="$subject" data-teos-submit-on-change />
                <x-select name="below" :label="__('progress.show')" :options="$belowChoices" :selected="$below->value" data-teos-submit-on-change />
            </div>
            <noscript><button class="btn btn-outline-secondary btn-sm mt-3">{{ __('progress.go') }}</button></noscript>
        </form>

        @if ($progress['rubric_assessments'] === 0 && $progress['marks_assessments'] === 0)
            <x-empty-state icon="progress" :title="__('progress.no_results')" :text="__('progress.no_results_help')" />
        @else
            @php
                $assessed = collect($progress['strands'])->filter(fn ($row) => $row['assessed'] > 0)->values();
                $worst = $assessed->sortByDesc(fn ($row) => count($row['below']))->first();
                $strandChart = [
                    'type' => 'bars', 'horizontal' => true,
                    'labels' => $assessed->map(fn ($row) => $row['strand']->number.' '.\Illuminate\Support\Str::limit($row['strand']->name, 24))->all(),
                    'series' => [['label' => __('progress.chart_below', ['level' => $below->value]), 'data' => $assessed->map(fn ($row) => count($row['below']))->all(), 'tone' => 'warning']],
                ];
            @endphp

            <div class="teos-columns">
                <section class="teos-card" aria-labelledby="strands-title">
                    <div class="teos-card-head">
                        <div>
                            <h2 id="strands-title" class="teos-card-title">{{ __('progress.by_strand', ['level' => $below->label()]) }}</h2>
                            <p class="teos-card-subtitle">
                                @if ($worst && count($worst['below']) > 0)
                                    {{ __('progress.strand_insight', ['strand' => $worst['strand']->number.' '.$worst['strand']->name, 'count' => count($worst['below'])]) }}
                                @elseif ($progress['rubric_assessments'] === 0)
                                    {{ __('progress.no_rubric') }}
                                @else
                                    {{ __('progress.strand_all_good') }}
                                @endif
                            </p>
                        </div>
                    </div>
                    @if ($assessed->count() > 1)
                        <div class="teos-chart teos-chart-short mb-3"><canvas data-teos-chart="{{ json_encode($strandChart) }}" role="img" aria-label="{{ __('progress.by_strand', ['level' => $below->label()]) }}"></canvas></div>
                    @endif
                    <ul class="teos-rows">
                        @foreach ($assessed as $row)
                            <li>
                                <details class="teos-strand">
                                    <summary class="teos-rows-item">
                                        <span class="teos-rows-main"><span class="teos-rows-title">{{ $row['strand']->number }} {{ $row['strand']->name }}</span></span>
                                        <span @class(['badge', 'text-bg-warning' => $row['below'] !== [], 'text-bg-success' => $row['below'] === []])>{{ trans_choice('progress.below_count', count($row['below']), ['count' => count($row['below'])]) }}</span>
                                    </summary>
                                    @foreach ($row['below'] as $entry)
                                        <a href="{{ route('progress.learner', $entry['learner']) }}" class="teos-strand-learner">
                                            <span>{{ $entry['learner']->full_name }}</span>
                                            <span class="teos-level teos-level-{{ strtolower($entry['level']->value) }}">{{ $entry['level']->value }}</span>
                                        </a>
                                    @endforeach
                                </details>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="teos-card" aria-labelledby="falling-title">
                    <div class="teos-card-head">
                        <div>
                            <h2 id="falling-title" class="teos-card-title">{{ __('progress.falling_title') }}</h2>
                            <p class="teos-card-subtitle">{{ __('progress.falling_help', ['points' => \App\Support\Assessment\LearnerProgress::FALLING_POINTS]) }}</p>
                        </div>
                        @if (count($progress['falling']) > 0)
                            <span class="teos-card-count">{{ count($progress['falling']) }}</span>
                        @endif
                    </div>
                    @if ($progress['falling'] === [] || count($progress['falling']) === 0)
                        <p class="small text-muted mb-0">{{ $progress['marks_assessments'] < 2 ? __('progress.falling_needs_two') : __('progress.falling_none') }}</p>
                    @else
                        <ul class="teos-rows">
                            @foreach ($progress['falling'] as $entry)
                                <li>
                                    <a href="{{ route('progress.learner', $entry['learner']) }}">
                                        <span class="teos-todo-icon is-danger"><x-icon name="falling" :size="18" /></span>
                                        <span class="teos-rows-main">
                                            <span class="teos-rows-title">{{ $entry['learner']->full_name }}</span>
                                            <span class="teos-rows-meta text-danger">{{ __('progress.falling_row', ['latest' => $entry['latest'], 'earlier' => $entry['earlier']]) }}</span>
                                        </span>
                                        <x-icon name="next" :size="18" class="teos-rows-chevron" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            <section class="mt-4" aria-labelledby="everyone-title">
                <h2 id="everyone-title" class="teos-section-title">{{ __('progress.everyone') }}</h2>
                <ul class="teos-list teos-list-compact">
                    @foreach ($progress['learners'] as $learner)
                        <li>
                            <a href="{{ route('progress.learner', $learner) }}" class="teos-list-row">
                                <span><span class="fw-semibold">{{ $learner->full_name }}</span> <span class="small text-muted">· {{ $learner->admission_number }}</span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif
@endsection
