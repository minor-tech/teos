{{-- resources/views/admin/knec-documents/show.blade.php --}}
{{-- One KNEC document for the super admin: details, "Extract SBA schedule" on a circular (with earlier readings),
     the schedule entries saved from it, and the PDF. --}}
@extends('layouts.app')

@section('title', $document->title)

@section('content')
    <x-page-header :title="$document->title" :back="route('admin.knec-documents.index')" :back-label="__('knec.back')" :compact-actions="true">
        <x-slot:actions>
            <x-button variant="outline-secondary" size="sm" :href="route('admin.knec-documents.edit', $document)"><x-icon name="edit" :size="18" />{{ __('knec.admin.edit') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    @include('knec.partials.facts')

    @if ($document->isCircular())
        <section class="teos-card mb-4" aria-labelledby="extract-title">
            <h2 id="extract-title" class="teos-card-title mb-1">{{ __('knec.extract.title') }}</h2>
            <p class="small text-muted">{{ __('knec.extract.intro') }}</p>
            <p class="small">{{ __('knec.admin.no_learner_data') }}</p>
            @include('admin.knec-documents.partials.extract-form')

            @if ($extractions->isNotEmpty())
                <h3 class="h6 mt-3">{{ __('knec.extract.history') }}</h3>
                <ul class="list-unstyled small mb-0">
                    @foreach ($extractions as $extraction)
                        <li><a href="{{ route('admin.extractions.show', $extraction) }}">{{ $extraction->created_at->translatedFormat('j M Y, H:i') }}</a> · {{ $extraction->status->label() }}</li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    @include('knec.partials.viewer')

    @if ($document->isCircular())
        @include('knec.partials.schedule', ['entries' => $document->scheduleEntries, 'documentUrl' => route('admin.knec-documents.show', $document)])
        <div class="d-grid d-md-block mt-2"><x-button variant="outline-primary" :href="route('admin.sba-schedule.create', ['document' => $document->id])"><x-icon name="plus" :size="18" />{{ __('knec.schedule.add') }}</x-button></div>
    @endif
@endsection
