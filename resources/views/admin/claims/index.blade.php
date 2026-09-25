{{-- resources/views/admin/claims/index.blade.php --}}
@extends('layouts.app')

@section('title', __('admin.claims.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('admin.claims.title') }}</h1>

    <form method="GET" action="{{ route('admin.claims.index') }}" class="mb-3">
        <div class="row g-2 align-items-end">
            <div class="col">
                <x-select name="status" :label="__('admin.claims.status')" :options="$statuses" :selected="$status->value" class="mb-0" />
            </div>
            <div class="col-auto mb-3">
                <x-button variant="outline-primary">{{ __('admin.schools.filter') }}</x-button>
            </div>
        </div>
    </form>

    @forelse ($claims as $claim)
        <a href="{{ route('admin.claims.show', $claim->id) }}" class="teos-list-row">
            <span class="fw-semibold">{{ $claim->school->name }}</span>
            <span class="text-muted small">{{ __('admin.claims.line', [
                'name' => $claim->user->name,
                'position' => $claim->position->label(),
                'when' => $claim->created_at->diffForHumans(),
            ]) }}</span>
        </a>
    @empty
        <x-empty-state :title="__('admin.claims.none')" />
    @endforelse

    <div class="mt-3">{{ $claims->onEachSide(1)->links() }}</div>
@endsection
