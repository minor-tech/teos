{{-- resources/views/admin/sba-schedule/form.blade.php --}}
{{-- Add an SBA schedule entry by hand from a circular (the fast fallback to extraction), or correct one. --}}
@extends('layouts.app')

@section('title', $entry ? __('knec.schedule.edit') : __('knec.schedule.add'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$entry ? __('knec.schedule.edit') : __('knec.schedule.add')" :back="route('admin.sba-schedule.index')" :back-label="__('knec.schedule.title')" />
        <p class="small text-muted">{{ __('knec.schedule.source_note') }}</p>

        <x-safe-form :action="$entry ? route('admin.sba-schedule.update', $entry) : route('admin.sba-schedule.store')" :method="$entry ? 'PUT' : 'POST'">
            <x-select name="knec_document_id" :label="__('knec.schedule.document')" :options="$documents" :placeholder="__('knec.schedule.no_document')" :selected="$documentId" />
            <div class="row g-2">
                <div class="col-6"><x-input name="section" :label="__('knec.schedule.section')" :help="__('knec.schedule.section_help')" :value="$entry?->section" maxlength="10" /></div>
                <div class="col-6"><x-input name="page" type="number" inputmode="numeric" min="1" max="999" :label="__('knec.schedule.page')" :value="$entry?->page" /></div>
            </div>
            <x-input name="level_label" :label="__('knec.schedule.level')" :help="__('knec.schedule.level_help')" :value="$entry?->level_label" maxlength="120" required />

            <fieldset class="mb-3">
                <legend class="form-label mb-1">{{ __('knec.schedule.grades') }}</legend>
                <x-field-error for="grades" class="d-block mb-2" />
                @foreach ($bands as $band)
                    <p class="teos-label mb-1">{{ $band->label() }}</p>
                    <div class="teos-chip-checks mb-2">
                        @foreach ($band->grades() as $grade)
                            <input type="checkbox" class="btn-check" name="grades[]" id="entry-grade-{{ $grade->value }}" value="{{ $grade->value }}" @checked(in_array($grade->value, array_map('intval', $entry?->grades ?? []), true))>
                            <label class="btn btn-sm btn-outline-primary" for="entry-grade-{{ $grade->value }}">{{ $grade->label() }}</label>
                        @endforeach
                    </div>
                @endforeach
                <p class="form-text">{{ __('knec.schedule.grades_help') }}</p>
            </fieldset>

            <x-select name="tool_type" :label="__('knec.schedule.tool_type')" :options="$tools" :selected="$entry?->tool_type->value" required />
            <x-textarea name="learning_areas" :label="__('knec.schedule.learning_areas')" :help="__('knec.schedule.learning_areas_help')" :value="implode(PHP_EOL, $entry?->learning_areas ?? [])" rows="4" />
            <x-textarea name="learner_variants" :label="__('knec.schedule.variants')" :help="__('knec.schedule.variants_help')" :value="implode(PHP_EOL, $entry?->learner_variants ?? [])" rows="3" />
            <div class="row g-2">
                <div class="col-6"><x-input name="opens_on" type="date" :label="__('knec.schedule.opens_on')" :value="$entry?->opens_on?->toDateString()" required /></div>
                <div class="col-6"><x-input name="upload_by" type="date" :label="__('knec.schedule.upload_by')" :value="$entry?->upload_by?->toDateString()" required /></div>
            </div>
            <x-textarea name="notes" :label="__('knec.schedule.notes')" :value="$entry?->notes" rows="2" maxlength="1000" />

            <div class="d-grid"><x-button>{{ __('knec.schedule.save') }}</x-button></div>
        </x-safe-form>

        @if ($entry)
            <x-safe-form :action="route('admin.sba-schedule.destroy', $entry)" method="DELETE" class="mt-3">
                <div class="d-grid"><x-button variant="outline-danger">{{ __('knec.schedule.delete') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
