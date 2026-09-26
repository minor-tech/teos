{{-- resources/views/classes/index.blade.php --}}
{{-- The classes: a table on larger screens (cards on phones) with the class teacher and how many learners. --}}
@extends('layouts.app')

@section('title', __('classes.title'))

@section('content')
    <x-page-header :title="__('classes.title')">
        @if ($canCreate)
            <x-slot:actions>
                <x-button :href="route('classes.create')"><x-icon name="plus" :size="18" />{{ __('classes.add') }}</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($classes->isEmpty())
        <x-empty-state icon="classes" :title="__('classes.empty')" :text="$canCreate ? __('classes.empty_help') : null">
            @if ($canCreate)
                <x-button :href="route('classes.create')"><x-icon name="plus" :size="18" />{{ __('classes.add') }}</x-button>
            @endif
        </x-empty-state>
    @else
        <div class="teos-card teos-table-card">
            <table class="teos-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('classes.col_class') }}</th>
                        <th scope="col">{{ __('classes.col_teacher') }}</th>
                        <th scope="col">{{ __('classes.col_learners') }}</th>
                        <th scope="col"><span class="visually-hidden">{{ __('classes.edit') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($classes as $class)
                        <tr>
                            <th scope="row" class="teos-table-name">
                                {{ $class->name }}
                                <span class="d-block small fw-normal text-muted">{{ __('classes.line', ['year' => $class->year, 'teacher' => $class->classTeacher?->name ?? __('classes.no_class_teacher')]) }}</span>
                            </th>
                            <td class="d-none d-md-table-cell">{{ $class->classTeacher?->name ?? __('classes.no_class_teacher') }}</td>
                            <td data-label="{{ __('classes.col_learners') }}">
                                <a href="{{ route('learners.index', ['class' => $class->id]) }}">{{ trans_choice('classes.learners', $class->learner_classes_count, ['count' => $class->learner_classes_count]) }}</a>
                            </td>
                            <td class="teos-table-action">
                                @can('update', $class)
                                    <a href="{{ route('classes.edit', $class) }}" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('classes.edit') }} {{ $class->name }}">{{ __('classes.edit') }}</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $classes->onEachSide(1)->links() }}</div>
    @endif
@endsection
