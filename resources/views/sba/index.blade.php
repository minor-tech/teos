{{-- resources/views/sba/index.blade.php --}}
{{-- The SBA tracker: KNEC's SBA dates for the teacher's classes this year, one card per entry, class and learning
     area, filtered by status and grade; the once-only "match KNEC's learning areas" prompt; "Past years": earlier years'
     schedules (e.g. the 2024 circular), by year. --}}
@extends('layouts.app')

@section('title', __('sba.title'))

@section('content')
    <x-page-header :title="__('sba.title')" :back="route('assessments.index')" :back-label="__('assessments.back')" :description="__('sba.intro')" />

    @if ($unmatched > 0)
        <x-alert type="info">
            {{ trans_choice('sba.unmatched', $unmatched, ['count' => $unmatched]) }}
            <a href="{{ route('sba.links') }}" class="fw-semibold">{{ __('sba.unmatched_action') }}</a>
        </x-alert>
    @endif

    @if ($historyCount > 0)
        <nav class="teos-day-tabs mb-3" aria-label="{{ __('sba.years_label') }}">
            <a href="{{ route('sba.index') }}" @class(['btn btn-sm', 'btn-primary' => ! $past, 'btn-outline-primary' => $past]) @if (! $past) aria-current="page" @endif>{{ __('sba.this_year', ['year' => now()->year]) }}</a>
            <a href="{{ route('sba.index', ['view' => 'past']) }}" @class(['btn btn-sm', 'btn-primary' => $past, 'btn-outline-primary' => ! $past]) @if ($past) aria-current="page" @endif>{{ __('sba.past_years', ['count' => $historyCount]) }}</a>
        </nav>
    @endif

    @if ($past)
        <nav class="teos-sba-filters" aria-label="{{ __('sba.filter_grade') }}">
            <a href="{{ route('sba.index', ['view' => 'past']) }}" @if (! $allGrades) aria-current="page" @endif>{{ __('sba.past_your_grades') }}</a>
            <a href="{{ route('sba.index', ['view' => 'past', 'grades' => 'all']) }}" @if ($allGrades) aria-current="page" @endif>{{ __('sba.all_grades') }}</a>
        </nav>
        @if ($history->isEmpty())
            <p class="text-muted">
                {{ __('sba.past_none_for_you', ['grades' => collect($teacherGrades)->map(fn ($grade) => $grade->label())->implode(', ')]) }}
                <a href="{{ route('sba.index', ['view' => 'past', 'grades' => 'all']) }}">{{ __('sba.past_see_all') }}</a>
            </p>
        @else
            <p class="small text-muted">{{ $allGrades ? __('sba.past_all_intro') : __('sba.history_intro') }}</p>
        @endif
        @foreach ($history as $year => $entries)
            <section class="teos-section" aria-labelledby="year-{{ $year }}">
                <h2 id="year-{{ $year }}" class="teos-section-title">{{ $year }}</h2>
                <ul class="teos-schedule-list">
                    @foreach ($entries as $entry)
                        <li class="teos-schedule-item">
                            <div class="teos-schedule-head">
                                <span class="fw-semibold">@if ($entry->section)<span class="teos-num text-muted">{{ $entry->section }}</span>@endif {{ $entry->level_label }}</span>
                                <span class="teos-status teos-status-closed">{{ __('knec.closed') }}</span>
                            </div>
                            <p class="mb-1 small"><strong>{{ $entry->tool_type->label() }}</strong> · {{ $entry->areasText() }}</p>
                            <p class="mb-0 small teos-num">
                                {{ __('knec.schedule.dates', ['opens' => $entry->opens_on->translatedFormat('j M Y'), 'upload' => $entry->upload_by->translatedFormat('j M Y')]) }}
                                @include('sba.partials.source', ['entry' => $entry])
                            </p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    @else
        @if ($total === 0)
            <x-empty-state icon="sba" :title="__('sba.empty')" :text="__('sba.empty_help')" />
        @else
            <nav class="teos-sba-filters" aria-label="{{ __('sba.filter_label') }}">
                <a href="{{ route('sba.index', array_filter(['grade' => $grade?->value])) }}" @if (! $status) aria-current="page" @endif>{{ __('sba.filter_all', ['count' => $total]) }}</a>
                @foreach (\App\Enums\SbaStatus::cases() as $option)
                    @continue(($counts[$option->value] ?? 0) === 0)
                    <a href="{{ route('sba.index', array_filter(['status' => $option->value, 'grade' => $grade?->value], fn ($value) => $value !== null)) }}" @if ($status === $option) aria-current="page" @endif>{{ __('sba.filter_status', ['status' => $option->label(), 'count' => $counts[$option->value]]) }}</a>
                @endforeach
            </nav>

            @if (count($grades) > 1)
                <nav class="teos-sba-filters" aria-label="{{ __('sba.filter_grade') }}">
                    <a href="{{ route('sba.index', array_filter(['status' => $status?->value])) }}" @if (! $grade) aria-current="page" @endif>{{ __('sba.all_grades') }}</a>
                    @foreach ($grades as $option)
                        <a href="{{ route('sba.index', array_filter(['status' => $status?->value, 'grade' => $option->value], fn ($value) => $value !== null)) }}" @if ($grade === $option) aria-current="page" @endif>{{ $option->label() }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($cards === [])
                <p class="text-muted">{{ __('sba.none_in_filter') }}</p>
            @else
                <div class="teos-sba-grid">
                    @foreach ($cards as $card)
                        @include('sba.partials.card', ['card' => $card])
                    @endforeach
                </div>
            @endif
        @endif
    @endif
@endsection
