{{-- resources/views/ui-kit/index.blade.php --}}
{{-- Local-only page showing every standard component, to check the look on a phone, in both themes. --}}
@extends('layouts.app')

@section('title', __('ui_kit.title'))

@section('content')
    @php
        $kitChart = [
            'type' => 'bars', 'unit' => '%', 'max' => 100,
            'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
            'series' => [
                ['label' => __('today.week.this'), 'data' => [91, 94, 88, 95, 92], 'tone' => 'primary'],
                ['label' => __('today.week.last'), 'data' => [87, 90, 89, 86, 91], 'tone' => 'muted'],
            ],
        ];
    @endphp

    <x-page-header :title="__('ui_kit.title')" :subtitle="__('ui_kit.intro')">
        <x-slot:actions>
            <div class="teos-segmented" role="radiogroup" aria-label="{{ __('settings.theme') }}">
                @foreach (['light' => 'sun', 'dark' => 'moon'] as $value => $iconName)
                    <input type="radio" class="btn-check" name="kit_theme" id="kit-theme-{{ $value }}" value="{{ $value }}" @checked(\App\Support\Appearance::theme() === $value) data-teos-theme-choice>
                    <label for="kit-theme-{{ $value }}"><x-icon :name="$iconName" :size="18" />{{ __('settings.themes.'.$value) }}</label>
                @endforeach
            </div>
        </x-slot:actions>
    </x-page-header>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.colours') }}</h2>
        @foreach ([
            'brand' => ['primary', 'primary-strong', 'secondary', 'secondary-soft'],
            'text' => ['ink', 'text', 'muted', 'border', 'surface', 'background'],
            'semantic' => ['success', 'warning', 'danger', 'info'],
        ] as $group => $tokens)
            <h3 class="h6 mt-3">{{ __('ui_kit.colours.'.$group) }}</h3>
            <div class="teos-swatches">
                @foreach ($tokens as $token)
                    <div class="teos-swatch">
                        <span class="teos-swatch-chip" style="--swatch: var(--teos-{{ $token === 'warning' || $token === 'success' || $token === 'danger' || $token === 'info' ? $token.'-fill' : $token }})"></span>
                        <span class="small"><span class="d-block fw-semibold">{{ __('ui_kit.colours.'.($token === 'text' ? 'text-body' : $token)) }}</span><code>--teos-{{ $token }}</code></span>
                    </div>
                @endforeach
            </div>
        @endforeach

        @foreach (['primary', 'secondary'] as $scale)
            <h3 class="h6 mt-3">{{ __('ui_kit.colours.scale', ['name' => __('ui_kit.colours.'.$scale)]) }}</h3>
            <div class="teos-scale">
                @foreach ([50, 100, 200, 300, 400, 500, 600, 700, 800, 900] as $step)
                    <span style="--swatch: var(--teos-{{ $scale }}-{{ $step }})" title="--teos-{{ $scale }}-{{ $step }}"><span class="teos-num">{{ $step }}</span></span>
                @endforeach
            </div>
        @endforeach
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.typography') }}</h2>
        <div class="teos-card">
            <p class="teos-kit-display">{{ __('ui_kit.typography.display') }}</p>
            <h1>{{ __('ui_kit.typography.heading_1') }}</h1>
            <h2>{{ __('ui_kit.typography.heading_2') }}</h2>
            <h3>{{ __('ui_kit.typography.heading_3') }}</h3>
            <h4>{{ __('ui_kit.typography.heading_4') }}</h4>
            <p class="teos-measure">{{ __('ui_kit.typography.body') }}</p>
            <p class="text-muted">{{ __('ui_kit.typography.muted') }}</p>
            <p><small>{{ __('ui_kit.typography.small') }}</small></p>
            <p><a href="#">{{ __('ui_kit.typography.link') }}</a></p>
            <p class="small fw-semibold mb-1">{{ __('ui_kit.typography.numbers') }}</p>
            <table class="teos-kit-numbers teos-num">
                <tr><td>11</td><td>18.5</td><td>100</td></tr>
                <tr><td>88</td><td>71.0</td><td>47</td></tr>
            </table>
            <p class="small text-muted mt-2 mb-0">{{ __('ui_kit.typography.fonts') }}</p>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.page_header') }}</h2>
        <div class="teos-card">
            <x-page-header :title="__('ui_kit.header.title')" :back="'#'" :back-label="__('ui_kit.header.back')" :description="__('ui_kit.header.description')" class="mb-0">
                <x-slot:actions>
                    <x-button type="button" variant="outline-secondary"><x-icon name="print" :size="18" />{{ __('ui_kit.header.secondary') }}</x-button>
                    <x-button type="button"><x-icon name="plus" :size="18" />{{ __('ui_kit.header.primary') }}</x-button>
                </x-slot:actions>
            </x-page-header>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.stats') }}</h2>
        <div class="teos-stat-grid">
            @foreach ([['attendance', 'primary', '94%', 'stat_1', 'note_1'], ['scan', 'warning', '2', 'stat_4', 'note_4'], ['sba', 'danger', '12', 'stat_2', 'note_2'], ['planner', 'primary', '3', 'stat_3', 'note_3']] as [$icon, $tone, $value, $label, $note])
                <div class="teos-stat-card">
                    <span class="teos-stat-top"><span class="teos-stat-label">{{ __('ui_kit.lists.'.$label) }}</span><span class="teos-stat-icon is-{{ $tone }}"><x-icon :name="$icon" :size="18" /></span></span>
                    <span class="teos-stat-value">{{ $value }}</span>
                    <span class="teos-stat-note">{{ __('ui_kit.lists.'.$note) }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.toasts') }}</h2>
        <div class="teos-kit-toasts">
            @foreach (['success' => 'success', 'info' => 'info', 'warning' => 'warning', 'danger' => 'alert'] as $type => $iconName)
                <div class="teos-toast teos-toast-{{ $type }}">
                    <x-icon :name="$iconName" />
                    <span class="teos-toast-text">{{ __('ui_kit.alerts.'.$type) }}</span>
                    <button type="button" class="teos-toast-close" aria-label="{{ __('ui.close') }}"><x-icon name="close" :size="16" /></button>
                </div>
            @endforeach
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.chart') }}</h2>
        <section class="teos-card">
            <div class="teos-card-head">
                <div>
                    <h3 class="teos-card-title">{{ __('today.week.title') }}</h3>
                    <p class="teos-card-subtitle">{{ __('today.week.insight', ['rate' => 92, 'change' => __('today.week.up', ['points' => 3])]) }}</p>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary">{{ __('ui_kit.buttons.link') }}</button>
            </div>
            <div class="teos-chart">
                <canvas data-teos-chart="{{ json_encode($kitChart) }}" role="img" aria-label="{{ __('today.week.title') }}"></canvas>
            </div>
            <ul class="teos-legend">
                <li><span class="teos-legend-dot is-primary"></span>{{ __('today.week.this') }}</li>
                <li><span class="teos-legend-dot is-muted"></span>{{ __('today.week.last') }}</li>
            </ul>
        </section>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.buttons') }}</h2>
        <div class="teos-actions mb-3">
            <x-button type="button">{{ __('ui_kit.buttons.primary') }}</x-button>
            <x-button type="button" variant="secondary"><x-icon name="scan" :size="18" />{{ __('ui_kit.buttons.secondary') }}</x-button>
            <x-button type="button" variant="outline-primary"><x-icon name="plus" :size="18" />{{ __('ui_kit.buttons.outline') }}</x-button>
            <x-button type="button" variant="outline-secondary">{{ __('ui_kit.buttons.neutral') }}</x-button>
            <x-button type="button" variant="ghost">{{ __('ui_kit.buttons.ghost') }}</x-button>
            <x-button type="button" variant="link">{{ __('ui_kit.buttons.link') }}</x-button>
        </div>
        <div class="teos-actions mb-3">
            <x-button type="button" variant="success"><x-icon name="check" :size="18" />{{ __('ui_kit.buttons.success') }}</x-button>
            <x-button type="button" variant="warning">{{ __('ui_kit.buttons.warning') }}</x-button>
            <x-button type="button" variant="danger"><x-icon name="delete" :size="18" />{{ __('ui_kit.buttons.danger') }}</x-button>
            <x-button type="button" variant="outline-danger">{{ __('ui_kit.buttons.danger') }}</x-button>
        </div>
        <div class="teos-actions align-items-center mb-3">
            <x-button type="button" size="sm">{{ __('ui_kit.buttons.small') }}</x-button>
            <x-button type="button" size="lg">{{ __('ui_kit.buttons.large') }}</x-button>
            <x-button type="button" disabled>{{ __('ui_kit.buttons.disabled') }}</x-button>
            <x-button type="button" disabled>
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                {{ __('ui_kit.buttons.loading') }}
            </x-button>
            <button type="button" class="teos-icon-btn" aria-label="{{ __('ui_kit.buttons.icon') }}"><x-icon name="bell" :size="22" /></button>
        </div>
        <div class="d-grid">
            <x-button type="button">{{ __('ui_kit.buttons.full_width') }}</x-button>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.forms') }}</h2>
        <div class="teos-card">
            <x-input name="kit_name" :label="__('ui_kit.forms.name')" :help="__('ui_kit.forms.name_help')" value="Achieng Otieno" />
            <x-input name="kit_phone" type="tel" inputmode="tel" :label="__('ui_kit.forms.phone')" value="07123" :error="__('ui_kit.forms.phone_error')" />
            <x-select
                name="kit_grade"
                :label="__('ui_kit.forms.grade')"
                :placeholder="__('ui_kit.forms.grade_placeholder')"
                :options="['7' => __('ui_kit.forms.grade_7'), '8' => __('ui_kit.forms.grade_8'), '9' => __('ui_kit.forms.grade_9')]"
            />
            <x-textarea name="kit_notes" :label="__('ui_kit.forms.notes')" />
            <x-checkbox name="kit_remember" :label="__('ui_kit.forms.remember')" :checked="true" />
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="kit-switch" checked>
                <label class="form-check-label" for="kit-switch">{{ __('ui_kit.forms.switch') }}</label>
            </div>
            <p class="form-label mb-2">{{ __('ui_kit.forms.segmented') }}</p>
            <div class="teos-segmented">
                @foreach (['day', 'week', 'term'] as $view)
                    <input type="radio" class="btn-check" name="kit_view" id="kit-view-{{ $view }}" @checked($view === 'week')>
                    <label for="kit-view-{{ $view }}">{{ __('ui_kit.forms.'.$view) }}</label>
                @endforeach
            </div>
        </div>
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
        <h2 class="teos-section-title">{{ __('ui_kit.sections.status') }}</h2>
        <p class="small fw-semibold mb-2">{{ __('ui_kit.status.attendance') }}</p>
        <div class="teos-actions mb-3">
            @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                <span class="teos-chip teos-chip-{{ $status->value }}">{{ $status->letter() }} · {{ $status->label() }}</span>
            @endforeach
        </div>
        <p class="small fw-semibold mb-2">{{ __('ui_kit.status.levels') }}</p>
        <div class="teos-actions mb-3">
            @foreach (\App\Enums\Level::cases() as $level)
                <span class="teos-level teos-level-{{ strtolower($level->value) }}" title="{{ $level->label() }}">{{ $level->value }}</span>
            @endforeach
            <span class="teos-level teos-level-none">–</span>
        </div>
        <p class="small fw-semibold mb-2">{{ __('ui_kit.status.tasks') }}</p>
        <div class="teos-actions">
            <span class="badge text-bg-success">{{ __('ui_kit.badges.done') }}</span>
            <span class="badge text-bg-warning">{{ __('ui_kit.badges.due') }}</span>
            <span class="badge text-bg-accent">{{ __('ui_kit.badges.new') }}</span>
            <span class="badge text-bg-danger">{{ __('ui_kit.alerts.danger') }}</span>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.lists') }}</h2>
        <div class="row g-2 mb-3">
            @foreach ([['38', 'stat_1'], ['12', 'stat_2'], ['3', 'stat_3']] as [$value, $key])
                <div class="col-4">
                    <div class="teos-number">
                        <span class="teos-number-value">{{ $value }}</span>
                        <span class="teos-number-label">{{ __('ui_kit.lists.'.$key) }}</span>
                    </div>
                </div>
            @endforeach
        </div>
        <a href="#" class="teos-list-row">
            <span class="fw-semibold">{{ __('ui_kit.lists.row_title') }}</span>
            <span class="small text-muted">{{ __('ui_kit.lists.row_meta') }}</span>
        </a>
        <p class="small fw-semibold mt-3 mb-2">{{ __('ui_kit.lists.grouped') }}</p>
        <ul class="teos-list">
            <li><a href="#" class="teos-list-row"><span class="teos-list-row-lead"><span class="teos-list-row-icon"><x-icon name="reminders" /></span><span class="fw-semibold">{{ __('ui_kit.lists.reminders') }}</span></span></a></li>
            <li><a href="#" class="teos-list-row"><span class="teos-list-row-lead"><span class="teos-list-row-icon"><x-icon name="lock" /></span><span class="fw-semibold">{{ __('ui_kit.lists.password') }}</span></span></a></li>
        </ul>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.grid') }}</h2>
        <p class="small text-muted">{{ __('ui_kit.grid.intro') }}</p>
        <div class="teos-register-list">
            @foreach (__('ui_kit.grid.learners') as $index => $name)
                <div class="teos-register-row" role="radiogroup" aria-label="{{ $name }}">
                    <span class="teos-register-name">{{ $name }}<span class="d-block small text-muted">ADM {{ 1041 + $index }}</span></span>
                    <span class="teos-register-choices">
                        @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                            <input type="radio" class="btn-check" name="kit_mark_{{ $index }}" id="kit-mark-{{ $index }}-{{ $status->value }}" @checked(($index === 1 && $status->value === 'absent') || ($index === 2 && $status->value === 'late') || ($index === 0 && $status->value === 'present'))>
                            <label class="btn teos-mark teos-mark-{{ $status->value }}" for="kit-mark-{{ $index }}-{{ $status->value }}">{{ $status->letter() }}<span class="visually-hidden"> {{ $status->label() }}</span></label>
                        @endforeach
                    </span>
                </div>
            @endforeach
        </div>
        <div class="teos-register-list mt-3">
            @foreach (__('ui_kit.grid.learners') as $index => $name)
                <div class="teos-register-row" role="radiogroup" aria-label="{{ $name }}">
                    <span class="teos-register-name">{{ $name }}</span>
                    <span class="teos-register-choices">
                        @foreach (\App\Enums\Level::cases() as $level)
                            <input type="radio" class="btn-check" name="kit_level_{{ $index }}" id="kit-level-{{ $index }}-{{ $level->value }}" @checked($level === \App\Enums\Level::cases()[$index])>
                            <label class="btn teos-mark teos-level-{{ strtolower($level->value) }}" for="kit-level-{{ $index }}-{{ $level->value }}" title="{{ $level->label() }}">{{ $level->value }}</label>
                        @endforeach
                    </span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.tables') }}</h2>
        <p class="small text-muted">{{ __('ui_kit.tables.intro') }}</p>
        <div class="teos-grid-scroll" tabindex="0" role="region" aria-label="{{ __('ui_kit.sections.tables') }}">
            <table class="table teos-level-grid">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ui_kit.tables.learner') }}</th>
                        @foreach (['1.1', '1.2', '1.3', '2.1', '2.2', '2.3', '3.1'] as $sub)
                            <th scope="col">{{ $sub }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (__('ui_kit.grid.learners') as $index => $name)
                        <tr>
                            <th scope="row">{{ $name }}</th>
                            @foreach (range(0, 6) as $column)
                                @php
                                    $level = \App\Enums\Level::cases()[($index + $column) % 4];
                                @endphp
                                <td><span class="teos-level teos-level-{{ strtolower($level->value) }}">{{ $level->value }}</span></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.table_card') }}</h2>
        <div class="teos-card teos-table-card">
            <table class="teos-table">
                <thead><tr><th scope="col">{{ __('learners.col_name') }}</th><th scope="col">{{ __('learners.col_admission') }}</th><th scope="col">{{ __('learners.col_class') }}</th><th scope="col"><span class="visually-hidden">{{ __('learners.edit') }}</span></th></tr></thead>
                <tbody>
                    @foreach (__('ui_kit.grid.learners') as $index => $name)
                        <tr>
                            <th scope="row" class="teos-table-name">{{ $name }}</th>
                            <td data-label="{{ __('learners.col_admission') }}">{{ 1041 + $index }}</td>
                            <td data-label="{{ __('learners.col_class') }}">Grade 8 East</td>
                            <td class="teos-table-action"><button type="button" class="btn btn-sm btn-outline-secondary">{{ __('learners.edit') }}</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.empty_state') }}</h2>
        <x-empty-state icon="classes" :title="__('ui_kit.empty_state.title')" :text="__('ui_kit.empty_state.text')">
            <x-button type="button"><x-icon name="plus" :size="18" />{{ __('ui_kit.empty_state.action') }}</x-button>
        </x-empty-state>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.loading') }}</h2>
        <x-loading :label="__('ui_kit.loading.spinner')" />
        <div class="row g-3">
            <div class="col-md-6"><x-skeleton type="card" :lines="2" /></div>
            <div class="col-md-6"><x-skeleton type="rows" :lines="2" /></div>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('ui_kit.sections.badges') }}</h2>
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
        <x-safe-form :action="route('ui-kit.demo-save')" class="teos-card">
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
        <div class="teos-actions">
            @foreach ($errorPages as $code)
                <x-button variant="outline-primary" :href="route('ui-kit.error-page', $code)">{{ $code }}</x-button>
            @endforeach
        </div>
    </section>
@endsection
