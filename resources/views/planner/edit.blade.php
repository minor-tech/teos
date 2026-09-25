{{-- resources/views/planner/edit.blade.php --}}
@extends('layouts.app')

@section('title', $task->title)

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('planner.index') }}">{{ __('planner.back') }}</a></p>
        <h1 class="teos-page-title">{{ __('planner.edit_title') }}</h1>

        <x-safe-form :action="route('planner.tasks.update', $task)" method="PUT">
            <x-input name="title" :label="__('planner.task_title')" :value="$task->title" maxlength="150" autocomplete="off" required />
            <div class="row g-2">
                <div class="col-7"><x-input name="due_on" type="date" :label="__('planner.due_on')" :value="$task->due_on->toDateString()" required /></div>
                <div class="col-5"><x-input name="due_time" type="time" :label="__('planner.due_time')" :value="$task->time()" /></div>
            </div>
            <x-textarea name="note" :label="__('planner.note')" :value="$task->note" rows="3" maxlength="1000" />
            @if ($classes !== [])
                <x-select name="school_class_id" :label="__('planner.class')" :placeholder="__('planner.no_class')" :options="$classes" :selected="$task->school_class_id" />
            @endif
            <x-select name="repeat" :label="__('planner.repeat_label')" :options="$repeats" :selected="$task->repeat->value" />
            <div class="d-grid"><x-button>{{ __('planner.save') }}</x-button></div>
        </x-safe-form>

        <x-safe-form :action="route('planner.tasks.destroy', $task)" method="DELETE" class="mt-4">
            <div class="d-grid"><x-button variant="outline-secondary">{{ __('planner.delete') }}</x-button></div>
        </x-safe-form>
    </div>
@endsection
