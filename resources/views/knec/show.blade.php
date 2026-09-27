{{-- resources/views/knec/show.blade.php --}}
{{-- One KNEC document for a teacher: its details, the PDF in the page (at ?page=N), and for a circular the SBA
     schedule saved from it. --}}
@extends('layouts.app')

@section('title', $document->title)

@section('content')
    <x-page-header :title="$document->title" :back="$backUrl" :back-label="__('knec.back')" />

    @include('knec.partials.facts')
    @include('knec.partials.viewer')

    @if ($document->isCircular())
        @include('knec.partials.schedule', ['entries' => $document->scheduleEntries, 'documentUrl' => route('knec-documents.show', $document)])
    @endif
@endsection
