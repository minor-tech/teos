{{-- resources/views/signup/school.blade.php --}}
@extends('layouts.app')

@section('title', __('signup.school_title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('signup.school_title') }}</h1>
        <p class="text-muted">{{ __('signup.school_intro') }}</p>

        {{-- Works without JavaScript (submits and reloads); with it, results appear while typing. --}}
        <form
            method="GET"
            action="{{ route('signup.school') }}"
            data-teos-school-search
            data-search-url="{{ route('signup.school.search') }}"
            data-msg-searching="{{ __('signup.searching') }}"
            data-msg-none="{{ __('signup.no_results') }}"
        >
            <x-select
                name="county"
                :label="__('signup.county')"
                :placeholder="__('signup.county_placeholder')"
                :options="array_combine($counties, $counties)"
                :selected="$county"
                required
            />
            <x-input
                name="q"
                type="search"
                :label="__('signup.search')"
                :help="__('signup.search_help')"
                :value="$term"
                autocomplete="off"
            />
            <noscript>
                <div class="d-grid mb-3">
                    <x-button variant="outline-primary">{{ __('signup.search_submit') }}</x-button>
                </div>
            </noscript>
        </form>

        <div class="teos-school-results" data-teos-school-results aria-live="polite">
            @foreach ($results as $school)
                @include('signup.partials.school-row', ['school' => $school])
            @endforeach

            @if ($searched && $results->isEmpty())
                <p class="text-muted" data-teos-no-results>{{ __('signup.no_results') }}</p>
            @endif
        </div>

        <template data-teos-school-row-template>
            @include('signup.partials.school-row', ['school' => null])
        </template>

        <div class="teos-empty-state mt-4">
            <p class="teos-empty-state-title">{{ __('signup.cant_find') }}</p>
            <div class="d-grid gap-2">
                <x-button
                    variant="outline-primary"
                    :href="route('signup.school.create', array_filter(['county' => $county, 'name' => $term]))"
                    data-teos-add-school
                >{{ __('signup.add_school') }}</x-button>
            </div>
        </div>

        <div class="teos-empty-state mt-3">
            <p class="teos-empty-state-title">{{ __('signup.own_title') }}</p>
            <p class="teos-empty-state-text">{{ __('signup.own_help') }}</p>
            <x-safe-form :action="route('signup.school.own')" data-teos-own-form>
                <input type="hidden" name="county" value="{{ $county }}" data-teos-own-county>
                <div class="d-grid">
                    <x-button variant="outline-secondary">{{ __('signup.own_submit') }}</x-button>
                </div>
            </x-safe-form>
        </div>
    </div>
@endsection
