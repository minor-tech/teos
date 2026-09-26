{{-- resources/views/progress/print.blade.php --}}
{{-- A learner's record on A4, to print or save as PDF from the browser. --}}
@extends('layouts.print')

@section('title', __('progress.print_title', ['name' => $learner->full_name]))

@section('content')
    <div class="teos-no-print d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('progress.learner', $learner) }}" class="btn btn-outline-secondary btn-sm">{{ __('sba.back_subject') }}</a>
        <button type="button" class="btn btn-primary btn-sm" data-teos-print>{{ __('attendance.print.print') }}</button>
    </div>

    <h1 class="h5 mb-1">{{ $school?->name }}</h1>
    <p class="mb-3">
        <strong>{{ __('progress.print_title', ['name' => $learner->full_name]) }}</strong>
        · {{ $learner->admission_number }}
        @if ($learner->currentClass?->schoolClass)
            · {{ $learner->currentClass->schoolClass->name }}
        @endif
        · {{ __('progress.printed_on', ['date' => now()->translatedFormat('j F Y')]) }}
    </p>

    @include('progress.partials.record')
@endsection
