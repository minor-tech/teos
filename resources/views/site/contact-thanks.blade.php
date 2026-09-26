{{-- resources/views/site/contact-thanks.blade.php --}}
@extends('layouts.public')

@section('title', __('site.contact.thanks_title').' · '.__('ui.app_name'))

@section('content')
    <section class="teos-site-section">
        <div class="teos-site-container">
            <x-empty-state icon="success" :title="__('site.contact.thanks_title')" :text="__('site.contact.thanks_text')">
                <x-button :href="url('/')">{{ __('site.contact.thanks_back') }}</x-button>
            </x-empty-state>
        </div>
    </section>
@endsection
