{{-- resources/views/signup/school-create.blade.php --}}
@extends('layouts.app')

@section('title', __('signup.create_title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('signup.create_title') }}</h1>

        @if ($suggestions->isNotEmpty())
            <div class="mb-4">
                <p class="fw-semibold">{{ $blocked ? __('signup.school_exists_intro') : __('signup.school_similar_intro') }}</p>
                <div class="teos-school-results">
                    @foreach ($suggestions as $school)
                        @include('signup.partials.school-row', ['school' => $school])
                    @endforeach
                </div>
            </div>
        @else
            <p class="text-muted">{{ __('signup.create_intro') }}</p>
        @endif

        @unless ($blocked)
            <x-safe-form :action="route('signup.school.store')">
                @if ($suggestions->isNotEmpty())
                    <input type="hidden" name="confirm_new" value="1">
                @endif

                <x-input name="name" :label="__('signup.school_name')" :help="__('signup.school_name_help')" :value="$draft['name']" required />
                <x-select
                    name="county"
                    :label="__('signup.county')"
                    :placeholder="__('signup.county_placeholder')"
                    :options="array_combine($counties, $counties)"
                    :selected="$draft['county']"
                    required
                />
                <x-input name="sub_county" :label="__('signup.sub_county')" :value="$draft['sub_county']" />
                <x-select
                    name="type"
                    :label="__('signup.type')"
                    :placeholder="__('signup.type_placeholder')"
                    :options="$types"
                    :selected="$draft['type']"
                    required
                />
                <x-input
                    name="knec_code"
                    :label="__('signup.knec_code')"
                    :help="__('signup.knec_code_help')"
                    :value="$draft['knec_code']"
                    autocapitalize="characters"
                />

                <div class="d-grid">
                    <x-button>{{ $suggestions->isNotEmpty() ? __('signup.school_different') : __('signup.create_submit') }}</x-button>
                </div>
            </x-safe-form>
        @endunless

        <p class="mt-4 text-center">
            <a href="{{ route('signup.school') }}">{{ __('signup.back_to_search') }}</a>
        </p>
    </div>
@endsection
