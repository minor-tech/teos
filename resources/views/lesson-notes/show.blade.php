{{-- resources/views/lesson-notes/show.blade.php --}}
{{-- One set of lesson notes. While AI writes: a waiting state that reloads. The owner edits in a simple rich-text editor
     (bold, italic, heading, lists; a plain text box without JavaScript), shares it, prints, generates again with other
     preferences (as new notes) or deletes it. Colleagues read a shared note. "AI-drafted" until the owner saves an edit. --}}
@extends('layouts.app')

@section('title', $note->topic)

@section('content')
    <div class="teos-narrow">
        <x-page-header
            :title="$note->topic"
            :back="route('lesson-notes.index', $isOwner ? [] : ['scope' => 'shared'])"
            :back-label="__('lesson_notes.back')"
            :description="collect([$note->learningArea?->name, $note->subStrand ? $note->subStrand->number.' '.$note->subStrand->name : null, $note->schoolClass?->name])->filter()->implode(' · ')"
        />

        @if ($note->status === 'generating')
            <div data-teos-scan-poll="{{ route('lesson-notes.status', $note) }}">
                <x-loading :label="__('lesson_notes.generating')" />
            </div>
        @else
            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                @if ($note->ai_drafted && $note->status === 'ready')
                    <span class="teos-ai-badge">{{ __('lesson_notes.ai_drafted') }}</span>
                @elseif ($note->status === 'ready')
                    <span class="small"><x-icon name="check" :size="16" /> {{ __('lesson_notes.edited') }}</span>
                @endif
                @if ($note->from_material)
                    <span class="small text-muted">{{ __('lesson_notes.from_material') }}</span>
                @endif
            </div>

            @if ($note->status === 'failed')
                <x-alert type="warning">{{ __('lesson_notes.failed', ['message' => $note->error]) }}</x-alert>
            @endif

            @if ($isOwner)
                @if ($note->material_names)
                    <p class="small text-muted">{{ $note->materials_deleted_at ? __('lesson_notes.material_deleted') : __('lesson_notes.material_kept', ['files' => implode(', ', $note->material_names)]) }}</p>
                @endif

                <x-safe-form :action="route('lesson-notes.update', $note)" method="PUT" class="mb-4">
                    <x-input name="topic" :label="__('lesson_notes.topic')" :value="$note->topic" maxlength="200" required />

                    <div class="mb-3 teos-editor" data-teos-editor>
                        <span class="form-label d-block" id="editor-label">{{ __('lesson_notes.edit') }}</span>
                        <div class="teos-editor-toolbar" role="toolbar" aria-label="{{ __('lesson_notes.toolbar.label') }}" hidden data-teos-editor-toolbar>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-command="bold" aria-label="{{ __('lesson_notes.toolbar.bold') }}"><strong>B</strong></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-command="italic" aria-label="{{ __('lesson_notes.toolbar.italic') }}"><em>I</em></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-command="heading" aria-label="{{ __('lesson_notes.toolbar.heading') }}">H</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-command="insertUnorderedList" aria-label="{{ __('lesson_notes.toolbar.bullets') }}">•</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-command="insertOrderedList" aria-label="{{ __('lesson_notes.toolbar.numbers') }}">1.</button>
                        </div>
                        <div class="teos-editor-area teos-note-body" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="editor-label" hidden data-teos-editor-area>{!! \App\Support\LessonNotes\LessonNoteHtml::clean((string) $note->content) !!}</div>
                        <textarea name="content" class="form-control teos-editor-source" rows="16" aria-labelledby="editor-label" data-teos-editor-source>{{ $note->content }}</textarea>
                        <x-field-error for="content" class="d-block" />
                    </div>

                    <x-checkbox name="shared" :checked="$note->shared" :label="__('lesson_notes.share')" />
                    <p class="form-text mt-n2 mb-3">{{ __('lesson_notes.share_help') }}</p>

                    <div class="teos-sticky-actions d-grid"><x-button size="lg">{{ __('lesson_notes.save') }}</x-button></div>
                </x-safe-form>

                @if ($note->status === 'ready')
                    <div class="d-grid mb-3"><x-button variant="outline-secondary" :href="route('lesson-notes.print', $note)"><x-icon name="print" :size="18" />{{ __('lesson_notes.print') }}</x-button></div>
                @endif

                <details class="teos-card mb-3">
                    <summary class="fw-semibold">{{ __('lesson_notes.again') }}</summary>
                    <p class="small text-muted mt-2">{{ __('lesson_notes.again_help') }}</p>
                    <x-safe-form :action="route('lesson-notes.again', $note)">
                        @include('lesson-notes.partials.preferences', ['preferences' => $preferences, 'idPrefix' => 'again'])
                        <x-field-error for="topic" class="d-block mb-2" />
                        <div class="d-grid"><x-button variant="outline-primary"><x-icon name="extract" :size="18" />{{ __('lesson_notes.again') }}</x-button></div>
                    </x-safe-form>
                </details>

                <x-safe-form :action="route('lesson-notes.destroy', $note)" method="DELETE" class="mt-4">
                    <p class="small text-muted">{{ __('lesson_notes.delete_help') }}</p>
                    <div class="d-grid d-sm-block"><x-button variant="outline-secondary">{{ __('lesson_notes.delete') }}</x-button></div>
                </x-safe-form>
            @else
                <p class="small text-muted">{{ __('lesson_notes.read_only', ['name' => $note->owner?->name]) }}</p>
                <article class="teos-card teos-note-body mb-3">{!! \App\Support\LessonNotes\LessonNoteHtml::clean((string) $note->content) !!}</article>
                <div class="d-grid"><x-button variant="outline-secondary" :href="route('lesson-notes.print', $note)"><x-icon name="print" :size="18" />{{ __('lesson_notes.print') }}</x-button></div>
            @endif
        @endif
    </div>
@endsection
