{{-- resources/views/admin/extractions/show.blade.php --}}
{{-- "Reading the circular…" (checks every few seconds), then the review of every schedule row read, on the shared
     review grid; or what went wrong, with "Try again" and "Add entries by hand". --}}
@extends('layouts.app')

@section('title', __('knec.extract.title'))

@section('content')
    @php $document = $extraction->document; @endphp

    @if ($extraction->status->inProgress())
        <div class="teos-narrow" data-teos-scan-poll="{{ route('admin.extractions.status', $extraction) }}">
            <x-page-header :title="__('knec.extract.reading_title')" :back="route('admin.knec-documents.show', $document)" :back-label="__('knec.back')" />
            <x-loading :label="__('knec.extract.reading_title')" />
            <p class="text-muted">{{ __('knec.extract.reading_help') }}</p>
            @if ($extraction->error)
                <p class="small">{{ $extraction->error }}</p>
            @endif
        </div>
    @elseif ($extraction->status === \App\Enums\ScanStatus::Failed)
        <div class="teos-narrow">
            <x-page-header :title="__('knec.extract.failed_title')" :back="route('admin.knec-documents.show', $document)" :back-label="__('knec.back')" />
            <x-alert type="warning">{{ $extraction->error ?: __('scans.errors.failed') }}</x-alert>
            <div class="d-grid gap-2">
                <x-safe-form :action="route('admin.extractions.retry', $extraction)">
                    <div class="d-grid"><x-button>{{ __('knec.extract.retry') }}</x-button></div>
                </x-safe-form>
                <x-button variant="outline-primary" :href="route('admin.sba-schedule.create', ['document' => $document->id])">{{ __('knec.extract.by_hand') }}</x-button>
            </div>
        </div>
    @elseif ($extraction->status === \App\Enums\ScanStatus::Ready)
        <x-page-header :title="__('knec.extract.review_title')" :back="route('admin.knec-documents.show', $document)" :back-label="__('knec.back')" :description="__('knec.extract.from_document', ['document' => $document->reference ?? $document->title])" />
        <p class="small text-muted">{{ __('knec.extract.review_help') }}</p>

        @if (($extraction->result['note'] ?? '') !== '')
            <x-alert type="info">{{ __('knec.extract.ai_note', ['note' => $extraction->result['note']]) }}</x-alert>
        @endif

        @if ($rows === [])
            <x-alert type="warning">{{ __('knec.extract.no_rows') }}</x-alert>
            <x-button variant="outline-primary" :href="route('admin.sba-schedule.create', ['document' => $document->id])">{{ __('knec.extract.by_hand') }}</x-button>
        @else
            <x-safe-form :action="route('admin.extractions.confirm', $extraction)">
                <x-field-error for="rows" class="d-block mb-2" />
                <x-review-summary :rows="$rows" :source="__('knec.extract.rows_source')" />
                <x-review-grid :columns="$columns" :rows="$rows" :line-label="__('knec.page_word')" />
                <div class="teos-sticky-actions d-grid"><x-button>{{ __('knec.extract.save') }}</x-button></div>
            </x-safe-form>
        @endif

        <x-safe-form :action="route('admin.extractions.destroy', $extraction)" method="DELETE" class="mt-2">
            <div class="d-grid"><x-button variant="outline-secondary">{{ __('knec.extract.discard') }}</x-button></div>
        </x-safe-form>
    @else
        <div class="teos-narrow">
            <x-page-header :title="__('knec.extract.title')" :back="route('admin.knec-documents.show', $document)" :back-label="__('knec.back')" />
            <x-empty-state icon="documents" :title="$extraction->status->label()">
                <div class="d-grid"><x-button variant="outline-primary" :href="route('admin.knec-documents.show', $document)">{{ __('knec.back') }}</x-button></div>
            </x-empty-state>
        </div>
    @endif
@endsection
