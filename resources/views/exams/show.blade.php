{{-- resources/views/exams/show.blade.php --}}
{{-- The performance tracker report. Everything counted by TEOS: mean, median, highest, lowest, levels, each question's
     facility, strand performance, change against earlier assessments, learners below the teacher's threshold. Charts
     have a table alternative. AI insights (from numbers and codes) show names mapped back on screen. --}}
@extends('layouts.app')

@section('title', $analysis->name)

@section('content')
    @php
        $pct = fn ($value) => $value === null ? '–' : rtrim(rtrim(number_format($value, 1), '0'), '.').'%';
        $levelTotal = array_sum($metrics['levels']);
        $hardest = collect($metrics['questions'])->filter(fn ($question) => $question['facility'] !== null)->sortBy('facility')->first();
        $weakest = collect($metrics['strands'])->filter(fn ($strand) => $strand['facility'] !== null)->sortBy('facility')->first();
        $insights = $analysis->insights;
    @endphp

    <x-page-header :title="$analysis->name" :back="route('exams.index')" :back-label="__('exams.back')" :description="$analysis->schoolClass?->name.' · '.$analysis->learningArea?->name.' · '.$analysis->assessed_on->translatedFormat('j M Y').' · '.__('exams.out_of', ['marks' => $metrics['out_of'] + 0])" />

    <div class="d-flex flex-wrap gap-2 mb-3">
        <x-button :href="route('exams.marks', $analysis)" size="sm">{{ __('exams.enter_marks') }}</x-button>
        <x-button variant="outline-secondary" size="sm" :href="route('exams.questions', $analysis)">{{ __('exams.edit_questions') }}</x-button>
        @if ($analysis->assessment)
            <x-button variant="outline-secondary" size="sm" :href="route('assessments.results', $analysis->assessment)">{{ __('exams.open_assessment') }}</x-button>
        @endif
        @if ($metrics['entered'] > 0)
            <x-button variant="outline-secondary" size="sm" :href="route('exams.print', $analysis)"><x-icon name="print" :size="16" />{{ __('exams.print') }}</x-button>
        @endif
    </div>

    @if ($metrics['entered'] === 0)
        <x-empty-state icon="chart-bar" :title="__('exams.no_marks')">
            <div class="d-grid"><x-button :href="route('exams.marks', $analysis)">{{ __('exams.enter_marks') }}</x-button></div>
        </x-empty-state>
    @else
        <div class="teos-stat-grid teos-stat-grid-wide mb-4">
            <div class="teos-stat-card">
                <span class="teos-stat-top"><span class="teos-stat-label">{{ __('exams.mean') }}</span><span class="teos-stat-icon"><x-icon name="chart-line" :size="18" /></span></span>
                <span class="teos-stat-value">{{ $pct($metrics['mean']) }}</span>
                <span class="teos-stat-note">
                    @if ($metrics['change'] === null)
                        {{ __('exams.entered', ['count' => $metrics['entered'], 'total' => $metrics['learners']]) }}
                    @elseif ($metrics['change'] > 0)
                        {{ __('exams.change_up', ['change' => $metrics['change']]) }}
                    @elseif ($metrics['change'] < 0)
                        {{ __('exams.change_down', ['change' => abs($metrics['change'])]) }}
                    @else
                        {{ __('exams.change_same') }}
                    @endif
                </span>
            </div>
            <div class="teos-stat-card">
                <span class="teos-stat-top"><span class="teos-stat-label">{{ __('exams.median') }}</span></span>
                <span class="teos-stat-value">{{ $pct($metrics['median']) }}</span>
                <span class="teos-stat-note">{{ __('exams.entered', ['count' => $metrics['entered'], 'total' => $metrics['learners']]) }}</span>
            </div>
            <div class="teos-stat-card">
                <span class="teos-stat-top"><span class="teos-stat-label">{{ __('exams.highest') }}</span></span>
                <span class="teos-stat-value">{{ $pct($metrics['highest']) }}</span>
            </div>
            <div class="teos-stat-card">
                <span class="teos-stat-top"><span class="teos-stat-label">{{ __('exams.lowest') }}</span></span>
                <span class="teos-stat-value">{{ $pct($metrics['lowest']) }}</span>
            </div>
        </div>

        <section class="teos-card mb-4" aria-labelledby="levels-title">
            <h2 id="levels-title" class="teos-card-title mb-2">{{ __('assessments.level_spread') }}</h2>
            @if ($levelTotal > 0)
                <div class="teos-stack" role="img" aria-label="{{ collect($metrics['levels'])->map(fn ($count, $code) => $code.' '.$count)->implode(', ') }}">
                    @foreach ($metrics['levels'] as $code => $count)
                        @if ($count > 0)<span class="teos-stack-part teos-level-{{ strtolower($code) }}" style="flex-grow: {{ $count }}">{{ $code }}</span>@endif
                    @endforeach
                </div>
            @endif
            <ul class="teos-legend">
                @foreach ($metrics['levels'] as $code => $count)
                    <li><span class="teos-level teos-level-{{ strtolower($code) }}">{{ $code }}</span> <span class="teos-num fw-semibold">{{ $count }}</span> <span class="text-muted">{{ __('assessments.levels.'.$code) }}</span></li>
                @endforeach
            </ul>
        </section>

        @if ($metrics['per_question'])
            <div class="teos-columns">
                <section class="teos-card mb-4" aria-labelledby="questions-title">
                    <div class="teos-card-head">
                        <div>
                            <h2 id="questions-title" class="teos-card-title">{{ __('exams.by_question') }}</h2>
                            <p class="teos-card-subtitle">{{ $hardest ? __('exams.hardest', ['number' => $hardest['number'], 'facility' => $hardest['facility']]) : __('exams.by_question_help') }}</p>
                        </div>
                    </div>
                    <div class="teos-chart"><canvas data-teos-chart="{{ json_encode($charts['questions']) }}" role="img" aria-label="{{ __('exams.by_question') }}"></canvas></div>
                    <details class="teos-chart-table">
                        <summary>{{ __('exams.table') }}</summary>
                        <table class="table table-sm mt-2 mb-0">
                            <thead><tr><th scope="col">{{ __('exams.question') }}</th><th scope="col">{{ __('exams.asks') }}</th><th scope="col" class="text-end">{{ __('exams.marks') }}</th><th scope="col" class="text-end">{{ __('exams.facility') }}</th></tr></thead>
                            <tbody>
                                @foreach ($metrics['questions'] as $question)
                                    <tr><td>{{ $question['number'] }}</td><td class="small">{{ $question['text'] }}@if ($question['strand']) <span class="text-muted">· {{ $question['strand'] }}</span>@endif</td><td class="text-end">{{ $question['marks'] + 0 }}</td><td class="text-end">{{ $pct($question['facility']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                    <p class="small text-muted mt-2 mb-0">{{ __('exams.by_question_help') }}</p>
                </section>

                <section class="teos-card mb-4" aria-labelledby="strands-title">
                    <div class="teos-card-head">
                        <div>
                            <h2 id="strands-title" class="teos-card-title">{{ __('exams.by_strand') }}</h2>
                            <p class="teos-card-subtitle">{{ $weakest ? __('exams.weakest_strand', ['strand' => $weakest['name'], 'score' => $weakest['facility']]) : '' }}</p>
                        </div>
                    </div>
                    <div class="teos-chart teos-chart-short"><canvas data-teos-chart="{{ json_encode($charts['strands']) }}" role="img" aria-label="{{ __('exams.by_strand') }}"></canvas></div>
                    <details class="teos-chart-table">
                        <summary>{{ __('exams.table') }}</summary>
                        <ul class="list-unstyled small mb-0 mt-2">
                            @foreach ($metrics['strands'] as $strand)
                                <li class="py-1"><strong>{{ $strand['name'] }}</strong>: {{ $pct($strand['facility']) }} · {{ __('exams.strand_questions', ['numbers' => implode(', ', $strand['questions'])]) }}</li>
                            @endforeach
                        </ul>
                    </details>
                </section>
            </div>
        @else
            <x-alert type="info">{{ __('exams.per_question_needed') }}</x-alert>
        @endif

        @if ($metrics['previous'] !== [])
            <section class="teos-card mb-4" aria-labelledby="previous-title">
                <h2 id="previous-title" class="teos-card-title mb-2">{{ __('exams.previous') }}</h2>
                <ul class="list-unstyled small mb-0">
                    @foreach ($metrics['previous'] as $previous)
                        <li class="py-1">{{ __('exams.previous_line', ['name' => $previous['name'], 'date' => \Illuminate\Support\Carbon::parse($previous['date'])->translatedFormat('j M'), 'mean' => $previous['mean']]) }}</li>
                    @endforeach
                    <li class="py-1 fw-semibold">{{ __('exams.this_exam', ['mean' => $metrics['mean']]) }}</li>
                </ul>
            </section>
        @endif

        <section class="teos-card mb-4" aria-labelledby="below-title">
            <h2 id="below-title" class="teos-card-title mb-2">{{ __('exams.below_title', ['threshold' => $analysis->threshold_percent]) }}</h2>
            <x-safe-form :action="route('exams.threshold', $analysis)" method="PUT" class="teos-inline-form mb-2">
                <div class="d-flex gap-2 align-items-end">
                    <x-input name="threshold" type="number" inputmode="numeric" min="1" max="100" :label="__('exams.threshold')" :value="$analysis->threshold_percent" />
                    <div class="mb-3"><x-button variant="outline-primary" size="sm">{{ __('exams.threshold_save') }}</x-button></div>
                </div>
            </x-safe-form>
            @if ($metrics['below'] === [])
                <p class="small mb-0">{{ __('exams.below_none', ['threshold' => $analysis->threshold_percent]) }}</p>
            @else
                <ul class="teos-rows">
                    @foreach ($metrics['below'] as $row)
                        <li><a href="{{ route('progress.learner', $row['learner']) }}" class="teos-rows-item"><span class="teos-rows-main"><span class="teos-rows-title">{{ $row['learner']->full_name }}</span></span><span class="teos-num fw-semibold">{{ $pct($row['percent']) }}</span></a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="teos-card mb-4" aria-labelledby="insights-title">
            <h2 id="insights-title" class="teos-card-title mb-1">{{ __('exams.insights_title') }}</h2>
            <p class="small text-muted">{{ __('exams.insights_help') }}</p>
            @if ($analysis->insights_status === 'drafting')
                <div data-teos-scan-poll="{{ route('exams.status', $analysis) }}"><x-loading :label="__('exams.insights_drafting')" /></div>
            @else
                @if ($analysis->insights_status === 'failed')
                    <x-alert type="warning">{{ __('exams.insights_failed', ['message' => $analysis->error]) }}</x-alert>
                @endif
                @if ($insights)
                    <span class="teos-ai-badge mb-2">{{ __('exams.insights_note') }}</span>
                    <p class="mt-2">{{ $insights['summary'] }}</p>
                    @foreach (['struggles', 'misconceptions', 'revision_focus'] as $key)
                        @if (($insights[$key] ?? []) !== [])
                            <h3 class="h6 mt-3">{{ __('exams.'.$key) }}</h3>
                            <ul class="small">
                                @foreach ($insights[$key] as $line)
                                    <li>{{ $line }}</li>
                                @endforeach
                            </ul>
                        @endif
                    @endforeach
                    @if (($insights['groups'] ?? []) !== [])
                        <h3 class="h6 mt-3">{{ __('exams.groups') }}</h3>
                        <ul class="small">
                            @foreach ($insights['groups'] as $group)
                                <li><strong>{{ $group['focus'] }}:</strong> {{ collect($group['learner_codes'])->map(fn ($code) => $names[$code] ?? $code)->implode(', ') }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endif
                <x-safe-form :action="route('exams.insights', $analysis)">
                    <x-field-error for="insights" class="d-block mb-2" />
                    <div class="d-grid d-sm-block"><x-button variant="outline-primary"><x-icon name="extract" :size="18" />{{ $insights ? __('exams.insights_again') : __('exams.insights_go') }}</x-button></div>
                </x-safe-form>
            @endif
        </section>
    @endif

    <x-safe-form :action="route('exams.destroy', $analysis)" method="DELETE" class="mt-4">
        <p class="small text-muted">{{ __('exams.delete_help') }}</p>
        <div class="d-grid d-sm-block"><x-button variant="outline-secondary">{{ __('exams.delete') }}</x-button></div>
    </x-safe-form>
@endsection
