{{-- resources/views/admin/schools/index.blade.php --}}
@extends('layouts.app')

@section('title', __('admin.schools.title'))

@section('content')
    <x-page-header :title="__('admin.schools.title')" />
    <form method="GET" action="{{ route('admin.schools.index') }}" class="teos-card mb-4" role="search">
        <div class="teos-filters teos-filters-4 mb-0">
            <x-input name="q" type="search" :label="__('admin.schools.search')" :value="$filters['q'] ?? ''" />
            <x-select name="county" :label="__('admin.schools.county')" :placeholder="__('admin.schools.any_county')" :options="array_combine($counties, $counties)" :selected="$filters['county'] ?? ''" />
            <x-select name="status" :label="__('admin.schools.status')" :placeholder="__('admin.schools.any_status')" :options="$statuses" :selected="$filters['status'] ?? ''" />
            <x-button variant="outline-secondary"><x-icon name="filter" :size="18" />{{ __('admin.schools.filter') }}</x-button>
        </div>
        <x-checkbox name="personal" :label="__('admin.schools.show_personal')" :checked="! empty($filters['personal'])" class="mb-0" />
    </form>

    @if ($schools->isEmpty())
        <x-empty-state icon="school" :title="__('admin.schools.none')" />
    @else
        <div class="teos-card teos-table-card">
            <table class="teos-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('admin.schools.col_school') }}</th>
                        <th scope="col">{{ __('admin.schools.county') }}</th>
                        <th scope="col">{{ __('admin.schools.col_teachers') }}</th>
                        <th scope="col">{{ __('admin.schools.status') }}</th>
                        <th scope="col"><span class="visually-hidden">{{ __('admin.schools.open') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($schools as $school)
                        <tr>
                            <th scope="row" class="teos-table-name">
                                <a href="{{ route('admin.schools.show', $school) }}" class="teos-table-link">{{ $school->name }}</a>
                                @if ($school->pending_claims_count > 0)
                                    <span class="badge text-bg-warning d-inline-block mt-1">{{ trans_choice('admin.schools.pending_claims', $school->pending_claims_count, ['count' => $school->pending_claims_count]) }}</span>
                                @endif
                            </th>
                            <td data-label="{{ __('admin.schools.county') }}">{{ collect([$school->sub_county, $school->county])->filter()->implode(' · ') }}</td>
                            <td data-label="{{ __('admin.schools.col_teachers') }}">{{ trans_choice('admin.schools.teachers', $school->teachers_count, ['count' => $school->teachers_count]) }}</td>
                            <td>@include('admin.schools.partials.status-badge', ['status' => $school->status, 'personal' => $school->is_personal])</td>
                            <td class="teos-table-action"><a href="{{ route('admin.schools.show', $school) }}" class="teos-icon-btn" aria-label="{{ __('admin.schools.open') }} {{ $school->name }}"><x-icon name="next" :size="18" /></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $schools->onEachSide(1)->links() }}</div>
    @endif
@endsection
