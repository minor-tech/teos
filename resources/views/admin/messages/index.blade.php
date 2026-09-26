{{-- resources/views/admin/messages/index.blade.php --}}
{{-- Messages from the public contact page, newest first; unread ones stand out. --}}
@extends('layouts.app')

@section('title', __('admin.messages.title'))

@section('content')
    <x-page-header :title="__('admin.messages.title')" :description="trans_choice('admin.messages.unread_count', $unread, ['count' => $unread])" />

    <nav class="teos-tabs" aria-label="{{ __('admin.messages.filter') }}">
        <a href="{{ route('admin.messages.index') }}" @if (! $unreadOnly) aria-current="page" @endif>{{ __('admin.messages.all') }}</a>
        <a href="{{ route('admin.messages.index', ['unread' => 1]) }}" @if ($unreadOnly) aria-current="page" @endif>{{ __('admin.messages.unread') }}</a>
    </nav>

    @if ($messages->isEmpty())
        <x-empty-state icon="messages" :title="__('admin.messages.empty')" :text="__('admin.messages.empty_help')" />
    @else
        <div class="teos-card teos-table-card">
            <ul class="teos-rows teos-rows-flush">
                @foreach ($messages as $message)
                    <li @class(['is-unread' => ! $message->isRead()])>
                        <a href="{{ route('admin.messages.show', $message) }}">
                            <span class="teos-avatar" aria-hidden="true">{{ \App\Support\Initials::of($message->name) }}</span>
                            <span class="teos-rows-main">
                                <span class="teos-rows-title">
                                    {{ $message->name }}
                                    @unless ($message->isRead())
                                        <span class="badge text-bg-primary ms-1">{{ __('admin.messages.new') }}</span>
                                    @endunless
                                </span>
                                <span class="teos-rows-meta text-truncate">{{ \Illuminate\Support\Str::limit($message->message, 90) }}</span>
                            </span>
                            <span class="teos-rows-meta text-nowrap">{{ $message->created_at->diffForHumans(short: true) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="mt-3">{{ $messages->onEachSide(1)->links() }}</div>
    @endif
@endsection
