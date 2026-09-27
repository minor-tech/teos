{{-- resources/views/records/parents/learner.blade.php --}}
{{-- One learner's parent contacts (those the teacher may see) and the form to log one; a follow-up date goes into
     the teacher's planner. --}}
@extends('layouts.app')

@section('title', __('records.parents.title').' · '.$learner->full_name)

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$learner->full_name" :back="route('parent-log.index', ['class' => $class->id])" :back-label="__('records.parents.title')" :description="$class->name.($learner->guardian_name ? ' · '.$learner->guardian_name : '')" />

        <section class="teos-card mb-3" aria-labelledby="add-title">
            <h2 id="add-title" class="teos-card-title mb-2">{{ __('records.parents.add') }}</h2>
            <x-safe-form :action="route('parent-log.store', $learner)" :reset-on-success="true">
                <div class="row g-2">
                    <div class="col-6"><x-input name="contacted_on" type="date" :label="__('records.parents.contacted_on')" :value="now()->toDateString()" :max="now()->toDateString()" required /></div>
                    <div class="col-6"><x-select name="channel" :label="__('records.parents.channel')" :options="__('records.channels')" required /></div>
                </div>
                <x-input name="guardian_name" :label="__('records.parents.guardian_name')" :help="__('records.parents.guardian_help')" :value="$learner->guardian_name" maxlength="120" autocomplete="off" />
                <x-input name="reason" :label="__('records.parents.reason')" maxlength="150" autocomplete="off" required />
                <x-textarea name="summary" :label="__('records.parents.summary')" rows="3" maxlength="2000" required />
                <x-input name="outcome" :label="__('records.parents.outcome')" maxlength="300" autocomplete="off" />
                <x-input name="follow_up_on" type="date" :label="__('records.parents.follow_up_on')" :help="__('records.parents.follow_up_help')" :min="now()->toDateString()" />
                <div class="d-grid"><x-button>{{ __('records.parents.save') }}</x-button></div>
            </x-safe-form>
        </section>

        @if ($contacts->isEmpty())
            <p class="text-muted">{{ __('records.parents.none') }}</p>
        @else
            <ul class="teos-schedule-list">
                @foreach ($contacts as $contact)
                    <li class="teos-schedule-item">
                        <div class="teos-schedule-head">
                            <span class="fw-semibold">{{ $contact->reason }}</span>
                            <span class="teos-chip">{{ __('records.channels.'.$contact->channel) }}</span>
                        </div>
                        <p class="mb-1">{{ $contact->summary }}</p>
                        @if ($contact->outcome)
                            <p class="mb-1 small">{{ __('records.parents.outcome') }}: {{ $contact->outcome }}</p>
                        @endif
                        <p class="mb-0 small text-muted">
                            {{ $contact->contacted_on->translatedFormat('j M Y') }}@if ($contact->guardian_name) · {{ $contact->guardian_name }}@endif · {{ __('records.behaviour.by', ['name' => $contact->author?->name]) }}
                            @if ($contact->follow_up_on) · {{ __('records.parents.follow_up', ['date' => $contact->follow_up_on->translatedFormat('j M')]) }}@endif
                        </p>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3">{{ $contacts->onEachSide(1)->links() }}</div>
        @endif
    </div>
@endsection
