{{-- resources/views/admin/knec-documents/partials/extract-form.blade.php --}}
{{-- Start "Extract SBA schedule": the whole PDF (Claude reads PDFs) or photos of the schedule pages (any reader). --}}
@php
    $provider = \App\Services\Ai\AiProvider::current();
    $readsPdf = $provider->driver === 'anthropic';
@endphp
<x-safe-form :action="route('admin.knec-documents.extract', $document)" enctype="multipart/form-data">
    <x-field-error for="source" class="d-block mb-2" />
    <fieldset class="mb-3">
        <legend class="visually-hidden">{{ __('knec.extract.title') }}</legend>
        <div class="form-check mb-1">
            <input class="form-check-input" type="radio" name="source" id="extract-pdf" value="pdf" @checked($readsPdf) @disabled(! $readsPdf)>
            <label class="form-check-label fw-semibold" for="extract-pdf">{{ __('knec.extract.whole_pdf') }}</label>
        </div>
        <p class="form-text mt-0 mb-2">{{ __('knec.extract.whole_pdf_help', ['provider' => $provider->name]) }}</p>
        <div class="form-check mb-1">
            <input class="form-check-input" type="radio" name="source" id="extract-photos" value="photos" @checked(! $readsPdf)>
            <label class="form-check-label fw-semibold" for="extract-photos">{{ __('knec.extract.photos') }}</label>
        </div>
        <p class="form-text mt-0">{{ __('knec.extract.photos_help') }}</p>
    </fieldset>
    <div class="row g-2">
        <div class="col-md-8">
            <x-input name="photos[]" id="field-photos" type="file" accept="image/jpeg,image/png,image/webp" multiple :label="__('knec.extract.photos')" />
            <x-field-error for="photos" class="d-block" />
        </div>
        <div class="col-md-4">
            <x-input name="first_page" type="number" inputmode="numeric" min="1" max="999" value="1" :label="__('knec.extract.first_page')" />
        </div>
    </div>
    <div class="d-grid d-md-block"><x-button><x-icon name="extract" :size="18" />{{ __('knec.extract.button') }}</x-button></div>
</x-safe-form>
