{{-- resources/views/assignments/index.blade.php --}}
{{-- What I teach: a card per class with its learning areas (and who teaches them in a school); add or remove. --}}
@extends('layouts.app')

@section('title', __('assignments.title'))

@section('content')
    <x-page-header :title="__('assignments.title')">
        <x-slot:actions>
            <x-button variant="outline-secondary" :href="route('curriculum.index')"><x-icon name="curriculum" :size="18" />{{ __('assignments.curriculum_link') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($classes->isEmpty())
        <x-empty-state
            icon="classes"
            :title="$canManage ? __('assignments.no_classes') : __('assignments.nothing_assigned')"
            :text="$canManage ? __('assignments.no_classes_help') : __('assignments.nothing_assigned_help')"
        >
            @if ($canManage)
                <x-button :href="route('classes.create')"><x-icon name="plus" :size="18" />{{ __('learners.add_class') }}</x-button>
            @endif
        </x-empty-state>
    @else
        <div class="teos-class-grid">
            @foreach ($classes as $class)
                <section class="teos-card" aria-labelledby="class-{{ $class->id }}">
                    <div class="teos-card-head">
                        <h2 id="class-{{ $class->id }}" class="teos-card-title">{{ __('learners.class_option', ['name' => $class->name, 'year' => $class->year]) }}</h2>
                        @if ($canManage)
                            <a href="{{ route('assignments.create', ['class' => $class->id]) }}" class="btn btn-sm btn-outline-secondary"><x-icon name="plus" :size="16" />{{ __('assignments.choose') }}</a>
                        @endif
                    </div>
                    @if ($class->assignments->isEmpty())
                        <p class="small text-muted mb-0">{{ __('assignments.none_yet') }}</p>
                    @else
                        <ul class="teos-rows">
                            @foreach ($class->assignments->sortBy(fn ($assignment) => $assignment->learningArea->name) as $assignment)
                                <li>
                                    <div class="teos-rows-item">
                                        <span class="teos-rows-main">
                                            <span class="teos-rows-title">{{ $assignment->learningArea->name }}</span>
                                            @if ($schoolMode && $assignment->teacher)
                                                <span class="teos-rows-meta">{{ $assignment->teacher->name }}</span>
                                            @endif
                                        </span>
                                        @can('delete', $assignment)
                                            <x-safe-form :action="route('assignments.destroy', $assignment)" method="DELETE" class="m-0">
                                                <x-button variant="ghost" size="sm" aria-label="{{ __('assignments.remove') }} {{ $assignment->learningArea->name }}">{{ __('assignments.remove') }}</x-button>
                                            </x-safe-form>
                                        @endcan
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>

        <div class="mt-3">{{ $classes->onEachSide(1)->links() }}</div>
    @endif
@endsection
