{{-- resources/views/scans/index.blade.php --}}
{{-- The teacher's own scans, newest first: what's being read, what waits for review. --}}
@extends('layouts.app')

@section('title', __('scans.my_scans'))

@section('content')
    <h1 class="teos-page-title">{{ __('scans.my_scans') }}</h1>
    @include('scans.partials.test-mode')

    @forelse ($scans as $scan)
        <a href="{{ route('scans.show', $scan) }}" class="teos-list-row">
            <span class="d-flex justify-content-between align-items-center gap-2">
                <span class="fw-semibold">{{ $scan->kind->label() }}</span>
                <span @class(['badge', 'text-bg-accent' => $scan->status === \App\Enums\ScanStatus::Ready, 'text-bg-secondary' => $scan->status !== \App\Enums\ScanStatus::Ready])>{{ $scan->status->label() }}</span>
            </span>
            <span class="text-muted small">{{ trans_choice('scans.pages', $scan->pages, ['count' => $scan->pages]) }} · {{ $scan->created_at->format('j M, H:i') }}</span>
        </a>
    @empty
        <x-empty-state :title="__('scans.none')" />
    @endforelse

    <div class="mt-3">{{ $scans->onEachSide(1)->links() }}</div>
@endsection
