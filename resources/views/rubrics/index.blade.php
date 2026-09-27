{{-- resources/views/rubrics/index.blade.php --}}
{{-- The school's rubrics: starter rubrics (TEOS templates aligned to the KNEC CBA Framework), ones its teachers built,
     and AI drafts to check. Build one, or describe a task and let AI draft it. --}}
@extends('layouts.app')

@section('title', __('rubrics.title'))

@section('content')
    <x-page-header :title="__('rubrics.title')" :description="__('rubrics.intro')" :back="route('assessments.index')" :back-label="__('assessments.back')" />

    <div class="teos-columns">
        <section class="mb-3" aria-labelledby="library-title">
            <h2 id="library-title" class="visually-hidden">{{ __('rubrics.title') }}</h2>
            <div class="d-grid d-sm-block mb-3"><x-button :href="route('rubrics.create')"><x-icon name="plus" :size="18" />{{ __('rubrics.new') }}</x-button></div>

            <ul class="teos-rows">
                @foreach ($rubrics as $rubric)
                    <li>
                        <a href="{{ route('rubrics.edit', $rubric) }}" class="teos-rows-item">
                            <span class="teos-rows-main">
                                <span class="teos-rows-title">{{ $rubric->name }}</span>
                                <span class="teos-rows-meta">{{ trans_choice('rubrics.criteria_count', $rubric->criteria_count, ['count' => $rubric->criteria_count]) }}@if ($rubric->task) · {{ \Illuminate\Support\Str::limit($rubric->task, 70) }}@endif</span>
                            </span>
                            @if ($rubric->status === 'drafting')
                                <span class="teos-status teos-status-scoring">{{ __('rubrics.drafting_label') }}</span>
                            @elseif ($rubric->status === 'draft')
                                <span class="teos-status teos-status-scoring">{{ __('rubrics.ai_label') }}</span>
                            @elseif ($rubric->source === 'starter')
                                <span class="teos-template-badge">{{ __('rubrics.starter_label') }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3">{{ $rubrics->onEachSide(1)->links() }}</div>
        </section>

        <section class="teos-card mb-3" aria-labelledby="ai-title">
            <h2 id="ai-title" class="teos-card-title mb-1">{{ __('rubrics.ai.title') }}</h2>
            <p class="small text-muted">{{ __('rubrics.ai.help') }}</p>
            <x-safe-form :action="route('rubrics.draft')">
                <x-textarea name="task" :label="__('rubrics.ai.task')" rows="3" maxlength="500" :help="__('rubrics.task_help')" required />
                <x-input name="name" :label="__('rubrics.ai.name')" maxlength="120" autocomplete="off" />
                <div class="d-grid"><x-button variant="outline-primary"><x-icon name="extract" :size="18" />{{ __('rubrics.ai.go') }}</x-button></div>
            </x-safe-form>
        </section>
    </div>
@endsection
