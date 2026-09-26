{{-- resources/views/sba/index.blade.php --}}
{{-- One screen: for each class and learning area, how complete SBA is (a bar), who is missing scores, and the
     KNEC deadline that applies. Late ones stand out. --}}
@extends('layouts.app')

@section('title', __('sba.title'))

@section('content')
    <x-page-header :title="__('sba.title')" :back="route('assessments.index')" :back-label="__('assessments.back')" :description="__('sba.intro')" />

    @if ($subjects === [])
        <x-empty-state icon="sba" :title="__('timetable.no_assignments')" :text="__('assessments.no_subjects_help')" />
    @else
        <div class="teos-class-grid">
            @foreach ($subjects as $subject)
                @php
                    $total = $subject['learners']->count();
                    $complete = max(0, $total - $subject['missing_count']);
                    $percent = $total > 0 ? (int) round($complete / $total * 100) : 0;
                    $late = $subject['deadline']?->due_on->isPast() && ! $subject['done'];
                @endphp
                <a href="{{ route('sba.show', [$subject['class'], $subject['area']]) }}" @class(['teos-class-card teos-sba-card', 'teos-sba-late' => $late])>
                    <span class="teos-class-card-head">
                        <span class="teos-card-title">{{ $subject['class']->name }} · {{ $subject['area']->name }}</span>
                        @if ($subject['uploaded'])
                            <span class="badge text-bg-success">{{ __('sba.upload.badge') }}</span>
                        @elseif ($subject['done'])
                            <span class="badge text-bg-success">{{ __('sba.all_in') }}</span>
                        @elseif ($subject['missing_count'] > 0)
                            <span class="badge text-bg-warning">{{ trans_choice('sba.missing_badge', $subject['missing_count'], ['count' => $subject['missing_count']]) }}</span>
                        @endif
                    </span>

                    <span class="teos-sba-progress">
                        <span class="d-flex justify-content-between small">
                            <span class="text-muted">{{ __('sba.complete_line', ['done' => $complete, 'total' => $total]) }}</span>
                            <span class="fw-semibold teos-num">{{ $percent }}%</span>
                        </span>
                        <span class="progress" role="progressbar" aria-label="{{ __('sba.complete_line', ['done' => $complete, 'total' => $total]) }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                            <span @class(['progress-bar', 'bg-success' => $subject['done']]) style="width: {{ $percent }}%"></span>
                        </span>
                    </span>

                    <span class="small text-muted">
                        {{ trans_choice('sba.assessments_count', $subject['assessments']->count(), ['count' => $subject['assessments']->count()]) }}
                        @if ($subject['deadline'])
                            · {{ __('sba.due', ['date' => $subject['deadline']->due_on->translatedFormat('j M'), 'title' => $subject['deadline']->title]) }}
                        @else
                            · {{ __('sba.no_deadline') }}
                        @endif
                    </span>
                    @if ($subject['more_needed'] > 0)
                        <span class="small text-danger fw-semibold">{{ trans_choice('sba.more_needed', $subject['more_needed'], ['count' => $subject['more_needed']]) }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
@endsection
