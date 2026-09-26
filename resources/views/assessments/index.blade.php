{{-- resources/views/assessments/index.blade.php --}}
{{-- The teacher's assessments, newest first, with how many results are in. --}}
@extends('layouts.app')

@section('title', __('assessments.title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('assessments.title') }}</h1>

        @if ($subjects === [])
            <x-empty-state :title="__('timetable.no_assignments')" :text="__('assessments.no_subjects_help')">
                <div class="d-grid"><x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button></div>
            </x-empty-state>
        @else
            <div class="d-grid gap-2 mb-3">
                <x-button :href="route('assessments.create', array_filter(['subject' => $subject]))">{{ __('assessments.new') }}</x-button>
                <x-button variant="outline-secondary" :href="route('sba.index')">{{ __('sba.link') }}</x-button>
                <x-button variant="outline-secondary" :href="route('progress.index', array_filter(['subject' => $subject]))">{{ __('progress.link') }}</x-button>
            </div>

            <form method="GET" action="{{ route('assessments.index') }}" class="mb-3">
                <x-select name="subject" :label="__('assessments.subject')" :placeholder="__('assessments.all_subjects')" :options="$subjects" :selected="$subject" data-teos-submit-on-change />
            </form>

            @forelse ($assessments as $assessment)
                <a href="{{ route('assessments.show', $assessment) }}" class="teos-list-row">
                    <span class="d-flex justify-content-between gap-2">
                        <span class="fw-semibold">{{ $assessment->name }}</span>
                        <span class="badge text-bg-secondary">{{ $assessment->type->label() }}</span>
                    </span>
                    <span class="small text-muted">
                        {{ $assessment->subject() }} · {{ $assessment->assessed_on->translatedFormat('j M') }}
                        @if ($assessment->scoring === \App\Enums\Scoring::Marks)
                            · {{ __('assessments.out_of_short', ['out_of' => $assessment->out_of]) }} · {{ trans_choice('assessments.entered', $assessment->entered_marks, ['count' => $assessment->entered_marks]) }}
                        @else
                            · {{ $assessment->scoring->label() }}
                        @endif
                    </span>
                </a>
            @empty
                <x-empty-state :title="__('assessments.empty')" :text="__('assessments.empty_help')" />
            @endforelse

            <div class="mt-3">{{ $assessments->onEachSide(1)->links() }}</div>
            <p class="small mt-3"><a href="{{ route('assessments.settings') }}">{{ __('assessments.settings.link') }}</a></p>
        @endif
    </div>
@endsection
