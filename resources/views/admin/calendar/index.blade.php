{{-- resources/views/admin/calendar/index.blade.php --}}
@extends('layouts.app')

@section('title', __('calendar.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('calendar.title') }}</h1>
    <p class="text-muted">{{ __('calendar.intro') }}</p>

    <div class="d-grid mb-3">
        <x-button :href="route('admin.calendar.create')">{{ __('calendar.add_year') }}</x-button>
    </div>

    @forelse ($years as $year)
        <a href="{{ route('admin.calendar.edit', $year) }}" class="teos-list-row">
            <span class="fw-semibold">{{ $year->year }}</span>
            @foreach ($year->terms as $term)
                <span class="text-muted small">
                    {{ __('calendar.term_line', [
                        'number' => $term->number,
                        'from' => $term->starts_on->format('j M'),
                        'to' => $term->ends_on->format('j M'),
                    ]) }}
                    @if ($term->half_term_starts_on)
                        · {{ __('calendar.half_term_line', ['from' => $term->half_term_starts_on->format('j M'), 'to' => $term->half_term_ends_on->format('j M')]) }}
                    @endif
                </span>
            @endforeach
        </a>
    @empty
        <x-empty-state :title="__('calendar.empty')" :text="__('calendar.empty_help')" />
    @endforelse
@endsection
