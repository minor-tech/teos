{{-- resources/views/classes/form.blade.php --}}
@extends('layouts.app')

@section('title', $class ? __('classes.edit_title', ['name' => $class->name]) : __('classes.add'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ $class ? __('classes.edit_title', ['name' => $class->name]) : __('classes.add') }}</h1>

        <x-safe-form :action="$class ? route('classes.update', $class) : route('classes.store')" :method="$class ? 'PUT' : 'POST'">
            <x-select name="grade" :label="__('classes.grade_label')" :options="$grades" :selected="$class?->grade->value" required />
            <x-input name="stream" :label="__('classes.stream')" :help="__('classes.stream_help')" :value="$class?->stream?->name" list="teos-streams" autocomplete="off" maxlength="50" />
            <datalist id="teos-streams">
                @foreach ($streams as $stream)
                    <option value="{{ $stream }}"></option>
                @endforeach
            </datalist>
            <x-input name="year" type="number" inputmode="numeric" :label="__('classes.year')" :value="$class?->year ?? $defaultYear" min="2020" max="2100" required />

            @if ($schoolMode)
                <x-select name="class_teacher_id" :label="__('classes.class_teacher')" :placeholder="__('classes.class_teacher_none')" :options="$teachers" :selected="$class?->class_teacher_id" />
            @endif

            <div class="d-grid gap-2">
                <x-button>{{ __('classes.save') }}</x-button>
                <x-button variant="outline-secondary" :href="route('classes.index')">{{ __('classes.back') }}</x-button>
            </div>
        </x-safe-form>

        @if ($class)
            <x-safe-form :action="route('classes.destroy', $class)" method="DELETE" class="mt-4">
                <x-field-error for="class" class="d-block mb-2" />
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('classes.delete') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
