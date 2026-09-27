{{-- resources/views/knec/partials/viewer-card.blade.php --}}
{{-- Open the PDF full screen (at a page) or download it: on phones, and where the browser can't show it in the page. --}}
<div class="teos-pdf-fallback">
    <span class="teos-knec-tile" aria-hidden="true"><x-icon name="pdf" :size="28" /></span>
    <p class="mb-3">{{ __('knec.viewer_fallback') }}</p>
    <div class="d-grid gap-2">
        <a class="btn btn-primary" href="{{ $fileUrl }}#page={{ $page }}" target="_blank" rel="noopener">{{ $page > 1 ? __('knec.go_to_page', ['page' => $page]) : __('knec.open_full') }}</a>
        <a class="btn btn-outline-secondary" href="{{ $fileUrl }}?download=1">{{ __('knec.download') }}</a>
    </div>
</div>
