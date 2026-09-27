{{-- resources/views/exams/review.blade.php --}}
{{-- While AI reads the paper: a waiting state that reloads. Then the questions review: number, marks, what it asks and
     the sub-strand for each (read by AI, or typed), with blank rows to add more. Saving confirms them. --}}
@extends('layouts.app')

@section('title', $analysis->name)

@section('content')
    <x-page-header :title="$analysis->name" :back="route('exams.index')" :back-label="__('exams.back')" :description="$analysis->schoolClass?->name.' · '.$analysis->learningArea?->name.' · '.$analysis->assessed_on->translatedFormat('j M Y')" />

    @if ($analysis->status === 'extracting')
        <div data-teos-scan-poll="{{ route('exams.status', $analysis) }}">
            <x-loading :label="__('exams.reading')" />
        </div>
    @else
        <h2 class="h6">{{ __('exams.review_title') }}</h2>
        @if ($analysis->error)
            <x-alert type="warning">{{ $analysis->error }}</x-alert>
        @elseif (! empty($analysis->extracted['questions']))
            <p><span class="teos-ai-badge">{{ __('exams.ai_read') }}</span></p>
        @endif
        <p class="small text-muted">{{ __('exams.review_help') }}</p>

        @php
            $blank = ['number' => '', 'marks' => '', 'text' => '', 'sub_strand_id' => null];
            $rows = [...$rows, ...array_fill(0, $rows === [] ? 10 : 3, $blank)];
        @endphp
        <x-safe-form :action="route('exams.questions.update', $analysis)" method="PUT">
            <x-field-error for="questions" class="d-block mb-2" />
            <ol class="list-unstyled teos-exam-questions">
                @foreach ($rows as $index => $row)
                    <li class="teos-card mb-2">
                        <fieldset>
                            <legend class="visually-hidden">{{ __('exams.question') }} {{ $index + 1 }}</legend>
                            <div class="row g-2">
                                <div class="col-4 col-md-2"><x-input :name="'questions['.$index.'][number]'" :id="'q-'.$index.'-number'" :label="__('exams.number')" :value="$row['number']" maxlength="20" autocomplete="off" /></div>
                                <div class="col-4 col-md-2"><x-input :name="'questions['.$index.'][marks]'" :id="'q-'.$index.'-marks'" :label="__('exams.marks')" :value="$row['marks'] === '' ? '' : $row['marks'] + 0" inputmode="decimal" autocomplete="off" /></div>
                                <div class="col-12 col-md-4"><x-input :name="'questions['.$index.'][text]'" :id="'q-'.$index.'-text'" :label="__('exams.asks')" :value="$row['text']" maxlength="300" autocomplete="off" /></div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label" for="q-{{ $index }}-sub">{{ __('exams.sub_strand') }}</label>
                                    <select name="questions[{{ $index }}][sub_strand_id]" id="q-{{ $index }}-sub" class="form-select">
                                        <option value="">{{ __('exams.not_mapped') }}</option>
                                        @foreach ($strands as $strand)
                                            <optgroup label="{{ $strand->number }} {{ $strand->name }}">
                                                @foreach ($strand->subStrands as $sub)
                                                    <option value="{{ $sub->id }}" @selected((int) $row['sub_strand_id'] === $sub->id)>{{ $sub->number }} {{ $sub->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    <x-field-error :for="'questions.'.$index.'.sub_strand_id'" class="d-block" />
                                </div>
                            </div>
                        </fieldset>
                    </li>
                @endforeach
            </ol>
            <div class="teos-sticky-actions d-grid"><x-button size="lg">{{ __('exams.save_questions') }}</x-button></div>
        </x-safe-form>
    @endif
@endsection
