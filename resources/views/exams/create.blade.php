{{-- resources/views/exams/create.blade.php --}}
{{-- Start an exam analysis: class and learning area, name, date, photos of the paper and (optional) marking scheme.
     Without photos the teacher types the questions on the next page. --}}
@extends('layouts.app')

@section('title', __('exams.new'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('exams.new')" :back="route('exams.index')" :back-label="__('exams.back')" />

        @if ($subjects === [])
            <x-empty-state :title="__('timetable.no_assignments')" :text="__('assessments.no_subjects_help')" />
        @else
            <x-safe-form :action="route('exams.store')" enctype="multipart/form-data">
                <x-select name="subject" :label="__('assessments.subject')" :placeholder="__('learners.choose')" :options="$subjects" :selected="$subject ?: null" required />
                <x-input name="name" :label="__('exams.name')" :placeholder="__('exams.name_example')" maxlength="100" autocomplete="off" required />
                <x-input name="assessed_on" type="date" :label="__('assessments.date')" :value="now()->toDateString()" required />

                <div class="mb-3">
                    <label class="form-label" for="paper">{{ __('exams.paper') }}</label>
                    <input type="file" name="paper[]" id="paper" class="form-control" multiple accept="{{ $pdfReadable ? 'image/*,application/pdf' : 'image/*' }}" aria-describedby="paper-help">
                    <p class="form-text" id="paper-help">{{ __($pdfReadable ? 'exams.paper_help_pdf' : 'exams.paper_help', ['count' => $maxFiles]) }}</p>
                    <x-field-error for="paper" class="d-block" />
                </div>
                <div class="mb-3">
                    <label class="form-label" for="scheme">{{ __('exams.scheme') }}</label>
                    <input type="file" name="scheme[]" id="scheme" class="form-control" multiple accept="{{ $pdfReadable ? 'image/*,application/pdf' : 'image/*' }}" aria-describedby="scheme-help">
                    <p class="form-text" id="scheme-help">{{ __('exams.scheme_help') }}</p>
                    <x-field-error for="scheme" class="d-block" />
                </div>

                <p class="small text-muted">{{ __('exams.private') }}</p>
                <div class="d-grid"><x-button size="lg"><x-icon name="extract" :size="18" />{{ __('exams.start') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
