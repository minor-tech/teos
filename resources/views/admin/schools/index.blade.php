{{-- resources/views/admin/schools/index.blade.php --}}
@extends('layouts.app')

@section('title', __('admin.schools.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('admin.schools.title') }}</h1>

    <form method="GET" action="{{ route('admin.schools.index') }}" class="mb-3">
        <x-input name="q" type="search" :label="__('admin.schools.search')" :value="$filters['q'] ?? ''" />
        <div class="row g-2">
            <div class="col-6">
                <x-select name="county" :label="__('admin.schools.county')" :placeholder="__('admin.schools.any_county')" :options="array_combine($counties, $counties)" :selected="$filters['county'] ?? ''" />
            </div>
            <div class="col-6">
                <x-select name="status" :label="__('admin.schools.status')" :placeholder="__('admin.schools.any_status')" :options="$statuses" :selected="$filters['status'] ?? ''" />
            </div>
        </div>
        <x-checkbox name="personal" :label="__('admin.schools.show_personal')" :checked="! empty($filters['personal'])" />
        <div class="d-grid">
            <x-button variant="outline-primary">{{ __('admin.schools.filter') }}</x-button>
        </div>
    </form>

    @forelse ($schools as $school)
        <a href="{{ route('admin.schools.show', $school) }}" class="teos-list-row">
            <span class="d-flex justify-content-between align-items-start gap-2">
                <span class="fw-semibold">{{ $school->name }}</span>
                @include('admin.schools.partials.status-badge', ['status' => $school->status, 'personal' => $school->is_personal])
            </span>
            <span class="text-muted small">
                {{ collect([$school->sub_county, $school->county])->filter()->implode(' · ') }}
                · {{ trans_choice('admin.schools.teachers', $school->teachers_count, ['count' => $school->teachers_count]) }}
            </span>
            @if ($school->pending_claims_count > 0)
                <span class="badge text-bg-accent align-self-start">{{ trans_choice('admin.schools.pending_claims', $school->pending_claims_count, ['count' => $school->pending_claims_count]) }}</span>
            @endif
        </a>
    @empty
        <x-empty-state :title="__('admin.schools.none')" />
    @endforelse

    <div class="mt-3">
        {{ $schools->onEachSide(1)->links() }}
    </div>
@endsection
