{{-- resources/views/records/homework/show.blade.php --}}
{{-- One homework: the class list is already there; tick only who didn't submit (search to find a name fast). --}}
@extends('layouts.app')

@section('title', $homework->title)

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$homework->title" :back="route('homework.index', ['class' => $homework->school_class_id])" :back-label="__('records.homework.title')"
            :description="$homework->schoolClass?->name.' · '.$homework->learningArea?->name.' · '.__('records.homework.due', ['date' => $homework->due_on->translatedFormat('D j M')])" />

        <x-safe-form :action="route('homework.misses', $homework)" method="PUT">
            <h2 class="h6 mb-1">{{ __('records.homework.missed_title') }}</h2>
            <p class="small text-muted">{{ __('records.homework.missed_help') }}</p>
            <input type="hidden" name="missed[]" value="">
            <div class="teos-check-list mb-3">
                @foreach ($learners as $learner)
                    <label class="teos-check-row">
                        <input class="form-check-input" type="checkbox" name="missed[]" value="{{ $learner->id }}" @checked(in_array($learner->id, $missed, true))>
                        <span>{{ $learner->full_name }} <span class="text-muted small">· {{ $learner->admission_number }}</span></span>
                    </label>
                @endforeach
            </div>
            <div class="teos-sticky-actions d-grid"><x-button>{{ __('records.homework.save_missed') }}</x-button></div>
        </x-safe-form>

        <x-safe-form :action="route('homework.destroy', $homework)" method="DELETE" class="mt-4">
            <div class="d-grid"><x-button variant="outline-secondary">{{ __('records.homework.delete') }}</x-button></div>
        </x-safe-form>
    </div>
@endsection
