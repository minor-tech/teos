{{-- resources/views/learners/promote.blade.php --}}
{{-- End of year: a class goes up one grade. Everyone is ticked; untick anyone repeating. --}}
@extends('layouts.app')

@section('title', __('learners.promote.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('learners.index') }}">{{ __('learners.back_to_list') }}</a></p>
        <h1 class="teos-page-title">{{ __('learners.promote.title') }}</h1>
        <p class="text-muted">{{ __('learners.promote.intro') }}</p>

        <form method="GET" action="{{ route('learners.promote') }}" class="mb-3">
            <x-select name="class" :label="__('learners.promote.class')" :placeholder="__('learners.choose')" :options="$classes" :selected="$class?->id" />
            <div class="d-grid"><x-button variant="outline-primary">{{ __('learners.move.load') }}</x-button></div>
        </form>

        @if ($class)
            @if ($learners->isEmpty())
                <x-empty-state :title="__('learners.move.empty')" />
            @else
                <x-safe-form :action="route('learners.promote.store', $class)">
                    <fieldset class="mb-3">
                        <legend class="h6">{{ \App\Support\Learners\ManagedClasses::label($class) }}</legend>
                        <x-field-error for="learner_ids" class="d-block mb-2" />
                        @foreach ($learners as $learner)
                            <label class="teos-check-row">
                                <input class="form-check-input" type="checkbox" name="learner_ids[]" value="{{ $learner->id }}" checked>
                                <span>{{ $learner->full_name }} <span class="text-muted small">· {{ $learner->admission_number }}</span></span>
                            </label>
                        @endforeach
                    </fieldset>

                    @if ($targets['grade'] === null)
                        <x-alert type="info">{{ __('learners.promote.grade9_intro') }}</x-alert>
                        <div class="teos-sticky-actions d-grid"><x-button>{{ __('learners.promote.grade9_submit') }}</x-button></div>
                    @else
                        @php
                            $targetOptions = $targets['options'] + ($targets['new_label'] ? [\App\Actions\Learners\PromoteClass::NEW_CLASS => __('learners.promote.new_class', ['name' => $targets['new_label']])] : []);
                        @endphp
                        <x-select
                            name="target"
                            :label="__('learners.promote.to')"
                            :placeholder="__('learners.choose')"
                            :options="$targetOptions"
                            :selected="count($targetOptions) === 1 ? array_key_first($targetOptions) : null"
                            required
                        />
                        <div class="teos-sticky-actions d-grid"><x-button>{{ __('learners.promote.submit') }}</x-button></div>
                    @endif
                </x-safe-form>
            @endif
        @endif
    </div>
@endsection
