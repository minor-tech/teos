{{-- resources/views/forms/print.blade.php --}}
{{-- Forms on A4 paper, one learner or a whole class ("Save as PDF" in the browser gives one file). An official template
     prints its page images with each mapped value in its place; otherwise the form's TEOS layout. Drafts carry a
     "DRAFT — not issued" mark. --}}
@extends('layouts.print')

@section('title', $title)
@section('body_class', 'is-portrait')

@section('content')
    <div class="teos-no-print d-flex flex-wrap gap-2 mb-3">
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.back') }}</a>
        <button type="button" class="btn btn-primary btn-sm" data-teos-print>{{ __('forms.print') }}</button>
    </div>

    @foreach ($renders as $render)
        @php $document = $render['document']; @endphp
        @if ($render['template'])
            @foreach ($render['template']->page_images ?? [] as $index => $path)
                <section class="teos-form-sheet is-official">
                    <img src="{{ route('forms.template-page', [$render['template'], $index + 1]) }}" alt="" class="teos-form-page-image">
                    @foreach ($render['placed'] as $field)
                        @continue($field['page'] !== $index + 1)
                        <span @class(['teos-form-placed', 'is-tick' => $field['kind'] === 'tick']) style="left: {{ $field['x'] }}%; top: {{ $field['y'] }}%; width: {{ $field['width'] }}%; height: {{ $field['height'] }}%">{{ $field['value'] }}</span>
                    @endforeach
                    @if (! $document->isLocked())
                        <span class="teos-form-watermark" aria-hidden="true">{{ __('forms.draft_watermark') }}</span>
                    @endif
                </section>
            @endforeach
        @else
            <section class="teos-form-sheet">
                @if (! $document->isLocked())
                    <span class="teos-form-watermark" aria-hidden="true">{{ __('forms.draft_watermark') }}</span>
                @endif
                @include('forms.layouts.'.$document->form_key, ['render' => $render, 'document' => $document, 'definition' => $render['definition'], 'auto' => $render['auto']])
                <p class="teos-form-footer">
                    {{ $document->issue_number ? __('forms.teos_footer', ['number' => $document->issue_number, 'date' => $document->issued_at?->translatedFormat('j F Y')]) : __('forms.teos_footer_draft') }}
                </p>
            </section>
        @endif
    @endforeach
@endsection
