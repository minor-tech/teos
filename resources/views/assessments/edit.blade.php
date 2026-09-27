{{-- resources/views/assessments/edit.blade.php --}}
@extends('layouts.app')

@section('title', __('assessments.edit_title'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$assessment->name" :back="route('assessments.index')" :back-label="__('assessments.back')" :description="$assessment->subject()" />
        @include('assessments.partials.links', ['active' => 'edit'])

        <x-safe-form :action="route('assessments.update', $assessment)" method="PUT">
            <x-input name="name" :label="__('assessments.name')" :value="$assessment->name" maxlength="100" autocomplete="off" required />
            <div class="row g-2">
                <div class="col-6"><x-select name="type" :label="__('assessments.type')" :options="$types" :selected="$assessment->type->value" /></div>
                <div class="col-6"><x-input name="assessed_on" type="date" :label="__('assessments.date')" :value="$assessment->assessed_on->toDateString()" required /></div>
            </div>
            @include('assessments.partials.scoring', [
                'strands' => $strands,
                'selected' => $assessment->subStrands->modelKeys(),
                'outOf' => $assessment->out_of,
                'locked' => true,
                'scoring' => $assessment->scoring->value,
                'rubrics' => $rubrics + ($assessment->rubric ? [$assessment->rubric->id => $assessment->rubric->name] : []),
                'rubricId' => $assessment->rubric_id,
                'rubricLocked' => $hasResults,
            ])
            <div class="d-grid"><x-button>{{ __('assessments.save') }}</x-button></div>
        </x-safe-form>

        <x-safe-form :action="route('assessments.destroy', $assessment)" method="DELETE" class="mt-4">
            <p class="small text-muted">{{ $hasResults ? __('assessments.delete_with_results') : __('assessments.delete_help') }}</p>
            <div class="d-grid"><x-button variant="outline-secondary">{{ __('assessments.delete') }}</x-button></div>
        </x-safe-form>
    </div>
@endsection
