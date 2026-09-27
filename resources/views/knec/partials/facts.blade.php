{{-- resources/views/knec/partials/facts.blade.php --}}
{{-- A KNEC document's details and the buttons to open, download or see the official source. --}}
<div class="teos-knec-facts">
    <span class="teos-chip">{{ $document->type->label() }}</span>
    <span>{{ $document->issuer }}</span>
    @if ($document->reference)
        <span class="text-break">{{ __('knec.reference', ['reference' => $document->reference]) }}</span>
    @endif
    <span>{{ __('knec.issued', ['date' => $document->issued_on->translatedFormat('j F Y')]) }}</span>
    <span>{{ \App\Support\Knec\KnecLibrary::gradeText($grades) }}</span>
    @if ($document->pages)
        <span>{{ trans_choice('knec.pages', $document->pages, ['count' => $document->pages]) }}</span>
    @endif
    <span>{{ __('knec.size', ['size' => number_format($document->file_size / 1048576, 1)]) }}</span>
</div>

<div class="teos-knec-actions">
    <a class="btn btn-primary" href="{{ $fileUrl }}#page={{ $page }}" target="_blank" rel="noopener"><x-icon name="external" :size="18" />{{ __('knec.open_full') }}</a>
    <a class="btn btn-outline-secondary" href="{{ $fileUrl }}?download=1"><x-icon name="download" :size="18" />{{ __('knec.download') }}</a>
    @if ($document->source_url)
        <a class="btn btn-ghost" href="{{ $document->source_url }}" target="_blank" rel="noopener noreferrer"><x-icon name="portal" :size="18" />{{ __('knec.source') }}</a>
    @endif
</div>
