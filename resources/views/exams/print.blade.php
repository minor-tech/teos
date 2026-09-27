{{-- resources/views/exams/print.blade.php --}}
{{-- The performance tracker report on A4: the class's numbers, levels, questions and strands (tables), the learners below
     the threshold, and the AI insights with names. --}}
@extends('layouts.print')

@section('title', $analysis->name)
@section('body_class', 'is-portrait')

@section('content')
    @php
        $pct = fn ($value) => $value === null ? '–' : rtrim(rtrim(number_format($value, 1), '0'), '.').'%';
        $insights = $analysis->insights;
    @endphp
    <div class="teos-no-print d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('exams.show', $analysis) }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.back') }}</a>
        <button type="button" class="btn btn-primary btn-sm" data-teos-print>{{ __('forms.print') }}</button>
    </div>

    <article class="teos-form-sheet">
        <header class="teos-form-title">
            <p class="teos-form-school">{{ $analysis->schoolClass?->name }} · {{ $analysis->learningArea?->name }}</p>
            <h1>{{ $analysis->name }}</h1>
            <p class="teos-form-kind">{{ $analysis->assessed_on->translatedFormat('j F Y') }} · {{ __('exams.out_of', ['marks' => $metrics['out_of'] + 0]) }}</p>
        </header>

        <dl class="teos-form-fields">
            <dt>{{ __('exams.mean') }}</dt><dd>{{ $pct($metrics['mean']) }}</dd>
            <dt>{{ __('exams.median') }}</dt><dd>{{ $pct($metrics['median']) }}</dd>
            <dt>{{ __('exams.highest') }}</dt><dd>{{ $pct($metrics['highest']) }}</dd>
            <dt>{{ __('exams.lowest') }}</dt><dd>{{ $pct($metrics['lowest']) }}</dd>
            <dt>{{ __('assessments.level_spread') }}</dt><dd>{{ collect($metrics['levels'])->map(fn ($count, $code) => $code.' '.$count)->implode(' · ') }}</dd>
        </dl>

        @if ($metrics['per_question'])
            <table class="teos-form-table">
                <thead><tr><th scope="col">{{ __('exams.question') }}</th><th scope="col">{{ __('exams.asks') }}</th><th scope="col">{{ __('exams.marks') }}</th><th scope="col">{{ __('exams.facility') }}</th></tr></thead>
                <tbody>
                    @foreach ($metrics['questions'] as $question)
                        <tr><td>{{ $question['number'] }}</td><td>{{ $question['text'] }}@if ($question['strand']) · {{ $question['strand'] }}@endif</td><td>{{ $question['marks'] + 0 }}</td><td>{{ $pct($question['facility']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <table class="teos-form-table">
                <thead><tr><th scope="col">{{ __('exams.by_strand') }}</th><th scope="col">{{ __('exams.strand_score') }}</th></tr></thead>
                <tbody>
                    @foreach ($metrics['strands'] as $strand)
                        <tr><td>{{ $strand['name'] }}</td><td>{{ $pct($strand['facility']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="teos-form-block">
            <h2 class="teos-form-heading">{{ __('exams.below_title', ['threshold' => $analysis->threshold_percent]) }}</h2>
            <p>{{ $metrics['below'] === [] ? __('exams.below_none', ['threshold' => $analysis->threshold_percent]) : collect($metrics['below'])->map(fn ($row) => $row['learner']->full_name.' ('.$pct($row['percent']).')')->implode(', ') }}</p>
        </div>

        @if ($insights)
            <div class="teos-form-block">
                <h2 class="teos-form-heading">{{ __('exams.insights_title') }}</h2>
                <p>{{ $insights['summary'] }}</p>
                @foreach (['struggles', 'misconceptions', 'revision_focus'] as $key)
                    @if (($insights[$key] ?? []) !== [])
                        <p class="mb-1"><strong>{{ __('exams.'.$key) }}</strong></p>
                        <ul>@foreach ($insights[$key] as $line)<li>{{ $line }}</li>@endforeach</ul>
                    @endif
                @endforeach
                @if (($insights['groups'] ?? []) !== [])
                    <p class="mb-1"><strong>{{ __('exams.groups') }}</strong></p>
                    <ul>@foreach ($insights['groups'] as $group)<li>{{ $group['focus'] }}: {{ collect($group['learner_codes'])->map(fn ($code) => $names[$code] ?? $code)->implode(', ') }}</li>@endforeach</ul>
                @endif
                <p class="teos-form-note">{{ __('exams.insights_note') }}</p>
            </div>
        @endif
    </article>
@endsection
