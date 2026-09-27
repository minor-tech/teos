{{-- resources/views/exams/marks.blade.php --}}
{{-- Marks per question: a row per learner, a box per question (scrolls sideways on a phone, the name column stays).
     Totals are added up and saved as the exam's marks. A failed save keeps everything typed on screen. --}}
@extends('layouts.app')

@section('title', __('exams.marks_title').' · '.$analysis->name)

@section('content')
    <x-page-header :title="__('exams.marks_title')" :back="route('exams.show', $analysis)" :back-label="$analysis->name" :description="$analysis->schoolClass?->name.' · '.$analysis->learningArea?->name.' · '.__('exams.out_of', ['marks' => $analysis->totalMarks() + 0])" />

    <p class="small text-muted">{{ __('exams.marks_help') }}</p>
    @if ($analysis->assessment)
        <p class="small"><a href="{{ route('assessments.show', $analysis->assessment) }}">{{ __('exams.totals_only') }}</a></p>
    @endif

    <x-safe-form :action="route('exams.marks.update', $analysis)" method="PUT">
        <x-field-error for="marks" class="d-block mb-2" />
        <div class="teos-grid-scroll" tabindex="0" role="region" aria-label="{{ __('exams.marks_title') }}">
            <table class="table teos-exam-grid align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">{{ __('attendance.print.name') }}</th>
                        @foreach ($analysis->questions as $question)
                            <th scope="col" class="text-center" title="{{ $question->text }}">Q{{ $question->number }}<span class="d-block small text-muted">/{{ $question->marks + 0 }}</span></th>
                        @endforeach
                        <th scope="col" class="text-end">{{ __('exams.learner_total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($codes as $code => $learnerId)
                        <tr>
                            <th scope="row">{{ $names[$code] ?? $code }}</th>
                            @foreach ($analysis->questions as $question)
                                @php $value = $values[$learnerId][$question->id] ?? null; @endphp
                                <td>
                                    <input type="text" inputmode="decimal" autocomplete="off" class="form-control form-control-sm teos-exam-mark"
                                        name="marks[{{ $learnerId }}][{{ $question->id }}]" value="{{ $value !== null ? $value + 0 : '' }}"
                                        aria-label="{{ ($names[$code] ?? $code).', '.__('exams.question').' '.$question->number }}">
                                    <x-field-error :for="'marks.'.$learnerId.'.'.$question->id" class="d-block" />
                                </td>
                            @endforeach
                            <td class="text-end teos-num">{{ $rows[$learnerId]['total'] !== null ? $rows[$learnerId]['total'] + 0 : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="teos-sticky-actions d-grid mt-3"><x-button size="lg">{{ __('exams.save_marks') }}</x-button></div>
    </x-safe-form>
@endsection
