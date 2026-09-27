{{-- resources/views/knec/partials/viewer.blade.php --}}
{{-- The PDF in the browser's own viewer, opened at a page (#page=N), from 768px. Phones use the "Open full screen"
     and "Download" buttons above it (most phone browsers can't show a PDF inside a page); a larger browser that
     can't either gets the same choice inside the frame. --}}
<div class="teos-pdf d-none d-md-block" role="region" aria-label="{{ __('knec.viewer_label') }}">
    <object data="{{ $fileUrl }}#page={{ $page }}" type="application/pdf" class="teos-pdf-frame" aria-label="{{ $document->title }}">
        @include('knec.partials.viewer-card')
    </object>
</div>
