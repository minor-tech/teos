{{-- resources/views/knec/partials/document-row.blade.php --}}
{{-- One KNEC document in a list: a PDF tile, the title, type, reference, date and grades. Used by the
     teacher library and the super admin's list. --}}
<li>
    <a href="{{ $url }}" class="teos-knec-row">
        <span class="teos-knec-tile" aria-hidden="true"><x-icon name="pdf" :size="22" /></span>
        <span class="teos-knec-main">
            <span class="teos-knec-title">
                {{ $document->title }}
                @if ($isNew ?? false)
                    <span class="badge text-bg-primary ms-1">{{ __('knec.new') }}</span>
                @endif
            </span>
            <span class="teos-knec-meta">
                <span class="teos-chip">{{ $document->type->label() }}</span>
                @if ($document->reference)
                    <span class="text-break">{{ $document->reference }}</span>
                @endif
            </span>
            <span class="teos-knec-meta">
                <span>{{ __('knec.issued', ['date' => $document->issued_on->translatedFormat('j M Y')]) }}</span>
                <span>· {{ \App\Support\Knec\KnecLibrary::gradeText($documentGrades) }}</span>
                @isset($extra)
                    <span>· {{ $extra }}</span>
                @endisset
            </span>
        </span>
        <x-icon name="next" :size="18" class="teos-knec-chevron" />
    </a>
</li>
