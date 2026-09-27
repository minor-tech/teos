{{-- resources/views/assessments/results.blade.php --}}
{{-- Worked out, never typed: the class summary (how many are in, average, how the levels spread), then per
     learner mark, %, level (and position if the school shows them). --}}
@extends('layouts.app')

@section('title', __('assessments.results_title', ['name' => $assessment->name]))

@section('content')
    <x-page-header :title="$assessment->name" :back="route('assessments.index')" :back-label="__('assessments.back')" :description="$assessment->subject().' · '.$assessment->assessed_on->translatedFormat('j M Y')" />
    @include('assessments.partials.links', ['active' => 'results'])

    @php
        $marks = $assessment->scoring === \App\Enums\Scoring::Marks;
        $parts = \App\Support\Assessment\AssessmentResults::parts($assessment);
        $showPositions = $marks && $results['mapping']->showPositions;
        $levelTotal = array_sum($results['class']['levels']);
        $topLevel = $levelTotal > 0 ? array_search(max($results['class']['levels']), $results['class']['levels'], true) : null;
    @endphp

    <div class="teos-stat-grid mb-4">
        <div class="teos-stat-card">
            <span class="teos-stat-top"><span class="teos-stat-label">{{ __('assessments.done') }}</span><span class="teos-stat-icon"><x-icon name="learners" :size="18" /></span></span>
            <span class="teos-stat-value">{{ $results['entered'] }}/{{ $results['learners']->count() }}</span>
        </div>
        @if ($marks)
            <div class="teos-stat-card">
                <span class="teos-stat-top"><span class="teos-stat-label">{{ __('assessments.average') }}</span><span class="teos-stat-icon"><x-icon name="chart-line" :size="18" /></span></span>
                <span class="teos-stat-value">{{ $results['class']['average'] !== null ? $results['class']['average'].'%' : '–' }}</span>
                @if ($results['class']['highest'] !== null)
                    <span class="teos-stat-note">{{ __('assessments.range', ['high' => $results['class']['highest'], 'low' => $results['class']['lowest']]) }}</span>
                @endif
            </div>
        @endif
    </div>

    <section class="teos-card mb-4" aria-labelledby="levels-title">
        <div class="teos-card-head">
            <div>
                <h2 id="levels-title" class="teos-card-title">{{ __('assessments.level_spread') }}</h2>
                <p class="teos-card-subtitle">
                    {{ $topLevel ? __('assessments.level_spread_insight', ['count' => $results['class']['levels'][$topLevel], 'level' => __('assessments.levels.'.$topLevel)]) : __('assessments.level_spread_none') }}
                </p>
            </div>
        </div>
        @if ($levelTotal > 0)
            <div class="teos-stack" role="img" aria-label="{{ collect($results['class']['levels'])->map(fn ($count, $code) => $code.' '.$count)->implode(', ') }}">
                @foreach ($results['class']['levels'] as $code => $count)
                    @if ($count > 0)
                        <span class="teos-stack-part teos-level-{{ strtolower($code) }}" style="flex-grow: {{ $count }}">{{ $code }}</span>
                    @endif
                @endforeach
            </div>
        @endif
        <ul class="teos-legend">
            @foreach ($results['class']['levels'] as $code => $count)
                <li><span class="teos-level teos-level-{{ strtolower($code) }}">{{ $code }}</span> <span class="teos-num fw-semibold">{{ $count }}</span> <span class="text-muted">{{ __('assessments.levels.'.$code) }}</span></li>
            @endforeach
        </ul>
        @if ($marks && $results['mapping']->isSample)
            <p class="small text-muted mt-3 mb-0">{{ __('assessments.sample_mapping') }}</p>
        @endif
    </section>

    <div class="teos-grid-scroll" tabindex="0" role="region" aria-label="{{ __('ui.table') }}">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    @if ($showPositions)<th scope="col">#</th>@endif
                    <th scope="col">{{ __('attendance.print.name') }}</th>
                    @if ($marks)
                        <th scope="col" class="text-end">{{ __('assessments.mark') }}</th>
                        <th scope="col" class="text-end">%</th>
                    @else
                        @foreach ($parts as $sub)
                            <th scope="col" class="text-center" title="{{ $sub['name'] }}">{{ $sub['number'] }}</th>
                        @endforeach
                    @endif
                    <th scope="col" class="text-center">{{ __('assessments.level') }}</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $ordered = $showPositions
                        ? $results['learners']->sortBy(fn ($learner) => $results['rows'][$learner->id]['position'] ?? PHP_INT_MAX)
                        : $results['learners'];
                @endphp
                @foreach ($ordered as $learner)
                    @php
                        $row = $results['rows'][$learner->id];
                    @endphp
                    <tr>
                        @if ($showPositions)<td class="teos-num">{{ $row['position'] }}</td>@endif
                        <th scope="row"><a href="{{ route('progress.learner', $learner) }}" class="teos-table-link">{{ $learner->full_name }}</a></th>
                        @if ($marks)
                            <td class="text-end">{{ $row['absent'] ? __('assessments.absent_short') : ($row['mark'] ?? '–') }}</td>
                            <td class="text-end">{{ $row['percent'] ?? '' }}</td>
                        @else
                            @foreach ($parts as $sub)
                                @php
                                    $level = ($row['levels'][$sub['id']] ?? null)?->value;
                                @endphp
                                <td class="text-center">@if ($level)<span class="teos-level teos-level-{{ strtolower($level) }}">{{ $level }}</span>@endif</td>
                            @endforeach
                        @endif
                        <td class="text-center">@if ($row['level'])<span class="teos-level teos-level-{{ strtolower($row['level']->value) }}">{{ $row['level']->value }}</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="small text-muted mt-2">{{ $marks ? __('assessments.results_help_marks') : ($assessment->scoring === \App\Enums\Scoring::Criteria ? __('assessments.results_help_criteria') : __('assessments.results_help_rubric')) }}</p>
    @if ($assessment->scoring === \App\Enums\Scoring::Criteria)
        <dl class="small text-muted teos-criteria-key mt-2">
            @foreach ($parts as $sub)
                <div><dt class="d-inline">{{ $sub['number'] }}</dt> <dd class="d-inline">{{ $sub['name'] }}</dd></div>
            @endforeach
        </dl>
        @if ($assessment->rubric)
            <p class="small"><a href="{{ route('rubrics.print', [$assessment->rubric, 'assessment' => $assessment->id]) }}">{{ __('rubrics.print_filled') }}</a></p>
        @endif
    @endif
@endsection
