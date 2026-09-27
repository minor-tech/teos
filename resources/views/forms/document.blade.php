{{-- resources/views/forms/document.blade.php --}}
{{-- One learner's form: what TEOS fills in (with anything missing pointed out), the teacher's entries and ticks
     (TEOS's suggestions marked), AI drafts to edit and approve; then issue (the head of institution), print, or
     for an issued form, start a correction. --}}
@extends('layouts.app')

@php
    $auto = $render['auto'];
    $locked = $document->isLocked();
    $suggested = (array) ($document->data['suggested'] ?? []);
@endphp

@section('title', $definition->name().' · '.($learner?->full_name ?? $class->name))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$learner?->full_name ?? $class->name" :back="route('forms.show', array_filter(['form' => $definition->key, 'class' => $class->id, 'term' => $document->term_id]))" :back-label="$definition->name()" :description="$definition->name().' · '.$class->name.($term ? ' · '.__('forms.term_name', ['number' => $term->number, 'year' => $document->year]) : '')" />

        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <span @class(['teos-status', 'teos-status-uploaded' => $document->status === 'issued', 'teos-status-scoring' => $document->status === 'draft', 'teos-status-closed' => $document->status === 'superseded'])>{{ __('forms.status.'.$document->status) }}</span>
            @if ($document->issue_number)
                <span class="small teos-num">{{ __('forms.issue_line', ['number' => $document->issue_number, 'date' => $document->issued_at?->translatedFormat('j M Y')]) }}</span>
            @endif
            @if ($document->version > 1)
                <span class="small">{{ __('forms.version', ['version' => $document->version]) }}</span>
            @endif
            <span @class(['teos-template-badge', 'is-official' => $render['template'] !== null])>{{ $templateLabel }}</span>
        </div>

        @php $aiStatus = (array) ($document->data['ai_status'] ?? []); @endphp
        @if (($aiStatus['state'] ?? null) === 'drafting' && ! $locked)
            <x-alert type="info">{{ __('forms.ai_status.drafting') }} <a href="{{ route('forms.document', $document) }}">{{ __('forms.refresh') }}</a></x-alert>
        @elseif (($aiStatus['state'] ?? null) === 'failed' && ! $locked)
            <x-alert type="warning">{{ __('forms.ai_status.failed', ['message' => $aiStatus['message'] ?? '']) }}</x-alert>
        @endif
        @if ($document->correction_reason)
            <x-alert type="info">{{ __('forms.correction_note', ['reason' => $document->correction_reason]) }}</x-alert>
        @endif
        @if ($locked)
            <x-alert type="info">{{ $document->status === 'superseded' ? __('forms.superseded') : __('forms.locked') }}</x-alert>
        @endif

        <section class="teos-card mb-3" aria-labelledby="auto-title">
            <h2 id="auto-title" class="teos-card-title mb-2">{{ __('forms.from_teos') }}</h2>
            <dl class="teos-facts-list">
                @foreach ($definition->fieldsOfKind('auto') as $field)
                    <dt>{{ $field->label }}</dt>
                    <dd>
                        @if (($auto[$field->key] ?? '') !== '')
                            {{ $auto[$field->key] }}
                        @else
                            <span class="text-danger small">{{ __('forms.missing') }}</span>
                        @endif
                    </dd>
                @endforeach
            </dl>
            @if (! $locked && in_array('', array_map('strval', $auto), true))
                <p class="small mb-0">
                    {{ __('forms.missing_help') }}
                    @if ($learner && Route::has('learners.edit') && Gate::allows('update', $learner))
                        <a href="{{ route('learners.edit', $learner) }}">{{ __('forms.edit_learner') }}</a>
                    @endif
                    @if (str_contains(implode(',', array_keys(array_filter($auto, fn ($value) => $value === ''))), 'head_name'))
                        · <a href="{{ route('forms.index') }}#head-title">{{ __('forms.head.title') }}</a>
                    @endif
                </p>
            @endif
        </section>

        @if (! $locked)
            <x-safe-form :action="route('forms.document.update', $document)" method="PUT" class="mb-3">
                <input type="hidden" name="ticks[_]" value="">
                @foreach ($definition->fields as $field)
                    @if ($field->kind === 'input')
                        <x-input :name="'input['.$field->key.']'" :id="'input-'.$field->key" :label="$field->label" :value="$document->value('input', $field->key)" :maxlength="$field->maxLength" />
                    @elseif ($field->kind === 'ticks')
                        <fieldset class="mb-3">
                            <legend class="form-label mb-1">{{ $field->label }}</legend>
                            <div class="teos-chip-checks">
                                @foreach ($field->options as $value => $label)
                                    <input type="checkbox" class="btn-check" name="ticks[{{ $field->key }}][]" id="tick-{{ $field->key }}-{{ $value }}" value="{{ $value }}" @checked(in_array($value, (array) $document->value('ticks', $field->key, []), true))>
                                    <label class="btn btn-sm btn-outline-primary" for="tick-{{ $field->key }}-{{ $value }}">{{ $label }}@if (in_array($value, (array) ($suggested[$field->key] ?? []), true))<span class="teos-suggested" title="{{ __('forms.suggested') }}"> ★</span>@endif</label>
                                @endforeach
                            </div>
                            @if (($suggested[$field->key] ?? []) !== [])
                                <p class="form-text">{{ __('forms.suggested_help') }}</p>
                            @endif
                        </fieldset>
                    @elseif ($field->kind === 'ai')
                        @php $entry = (array) $document->value('ai', $field->key, []); @endphp
                        <div class="teos-ai-field mb-3">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <label class="form-label mb-1" for="ai-{{ $field->key }}">{{ $field->label }}</label>
                                @if ($entry['drafted'] ?? false)
                                    <span class="teos-ai-badge">{{ __('forms.ai_draft') }}</span>
                                @endif
                            </div>
                            <textarea name="ai[{{ $field->key }}][text]" id="ai-{{ $field->key }}" class="form-control" rows="3" maxlength="{{ $field->maxLength }}">{{ $entry['text'] ?? '' }}</textarea>
                            <input type="hidden" name="ai[{{ $field->key }}][approved]" value="0">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="ai[{{ $field->key }}][approved]" value="1" id="ai-{{ $field->key }}-ok" @checked($entry['approved'] ?? false)>
                                <label class="form-check-label small" for="ai-{{ $field->key }}-ok">{{ __('forms.approve') }}</label>
                            </div>
                        </div>
                    @endif
                @endforeach
                @if ($render['areas'] !== [])
                    <fieldset class="mb-3">
                        <legend class="form-label mb-1">{{ __('forms.report.areas') }}</legend>
                        @foreach ($render['areas'] as $area)
                            <div class="teos-ai-field mb-3">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <label class="form-label mb-1" for="area-{{ $area['id'] }}">{{ $area['name'] }}</label>
                                    <span class="text-nowrap">
                                        @if ($area['level'])<span class="teos-level teos-level-{{ strtolower($area['level']) }}">{{ $area['level'] }}</span>@endif
                                        @if ($area['percent'] !== null)<span class="small teos-num">{{ $area['percent'] }}%</span>@endif
                                        @if ($area['drafted'])<span class="teos-ai-badge">{{ __('forms.ai_draft') }}</span>@endif
                                    </span>
                                </div>
                                <textarea name="areas[{{ $area['id'] }}][text]" id="area-{{ $area['id'] }}" class="form-control" rows="2" maxlength="{{ \App\Support\Forms\FormDraftExtras::AREA_COMMENT_LENGTH }}">{{ $area['comment'] }}</textarea>
                                <input type="hidden" name="areas[{{ $area['id'] }}][approved]" value="0">
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" name="areas[{{ $area['id'] }}][approved]" value="1" id="area-{{ $area['id'] }}-ok" @checked($area['approved'])>
                                    <label class="form-check-label small" for="area-{{ $area['id'] }}-ok">{{ __('forms.approve') }}</label>
                                </div>
                            </div>
                        @endforeach
                    </fieldset>
                @endif
                <x-field-error for="form" class="d-block mb-2" />
                <div class="d-grid"><x-button>{{ __('forms.save') }}</x-button></div>
            </x-safe-form>

            @if (Route::has('forms.document.draft') && $definition->fieldsOfKind('ai') !== [])
                <x-safe-form :action="route('forms.document.draft', $document)" class="mb-3">
                    <p class="small text-muted mb-2">{{ __('forms.ai_help') }}</p>
                    <div class="d-grid"><x-button variant="outline-primary"><x-icon name="extract" :size="18" />{{ __('forms.draft_with_ai') }}</x-button></div>
                </x-safe-form>
            @endif

            @if ($definition->key === \App\Support\Forms\FormCatalog::TERMLY_REPORT)
                @if (isset($document->data['class_approved']))
                    <p class="small mb-3"><x-icon name="check" :size="16" /> {{ __('forms.report.approved_line') }}</p>
                @else
                    <x-safe-form :action="route('forms.document.approve', $document)" class="mb-3">
                        <p class="small text-muted mb-2">{{ __('forms.report.approve_report_help') }}</p>
                        <div class="d-grid"><x-button variant="outline-primary">{{ __('forms.report.approve_report') }}</x-button></div>
                    </x-safe-form>
                @endif
            @endif

            @if ($canIssue && $definition->issued)
                <x-safe-form :action="route('forms.document.issue', $document)" class="mb-3">
                    <p class="small text-muted mb-2">{{ __('forms.issue_help') }}</p>
                    <div class="d-grid"><x-button variant="success">{{ __('forms.issue') }}</x-button></div>
                </x-safe-form>
            @endif
        @else
            <section class="teos-card mb-3">
                @foreach ($definition->fields as $field)
                    @if ($field->kind === 'input' && $document->value('input', $field->key))
                        <p class="mb-2"><strong>{{ $field->label }}:</strong> {{ $document->value('input', $field->key) }}</p>
                    @elseif ($field->kind === 'ticks')
                        <p class="mb-2"><strong>{{ $field->label }}:</strong> {{ implode(', ', array_map(fn ($value) => $field->options[$value] ?? $value, (array) $document->value('ticks', $field->key, []))) ?: '—' }}</p>
                    @elseif ($field->kind === 'ai' && data_get($document->data, 'ai.'.$field->key.'.text'))
                        <p class="mb-2"><strong>{{ $field->label }}:</strong> {{ data_get($document->data, 'ai.'.$field->key.'.text') }}</p>
                    @endif
                @endforeach
                @foreach ($render['areas'] as $area)
                    <p class="mb-2"><strong>{{ $area['name'] }}</strong>@if ($area['level']) ({{ $area['level'] }}@if ($area['percent'] !== null), {{ $area['percent'] }}%@endif)@endif: {{ $area['comment'] ?: '—' }}</p>
                @endforeach
            </section>
            @if ($canIssue && $document->status === 'issued')
                <details class="teos-card mb-3">
                    <summary class="fw-semibold">{{ __('forms.correct') }}</summary>
                    <x-safe-form :action="route('forms.document.correct', $document)" class="mt-2">
                        <x-textarea name="reason" :label="__('forms.correct_reason')" rows="2" maxlength="255" required />
                        <div class="d-grid"><x-button variant="outline-primary">{{ __('forms.correct_start') }}</x-button></div>
                    </x-safe-form>
                </details>
            @endif
        @endif

        <div class="d-grid mb-3"><x-button variant="outline-secondary" :href="route('forms.document.print', $document)"><x-icon name="print" :size="18" />{{ __('forms.print') }}</x-button></div>

        @if ($versions->count() > 1)
            <h2 class="h6">{{ __('forms.versions') }}</h2>
            <ul class="list-unstyled small">
                @foreach ($versions as $version)
                    <li>
                        <a href="{{ route('forms.document', $version) }}">{{ __('forms.version', ['version' => $version->version]) }}</a>
                        · {{ __('forms.status.'.$version->status) }}
                        @if ($version->issue_number) · {{ $version->issue_number }}@endif
                        @if ($version->correction_reason) · {{ $version->correction_reason }}@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
