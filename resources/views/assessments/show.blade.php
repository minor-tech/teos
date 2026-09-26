{{-- resources/views/assessments/show.blade.php --}}
{{-- Entering results. Marks: a box per learner (Enter jumps to the next, above the maximum is refused).
     Rubric: EE/ME/AE/BE per learner, one sub-strand at a time. A failed save keeps everything on screen. --}}
@extends('layouts.app')

@section('title', $assessment->name)

@section('content')
    <div>
        <x-page-header :title="$assessment->name" :back="route('assessments.index')" :back-label="__('assessments.back')" />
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
            <x-safe-form :action="route('assessments.marks.update', $assessment)" method="PUT" data-teos-marks-grid data-out-of="{{ $assessment->out_of }}" class="teos-register-layout">
                <x-field-error for="marks" class="d-block mb-2" />
                <div class="teos-register-list">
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
                </div>
                <div class="teos-sticky-actions d-grid"><x-button size="lg">{{ __('assessments.save_marks') }}</x-button></div>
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
                        >{{ $option->number }}@if (($done[$option->id] ?? 0) >= $learners->count())<x-icon name="check" :size="14" /><span class="visually-hidden">{{ __('assessments.sub_strand_done') }}</span>@endif</a>
                    @endforeach
                </nav>
                <div class="teos-columns">
                <section aria-labelledby="sub-strand-title">
                <h2 id="sub-strand-title" class="teos-card-title mb-3">{{ $subStrand->number }} {{ $subStrand->name }}</h2>

                <x-safe-form :action="route('assessments.levels.update', $assessment)" method="PUT">
                    <div class="teos-register-list">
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
                    </div>
                    <div class="teos-sticky-actions d-grid"><x-button size="lg">{{ __('assessments.save_levels') }}</x-button></div>
                </x-safe-form>
                </section>

                {{-- Larger screens: the whole class at a glance, every sub-strand across. --}}
                <section class="d-none d-lg-block" aria-labelledby="grid-title">
                    <h2 id="grid-title" class="teos-card-title mb-3">{{ __('assessments.whole_class') }}</h2>
                    <div class="teos-grid-scroll" tabindex="0" role="region" aria-labelledby="grid-title">
                        <table class="table teos-level-grid mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('attendance.print.name') }}</th>
                                    @foreach ($assessment->subStrands as $option)
                                        <th scope="col" title="{{ $option->name }}" @class(['is-current' => $option->id === $subStrand->id])>{{ $option->number }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($learners as $learner)
                                    <tr>
                                        <th scope="row">{{ $learner->full_name }}</th>
                                        @foreach ($assessment->subStrands as $option)
                                            @php
                                                $level = $grid[$learner->id][$option->id] ?? null;
                                                $code = $level instanceof \App\Enums\Level ? $level->value : $level;
                                            @endphp
                                            <td @class(['is-current' => $option->id === $subStrand->id])>
                                                @if ($code)
                                                    <span class="teos-level teos-level-{{ strtolower($code) }}">{{ $code }}</span>
                                                @else
                                                    <span class="teos-level teos-level-none">–<span class="visually-hidden">{{ __('assessments.not_set') }}</span></span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
                </div>
            @endif
        @endif
    </div>
@endsection
