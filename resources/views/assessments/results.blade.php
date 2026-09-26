{{-- resources/views/assessments/results.blade.php --}}
{{-- Worked out, never typed: per learner mark, %, level (and position if the school shows them); class summary. --}}
@extends('layouts.app')

@section('title', __('assessments.results_title', ['name' => $assessment->name]))

@section('content')
    <p class="mb-1"><a href="{{ route('assessments.index') }}">{{ __('assessments.back') }}</a></p>
    <h1 class="teos-page-title mb-1">{{ $assessment->name }}</h1>
    <p class="small text-muted">{{ $assessment->subject() }} · {{ $assessment->assessed_on->translatedFormat('j M Y') }}</p>
    @include('assessments.partials.links', ['active' => 'results'])

    @php
        $marks = $assessment->scoring === \App\Enums\Scoring::Marks;
        $showPositions = $marks && $results['mapping']->showPositions;
    @endphp

    <div class="row g-2 mb-3">
        <div class="col-6"><div class="teos-number"><span class="teos-number-value">{{ $results['entered'] }}/{{ $results['learners']->count() }}</span><span class="teos-number-label">{{ __('assessments.done') }}</span></div></div>
        @if ($marks)
            <div class="col-6"><div class="teos-number"><span class="teos-number-value">{{ $results['class']['average'] !== null ? $results['class']['average'].'%' : '—' }}</span><span class="teos-number-label">{{ __('assessments.average') }}</span>
                @if ($results['class']['highest'] !== null)
                    <span class="teos-number-note">{{ __('assessments.range', ['high' => $results['class']['highest'], 'low' => $results['class']['lowest']]) }}</span>
                @endif
            </div></div>
        @endif
    </div>

    <p class="small">
        @foreach ($results['class']['levels'] as $code => $count)
            <span class="me-2"><strong>{{ $code }}</strong> {{ $count }}</span>
        @endforeach
        @if ($marks && $results['mapping']->isSample)
            <span class="d-block text-muted">{{ __('assessments.sample_mapping') }}</span>
        @endif
    </p>

    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    @if ($showPositions)<th scope="col">#</th>@endif
                    <th scope="col">{{ __('attendance.print.name') }}</th>
                    @if ($marks)
                        <th scope="col" class="text-end">{{ __('assessments.mark') }}</th>
                        <th scope="col" class="text-end">%</th>
                    @else
                        @foreach ($assessment->subStrands as $sub)
                            <th scope="col" class="text-center" title="{{ $sub->name }}">{{ $sub->number }}</th>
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
                        @if ($showPositions)<td>{{ $row['position'] }}</td>@endif
                        <td><a href="{{ route('progress.learner', $learner) }}">{{ $learner->full_name }}</a></td>
                        @if ($marks)
                            <td class="text-end">{{ $row['absent'] ? __('assessments.absent_short') : ($row['mark'] ?? '—') }}</td>
                            <td class="text-end">{{ $row['percent'] ?? '' }}</td>
                        @else
                            @foreach ($assessment->subStrands as $sub)
                                <td class="text-center">{{ ($row['levels'][$sub->id] ?? null)?->value }}</td>
                            @endforeach
                        @endif
                        <td class="text-center fw-semibold">{{ $row['level']?->value }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="small text-muted">{{ $marks ? __('assessments.results_help_marks') : __('assessments.results_help_rubric') }}</p>
@endsection
