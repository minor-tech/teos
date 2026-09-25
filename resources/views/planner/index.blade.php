{{-- resources/views/planner/index.blade.php --}}
{{-- Add a task in seconds (only the title is needed), then the open tasks by when they're due. --}}
@extends('layouts.app')

@section('title', __('planner.title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('planner.title') }}</h1>
        @include('planner.partials.links', ['active' => 'index'])

        <x-safe-form :action="route('planner.tasks.store')" class="mb-4">
            <x-input name="title" :label="__('planner.new_task')" maxlength="150" autocomplete="off" required />
            <div class="row g-2">
                <div class="col-7"><x-input name="due_on" type="date" :label="__('planner.due_on')" :value="now()->toDateString()" /></div>
                <div class="col-5"><x-input name="due_time" type="time" :label="__('planner.due_time')" /></div>
            </div>
            <details class="mb-3">
                <summary class="small">{{ __('planner.more_options') }}</summary>
                <div class="mt-2">
                    <x-textarea name="note" :label="__('planner.note')" rows="2" maxlength="1000" />
                    @if ($classes !== [])
                        <x-select name="school_class_id" :label="__('planner.class')" :placeholder="__('planner.no_class')" :options="$classes" />
                    @endif
                    <x-select name="repeat" :label="__('planner.repeat_label')" :options="$repeats" selected="none" />
                </div>
            </details>
            <div class="d-grid"><x-button>{{ __('planner.add') }}</x-button></div>
        </x-safe-form>

        @php
            $heading = null;
        @endphp
        @forelse ($open as $task)
            @php
                $group = match (true) {
                    $task->isOverdue() => __('planner.groups.overdue'),
                    $task->due_on->isToday() => __('planner.groups.today'),
                    $task->due_on->isTomorrow() => __('planner.groups.tomorrow'),
                    default => $task->due_on->translatedFormat('l j M'),
                };
            @endphp
            @if ($group !== $heading)
                <h2 @class(['h6 mt-3', 'text-danger' => $group === __('planner.groups.overdue')])>{{ $group }}</h2>
                @php
                    $heading = $group;
                @endphp
            @endif
            @include('planner.partials.task-row', ['task' => $task])
        @empty
            <x-empty-state :title="__('planner.empty')" :text="__('planner.empty_help')" />
        @endforelse

        <div class="mt-3">{{ $open->onEachSide(1)->links() }}</div>

        @if ($done->isNotEmpty())
            <details class="mt-4">
                <summary class="h6 d-inline">{{ __('planner.recently_done') }}</summary>
                <div class="mt-2">
                    @foreach ($done as $task)
                        @include('planner.partials.task-row', ['task' => $task])
                    @endforeach
                </div>
            </details>
        @endif
    </div>
@endsection
