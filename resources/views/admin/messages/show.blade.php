{{-- resources/views/admin/messages/show.blade.php --}}
{{-- One contact message, with quick ways to answer (call, WhatsApp, email). Opening it marks it read. --}}
@extends('layouts.app')

@section('title', $message->name)

@section('content')
    @php
        $phone = \App\Support\PhoneNumber::display($message->phone);
        $international = ltrim((string) $message->phone, '+');
    @endphp

    <x-page-header :title="$message->name" :back="route('admin.messages.index')" :back-label="__('admin.messages.title')" :subtitle="$message->created_at->translatedFormat('l j F Y, H:i')">
        <x-slot:actions>
            <x-button variant="outline-secondary" :href="'https://wa.me/'.$international"><x-icon name="whatsapp" :size="18" />{{ __('admin.messages.whatsapp') }}</x-button>
            <x-button :href="'tel:'.$message->phone"><x-icon name="phone" :size="18" />{{ __('admin.messages.call') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="teos-columns">
        <section class="teos-card" aria-labelledby="message-title">
            <h2 id="message-title" class="teos-card-title mb-3">{{ __('admin.messages.message') }}</h2>
            <p class="teos-message-body mb-0">{{ $message->message }}</p>
        </section>

        <section class="teos-card" aria-labelledby="from-title">
            <h2 id="from-title" class="teos-card-title mb-3">{{ __('admin.messages.from') }}</h2>
            <dl class="teos-facts">
                <dt>{{ __('site.contact.fields.phone') }}</dt>
                <dd>{{ $phone }}</dd>
                @if ($message->email)
                    <dt>{{ __('admin.messages.email') }}</dt>
                    <dd><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd>
                @endif
                @if ($message->school)
                    <dt>{{ __('admin.messages.school') }}</dt>
                    <dd>{{ $message->school }}</dd>
                @endif
            </dl>
        </section>
    </div>
@endsection
