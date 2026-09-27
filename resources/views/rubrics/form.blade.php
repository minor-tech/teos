{{-- resources/views/rubrics/form.blade.php --}}
{{-- The rubric builder: name, what it's for, and criteria, each with what is assessed, an optional core competency
     and a descriptor for every level (EE, ME, AE, BE). Two blank criteria wait under "Add a criterion" (no script
     needed). While AI drafts, the page checks back and reloads. Teachers who can't change a rubric save a copy. --}}
@extends('layouts.app')

@section('title', $rubric?->name ?? __('rubrics.new'))

@section('content')
    <x-page-header :title="$rubric?->name ?? __('rubrics.new')" :back="route('rubrics.index')" :back-label="__('rubrics.back')" />

    @if ($rubric?->status === 'drafting')
        <div data-teos-scan-poll="{{ route('rubrics.status', $rubric) }}">
            <x-loading :label="__('rubrics.drafting')" />
        </div>
    @else
        @if ($rubric?->source === 'starter')
            <p class="small"><span class="teos-template-badge">{{ __('rubrics.starter_label') }}</span></p>
        @elseif ($rubric?->status === 'draft')
            <x-alert type="info">{{ __('rubrics.ai_label') }}</x-alert>
        @endif
        @if ($rubric?->error)
            <x-alert type="warning">{{ $rubric->error }}</x-alert>
        @endif
        @if ($rubric && ! $canChange)
            <p class="small text-muted">{{ __('rubrics.view_only') }}</p>
        @endif

        @if ($rubric)
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="{{ route('rubrics.print', $rubric) }}" class="btn btn-outline-secondary btn-sm"><x-icon name="print" :size="16" />{{ __('rubrics.print') }}</a>
                <a href="{{ route('rubrics.create', ['from' => $rubric->id]) }}" class="btn btn-outline-secondary btn-sm"><x-icon name="copy" :size="16" />{{ __('rubrics.copy') }}</a>
                @if ($rubric->isReady())
                    <a href="{{ route('assessments.create') }}" class="btn btn-outline-secondary btn-sm"><x-icon name="assessments" :size="16" />{{ __('rubrics.score_with') }}</a>
                @endif
            </div>
        @endif

        <x-safe-form :action="$rubric ? route('rubrics.update', $rubric) : route('rubrics.store')" :method="$rubric ? 'PUT' : 'POST'">
            <fieldset @disabled($rubric && ! $canChange)>
                <x-input name="name" :label="__('rubrics.name')" :value="$name" maxlength="120" autocomplete="off" required />
                <x-textarea name="task" :label="__('rubrics.task')" :value="$task" rows="2" :help="__('rubrics.task_help')" />

                <h2 class="h6 mt-3">{{ __('rubrics.criteria') }}</h2>
                <x-field-error for="criteria" class="d-block mb-2" />

                @php
                    $blank = ['name' => '', 'competency' => '', 'EE' => '', 'ME' => '', 'AE' => '', 'BE' => ''];
                    $extra = ($rubric && ! $canChange) ? 0 : max(0, min(2, $max - count($criteria)));
                    $rows = [...$criteria, ...array_fill(0, $extra, $blank)];
                @endphp
                @foreach ($rows as $index => $row)
                    @php $isExtra = $index >= count($criteria); @endphp
                    @if ($isExtra)
                        <details class="teos-rubric-extra mb-2">
                            <summary class="btn btn-outline-primary btn-sm"><x-icon name="plus" :size="16" />{{ __('rubrics.add_criterion') }}</summary>
                    @endif
                    <fieldset class="teos-card teos-rubric-criterion mb-2">
                        <legend class="teos-card-title">{{ __('rubrics.criterion', ['number' => $index + 1]) }}</legend>
                        <x-input :name="'criteria['.$index.'][name]'" :id="'criterion-'.$index.'-name'" :label="__('rubrics.criterion_name')" :value="$row['name']" maxlength="150" autocomplete="off" />
                        <x-select :name="'criteria['.$index.'][competency]'" :id="'criterion-'.$index.'-competency'" :label="__('rubrics.competency')" :options="$competencies" :selected="$row['competency'] ?? ''" :placeholder="__('rubrics.no_competency')" />
                        <div class="teos-rubric-levels">
                            @foreach ($levels as $level)
                                <x-textarea :name="'criteria['.$index.']['.$level->value.']'" :id="'criterion-'.$index.'-'.$level->value" :label="$level->value.' · '.$level->label()" :value="$row[$level->value] ?? ''" rows="2" />
                            @endforeach
                        </div>
                        @if (! $isExtra && count($criteria) > 1)
                            <p class="small text-muted mb-0">{{ __('rubrics.remove_help') }}</p>
                        @endif
                    </fieldset>
                    @if ($isExtra)
                        </details>
                    @endif
                @endforeach

                @if (! $rubric || $canChange)
                    <div class="teos-sticky-actions d-grid"><x-button size="lg">{{ __('rubrics.save') }}</x-button></div>
                @endif
            </fieldset>
        </x-safe-form>

        @if ($rubric && $canChange)
            <x-safe-form :action="route('rubrics.destroy', $rubric)" method="DELETE" class="mt-4">
                <x-field-error for="rubric" class="d-block mb-2" />
                <p class="small text-muted">{{ __('rubrics.delete_help') }}</p>
                <div class="d-grid d-sm-block"><x-button variant="outline-secondary">{{ __('rubrics.delete') }}</x-button></div>
            </x-safe-form>
        @endif
    @endif
@endsection
