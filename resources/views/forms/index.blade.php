{{-- resources/views/forms/index.blade.php --}}
{{-- The Forms area: the forms for the teacher's grades, each with its template status (official or TEOS) and how many
     are drafted or issued this year; and the head of institution printed on them. --}}
@extends('layouts.app')

@section('title', __('forms.title'))

@section('content')
    <x-page-header :title="__('forms.title')" :description="__('forms.intro')" />

    @if ($forms === [])
        <x-empty-state icon="document" :title="__('forms.none')" :text="__('forms.none_help')" />
    @else
        <div class="teos-forms-grid">
            @foreach ($forms as $definition)
                @php
                    $rows = $counts->get($definition->key, collect());
                    $drafts = (int) $rows->where('status', 'draft')->sum('total');
                    $issued = (int) $rows->where('status', 'issued')->sum('total');
                    $official = \App\Models\FormTemplate::activeFor($definition->key) !== null;
                @endphp
                <a href="{{ route('forms.show', $definition->key) }}" class="teos-form-card">
                    <span class="teos-form-card-head">
                        <span class="teos-knec-tile is-form" aria-hidden="true"><x-icon name="document" :size="22" /></span>
                        <span class="teos-form-card-title">{{ $definition->name() }}</span>
                    </span>
                    <span class="small text-muted">{{ $definition->description() }}</span>
                    <span class="d-flex flex-wrap gap-2 align-items-center">
                        <span @class(['teos-template-badge', 'is-official' => $official])>{{ \App\Support\Forms\FormRender::templateLabel($definition->key) }}</span>
                        <span class="small text-muted">{{ $definition->grades ? __('forms.for_grades', ['grades' => implode(', ', array_map(fn ($grade) => $grade->label(), $definition->grades))]) : __('forms.all_grades') }}</span>
                    </span>
                    @if ($definition->issued)
                        <span class="small teos-num">{{ __('forms.counts', ['drafts' => $drafts, 'issued' => $issued]) }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endif

    <section class="teos-card mt-4" aria-labelledby="head-title">
        <h2 id="head-title" class="teos-card-title mb-1">{{ __('forms.head.title') }}</h2>
        <p class="small text-muted">{{ __('forms.head.help') }}</p>
        @if ($canEditHead)
            <x-safe-form :action="route('forms.head')" method="PUT">
                <x-input name="head_name" :label="__('forms.head.name')" :value="$school?->head_name" maxlength="120" autocomplete="off" />
                <div class="d-grid d-sm-block"><x-button variant="outline-primary">{{ __('forms.head.save') }}</x-button></div>
            </x-safe-form>
        @else
            <p class="mb-0 fw-semibold">{{ $school?->head_name ?? __('forms.head.not_set') }}</p>
            <p class="small text-muted mb-0">{{ __('forms.head.view_only') }}</p>
        @endif
    </section>
@endsection
