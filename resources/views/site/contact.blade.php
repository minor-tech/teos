{{-- resources/views/site/contact.blade.php --}}
{{-- Contact form (saved for the super admin, emailed to the admin address) and the phone / WhatsApp block. --}}
@extends('layouts.public')

@section('title', __('site.meta.contact_title'))
@section('description', __('site.meta.contact_description'))

@section('content')
    <section class="teos-page-hero">
        <div class="teos-site-container">
            <h1>{{ __('site.contact.title') }}</h1>
            <p>{{ __('site.contact.lead') }}</p>
        </div>
    </section>

    <section class="teos-site-section">
        <div class="teos-site-container teos-contact-grid">
            <div class="teos-card">
                <h2 class="teos-card-title mb-3">{{ __('site.contact.form_title') }}</h2>
                <x-safe-form :action="route('contact.store')">
                    <x-input name="name" :label="__('site.contact.fields.name')" autocomplete="name" autocapitalize="words" maxlength="100" required />
                    <x-input name="phone" type="tel" :label="__('site.contact.fields.phone')" inputmode="tel" autocomplete="tel" placeholder="0712345678" maxlength="20" required />
                    <div class="row g-0 gx-md-3">
                        <div class="col-md-6"><x-input name="email" type="email" :label="__('site.contact.fields.email')" autocomplete="email" maxlength="150" /></div>
                        <div class="col-md-6"><x-input name="school" :label="__('site.contact.fields.school')" autocomplete="organization" maxlength="150" /></div>
                    </div>
                    <x-textarea name="message" :label="__('site.contact.fields.message')" :help="__('site.contact.message_help')" :rows="5" maxlength="2000" required />

                    {{-- Honeypot: hidden from people, filled by bots. --}}
                    <div class="teos-honeypot" aria-hidden="true">
                        <label for="field-{{ $honeypot }}">{{ __('site.contact.honeypot') }}</label>
                        <input type="text" name="{{ $honeypot }}" id="field-{{ $honeypot }}" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="d-grid">
                        <x-button size="lg"><x-icon name="send" :size="18" />{{ __('site.contact.send') }}</x-button>
                    </div>
                </x-safe-form>
            </div>

            <aside class="teos-card" aria-labelledby="reach-title">
                <h2 id="reach-title" class="teos-card-title mb-2">{{ __('site.contact.reach_title') }}</h2>
                <div class="teos-contact-channel">
                    <span class="teos-strip-icon"><x-icon name="phone" :size="20" /></span>
                    <span>
                        <span class="d-block small text-muted">{{ __('site.contact.phone') }}</span>
                        <span class="fw-semibold">{{ config('teos.contact.phone') }}</span>
                    </span>
                </div>
                <div class="teos-contact-channel">
                    <span class="teos-strip-icon"><x-icon name="whatsapp" :size="20" /></span>
                    <span class="flex-grow-1">
                        <span class="d-block small text-muted">{{ __('site.contact.whatsapp') }}</span>
                        <span class="fw-semibold">{{ config('teos.contact.whatsapp') }}</span>
                    </span>
                    @if (config('teos.contact.whatsapp_link'))
                        <a href="{{ config('teos.contact.whatsapp_link') }}" class="btn btn-sm btn-outline-secondary" rel="noopener">{{ __('site.contact.whatsapp_open') }}</a>
                    @endif
                </div>
                <p class="small text-muted mb-0 mt-3">{{ __('site.contact.hours') }}</p>
            </aside>
        </div>
    </section>
@endsection
