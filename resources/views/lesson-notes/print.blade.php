{{-- resources/views/lesson-notes/print.blade.php --}}
{{-- Lesson notes on A4 ("Save as PDF" in the browser gives the PDF): the curriculum line, the notes, and whether they
     are still AI-drafted. --}}
@extends('layouts.print')

@section('title', $note->topic)
@section('body_class', 'is-portrait')

@section('content')
    <div class="teos-no-print d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('lesson-notes.show', $note) }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.back') }}</a>
        <button type="button" class="btn btn-primary btn-sm" data-teos-print>{{ __('forms.print') }}</button>
    </div>

    <article class="teos-form-sheet teos-note-sheet">
        <header class="teos-form-title">
            <p class="teos-form-school">{{ collect([$note->learningArea?->name, $note->learningArea?->grade->label(), $note->subStrand ? $note->subStrand->number.' '.$note->subStrand->name : null])->filter()->implode(' · ') }}</p>
            <h1>{{ $note->topic }}</h1>
            @if ($note->ai_drafted)
                <p class="teos-form-kind">{{ __('lesson_notes.print_ai') }}</p>
            @endif
        </header>
        <div class="teos-note-body">{!! \App\Support\LessonNotes\LessonNoteHtml::clean((string) $note->content) !!}</div>
        <p class="teos-form-footer">{{ __('lesson_notes.print_footer', ['date' => $note->updated_at->translatedFormat('j F Y')]) }} · {{ $note->owner?->name }}</p>
    </article>
@endsection
