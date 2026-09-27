{{-- resources/views/records/behaviour/learner.blade.php --}}
{{-- One learner's behaviour notes (those the teacher may see) and the quick-add form, positive first. --}}
@extends('layouts.app')

@section('title', __('records.behaviour.title').' · '.$learner->full_name)

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$learner->full_name" :back="route('behaviour.index', ['class' => $class->id])" :back-label="__('records.behaviour.title')" :description="$class->name" />

        <section class="teos-card mb-3" aria-labelledby="add-title">
            <h2 id="add-title" class="teos-card-title mb-2">{{ __('records.behaviour.add') }}</h2>
            <x-safe-form :action="route('behaviour.store', $learner)" :reset-on-success="true">
                <fieldset class="mb-3">
                    <legend class="form-label mb-1">{{ __('records.behaviour.kind') }}</legend>
                    <div class="teos-segmented" role="radiogroup">
                        @foreach (__('records.kinds') as $value => $label)
                            <input type="radio" class="btn-check" name="kind" id="kind-{{ $value }}" value="{{ $value }}" @checked($value === 'positive')>
                            <label for="kind-{{ $value }}">{{ $label }}</label>
                        @endforeach
                    </div>
                </fieldset>
                <x-select name="category" :label="__('records.behaviour.category')" :options="__('records.categories')" required />
                <x-textarea name="note" :label="__('records.behaviour.note')" rows="2" maxlength="300" required />
                <x-input name="action_taken" :label="__('records.behaviour.action_taken')" maxlength="300" autocomplete="off" />
                <div class="row g-2">
                    <div class="col-6"><x-select name="value" :label="__('records.behaviour.value')" :options="__('forms.values')" placeholder="—" /></div>
                    <div class="col-6"><x-input name="happened_on" type="date" :label="__('records.behaviour.happened_on')" :value="now()->toDateString()" :max="now()->toDateString()" required /></div>
                </div>
                <div class="d-grid"><x-button>{{ __('records.behaviour.save') }}</x-button></div>
            </x-safe-form>
        </section>

        @if ($entries->isEmpty())
            <p class="text-muted">{{ __('records.behaviour.none') }}</p>
        @else
            <ul class="teos-schedule-list">
                @foreach ($entries as $entry)
                    <li class="teos-schedule-item">
                        <div class="teos-schedule-head">
                            <span class="fw-semibold">{{ __('records.categories.'.$entry->category) }}@if ($entry->value) · {{ __('forms.values.'.$entry->value) }}@endif</span>
                            <span @class(['teos-status', 'teos-status-uploaded' => $entry->kind === 'positive', 'teos-status-scoring' => $entry->kind === 'concern'])>{{ __('records.kinds.'.$entry->kind) }}</span>
                        </div>
                        <p class="mb-1">{{ $entry->note }}</p>
                        @if ($entry->action_taken)
                            <p class="mb-1 small">{{ __('records.behaviour.action_taken') }}: {{ $entry->action_taken }}</p>
                        @endif
                        <p class="mb-0 small text-muted">{{ $entry->happened_on->translatedFormat('j M Y') }} · {{ __('records.behaviour.by', ['name' => $entry->author?->name]) }}
                            @if ($entry->author_id === auth()->id())
                                · <x-safe-form :action="route('behaviour.destroy', $entry)" method="DELETE" class="d-inline"><button type="submit" class="btn btn-link btn-sm p-0">{{ __('records.behaviour.delete') }}</button></x-safe-form>
                            @endif
                        </p>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3">{{ $entries->onEachSide(1)->links() }}</div>
        @endif
    </div>
@endsection
