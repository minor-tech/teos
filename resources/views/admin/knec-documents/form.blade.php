{{-- resources/views/admin/knec-documents/form.blade.php --}}
{{-- Add or correct a KNEC document: the details teachers see, the grades it applies to, and the PDF. --}}
@extends('layouts.app')

@section('title', $document ? __('knec.admin.edit') : __('knec.admin.add'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$document ? __('knec.admin.edit') : __('knec.admin.add')" :back="$document ? route('admin.knec-documents.show', $document) : route('admin.knec-documents.index')" :back-label="__('knec.back')" />

        <x-safe-form :action="$document ? route('admin.knec-documents.update', $document) : route('admin.knec-documents.store')" :method="$document ? 'PUT' : 'POST'" enctype="multipart/form-data">
            <x-input name="title" :label="__('knec.admin.field_title')" :value="$document?->title" maxlength="200" required />
            <x-select name="type" :label="__('knec.admin.type')" :options="$types" :selected="$document?->type->value ?? 'circular'" required />
            <x-input name="reference" :label="__('knec.admin.reference')" :help="__('knec.admin.reference_help')" :value="$document?->reference" maxlength="100" />
            <x-input name="issued_on" type="date" :label="__('knec.admin.issued_on')" :value="$document?->issued_on?->toDateString()" :max="now()->toDateString()" required />
            <x-input name="issuer" :label="__('knec.admin.issuer')" :value="$document?->issuer ?? 'KNEC'" maxlength="100" />

            <fieldset class="mb-3">
                <legend class="form-label mb-1">{{ __('knec.admin.grades') }}</legend>
                <x-field-error for="grades" class="d-block mb-2" />
                @foreach ($bands as $band)
                    <p class="teos-label mb-1">{{ $band->label() }}</p>
                    <div class="teos-chip-checks mb-2">
                        @foreach ($band->grades() as $grade)
                            <input type="checkbox" class="btn-check" name="grades[]" id="doc-grade-{{ $grade->value }}" value="{{ $grade->value }}" @checked(in_array($grade->value, $chosen, true))>
                            <label class="btn btn-sm btn-outline-primary" for="doc-grade-{{ $grade->value }}">{{ $grade->label() }}</label>
                        @endforeach
                    </div>
                @endforeach
                <p class="form-text">{{ __('knec.admin.grades_help') }}</p>
            </fieldset>

            <x-input name="source_url" type="url" inputmode="url" :label="__('knec.admin.source_url')" :help="__('knec.admin.source_help')" :value="$document?->source_url" maxlength="500" />
            <x-input name="file" type="file" accept="application/pdf,.pdf" :label="$document ? __('knec.admin.file_replace') : __('knec.admin.file')" :help="__('knec.admin.file_help')" :required="$document === null" />

            <div class="d-grid"><x-button>{{ __('knec.admin.save') }}</x-button></div>
        </x-safe-form>

        @if ($document)
            <x-safe-form :action="route('admin.knec-documents.destroy', $document)" method="DELETE" class="mt-4">
                <p class="small text-muted">{{ __('knec.admin.delete_help') }}</p>
                <div class="d-grid"><x-button variant="outline-danger">{{ __('knec.admin.delete') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
