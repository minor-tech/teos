{{-- resources/views/assignments/form.blade.php --}}
{{-- Step 1 (GET): pick the class, and the teacher in a claimed school. Step 2: tick the learning areas. --}}
@extends('layouts.app')

@section('title', __('assignments.form_title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('assignments.form_title') }}</h1>

        <form method="GET" action="{{ route('assignments.create') }}" class="mb-3">
            <x-select name="class" :label="__('assignments.class')" :placeholder="__('learners.choose')" :options="$classOptions" :selected="$class?->id" />
            @if ($schoolMode)
                <x-select name="teacher" :label="__('assignments.teacher')" :placeholder="__('learners.choose')" :options="$teachers" :selected="$teacherId" />
            @endif
            @if (! $class || ($schoolMode && ! $teacherId))
                <div class="d-grid"><x-button variant="outline-primary">{{ __('assignments.next') }}</x-button></div>
            @else
                <div class="d-grid"><x-button variant="link" size="sm">{{ __('assignments.change') }}</x-button></div>
            @endif
        </form>

        @if ($class && $teacherId)
            @if ($areas->isEmpty())
                <x-empty-state :title="__('assignments.no_curriculum', ['grade' => $class->grade->label()])" :text="__('assignments.no_curriculum_help')">
                    <div class="d-grid"><x-button :href="route('curriculum.index', ['grade' => $class->grade->value])">{{ __('assignments.add_areas') }}</x-button></div>
                </x-empty-state>
            @else
                <p class="small"><a href="{{ route('curriculum.index', ['grade' => $class->grade->value]) }}">{{ __('assignments.missing_area') }}</a></p>
                <x-safe-form :action="route('assignments.store')">
                    <input type="hidden" name="class_id" value="{{ $class->id }}">
                    @if ($schoolMode)
                        <input type="hidden" name="teacher_id" value="{{ $teacherId }}">
                    @endif
                    {{-- Always sent, so unticking everything is saved as "none". --}}
                    <input type="hidden" name="learning_area_ids" value="">

                    <fieldset class="mb-3">
                        <legend class="form-label fs-6">{{ __('assignments.areas', ['grade' => $class->grade->label()]) }}</legend>
                        @foreach ($areas as $area)
                            @php($holder = $current->get($area->id))
                            <div class="form-check mb-2">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    name="learning_area_ids[]"
                                    id="area-{{ $area->id }}"
                                    value="{{ $area->id }}"
                                    @checked($holder?->teacher_id === $teacherId)
                                >
                                <label class="form-check-label" for="area-{{ $area->id }}">
                                    {{ $area->name }}
                                    @if ($holder && $holder->teacher_id !== $teacherId)
                                        <span class="text-muted small">· {{ __('assignments.now', ['name' => $holder->teacher?->name]) }}</span>
                                    @endif
                                </label>
                            </div>
                        @endforeach
                        <x-field-error for="learning_area_ids" class="d-block" />
                    </fieldset>

                    <div class="d-grid gap-2">
                        <x-button>{{ __('assignments.save') }}</x-button>
                        <x-button variant="outline-secondary" :href="route('assignments.index')">{{ __('learners.back') }}</x-button>
                    </div>
                </x-safe-form>
            @endif
        @endif
    </div>
@endsection
