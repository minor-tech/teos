{{-- resources/views/admin/schools/partials/status-badge.blade.php --}}
@php
    $class = match ($status) {
        \App\Enums\SchoolStatus::Claimed => 'text-bg-success',
        \App\Enums\SchoolStatus::Suspended => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
@endphp

<span class="badge {{ $class }}">{{ $status->label() }}</span>
@if (! empty($personal))
    <span class="badge text-bg-accent">{{ __('admin.schools.personal_badge') }}</span>
@endif
