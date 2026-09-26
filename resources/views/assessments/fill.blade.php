{{-- resources/views/assessments/fill.blade.php --}}
{{-- Marks from paper: a photo of the mark sheet, a photo of each script cover, or the mark list file. --}}
@extends('layouts.app')

@section('title', __('assessments.fill.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('assessments.show', $assessment) }}">{{ __('assessments.fill.back') }}</a></p>
        <h1 class="teos-page-title mb-1">{{ __('assessments.fill.title') }}</h1>
        <p class="small text-muted">{{ $assessment->name }} · {{ $assessment->subject() }} · {{ __('assessments.out_of_short', ['out_of' => $assessment->out_of]) }}</p>

        <div class="d-grid gap-2 mb-4">
            <x-button :href="route('scans.create', ['kind' => 'mark_sheet', 'assessment' => $assessment->id])">{{ __('assessments.fill.mark_sheet') }}</x-button>
            <x-button variant="outline-primary" :href="route('scans.create', ['kind' => 'script_cover', 'assessment' => $assessment->id])">{{ __('assessments.fill.script_covers') }}</x-button>
        </div>

        <h2 class="h6">{{ __('assessments.fill.file_title') }}</h2>
        <x-safe-form :action="route('assessments.upload', $assessment)" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="field-file" class="form-label">{{ $pdfReadable ? __('assessments.fill.file_label_pdf') : __('assessments.fill.file_label') }}</label>
                <input type="file" name="file" id="field-file" accept="{{ $pdfReadable ? '.xlsx,.csv,.pdf' : '.xlsx,.csv' }}" required class="form-control">
                <x-field-error for="file" />
                <div class="form-text">{{ __('assessments.fill.file_help') }}</div>
            </div>
            <div class="d-grid"><x-button variant="outline-primary">{{ __('assessments.fill.read_file') }}</x-button></div>
        </x-safe-form>

        <p class="small text-muted mt-3">{{ __('assessments.fill.review_note') }}</p>
    </div>
@endsection
