{{-- resources/views/admin/sba-deadlines/form.blade.php --}}
@extends('layouts.app')

@section('title', $deadline ? __('sba.admin.edit') : __('sba.admin.add'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('admin.sba-deadlines.index') }}">{{ __('sba.admin.back') }}</a></p>
        <h1 class="teos-page-title">{{ $deadline ? __('sba.admin.edit') : __('sba.admin.add') }}</h1>

        <x-safe-form :action="$deadline ? route('admin.sba-deadlines.update', $deadline) : route('admin.sba-deadlines.store')" :method="$deadline ? 'PUT' : 'POST'">
            <x-input name="title" :label="__('sba.admin.field_title')" :value="$deadline?->title" maxlength="120" required />
            <x-select name="grade" :label="__('sba.admin.grade')" :placeholder="__('sba.admin.all_grades')" :options="$grades" :selected="$deadline?->grade" />
            <x-input name="learning_area" :label="__('sba.admin.learning_area')" :help="__('sba.admin.learning_area_help')" :value="$deadline?->learning_area" maxlength="100" />
            <div class="row g-2">
                <div class="col-7"><x-input name="due_on" type="date" :label="__('sba.admin.due_on')" :value="$deadline?->due_on?->toDateString()" required /></div>
                <div class="col-5"><x-input name="required_assessments" type="number" inputmode="numeric" min="1" max="10" :label="__('sba.admin.required')" :value="$deadline?->required_assessments ?? 1" required /></div>
            </div>
            <x-textarea name="notes" :label="__('sba.admin.notes')" :value="$deadline?->notes" rows="3" maxlength="1000" />
            <p class="small text-muted">{{ __('sba.admin.source_note') }}</p>
            <div class="d-grid"><x-button>{{ __('sba.admin.save') }}</x-button></div>
        </x-safe-form>

        @if ($deadline)
            <x-safe-form :action="route('admin.sba-deadlines.destroy', $deadline)" method="DELETE" class="mt-4">
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('sba.admin.delete') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
