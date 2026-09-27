{{-- resources/views/forms/show.blade.php --}}
{{-- One learner form for a class: every learner with where their form stands (not started, draft, issued), "Prepare the
     whole class" and "Print the class". The class list is already there; the teacher only opens a learner to finish. --}}
@extends('layouts.app')

@section('title', $definition->name())

@section('content')
    <x-page-header :title="$definition->name()" :back="route('forms.index')" :back-label="__('forms.title')" :description="$definition->description()" />
    <p class="small"><span @class(['teos-template-badge', 'is-official' => \App\Models\FormTemplate::activeFor($definition->key) !== null])>{{ $templateLabel }}</span></p>

    @if ($classes->isEmpty())
        <x-empty-state icon="classes" :title="__('forms.no_classes')" :text="__('forms.no_classes_help', ['grades' => $definition->grades ? implode(', ', array_map(fn ($grade) => $grade->label(), $definition->grades)) : __('forms.all_grades')])" />
    @else
        <form method="GET" action="{{ route('forms.show', $definition->key) }}" class="teos-filters teos-filters-2">
            <x-select name="class" :label="__('forms.class')" :options="$classes->mapWithKeys(fn ($option) => [$option->id => $option->name])->all()" :selected="$class?->id" data-teos-submit-on-change />
            @if ($terms->isNotEmpty())
                <x-select name="term" :label="__('forms.fields.term')" :options="$terms->mapWithKeys(fn ($option) => [$option->id => __('forms.term_name', ['number' => $option->number, 'year' => now()->year])])->all()" :selected="$term?->id" data-teos-submit-on-change />
            @endif
            <noscript><x-button variant="outline-primary">{{ __('learners.move.load') }}</x-button></noscript>
        </form>

        @php
            $issuedCount = $documents->where('status', 'issued')->count();
            $draftCount = $documents->where('status', 'draft')->count();
        @endphp
        <div class="teos-forms-progress">
            <span><strong class="teos-num">{{ $issuedCount }}</strong> {{ __('forms.status.issued') }}</span>
            <span><strong class="teos-num">{{ $draftCount }}</strong> {{ __('forms.status.draft') }}</span>
            <span><strong class="teos-num">{{ max(0, $learners->count() - $issuedCount - $draftCount) }}</strong> {{ __('forms.status.none') }}</span>
        </div>

        @if ($reportProgress)
            <div class="teos-forms-progress">
                <span>{{ __('forms.report.comments_progress', ['approved' => $reportProgress['approved'], 'total' => $reportProgress['total']]) }}</span>
                <span>{{ __('forms.report.reports_progress', ['approved' => $reportProgress['reports_approved'], 'total' => $documents->count()]) }}</span>
            </div>
        @endif

        <div class="d-grid d-sm-flex gap-2 mb-3">
            @if ($learners->count() > $documents->count())
                <x-safe-form :action="route('forms.prepare-class', array_filter(['form' => $definition->key, 'class' => $class->id, 'term' => $term?->id]))">
                    <div class="d-grid"><x-button>{{ __('forms.prepare_all', ['count' => $learners->count() - $documents->count()]) }}</x-button></div>
                </x-safe-form>
            @endif
            @if ($draftCount > 0 && $definition->fieldsOfKind('ai') !== [])
                <x-safe-form :action="route('forms.draft-class', array_filter(['form' => $definition->key, 'class' => $class->id, 'term' => $term?->id]))">
                    <div class="d-grid"><x-button variant="outline-primary"><x-icon name="extract" :size="18" />{{ __('forms.draft_class') }}</x-button></div>
                </x-safe-form>
            @endif
            @if ($documents->isNotEmpty())
                <x-button variant="outline-secondary" :href="route('forms.print-class', array_filter(['form' => $definition->key, 'class' => $class->id, 'term' => $term?->id]))"><x-icon name="print" :size="18" />{{ __('forms.print_all') }}</x-button>
            @endif
        </div>

        <ul class="teos-rows">
            @foreach ($learners as $learner)
                @php $document = $documents->get($learner->id); @endphp
                <li>
                    @if ($document)
                        <a href="{{ route('forms.document', $document) }}" class="teos-rows-item">
                            <span class="teos-rows-main">
                                <span class="teos-rows-title">{{ $learner->full_name }}</span>
                                <span class="teos-rows-meta">{{ $learner->admission_number }}@if ($document->issue_number) · {{ $document->issue_number }}@endif</span>
                            </span>
                            <span @class(['teos-status', 'teos-status-uploaded' => $document->status === 'issued', 'teos-status-scoring' => $document->status === 'draft'])>{{ __('forms.status.'.$document->status) }}</span>
                        </a>
                    @else
                        <div class="teos-rows-item">
                            <span class="teos-rows-main">
                                <span class="teos-rows-title">{{ $learner->full_name }}</span>
                                <span class="teos-rows-meta">{{ $learner->admission_number }}</span>
                            </span>
                            <x-safe-form :action="route('forms.prepare-learner', array_filter(['form' => $definition->key, 'class' => $class->id, 'learner' => $learner->id, 'term' => $term?->id]))">
                                <x-button variant="outline-primary" size="sm">{{ __('forms.start') }}</x-button>
                            </x-safe-form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endsection
