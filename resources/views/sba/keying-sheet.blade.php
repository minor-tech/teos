{{-- resources/views/sba/keying-sheet.blade.php --}}
{{-- A class + learning area's SBA scores on paper, to key into the KNEC portal. PLACEHOLDER layout until the portal screens are checked. --}}
@extends('layouts.print')

@section('title', __('sba.keying.title', ['class' => $subject['class']->name, 'area' => $subject['area']->name]))

@section('content')
    <div class="teos-no-print d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('sba.show', [$subject['class'], $subject['area']]) }}" class="btn btn-outline-secondary btn-sm">{{ __('sba.back_subject') }}</a>
        <button type="button" class="btn btn-primary btn-sm" data-teos-print>{{ __('attendance.print.print') }}</button>
        <a href="{{ route('sba.export', [$subject['class'], $subject['area']]) }}" class="btn btn-outline-primary btn-sm">{{ __('sba.keying.export') }}</a>
    </div>

    <p class="teos-no-print small text-muted">{{ __('sba.keying.placeholder') }}</p>

    <h1 class="h5 mb-1">{{ $school?->name }}</h1>
    <p class="mb-2">
        <strong>{{ __('sba.keying.title', ['class' => $subject['class']->name, 'area' => $subject['area']->name]) }}</strong>
        @if ($subject['deadline'])
            · {{ $subject['deadline']->title }} ({{ __('sba.due_full', ['date' => $subject['deadline']->due_on->translatedFormat('j F Y')]) }})
        @endif
    </p>

    @if ($sheet['assessments']->isEmpty())
        <p>{{ __('sba.no_assessments') }}</p>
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
                            <td>{{ \App\Support\Assessment\KeyingSheet::text($sheet['cells'][$learner->id][$assessment->id]) }}</td>
                        @endforeach
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <p class="small mt-2">{{ __('sba.keying.legend') }}</p>
    @endif
@endsection
