{{-- resources/views/schools/join.blade.php --}}
{{-- A teacher in a personal workspace joins their real school: search, then confirm. Plain page loads. --}}
@extends('layouts.app')

@section('title', __('schools.join.join_title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('schools.join.join_title') }}</h1>
        <p class="text-muted">{{ __('schools.join.join_intro') }}</p>

        @if ($selected)
            <div class="card mb-4">
                <div class="card-body">
                    <p class="fw-semibold mb-1">{{ $selected->name }}</p>
                    <p class="text-muted small">{{ collect([$selected->sub_county, $selected->county])->filter()->implode(' · ') }}</p>
                    @if ($selected->status === \App\Enums\SchoolStatus::Claimed)
                        <x-alert type="info">{{ __('signup.school_managed') }}</x-alert>
                    @endif
                    <x-safe-form :action="route('school.join.store')">
                        <input type="hidden" name="school_id" value="{{ $selected->id }}">
                        <div class="d-grid">
                            <x-button>{{ __('schools.join.choose_confirm', ['school' => $selected->name]) }}</x-button>
                        </div>
                    </x-safe-form>
                </div>
            </div>
        @endif

        <form method="GET" action="{{ route('school.join') }}">
            <x-select name="county" :label="__('signup.county')" :placeholder="__('signup.county_placeholder')" :options="array_combine($counties, $counties)" :selected="$county" required />
            <x-input name="q" type="search" :label="__('signup.search')" :help="__('signup.search_help')" :value="$term" autocomplete="off" />
            <div class="d-grid mb-3">
                <x-button variant="outline-primary">{{ __('signup.search_submit') }}</x-button>
            </div>
        </form>

        <div class="teos-school-results">
            @foreach ($results as $school)
                @include('signup.partials.school-row', [
                    'school' => $school,
                    'url' => route('school.join', ['county' => $county, 'q' => $term, 'school' => $school->id]),
                ])
            @endforeach

            @if ($searched && $results->isEmpty())
                <p class="text-muted">{{ __('signup.no_results') }}</p>
            @endif
        </div>
    </div>
@endsection
