{{-- resources/views/sba/index.blade.php --}}
{{-- One screen: for each class and learning area, how many learners are missing an SBA score before the KNEC deadline. --}}
@extends('layouts.app')

@section('title', __('sba.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('assessments.index') }}">{{ __('assessments.back') }}</a></p>
        <h1 class="teos-page-title">{{ __('sba.title') }}</h1>
        <p class="text-muted">{{ __('sba.intro') }}</p>

        @forelse ($subjects as $subject)
            <a href="{{ route('sba.show', [$subject['class'], $subject['area']]) }}" @class(['teos-list-row', 'teos-sba-late' => $subject['deadline']?->due_on->isPast() && ! $subject['done']])>
                <span class="d-flex justify-content-between align-items-start gap-2">
                    <span class="fw-semibold">{{ $subject['class']->name }} · {{ $subject['area']->name }}</span>
                    @if ($subject['uploaded'])
                        <span class="badge text-bg-success">{{ __('sba.upload.badge') }}</span>
                    @elseif ($subject['done'])
                        <span class="badge text-bg-success">{{ __('sba.all_in') }}</span>
                    @elseif ($subject['missing_count'] > 0)
                        <span class="badge text-bg-warning">{{ trans_choice('sba.missing_badge', $subject['missing_count'], ['count' => $subject['missing_count']]) }}</span>
                    @endif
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
                    <span class="small text-danger">{{ trans_choice('sba.more_needed', $subject['more_needed'], ['count' => $subject['more_needed']]) }}</span>
                @endif
            </a>
        @empty
            <x-empty-state :title="__('timetable.no_assignments')" :text="__('assessments.no_subjects_help')" />
        @endforelse
    </div>
@endsection
