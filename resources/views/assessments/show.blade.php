{{-- resources/views/assessments/show.blade.php --}}
{{-- Entering results. Marks: a box per learner (Enter jumps to the next, above the maximum is refused).
     Rubric: EE/ME/AE/BE per learner, one sub-strand at a time. A failed save keeps everything on screen. --}}
@extends('layouts.app')

@section('title', $assessment->name)

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('assessments.index') }}">{{ __('assessments.back') }}</a></p>
        <h1 class="teos-page-title mb-1">{{ $assessment->name }}</h1>
        <p class="small text-muted">
            {{ $assessment->subject() }} · {{ $assessment->type->label() }} · {{ $assessment->assessed_on->translatedFormat('j M Y') }}
            @if ($assessment->scoring === \App\Enums\Scoring::Marks) · {{ __('assessments.out_of_short', ['out_of' => $assessment->out_of]) }} @endif
        </p>
        @include('assessments.partials.links', ['active' => 'show'])

        @if ($learners->isEmpty())
            <x-empty-state :title="__('attendance.no_learners')">
                <div class="d-grid"><x-button :href="route('learners.import', ['class' => $assessment->school_class_id])">{{ __('learners.add_many') }}</x-button></div>
            </x-empty-state>
        @elseif ($assessment->scoring === \App\Enums\Scoring::Marks)
            @if (Route::has('assessments.fill'))
                <p class="small"><a href="{{ route('assessments.fill', $assessment) }}">{{ __('assessments.fill_link') }}</a></p>
            @endif
            <x-safe-form :action="route('assessments.marks.update', $assessment)" method="PUT" data-teos-marks-grid data-out-of="{{ $assessment->out_of }}">
                <x-field-error for="marks" class="d-block mb-2" />
                @foreach ($learners as $learner)
                    @php
                        $entry = $values[$learner->id] ?? null;
                    @endphp
                    <div class="teos-mark-row">
                        <label class="teos-mark-name" for="mark-{{ $learner->id }}">
                            {{ $learner->full_name }}
                            <span class="d-block small text-muted">{{ $learner->admission_number }}</span>
                        </label>
                        <span class="teos-mark-entry">
                            <input
                                type="text"
                                inputmode="decimal"
                                name="marks[{{ $learner->id }}]"
                                id="mark-{{ $learner->id }}"
                                value="{{ $entry?->mark !== null ? rtrim(rtrim($entry->mark, '0'), '.') : '' }}"
                                autocomplete="off"
                                class="form-control"
                                data-teos-mark-input
                                aria-describedby="mark-{{ $learner->id }}-error"
                            >
                            <label class="small text-muted"><input type="checkbox" class="form-check-input" name="absent[]" value="{{ $learner->id }}" @checked($entry?->absent)> {{ __('assessments.absent') }}</label>
                        </span>
                        <x-field-error :for="'marks.'.$learner->id" class="d-block w-100" id="mark-{{ $learner->id }}-error" />
                    </div>
                @endforeach
                <div class="teos-sticky-actions d-grid"><x-button>{{ __('assessments.save_marks') }}</x-button></div>
            </x-safe-form>
        @else
            @if ($assessment->subStrands->isEmpty())
                <x-alert type="info">{{ __('assessments.choose_sub_strands') }}</x-alert>
            @else
                <nav class="teos-day-tabs mb-3" aria-label="{{ __('assessments.sub_strands') }}">
                    @foreach ($assessment->subStrands as $option)
                        <a
                            href="{{ route('assessments.show', [$assessment, 'sub' => $option->id]) }}"
                            @class(['btn btn-sm', 'btn-primary' => $option->id === $subStrand->id, 'btn-outline-primary' => $option->id !== $subStrand->id])
                            @if ($option->id === $subStrand->id) aria-current="page" @endif
                            title="{{ $option->name }}"
                        >{{ $option->number }}@if (($done[$option->id] ?? 0) >= $learners->count()) ✓@endif</a>
                    @endforeach
                </nav>
                <h2 class="h6">{{ $subStrand->number }} {{ $subStrand->name }}</h2>

                <x-safe-form :action="route('assessments.levels.update', $assessment)" method="PUT">
                    <input type="hidden" name="sub_strand_id" value="{{ $subStrand->id }}">
                    <x-field-error for="sub_strand_id" class="d-block mb-2" />
                    @foreach ($learners as $learner)
                        @php
                            $current = ($values[$learner->id] ?? null)?->value;
                        @endphp
                        <div class="teos-register-row" role="radiogroup" aria-label="{{ $learner->full_name }}">
                            <span class="teos-register-name">
                                {{ $learner->full_name }}
                                <span class="d-block small text-muted">{{ $learner->admission_number }}</span>
                            </span>
                            <span class="teos-register-choices">
                                <input type="radio" class="btn-check" name="levels[{{ $learner->id }}]" id="level-{{ $learner->id }}-none" value="" @checked($current === null)>
                                <label class="btn btn-sm teos-mark" for="level-{{ $learner->id }}-none" title="{{ __('assessments.not_set') }}">–<span class="visually-hidden"> {{ __('assessments.not_set') }}</span></label>
                                @foreach ($levels as $level)
                                    <input type="radio" class="btn-check" name="levels[{{ $learner->id }}]" id="level-{{ $learner->id }}-{{ $level->value }}" value="{{ $level->value }}" @checked($current === $level->value)>
                                    <label class="btn btn-sm teos-mark teos-level-{{ strtolower($level->value) }}" for="level-{{ $learner->id }}-{{ $level->value }}" title="{{ $level->label() }}">{{ $level->value }}</label>
                                @endforeach
                            </span>
                            <x-field-error :for="'levels.'.$learner->id" class="d-block w-100" />
                        </div>
                    @endforeach
                    <div class="teos-sticky-actions d-grid"><x-button>{{ __('assessments.save_levels') }}</x-button></div>
                </x-safe-form>
            @endif
        @endif
    </div>
@endsection
