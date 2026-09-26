{{-- resources/views/reminders/index.blade.php --}}
{{-- The teacher's in-app reminders, newest first; unread ones stand out. --}}
@extends('layouts.app')

@section('title', __('reminders.title'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('reminders.title')" :compact-actions="true">
            <x-slot:actions>
                <x-button variant="outline-secondary" :href="route('reminders.settings')"><x-icon name="settings" :size="18" />{{ __('reminders.settings.title') }}</x-button>
            </x-slot:actions>
        </x-page-header>
        @if ($reminders->contains(fn ($reminder) => $reminder->read_at === null))
            <x-safe-form :action="route('reminders.read-all')" class="mb-3">
                <x-button variant="ghost" size="sm"><x-icon name="check" :size="16" />{{ __('reminders.mark_all_read') }}</x-button>
            </x-safe-form>
        @endif

        @forelse ($reminders as $reminder)
            <a href="{{ route('reminders.open', $reminder->id) }}" @class(['teos-list-row', 'teos-reminder-unread' => $reminder->read_at === null])>
                <span class="fw-semibold">{{ $reminder->data['title'] ?? '' }}</span>
                @if ($reminder->data['body'] ?? null)
                    <span class="small">{{ $reminder->data['body'] }}</span>
                @endif
                <span class="small text-muted">{{ $reminder->created_at->diffForHumans() }}</span>
            </a>
        @empty
            <x-empty-state icon="reminders" :title="__('reminders.none')" />
        @endforelse

        <div class="mt-3">{{ $reminders->onEachSide(1)->links() }}</div>
    </div>
@endsection
