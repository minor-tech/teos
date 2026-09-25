{{-- resources/views/progress/learner.blade.php --}}
{{-- One learner: levels per strand, marks over time and attendance for the year. --}}
@extends('layouts.app')

@section('title', $learner->full_name)

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('progress.index') }}">{{ __('progress.back') }}</a></p>
        <h1 class="teos-page-title mb-0">{{ $learner->full_name }}</h1>
        <p class="text-muted">{{ $learner->admission_number }}@if ($learner->currentClass?->schoolClass) · {{ $learner->currentClass->schoolClass->name }}@endif</p>

        @include('progress.partials.record')

        <div class="d-grid mt-3"><x-button variant="outline-primary" :href="route('progress.print', $learner)">{{ __('progress.print') }}</x-button></div>
    </div>
@endsection
