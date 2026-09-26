{{-- resources/views/settings/index.blade.php --}}
{{-- Appearance on this device, and links to the account settings that live on their own pages.
     Works without JavaScript: the form sends the choices as query values (see SettingsController). --}}
@extends('layouts.app')

@section('title', __('settings.title'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('settings.title')" />

        <section class="teos-section" aria-labelledby="appearance-title">
            <h2 id="appearance-title" class="teos-section-title">{{ __('settings.appearance') }}</h2>
            <form method="GET" action="{{ route('settings') }}" class="teos-card">
                <fieldset class="mb-4">
                    <legend class="mb-2">{{ __('settings.theme') }}</legend>
                    <div class="teos-segmented" role="radiogroup">
                        @foreach (['system' => 'system', 'light' => 'sun', 'dark' => 'moon'] as $value => $iconName)
                            <input type="radio" class="btn-check" name="theme" id="theme-{{ $value }}" value="{{ $value }}" @checked($theme === $value) data-teos-theme-choice>
                            <label for="theme-{{ $value }}"><x-icon :name="$iconName" :size="18" />{{ __('settings.themes.'.$value) }}</label>
                        @endforeach
                    </div>
                </fieldset>

                <input type="hidden" name="effects" value="off">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" name="effects" value="on" id="field-effects" @checked($effects) aria-describedby="field-effects-help" data-teos-effects-choice>
                    <label class="form-check-label fw-semibold" for="field-effects">{{ __('settings.effects') }}</label>
                </div>
                <p id="field-effects-help" class="form-text mt-0">{{ __('settings.effects_help') }}</p>
                <p class="form-text">{{ __('settings.appearance_help') }}</p>

                <noscript><x-button>{{ __('settings.save') }}</x-button></noscript>
            </form>
        </section>

        <section class="teos-section" aria-labelledby="account-title">
            <h2 id="account-title" class="teos-section-title">{{ __('settings.account') }}</h2>
            <ul class="teos-list">
                <li><a href="{{ route('reminders.settings') }}" class="teos-list-row"><span class="teos-list-row-lead"><span class="teos-list-row-icon"><x-icon name="reminders" /></span><span class="fw-semibold">{{ __('settings.reminders') }}</span></span></a></li>
                <li><a href="{{ route('password.change') }}" class="teos-list-row"><span class="teos-list-row-lead"><span class="teos-list-row-icon"><x-icon name="lock" /></span><span class="fw-semibold">{{ __('settings.password') }}</span></span></a></li>
            </ul>
        </section>
    </div>
@endsection
