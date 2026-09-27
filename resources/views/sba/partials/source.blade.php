{{-- resources/views/sba/partials/source.blade.php --}}
{{-- Where an SBA date comes from: "KNEC circular KNEC/GEN/TD/CIR/CBA/2024/001, p.3", opening the document at that page. --}}
@if ($entry->document)
    ·
    <a href="{{ route('knec-documents.show', array_filter(['document' => $entry->document->id, 'page' => $entry->page])) }}">{{ $entry->page
        ? __('sba.source', ['citation' => $entry->document->citation(), 'page' => $entry->page])
        : __('sba.source_no_page', ['citation' => $entry->document->citation()]) }}</a>
@endif
