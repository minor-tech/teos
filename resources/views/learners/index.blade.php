{{-- resources/views/learners/index.blade.php --}}
@extends('layouts.app')

@section('title', __('learners.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('learners.title') }}</h1>

    @if ($canCreate && $classes === [])
        <x-empty-state :title="__('learners.empty')" :text="__('learners.needs_class')">
            <div class="d-grid"><x-button :href="route('classes.create')">{{ __('learners.add_class') }}</x-button></div>
        </x-empty-state>
    @else
        @if ($canCreate)
            <div class="d-grid gap-2 mb-2">
                <x-button :href="route('learners.import', array_filter(['class' => $classId]))">{{ __('learners.add_many') }}</x-button>
                <x-button variant="outline-primary" :href="route('learners.create', array_filter(['class' => $classId]))">{{ __('learners.add') }}</x-button>
            </div>
            <p class="small mb-3">
                <a href="{{ route('learners.move', array_filter(['class' => $classId])) }}">{{ __('learners.move_link') }}</a>
                · <a href="{{ route('learners.promote', array_filter(['class' => $classId])) }}">{{ __('learners.promote_link') }}</a>
            </p>
        @endif

        <form method="GET" action="{{ route('learners.index') }}" class="mb-3">
            <x-select name="class" :label="__('learners.filter_class')" :placeholder="__('learners.all_classes')" :options="$classes" :selected="$classId" />
            <x-input name="q" type="search" :label="__('learners.search')" :value="$search" />
            <div class="d-grid">
                <x-button variant="outline-primary">{{ __('learners.search_button') }}</x-button>
            </div>
        </form>

        @forelse ($learners as $learner)
            <div class="teos-list-row">
                <span class="d-flex justify-content-between align-items-center gap-2">
                    <span class="fw-semibold">{{ $learner->full_name }}</span>
                    @can('update', $learner)
                        <x-button variant="link" size="sm" :href="route('learners.edit', $learner)">{{ __('learners.edit') }}</x-button>
                    @endcan
                </span>
                <span class="text-muted small">
                    {{ __('learners.line', [
                        'admission' => $learner->admission_number,
                        'class' => $learner->currentClass?->schoolClass
                            ? __('learners.class_option', ['name' => $learner->currentClass->schoolClass->name, 'year' => $learner->currentClass->year])
                            : __('learners.no_class'),
                    ]) }}
                </span>
                @if ($learner->status !== \App\Enums\LearnerStatus::Active)
                    <span class="badge text-bg-secondary align-self-start">{{ $learner->status->label() }}</span>
                @endif
            </div>
        @empty
            <x-empty-state
                :title="$classId || $search !== '' ? __('learners.no_match') : __('learners.empty')"
                :text="$canCreate && ! $classId && $search === '' ? __('learners.empty_help') : null"
            />
        @endforelse

        <div class="mt-3">{{ $learners->onEachSide(1)->links() }}</div>
    @endif
@endsection
