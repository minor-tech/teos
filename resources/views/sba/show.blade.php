{{-- resources/views/sba/show.blade.php --}}
{{-- One class and learning area: the KNEC deadline, the SBA assessments, and who is missing which score. --}}
@extends('layouts.app')

@section('title', __('sba.subject_title', ['class' => $subject['class']->name, 'area' => $subject['area']->name]))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('sba.index') }}">{{ __('sba.back') }}</a></p>
        <h1 class="teos-page-title">{{ $subject['class']->name }} · {{ $subject['area']->name }}</h1>

        @if ($subject['deadline'])
            <x-alert :type="$subject['deadline']->due_on->isPast() ? 'warning' : 'info'">
                <strong>{{ $subject['deadline']->title }}</strong>: {{ __('sba.due_full', ['date' => $subject['deadline']->due_on->translatedFormat('l j F Y')]) }}
                · {{ trans_choice('sba.required', $subject['required'], ['count' => $subject['required']]) }}
                @if ($subject['deadline']->notes)
                    <span class="d-block small mt-1">{{ $subject['deadline']->notes }}</span>
                @endif
            </x-alert>
        @else
            <x-alert type="info">{{ __('sba.no_deadline_long') }}</x-alert>
        @endif

        @if ($subject['more_needed'] > 0)
            <p class="text-danger fw-semibold">{{ trans_choice('sba.more_needed', $subject['more_needed'], ['count' => $subject['more_needed']]) }}</p>
        @endif

        <h2 class="h6">{{ __('sba.assessments') }}</h2>
        @forelse ($subject['assessments'] as $assessment)
            <a href="{{ route('assessments.show', $assessment) }}" class="teos-list-row">
                <span class="fw-semibold">{{ $assessment->name }}</span>
                <span class="small text-muted">{{ $assessment->assessed_on->translatedFormat('j M') }} · {{ $assessment->scoring->label() }}</span>
            </a>
        @empty
            <p class="small text-muted">{{ __('sba.no_assessments') }}</p>
        @endforelse
        <div class="d-grid mb-3"><x-button variant="outline-primary" :href="route('assessments.create', ['subject' => $subject['class']->id.'-'.$subject['area']->id])">{{ __('sba.new_assessment') }}</x-button></div>

        <h2 class="h6">{{ __('sba.missing_title') }}</h2>
        @if ($subject['missing'] === [])
            <p class="small">{{ $subject['assessments']->isEmpty() ? __('sba.nothing_yet') : __('sba.none_missing') }}</p>
        @else
            @foreach ($subject['learners'] as $learner)
                @continue(! isset($subject['missing'][$learner->id]))
                <div class="teos-list-row">
                    <a href="{{ route('progress.learner', $learner) }}" class="fw-semibold">{{ $learner->full_name }}</a> <span class="text-muted small">{{ $learner->admission_number }}</span>
                    <span class="small">{{ __('sba.missing_in', ['names' => implode(', ', array_map(fn ($assessment) => $assessment->name, $subject['missing'][$learner->id]))]) }}</span>
                </div>
            @endforeach
        @endif

        <h2 class="h6 mt-4">{{ __('sba.upload.title') }}</h2>
        <div class="d-grid gap-2 mb-3">
            <x-button variant="outline-primary" :href="route('sba.keying-sheet', [$subject['class'], $subject['area']])">{{ __('sba.keying.open') }}</x-button>
            <x-button variant="outline-secondary" :href="route('sba.export', [$subject['class'], $subject['area']])">{{ __('sba.keying.export') }}</x-button>
        </div>
        @if ($subject['uploaded'])
            <p class="fw-semibold text-success">{{ __('sba.upload.done_on', ['date' => $subject['uploaded']->uploaded_on->translatedFormat('j M Y')]) }}</p>
            <x-safe-form :action="route('sba.uploaded.destroy', [$subject['class'], $subject['area']])" method="DELETE">
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('sba.upload.undo') }}</x-button></div>
            </x-safe-form>
        @else
            <x-safe-form :action="route('sba.uploaded', [$subject['class'], $subject['area']])" method="PUT">
                <x-input name="uploaded_on" type="date" :label="__('sba.upload.date')" :value="now()->toDateString()" :max="now()->toDateString()" required />
                <div class="d-grid"><x-button>{{ __('sba.upload.mark') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
