{{-- resources/views/learners/form.blade.php --}}
@extends('layouts.app')

@section('title', $learner ? __('learners.edit_title', ['name' => $learner->full_name]) : __('learners.add'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ $learner ? __('learners.edit_title', ['name' => $learner->full_name]) : __('learners.add') }}</h1>

        <x-safe-form :action="$learner ? route('learners.update', $learner) : route('learners.store')" :method="$learner ? 'PUT' : 'POST'">
            <x-select name="class_id" :label="__('learners.class')" :placeholder="__('learners.choose')" :options="$classes" :selected="$selectedClass" required />
            <x-input name="admission_number" :label="__('learners.admission_number')" :value="$learner?->admission_number" maxlength="30" autocomplete="off" required />
            <x-input name="first_name" :label="__('learners.first_name')" :value="$learner?->first_name" maxlength="60" autocomplete="off" required />
            <x-input name="middle_name" :label="__('learners.middle_name')" :value="$learner?->middle_name" maxlength="60" autocomplete="off" />
            <x-input name="last_name" :label="__('learners.last_name')" :value="$learner?->last_name" maxlength="60" autocomplete="off" required />
            <x-select name="gender" :label="__('learners.gender_label')" :placeholder="__('learners.choose')" :options="$genders" :selected="$learner?->gender->value" required />

            @if ($learner)
                <x-select name="status" :label="__('learners.status_label')" :options="$statuses" :selected="$learner->status->value" required />
            @endif

            <div class="d-grid gap-2">
                <x-button>{{ __('learners.save') }}</x-button>
                <x-button variant="outline-secondary" :href="route('learners.index')">{{ __('learners.back') }}</x-button>
            </div>
        </x-safe-form>

        @if ($learner)
            <x-safe-form :action="route('learners.destroy', $learner)" method="DELETE" class="mt-4">
                <p class="text-muted small">{{ __('learners.delete_help') }}</p>
                <x-field-error for="learner" class="d-block mb-2" />
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('learners.delete') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
