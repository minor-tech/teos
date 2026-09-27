{{-- resources/views/reports/comments.blade.php --}}
{{-- One learning area's report comments for a class: each learner with their level (and marks %) this term, the comment
     to write or edit (AI drafts marked) and "Approve". Issued reports show their comment read-only. A failed save keeps
     everything typed on screen. --}}
@extends('layouts.app')

@section('title', __('forms.report.comments_title', ['area' => $area->name, 'class' => $class->name]))

@section('content')
    @php
        $approved = $documents->filter(fn ($document) => $document->data['areas'][$area->id]['approved'] ?? false)->count();
        $drafting = $documents->contains(fn ($document) => ($document->data['ai_status']['state'] ?? null) === 'drafting');
    @endphp
    <x-page-header :title="__('forms.report.comments_title', ['area' => $area->name, 'class' => $class->name])" :back="route('reports.index', array_filter(['term' => $term?->id]))" :back-label="__('forms.report.title')" :description="$reportName.($term ? ' · '.__('forms.term_name', ['number' => $term->number, 'year' => $class->year]) : '')" />

    <p class="teos-forms-progress"><span><strong class="teos-num">{{ $approved }}</strong> / {{ $learners->count() }} {{ __('forms.approve') }}</span></p>

    @if ($drafting)
        <x-alert type="info">{{ __('forms.ai_status.drafting') }} <a href="{{ request()->fullUrl() }}">{{ __('forms.refresh') }}</a></x-alert>
    @endif

    <x-safe-form :action="route('reports.comments.draft', array_filter(['class' => $class->id, 'area' => $area->id, 'term' => $term?->id]))" class="mb-3">
        <p class="small text-muted mb-2">{{ __('forms.report.draft_comments_help') }}</p>
        <x-field-error for="form" class="d-block mb-2" />
        <div class="d-grid d-sm-block"><x-button variant="outline-primary"><x-icon name="extract" :size="18" />{{ __('forms.report.draft_comments') }}</x-button></div>
    </x-safe-form>

    <x-safe-form :action="route('reports.comments.update', array_filter(['class' => $class->id, 'area' => $area->id, 'term' => $term?->id]))" method="PUT">
        <p class="small text-muted">{{ __('forms.report.comments_help') }}</p>
        <ul class="list-unstyled teos-report-comments">
            @foreach ($learners as $learner)
                @php
                    $document = $documents->get($learner->id);
                    $entry = (array) ($document?->data['areas'][$area->id] ?? []);
                    $result = $results[$learner->id] ?? ['level' => null, 'percent' => null];
                @endphp
                <li class="teos-card mb-2">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <label class="fw-semibold" for="comment-{{ $learner->id }}">{{ $learner->full_name }}</label>
                        <span class="text-nowrap">
                            @if ($result['level'])
                                <span class="teos-level teos-level-{{ strtolower($result['level']->value) }}" title="{{ $result['level']->label() }}">{{ $result['level']->value }}</span>
                                @if ($result['percent'] !== null)<span class="small teos-num">{{ $result['percent'] }}%</span>@endif
                            @else
                                <span class="small text-muted">{{ __('forms.report.no_results') }}</span>
                            @endif
                        </span>
                    </div>
                    @if ($document?->isLocked())
                        <p class="small mb-0">{{ $entry['text'] ?? '' }}</p>
                        <p class="small text-muted mb-0">{{ __('forms.status.'.$document->status) }}</p>
                    @else
                        @if ($entry['drafted'] ?? false)
                            <span class="teos-ai-badge">{{ __('forms.ai_draft') }}</span>
                        @endif
                        <textarea name="comments[{{ $learner->id }}][text]" id="comment-{{ $learner->id }}" class="form-control" rows="2" maxlength="{{ $maxLength }}">{{ $entry['text'] ?? '' }}</textarea>
                        <input type="hidden" name="comments[{{ $learner->id }}][approved]" value="0">
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" name="comments[{{ $learner->id }}][approved]" value="1" id="comment-{{ $learner->id }}-ok" @checked($entry['approved'] ?? false)>
                            <label class="form-check-label small" for="comment-{{ $learner->id }}-ok">{{ __('forms.approve') }}</label>
                        </div>
                        <x-field-error :for="'comments.'.$learner->id.'.text'" class="d-block" />
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="teos-sticky-actions d-grid"><x-button size="lg">{{ __('forms.report.save_comments') }}</x-button></div>
    </x-safe-form>
@endsection
