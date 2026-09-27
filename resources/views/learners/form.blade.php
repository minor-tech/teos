{{-- resources/views/learners/form.blade.php --}}
@extends('layouts.app')

@section('title', $learner ? __('learners.edit_title', ['name' => $learner->full_name]) : __('learners.add'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$learner ? __('learners.edit_title', ['name' => $learner->full_name]) : __('learners.add')" />
        <x-safe-form :action="$learner ? route('learners.update', $learner) : route('learners.store')" :method="$learner ? 'PUT' : 'POST'">
            <x-select name="class_id" :label="__('learners.class')" :placeholder="__('learners.choose')" :options="$classes" :selected="$selectedClass" required />
            <x-input name="admission_number" :label="__('learners.admission_number')" :value="$learner?->admission_number" maxlength="30" autocomplete="off" required />
            <x-input name="first_name" :label="__('learners.first_name')" :value="$learner?->first_name" maxlength="60" autocomplete="off" required />
            <x-input name="middle_name" :label="__('learners.middle_name')" :value="$learner?->middle_name" maxlength="60" autocomplete="off" />
            <x-input name="last_name" :label="__('learners.last_name')" :value="$learner?->last_name" maxlength="60" autocomplete="off" required />
            <x-select name="gender" :label="__('learners.gender_label')" :placeholder="__('learners.choose')" :options="$genders" :selected="$learner?->gender->value" required />

            {{-- The record the official forms need: optional, seen only by the learner's teachers and school admins, never sent to AI. --}}
            <details class="teos-card mb-3" @if ($learner?->upi || $learner?->date_of_birth) open @endif>
                <summary class="fw-semibold">{{ __('learners.record.title') }}</summary>
                <p class="small text-muted mt-2">{{ __('learners.record.help') }}</p>
                <div class="row g-2">
                    <div class="col-sm-6"><x-input name="upi" :label="__('learners.record.upi')" :value="$learner?->upi" maxlength="30" autocomplete="off" /></div>
                    <div class="col-sm-6"><x-input name="date_of_birth" type="date" :label="__('learners.record.date_of_birth')" :value="$learner?->date_of_birth?->toDateString()" /></div>
                    <div class="col-sm-6"><x-input name="birth_certificate_number" :label="__('learners.record.birth_certificate_number')" :value="$learner?->birth_certificate_number" maxlength="30" autocomplete="off" /></div>
                    <div class="col-sm-6"><x-input name="assessment_number" :label="__('learners.record.assessment_number')" :value="$learner?->assessment_number" maxlength="30" autocomplete="off" /></div>
                    <div class="col-sm-6"><x-input name="kpsea_index_number" :label="__('learners.record.kpsea_index_number')" :help="__('learners.record.kpsea_help')" :value="$learner?->kpsea_index_number" maxlength="30" autocomplete="off" /></div>
                    <div class="col-sm-6"><x-input name="admitted_on" type="date" :label="__('learners.record.admitted_on')" :value="$learner?->admitted_on?->toDateString()" /></div>
                    <div class="col-sm-6"><x-select name="admitted_grade" :label="__('learners.record.admitted_grade')" :options="$gradeOptions" placeholder="—" :selected="$learner?->admitted_grade?->value" /></div>
                    <div class="col-sm-6"><x-input name="left_on" type="date" :label="__('learners.record.left_on')" :value="$learner?->left_on?->toDateString()" /></div>
                    <div class="col-sm-6"><x-select name="left_grade" :label="__('learners.record.left_grade')" :options="$gradeOptions" placeholder="—" :selected="$learner?->left_grade?->value" /></div>
                    <div class="col-sm-6"><x-input name="guardian_name" :label="__('learners.record.guardian_name')" :value="$learner?->guardian_name" maxlength="120" autocomplete="off" /></div>
                    <div class="col-sm-6"><x-input name="guardian_phone" type="tel" inputmode="tel" :label="__('learners.record.guardian_phone')" :value="$learner?->guardian_phone" maxlength="20" autocomplete="off" /></div>
                </div>
            </details>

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
