{{-- resources/views/sba/keying-sheet.blade.php --}}
{{-- A tracker card's SBA scores on paper, to key into the KNEC portal. Levels as numbers with labels (4 EE … 1 BE)
     for grades on the 4-level scale. PLACEHOLDER layout until the portal screens are checked. --}}
@extends('layouts.print')

@php
    $entry = $card['entry'];
    $areaName = $card['area']?->name ?? __('sba.whole_class');
    $params = array_filter(['entry' => $entry->id, 'class' => $card['class']->id, 'area' => $card['area']?->id]);
@endphp

@section('title', __('sba.keying.title', ['class' => $card['class']->name, 'area' => $areaName]))

@section('content')
    <div class="teos-no-print d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('sba.show', $params) }}" class="btn btn-outline-secondary btn-sm">{{ __('sba.evidence.back') }}</a>
        <button type="button" class="btn btn-primary btn-sm" data-teos-print>{{ __('attendance.print.print') }}</button>
        <a href="{{ route('sba.export', $params) }}" class="btn btn-outline-primary btn-sm">{{ __('sba.keying.export') }}</a>
    </div>

    <p class="teos-no-print small text-muted">{{ __('sba.keying.placeholder') }}</p>

    <h1 class="h5 mb-1">{{ $school?->name }}</h1>
    <p class="mb-2">
        <strong>{{ __('sba.keying.title', ['class' => $card['class']->name, 'area' => $areaName]) }}</strong>
        · {{ $entry->tool_type->label() }} ({{ __('sba.upload_by', ['date' => $entry->upload_by->translatedFormat('j F Y')]) }})
        @if ($entry->document)
            · {{ $entry->document->citation() }}@if ($entry->page), p.{{ $entry->page }}@endif
        @endif
    </p>

    @if ($sheet['assessments']->isEmpty())
        <p>{{ __('sba.detail.no_assessment') }}</p>
    @else
        <div class="teos-print-scroll" tabindex="0" role="region" aria-label="{{ __('ui.table') }}">
        <table class="teos-print-table">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">{{ __('learners.admission_number') }}</th>
                    <th scope="col">{{ __('sba.keying.name') }}</th>
                    @foreach ($sheet['assessments'] as $assessment)
                        <th scope="col">{{ $assessment->name }}</th>
                    @endforeach
                    <th scope="col">{{ __('sba.keying.keyed') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sheet['learners'] as $learner)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $learner->admission_number }}</td>
                        <td class="text-start">{{ $learner->full_name }}</td>
                        @foreach ($sheet['assessments'] as $assessment)
                            <td>{{ \App\Support\Assessment\KeyingSheet::text($sheet['cells'][$learner->id][$assessment->id], $sheet['numbered']) }}</td>
                        @endforeach
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <p class="small mt-2">{{ $sheet['numbered'] ? __('sba.keying.legend') : __('sba.keying.legend_plain') }}</p>
    @endif
@endsection
