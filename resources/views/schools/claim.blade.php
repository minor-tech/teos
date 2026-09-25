{{-- resources/views/schools/claim.blade.php --}}
@extends('layouts.app')

@section('title', __('schools.claim.title', ['school' => $school->name]))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('schools.claim.title', ['school' => $school->name]) }}</h1>
        <p class="text-muted">{{ __('schools.claim.intro') }}</p>

        <x-safe-form :action="route('school.claim.store')">
            <x-select
                name="position"
                :label="__('schools.claim.position_label')"
                :placeholder="__('schools.claim.position_placeholder')"
                :options="$positions"
                required
            />
            <x-textarea name="note" :label="__('schools.claim.note')" :help="__('schools.claim.note_help')" maxlength="500" />

            <div class="d-grid">
                <x-button>{{ __('schools.claim.submit') }}</x-button>
            </div>
        </x-safe-form>
    </div>
@endsection
