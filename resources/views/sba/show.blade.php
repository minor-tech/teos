{{-- resources/views/sba/show.blade.php --}}
{{-- One KNEC schedule entry for one class (and learning area): status and what to do now (the circular's process),
     the countdown, the SBA assessment in TEOS (create or link it), learners still missing a score, evidence, and
     the KNEC portal (keying sheet, CSV, "uploaded to KNEC"). --}}
@extends('layouts.app')

@php
    $entry = $card['entry'];
    $status = $card['status'];
    $title = $card['class']->name.' · '.($card['area']?->name ?? __('sba.whole_class'));
    $params = array_filter(['entry' => $entry->id, 'class' => $card['class']->id, 'area' => $areaId]);
    $nextKey = $status === \App\Enums\SbaStatus::Scoring && $card['missing']->isEmpty() ? 'scoring_done' : $status->value;
@endphp

@section('title', $title)

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$title" :back="route('sba.index')" :back-label="__('sba.back')" />

        <div class="teos-sba-entry mb-4">
            <div class="teos-sba-entry-head">
                <div class="min-w-0">
                    <p class="teos-sba-entry-title">{{ $entry->tool_type->label() }}@if ($entry->notes) · {{ $entry->notes }}@endif</p>
                    <p class="teos-sba-entry-meta">
                        {{ $entry->level_label }}
                        @include('sba.partials.source', ['entry' => $entry])
                    </p>
                </div>
                <span class="teos-status teos-status-{{ $status->value }}">{{ $status->label() }}</span>
            </div>
            @if ($card['knec_name'] && mb_strtolower($card['knec_name']) !== mb_strtolower((string) $card['area']?->name))
                <p class="small text-muted mb-0">{{ __('sba.detail.knec_name', ['name' => $card['knec_name']]) }}</p>
            @endif
            @if ($entry->learner_variants)
                <p class="small text-muted mb-0">{{ __('sba.variants', ['variants' => implode(', ', $entry->learner_variants)]) }}</p>
            @endif

            <p class="teos-sba-next">
                <x-icon name="info" :size="18" />
                <span>{{ __('sba.next.'.$nextKey, ['date' => $entry->opens_on->translatedFormat('l j F Y')]) }}</span>
            </p>

            <div class="teos-sba-countdown">
                <span>{{ __('sba.opens_on', ['date' => $entry->opens_on->translatedFormat('j M Y')]) }}</span>
                <span>{{ __('sba.upload_by', ['date' => $entry->upload_by->translatedFormat('j M Y')]) }}</span>
            </div>
            <div class="teos-sba-countdown">
                @if ($status === \App\Enums\SbaStatus::NotOpen)
                    <strong>{{ trans_choice('sba.opens_in', $card['opens_in'], ['count' => $card['opens_in']]) }}</strong>
                @elseif ($status === \App\Enums\SbaStatus::Overdue)
                    <strong class="text-danger">{{ trans_choice('sba.upload_late', -$card['upload_in'], ['count' => -$card['upload_in']]) }}</strong>
                @elseif ($status !== \App\Enums\SbaStatus::Uploaded)
                    <strong>{{ trans_choice('sba.upload_in', $card['upload_in'], ['count' => $card['upload_in']]) }}</strong>
                @endif
                @if ($status !== \App\Enums\SbaStatus::NotOpen)
                    <span>{{ __('sba.scored', ['scored' => $card['scored_count'], 'total' => $card['total']]) }}</span>
                @endif
            </div>

            @if (in_array($status, [\App\Enums\SbaStatus::Open, \App\Enums\SbaStatus::Scoring, \App\Enums\SbaStatus::Overdue], true))
                <div>
                    <a class="btn btn-outline-primary btn-sm" href="{{ config('teos.knec.cba_portal') }}" target="_blank" rel="noopener noreferrer"><x-icon name="portal" :size="18" /> {{ __('sba.portal') }}</a>
                    <p class="small text-muted mt-1 mb-0">{{ __('sba.portal_note') }}</p>
                </div>
            @endif
        </div>

        <h2 class="h6">{{ __('sba.detail.assessments') }}</h2>
        @forelse ($card['assessments'] as $assessment)
            <div class="teos-list-row">
                <a href="{{ route('assessments.show', $assessment) }}" class="fw-semibold">{{ $assessment->name }}</a>
                <span class="small text-muted">{{ $assessment->assessed_on->translatedFormat('j M') }} · {{ $assessment->scoring->label() }}</span>
                <span class="d-flex flex-wrap gap-2 mt-1">
                    <a href="{{ route('assessments.evidence', $assessment) }}" class="small"><x-icon name="evidence" :size="16" /> {{ __('sba.detail.evidence') }}</a>
                    <x-safe-form :action="route('sba.link', $params)" method="PUT" class="d-inline">
                        <input type="hidden" name="assessment_id" value="{{ $assessment->id }}">
                        <input type="hidden" name="unlink" value="1">
                        @if ($areaId)<input type="hidden" name="area" value="{{ $areaId }}">@endif
                        <button type="submit" class="btn btn-link btn-sm p-0">{{ __('sba.detail.unlink') }}</button>
                    </x-safe-form>
                </span>
            </div>
        @empty
            <p class="small text-muted">{{ __('sba.detail.no_assessment') }}</p>
        @endforelse
        @if ($card['assessments']->isNotEmpty())
            <p class="small text-muted">{{ __('sba.detail.evidence_help') }}</p>
        @endif

        @if ($status !== \App\Enums\SbaStatus::Uploaded)
            <div class="d-grid mb-2">
                <x-button variant="outline-primary" :href="route('assessments.create', $card['area']
                    ? ['subject' => $card['class']->id.'-'.$card['area']->id, 'entry' => $entry->id]
                    : ['entry' => $entry->id, 'class' => $card['class']->id])"><x-icon name="plus" :size="18" />{{ $card['assessments']->isEmpty() ? __('sba.create_assessment') : __('sba.new_assessment') }}</x-button>
            </div>
            @if ($linkable !== [])
                <x-safe-form :action="route('sba.link', $params)" method="PUT" class="mb-3">
                    @if ($areaId)<input type="hidden" name="area" value="{{ $areaId }}">@endif
                    <x-select name="assessment_id" :label="__('sba.detail.link_existing')" :options="$linkable" :placeholder="__('learners.choose')" required />
                    <div class="d-grid"><x-button variant="outline-secondary">{{ __('sba.detail.link') }}</x-button></div>
                </x-safe-form>
            @endif
        @endif

        @if ($status !== \App\Enums\SbaStatus::NotOpen)
            <h2 class="h6 mt-4">{{ __('sba.detail.missing_title') }}</h2>
            @if ($card['missing']->isEmpty())
                <p class="small">{{ __('sba.detail.none_missing') }}</p>
            @else
                @if ($card['assessments']->isEmpty())
                    <p class="small text-muted">{{ __('sba.detail.all_missing') }}</p>
                @endif
                <ul class="teos-rows mb-3">
                    @foreach ($card['missing'] as $learner)
                        <li><a href="{{ route('progress.learner', $learner) }}" class="teos-rows-item"><span class="teos-rows-main"><span class="teos-rows-title">{{ $learner->full_name }}</span><span class="teos-rows-meta">{{ $learner->admission_number }}</span></span></a></li>
                    @endforeach
                </ul>
            @endif
        @endif

        <h2 class="h6 mt-4">{{ __('sba.upload.title') }}</h2>
        <div class="d-grid gap-2 mb-3">
            <x-button variant="outline-primary" :href="route('sba.keying-sheet', $params)">{{ __('sba.keying.open') }}</x-button>
            <x-button variant="outline-secondary" :href="route('sba.export', $params)">{{ __('sba.keying.export') }}</x-button>
        </div>
        @if ($card['uploaded'])
            <p class="fw-semibold text-success">{{ __('sba.upload.done_on', ['date' => $card['uploaded']->uploaded_on->translatedFormat('j M Y')]) }}</p>
            <x-safe-form :action="route('sba.uploaded.destroy', $params)" method="DELETE">
                @if ($areaId)<input type="hidden" name="area" value="{{ $areaId }}">@endif
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('sba.upload.undo') }}</x-button></div>
            </x-safe-form>
        @elseif ($status !== \App\Enums\SbaStatus::NotOpen)
            <x-safe-form :action="route('sba.uploaded', $params)" method="PUT">
                @if ($areaId)<input type="hidden" name="area" value="{{ $areaId }}">@endif
                <x-input name="uploaded_on" type="date" :label="__('sba.upload.date')" :value="now()->toDateString()" :max="now()->toDateString()" required />
                <div class="d-grid"><x-button>{{ __('sba.upload.mark') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
