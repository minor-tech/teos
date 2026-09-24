{{-- resources/views/ui-kit/index.blade.php --}}
{{-- Local-only page showing every standard component, to check the look on a phone. --}}
@extends('layouts.app')

@section('title', __('ui_kit.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('ui_kit.title') }}</h1>
    <p class="text-muted">{{ __('ui_kit.intro') }}</p>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.colours') }}</h2>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3">
            @foreach (['primary', 'accent', 'ink', 'text', 'muted', 'border', 'surface', 'bg', 'success', 'warning', 'danger'] as $token)
                <div class="col">
                    <div class="teos-swatch">
                        <span class="teos-swatch-chip" style="background: rgb(var(--teos-{{ $token }}-rgb))"></span>
                        <span>
                            {{ __('ui_kit.colours.'.($token === 'bg' ? 'background' : $token)) }}<br>
                            <small class="text-muted">--teos-{{ $token }}-rgb</small>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.typography') }}</h2>
        <h1>{{ __('ui_kit.typography.heading_1') }}</h1>
        <h2>{{ __('ui_kit.typography.heading_2') }}</h2>
        <h3>{{ __('ui_kit.typography.heading_3') }}</h3>
        <h4>{{ __('ui_kit.typography.heading_4') }}</h4>
        <p>{{ __('ui_kit.typography.body') }}</p>
        <p class="text-muted">{{ __('ui_kit.typography.muted') }}</p>
        <p><small>{{ __('ui_kit.typography.small') }}</small></p>
        <p><a href="#">{{ __('ui_kit.typography.link') }}</a></p>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.buttons') }}</h2>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <x-button type="button">{{ __('ui_kit.buttons.primary') }}</x-button>
            <x-button type="button" variant="outline-secondary">{{ __('ui_kit.buttons.secondary') }}</x-button>
            <x-button type="button" variant="outline-primary">{{ __('ui_kit.buttons.outline') }}</x-button>
            <x-button type="button" variant="success">{{ __('ui_kit.buttons.success') }}</x-button>
            <x-button type="button" variant="warning">{{ __('ui_kit.buttons.warning') }}</x-button>
            <x-button type="button" variant="danger">{{ __('ui_kit.buttons.danger') }}</x-button>
            <x-button type="button" variant="link">{{ __('ui_kit.buttons.link') }}</x-button>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <x-button type="button" size="sm">{{ __('ui_kit.buttons.small') }}</x-button>
            <x-button type="button" size="lg">{{ __('ui_kit.buttons.large') }}</x-button>
            <x-button type="button" disabled>{{ __('ui_kit.buttons.disabled') }}</x-button>
            <x-button type="button" disabled>
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                {{ __('ui_kit.buttons.loading') }}
            </x-button>
        </div>
        <div class="d-grid">
            <x-button type="button">{{ __('ui_kit.buttons.full_width') }}</x-button>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.forms') }}</h2>
        <x-input name="kit_name" :label="__('ui_kit.forms.name')" :help="__('ui_kit.forms.name_help')" />
        <x-input name="kit_phone" type="tel" inputmode="tel" :label="__('ui_kit.forms.phone')" value="07123" :error="__('ui_kit.forms.phone_error')" />
        <x-select
            name="kit_grade"
            :label="__('ui_kit.forms.grade')"
            :placeholder="__('ui_kit.forms.grade_placeholder')"
            :options="['7' => __('ui_kit.forms.grade_7'), '8' => __('ui_kit.forms.grade_8'), '9' => __('ui_kit.forms.grade_9')]"
        />
        <x-textarea name="kit_notes" :label="__('ui_kit.forms.notes')" />
        <x-checkbox name="kit_remember" :label="__('ui_kit.forms.remember')" />
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.alerts') }}</h2>
        <x-alert type="info">{{ __('ui_kit.alerts.info') }}</x-alert>
        <x-alert type="success">{{ __('ui_kit.alerts.success') }}</x-alert>
        <x-alert type="warning">{{ __('ui_kit.alerts.warning') }}</x-alert>
        <x-alert type="danger">{{ __('ui_kit.alerts.danger') }}</x-alert>
        <x-alert type="info" dismissible>{{ __('ui_kit.alerts.dismissible') }}</x-alert>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.empty_state') }}</h2>
        <x-empty-state :title="__('ui_kit.empty_state.title')" :text="__('ui_kit.empty_state.text')">
            <x-button type="button">{{ __('ui_kit.empty_state.action') }}</x-button>
        </x-empty-state>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.loading') }}</h2>
        <x-loading :label="__('ui_kit.loading.spinner')" />
        <x-skeleton :lines="3" />
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.badges') }}</h2>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge text-bg-accent">{{ __('ui_kit.badges.new') }}</span>
            <span class="badge text-bg-success">{{ __('ui_kit.badges.done') }}</span>
            <span class="badge text-bg-warning">{{ __('ui_kit.badges.due') }}</span>
        </div>
        <div class="card">
            <div class="card-body">
                <h3 class="h6 card-title">{{ __('ui_kit.badges.card_title') }}</h3>
                <p class="card-text text-muted mb-0">{{ __('ui_kit.badges.card_text') }}</p>
            </div>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.safe_form') }}</h2>
        <p class="text-muted">{{ __('ui_kit.demo.intro') }}</p>
        <x-safe-form :action="route('ui-kit.demo-save')">
            <x-input name="name" :label="__('ui_kit.demo.name')" :help="__('ui_kit.demo.name_help')" />
            <x-select
                name="outcome"
                :label="__('ui_kit.demo.outcome')"
                selected="success"
                :options="$outcomes"
            />
            <div class="d-grid">
                <x-button>{{ __('ui_kit.demo.submit') }}</x-button>
            </div>
        </x-safe-form>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.error_pages') }}</h2>
        <p class="text-muted">{{ __('ui_kit.error_pages.intro') }}</p>
        <div class="d-flex flex-wrap gap-2">
            @foreach ($errorPages as $code)
                <x-button variant="outline-primary" :href="route('ui-kit.error-page', $code)">{{ $code }}</x-button>
            @endforeach
        </div>
    </section>
@endsection
