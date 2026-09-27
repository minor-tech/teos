{{-- resources/views/lesson-notes/index.blade.php --}}
{{-- The lesson notes library: the teacher's own notes, or notes colleagues shared; search by topic, filter by learning
     area and strand, newest first. --}}
@extends('layouts.app')

@section('title', __('lesson_notes.title'))

@section('content')
    <x-page-header :title="__('lesson_notes.title')" :description="__('lesson_notes.intro')" />

    <div class="d-grid d-sm-block mb-3"><x-button :href="route('lesson-notes.create')"><x-icon name="plus" :size="18" />{{ __('lesson_notes.new') }}</x-button></div>

    <nav class="teos-day-tabs mb-3" aria-label="{{ __('lesson_notes.title') }}">
        <a href="{{ route('lesson-notes.index') }}" @class(['btn btn-sm', 'btn-primary' => $scope === 'mine', 'btn-outline-primary' => $scope !== 'mine']) @if ($scope === 'mine') aria-current="page" @endif>{{ __('lesson_notes.mine') }}</a>
        <a href="{{ route('lesson-notes.index', ['scope' => 'shared']) }}" @class(['btn btn-sm', 'btn-primary' => $scope === 'shared', 'btn-outline-primary' => $scope !== 'shared']) @if ($scope === 'shared') aria-current="page" @endif>{{ __('lesson_notes.shared') }}</a>
    </nav>

    <form method="GET" action="{{ route('lesson-notes.index') }}" class="teos-filters teos-filters-4">
        @if ($scope === 'shared')<input type="hidden" name="scope" value="shared">@endif
        <x-input name="q" type="search" :label="__('lesson_notes.search')" :value="$search" maxlength="100" />
        <x-select name="area" :label="__('assessments.subject')" :placeholder="__('lesson_notes.all_areas')" :options="$areas" :selected="$areaId" data-teos-submit-on-change />
        @if ($strands !== [])
            <x-select name="strand" :label="__('lesson_notes.sub_strand')" :placeholder="__('lesson_notes.all_strands')" :options="$strands" :selected="$strandId" data-teos-submit-on-change />
        @endif
        <div class="d-grid"><x-button variant="outline-primary">{{ __('lesson_notes.filter') }}</x-button></div>
    </form>

    @if ($notes->isEmpty())
        <x-empty-state icon="notebook" :title="$scope === 'shared' ? __('lesson_notes.empty_shared') : __('lesson_notes.empty')" :text="$scope === 'shared' ? null : __('lesson_notes.empty_help')" />
    @else
        <ul class="teos-rows">
            @foreach ($notes as $note)
                <li>
                    <a href="{{ route('lesson-notes.show', $note) }}" class="teos-rows-item">
                        <span class="teos-rows-main">
                            <span class="teos-rows-title">{{ $note->topic }}</span>
                            <span class="teos-rows-meta">
                                {{ $note->learningArea?->name }}@if ($note->subStrand) · {{ $note->subStrand->number }} {{ $note->subStrand->name }}@endif
                                · @if ($scope === 'shared'){{ __('lesson_notes.by', ['name' => $note->owner?->name]) }}@else{{ __('lesson_notes.updated', ['date' => $note->updated_at->translatedFormat('j M')]) }}@endif
                            </span>
                        </span>
                        @if ($note->status === 'generating')
                            <span class="teos-status teos-status-scoring">{{ __('lesson_notes.status_generating') }}</span>
                        @elseif ($note->status === 'failed')
                            <span class="teos-status teos-status-closed">{{ __('lesson_notes.status_failed') }}</span>
                        @elseif ($note->ai_drafted)
                            <span class="teos-ai-badge">{{ __('forms.ai_draft') }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $notes->onEachSide(1)->links() }}</div>
    @endif
@endsection
