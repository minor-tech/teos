{{-- resources/views/learners/move.blade.php --}}
{{-- Pick a class, tick learners, choose where they go. --}}
@extends('layouts.app')

@section('title', __('learners.move.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('learners.index') }}">{{ __('learners.back_to_list') }}</a></p>
        <h1 class="teos-page-title">{{ __('learners.move.title') }}</h1>
        <p class="text-muted">{{ __('learners.move.intro') }}</p>

        <form method="GET" action="{{ route('learners.move') }}" class="mb-3">
            <x-select name="class" :label="__('learners.move.from')" :placeholder="__('learners.choose')" :options="$classes" :selected="$class?->id" />
            <div class="d-grid"><x-button variant="outline-primary">{{ __('learners.move.load') }}</x-button></div>
        </form>

        @if ($class)
            @if ($learners->isEmpty())
                <x-empty-state :title="__('learners.move.empty')" />
            @else
                <x-safe-form :action="route('learners.move.store')">
                    <fieldset class="mb-3">
                        <legend class="h6">{{ \App\Support\Learners\ManagedClasses::label($class) }}</legend>
                        <x-field-error for="learner_ids" class="d-block mb-2" />
                        @foreach ($learners as $learner)
                            <label class="teos-check-row">
                                <input class="form-check-input" type="checkbox" name="learner_ids[]" value="{{ $learner->id }}">
                                <span>{{ $learner->full_name }} <span class="text-muted small">· {{ $learner->admission_number }}</span></span>
                            </label>
                        @endforeach
                    </fieldset>

                    <x-select name="class_id" :label="__('learners.move.to')" :placeholder="__('learners.choose')" :options="array_diff_key($classes, [$class->id => true])" required />
                    <div class="teos-sticky-actions d-grid"><x-button>{{ __('learners.move.submit') }}</x-button></div>
                </x-safe-form>
            @endif
        @endif
    </div>
@endsection
