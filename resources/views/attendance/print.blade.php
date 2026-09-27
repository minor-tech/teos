{{-- resources/views/attendance/print.blade.php --}}
{{-- The register on paper or as a PDF (the browser's "Save as PDF"): A4 landscape, looking like the paper book,
     with the filled-in header and the same four-week block as on screen. The header row repeats on every page
     and a learner's row never splits across pages. --}}
@extends('layouts.print')

@php
    $firstWeek = $grid['weeks'][0]['number'];
    $lastWeek = $grid['weeks'][count($grid['weeks']) - 1]['number'];
@endphp

@section('title', __('attendance.print.title', ['register' => $register->title(), 'from' => $firstWeek, 'to' => $lastWeek]))

@section('content')
    <div class="teos-no-print teos-print-bar">
        <a href="{{ route('attendance.show', $register->params(['block' => $grid['block']])) }}" class="btn btn-outline-secondary btn-sm"><x-icon name="back" :size="16" />{{ $register->title() }}</a>
        @if ($grid['block'] > 1)
            <a href="{{ route('attendance.print', $register->params(['block' => $grid['block'] - 1])) }}" class="btn btn-outline-secondary btn-sm" aria-label="{{ __('attendance.book.previous_weeks') }}"><x-icon name="back" :size="16" /></a>
        @endif
        <span class="small fw-semibold">{{ __('attendance.book.weeks', ['from' => $firstWeek, 'to' => $lastWeek]) }}</span>
        @if ($grid['block'] < $grid['blocks'])
            <a href="{{ route('attendance.print', $register->params(['block' => $grid['block'] + 1])) }}" class="btn btn-outline-secondary btn-sm" aria-label="{{ __('attendance.book.next_weeks') }}"><x-icon name="next" :size="16" /></a>
        @endif
        <button type="button" class="btn btn-primary btn-sm" data-teos-print><x-icon name="print" :size="16" />{{ __('attendance.print.button') }}</button>
        <a href="{{ route('attendance.export', $register->params(['block' => $grid['block']])) }}" class="btn btn-outline-primary btn-sm"><x-icon name="download" :size="16" />{{ __('attendance.print.export') }}</a>
        <p class="small text-muted w-100 mb-0">{{ __('attendance.print.pdf_help') }}</p>
    </div>

    <div class="teos-book-paper">
        @include('attendance.partials.book-head')
        @include('attendance.partials.book-grid', ['interactive' => false])
        <p class="teos-book-key">{{ __('attendance.book.key') }}</p>
    </div>
@endsection
