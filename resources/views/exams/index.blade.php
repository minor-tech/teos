{{-- resources/views/exams/index.blade.php --}}
{{-- The performance tracker: the teacher's analysed exams, newest first, with where each stands. --}}
@extends('layouts.app')

@section('title', __('exams.title'))

@section('content')
    <x-page-header :title="__('exams.title')" :description="__('exams.intro')" :back="route('assessments.index')" :back-label="__('assessments.back')" />

    @if (! $hasSubjects)
        <x-empty-state :title="__('timetable.no_assignments')" :text="__('assessments.no_subjects_help')">
            <div class="d-grid"><x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button></div>
        </x-empty-state>
    @else
        <div class="d-grid d-sm-block mb-3"><x-button :href="route('exams.create')"><x-icon name="plus" :size="18" />{{ __('exams.new') }}</x-button></div>

        @if ($exams->isEmpty())
            <x-empty-state icon="chart-bar" :title="__('exams.empty')" :text="__('exams.empty_help')" />
        @else
            <ul class="teos-rows">
                @foreach ($exams as $exam)
                    <li>
                        <a href="{{ route('exams.show', $exam) }}" class="teos-rows-item">
                            <span class="teos-rows-main">
                                <span class="teos-rows-title">{{ $exam->name }}</span>
                                <span class="teos-rows-meta">{{ $exam->schoolClass?->name }} · {{ $exam->learningArea?->name }} · {{ $exam->assessed_on->translatedFormat('j M Y') }}</span>
                            </span>
                            <span @class(['teos-status', 'teos-status-uploaded' => $exam->status === 'ready', 'teos-status-scoring' => $exam->status !== 'ready'])>{{ __('exams.status.'.$exam->status) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3">{{ $exams->onEachSide(1)->links() }}</div>
        @endif
    @endif
@endsection
