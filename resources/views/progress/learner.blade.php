{{-- resources/views/progress/learner.blade.php --}}
{{-- One learner: attendance, levels per strand and marks over time (with the level bands) for the year. --}}
@extends('layouts.app')

@section('title', $learner->full_name)

@section('content')
    <x-page-header
        :title="$learner->full_name"
        :back="route('progress.index')"
        :back-label="__('progress.back')"
        :subtitle="$learner->admission_number.($learner->currentClass?->schoolClass ? ' · '.$learner->currentClass->schoolClass->name : '')"
    >
        <x-slot:actions>
            <x-button variant="outline-secondary" :href="route('progress.print', $learner)"><x-icon name="print" :size="18" />{{ __('progress.print') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    @include('progress.partials.record', ['screen' => true])
@endsection
