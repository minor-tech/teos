{{-- resources/views/planner/index.blade.php --}}
{{-- Open tasks by when they're due; "Add task" opens a sheet (only the title is needed). Without JavaScript,
     ?add=1 shows the same sheet already open. --}}
@extends('layouts.app')

@section('title', __('planner.title'))

@section('content')
    <div class="teos-planner">
        <x-page-header :title="__('planner.title')">
            <x-slot:actions>
                <x-button :href="route('planner.index', ['add' => 1])" data-teos-sheet-open="teos-add-task" aria-haspopup="dialog"><x-icon name="plus" :size="18" />{{ __('planner.add') }}</x-button>
            </x-slot:actions>
        </x-page-header>
        @include('planner.partials.links', ['active' => 'index'])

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
                <h2 @class(['teos-group-label', 'is-danger' => $group === __('planner.groups.overdue')])>{{ $group }}</h2>
                @php
                    $heading = $group;
                @endphp
            @endif
            @include('planner.partials.task-row', ['task' => $task])
        @empty
            <x-empty-state icon="planner" :title="__('planner.empty')" :text="__('planner.empty_help')">
                <x-button :href="route('planner.index', ['add' => 1])" data-teos-sheet-open="teos-add-task"><x-icon name="plus" :size="18" />{{ __('planner.add') }}</x-button>
            </x-empty-state>
        @endforelse

        <div class="mt-3">{{ $open->onEachSide(1)->links() }}</div>

        @if ($done->isNotEmpty())
            <details class="teos-done-tasks">
                <summary>{{ __('planner.recently_done') }} <span class="teos-card-count">{{ $done->count() }}</span></summary>
                <div class="mt-2">
                    @foreach ($done as $task)
                        @include('planner.partials.task-row', ['task' => $task])
                    @endforeach
                </div>
            </details>
        @endif
    </div>

    <dialog class="teos-sheet" id="teos-add-task" aria-labelledby="add-task-title" @if (request()->boolean('add') || $errors->any()) open @endif>
        <span class="teos-sheet-handle" aria-hidden="true"></span>
        <div class="teos-sheet-head">
            <h2 id="add-task-title" class="teos-sheet-title">{{ __('planner.new_task') }}</h2>
            <a href="{{ route('planner.index') }}" class="teos-icon-btn" data-teos-sheet-close aria-label="{{ __('nav.close') }}"><x-icon name="close" /></a>
        </div>
        <div class="teos-sheet-body">
            <x-safe-form :action="route('planner.tasks.store')">
                <x-input name="title" :label="__('planner.task_title')" maxlength="150" autocomplete="off" required />
                <div class="row g-2">
                    <div class="col-7"><x-input name="due_on" type="date" :label="__('planner.due_on')" :value="now()->toDateString()" /></div>
                    <div class="col-5"><x-input name="due_time" type="time" :label="__('planner.due_time')" /></div>
                </div>
                <details class="mb-3">
                    <summary class="small fw-semibold text-primary">{{ __('planner.more_options') }}</summary>
                    <div class="mt-2">
                        <x-textarea name="note" :label="__('planner.note')" rows="2" maxlength="1000" />
                        @if ($classes !== [])
                            <x-select name="school_class_id" :label="__('planner.class')" :placeholder="__('planner.no_class')" :options="$classes" />
                        @endif
                        <x-select name="repeat" :label="__('planner.repeat_label')" :options="$repeats" selected="none" />
                    </div>
                </details>
                <div class="d-grid"><x-button size="lg">{{ __('planner.add') }}</x-button></div>
            </x-safe-form>
        </div>
    </dialog>
@endsection
