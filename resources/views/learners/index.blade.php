{{-- resources/views/learners/index.blade.php --}}
{{-- Learners: add many (the main action) or one, filter by class or search, then a table (cards on phones). --}}
@extends('layouts.app')

@section('title', __('learners.title'))

@section('content')
    <x-page-header :title="__('learners.title')" :description="__('learners.index_intro')">
        @if ($canCreate && $classes !== [])
            <x-slot:actions>
                <x-button variant="outline-secondary" :href="route('learners.create', array_filter(['class' => $classId]))"><x-icon name="plus" :size="18" />{{ __('learners.add_one') }}</x-button>
                <x-button :href="route('learners.import', array_filter(['class' => $classId]))"><x-icon name="learners" :size="18" />{{ __('learners.add_many') }}</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($canCreate && $classes === [])
        <x-empty-state icon="classes" :title="__('learners.empty')" :text="__('learners.needs_class')">
            <x-button :href="route('classes.create')"><x-icon name="plus" :size="18" />{{ __('learners.add_class') }}</x-button>
        </x-empty-state>
    @else
        <form method="GET" action="{{ route('learners.index') }}" class="teos-card teos-filters" role="search">
            <x-select name="class" :label="__('learners.filter_class')" :placeholder="__('learners.all_classes')" :options="$classes" :selected="$classId" />
            <x-input name="q" type="search" :label="__('learners.search')" :value="$search" />
            <x-button variant="outline-secondary"><x-icon name="search" :size="18" />{{ __('learners.search_button') }}</x-button>
        </form>

        @if ($learners->isEmpty())
            <x-empty-state
                icon="learners"
                :title="$classId || $search !== '' ? __('learners.no_match') : __('learners.empty')"
                :text="$canCreate && ! $classId && $search === '' ? __('learners.empty_help') : null"
            />
        @else
            <div class="teos-card teos-table-card">
                <table class="teos-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('learners.col_name') }}</th>
                            <th scope="col">{{ __('learners.col_admission') }}</th>
                            <th scope="col">{{ __('learners.col_class') }}</th>
                            <th scope="col">{{ __('learners.col_status') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('learners.edit') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($learners as $learner)
                            @php
                                $className = $learner->currentClass?->schoolClass
                                    ? __('learners.class_option', ['name' => $learner->currentClass->schoolClass->name, 'year' => $learner->currentClass->year])
                                    : __('learners.no_class');
                            @endphp
                            <tr>
                                <th scope="row" class="teos-table-name">
                                    {{ $learner->full_name }}
                                    <span class="d-block d-md-none small fw-normal text-muted">{{ __('learners.line', ['admission' => $learner->admission_number, 'class' => $className]) }}</span>
                                </th>
                                <td class="d-none d-md-table-cell">{{ $learner->admission_number }}</td>
                                <td class="d-none d-md-table-cell">{{ $className }}</td>
                                <td @class(['d-none d-md-table-cell' => $learner->status === \App\Enums\LearnerStatus::Active])>
                                    <span @class(['badge', 'text-bg-success' => $learner->status === \App\Enums\LearnerStatus::Active, 'text-bg-secondary' => $learner->status !== \App\Enums\LearnerStatus::Active])>{{ $learner->status->label() }}</span>
                                </td>
                                <td class="teos-table-action">
                                    @can('update', $learner)
                                        <a href="{{ route('learners.edit', $learner) }}" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('learners.edit') }} {{ $learner->full_name }}">{{ __('learners.edit') }}</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $learners->onEachSide(1)->links() }}</div>
        @endif

        @if ($canCreate)
            <p class="small mt-4 mb-0">
                <a href="{{ route('learners.move', array_filter(['class' => $classId])) }}">{{ __('learners.move_link') }}</a>
                · <a href="{{ route('learners.promote', array_filter(['class' => $classId])) }}">{{ __('learners.promote_link') }}</a>
                · <a href="{{ route('learners.details') }}">{{ __('learners.details.link') }}</a>
            </p>
        @endif
    @endif
@endsection
