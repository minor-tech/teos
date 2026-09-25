{{-- resources/views/assignments/index.blade.php --}}
@extends('layouts.app')

@section('title', __('assignments.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('assignments.title') }}</h1>

    <div class="d-grid mb-3">
        <x-button variant="outline-primary" :href="route('curriculum.index')">{{ __('assignments.curriculum_link') }}</x-button>
    </div>

    @forelse ($classes as $class)
        <div class="teos-list-row">
            <span class="d-flex justify-content-between align-items-center gap-2">
                <span class="fw-semibold">{{ __('learners.class_option', ['name' => $class->name, 'year' => $class->year]) }}</span>
                @if ($canManage)
                    <x-button variant="link" size="sm" :href="route('assignments.create', ['class' => $class->id])">{{ __('assignments.choose') }}</x-button>
                @endif
            </span>
            @forelse ($class->assignments->sortBy(fn ($assignment) => $assignment->learningArea->name) as $assignment)
                <span class="d-flex justify-content-between align-items-center gap-2 small">
                    <span>
                        {{ $assignment->learningArea->name }}
                        @if ($schoolMode)
                            <span class="text-muted">· {{ $assignment->teacher?->name }}</span>
                        @endif
                    </span>
                    @can('delete', $assignment)
                        <x-safe-form :action="route('assignments.destroy', $assignment)" method="DELETE" class="m-0">
                            <x-button variant="link" size="sm" class="p-0">{{ __('assignments.remove') }}</x-button>
                        </x-safe-form>
                    @endcan
                </span>
            @empty
                <span class="text-muted small">{{ __('assignments.none_yet') }}</span>
            @endforelse
        </div>
    @empty
        <x-empty-state
            :title="$canManage ? __('assignments.no_classes') : __('assignments.nothing_assigned')"
            :text="$canManage ? __('assignments.no_classes_help') : __('assignments.nothing_assigned_help')"
        >
            @if ($canManage)
                <div class="d-grid"><x-button :href="route('classes.create')">{{ __('learners.add_class') }}</x-button></div>
            @endif
        </x-empty-state>
    @endforelse

    <div class="mt-3">{{ $classes->onEachSide(1)->links() }}</div>
@endsection
