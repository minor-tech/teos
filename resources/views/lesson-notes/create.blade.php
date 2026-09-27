{{-- resources/views/lesson-notes/create.blade.php --}}
{{-- Generate lesson notes: pick the class and learning area (the page reloads with its strands), then the sub-strand,
     the topic, optional material, and the remembered preferences. --}}
@extends('layouts.app')

@section('title', __('lesson_notes.new'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('lesson_notes.new')" :back="route('lesson-notes.index')" :back-label="__('lesson_notes.back')" />

        @if ($subjects === [])
            <x-empty-state :title="__('timetable.no_assignments')" :text="__('assessments.no_subjects_help')">
                <div class="d-grid"><x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button></div>
            </x-empty-state>
        @else
            <form method="GET" action="{{ route('lesson-notes.create') }}" class="mb-3">
                <x-select name="subject" :label="__('lesson_notes.subject')" :placeholder="__('learners.choose')" :options="$subjects" :selected="$subject" data-teos-submit-on-change />
                <noscript><div class="d-grid"><x-button variant="outline-primary">{{ __('learners.move.load') }}</x-button></div></noscript>
            </form>

            @if ($subject)
                <x-safe-form :action="route('lesson-notes.store')" enctype="multipart/form-data">
                    <input type="hidden" name="subject" value="{{ $subject }}">
                    <x-field-error for="subject" class="d-block mb-2" />

                    @if ($strands->isEmpty())
                        <p class="small text-muted">{{ __('lesson_notes.no_strands') }}</p>
                    @else
                        <div class="mb-3">
                            <label class="form-label" for="sub-strand">{{ __('lesson_notes.sub_strand') }}</label>
                            <select name="sub_strand_id" id="sub-strand" class="form-select">
                                <option value="">{{ __('lesson_notes.any_sub_strand') }}</option>
                                @foreach ($strands as $strand)
                                    <optgroup label="{{ $strand->number }} {{ $strand->name }}">
                                        @foreach ($strand->subStrands as $sub)
                                            <option value="{{ $sub->id }}">{{ $sub->number }} {{ $sub->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <x-field-error for="sub_strand_id" class="d-block" />
                        </div>
                    @endif

                    <x-input name="topic" :label="__('lesson_notes.topic')" :placeholder="__('lesson_notes.topic_example')" maxlength="200" autocomplete="off" required />

                    <div class="mb-3">
                        <label class="form-label" for="material">{{ __('lesson_notes.material') }}</label>
                        <input type="file" name="material[]" id="material" class="form-control" multiple accept="{{ $pdfReadable ? 'image/*,application/pdf' : 'image/*' }}" aria-describedby="material-help">
                        <p class="form-text" id="material-help">{{ __($pdfReadable ? 'lesson_notes.material_help_pdf' : 'lesson_notes.material_help', ['count' => $maxFiles]) }}</p>
                        <x-field-error for="material" class="d-block" />
                    </div>

                    @include('lesson-notes.partials.preferences', ['preferences' => $preferences, 'idPrefix' => 'pref'])

                    <p class="small text-muted">{{ __('lesson_notes.no_learner_data') }}</p>
                    <div class="d-grid"><x-button size="lg"><x-icon name="extract" :size="18" />{{ __('lesson_notes.generate') }}</x-button></div>
                </x-safe-form>
            @endif
        @endif
    </div>
@endsection
