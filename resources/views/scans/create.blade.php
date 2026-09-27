{{-- resources/views/scans/create.blade.php --}}
{{-- Take or pick photos; the browser shrinks them and uploads with progress and retry. Works without JavaScript too. --}}
@extends('layouts.app')

@section('title', __('scans.create_title.'.$kind->value))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('scans.create_title.'.$kind->value)" :back="$fallbackUrl" :back-label="__('scans.back.'.$kind->value)" />
        @include('scans.partials.test-mode')

        @if ($blocked)
            <x-alert type="warning">{{ __('scans.errors.test_mode') }}</x-alert>
            <div class="d-grid"><x-button variant="outline-primary" :href="$fallbackUrl">{{ __('scans.instead.'.$kind->value) }}</x-button></div>
        @elseif (! $configured)
            <x-alert type="info">{{ __('scans.errors.not_configured') }}</x-alert>
            <div class="d-grid"><x-button variant="outline-primary" :href="$fallbackUrl">{{ __('scans.instead.'.$kind->value) }}</x-button></div>
        @elseif (! $withinBudget)
            <x-alert type="info">{{ __('scans.errors.over_budget') }}</x-alert>
            <div class="d-grid"><x-button variant="outline-primary" :href="$fallbackUrl">{{ __('scans.instead.'.$kind->value) }}</x-button></div>
        @elseif (! $canUse)
            <x-alert type="info">{{ __('scans.cannot_use.'.$kind->value) }}</x-alert>
        @elseif ($classes === [] && ! $assessment)
            <x-empty-state :title="__('learners.empty')" :text="__('learners.needs_class')">
                <div class="d-grid"><x-button :href="route('classes.create')">{{ __('learners.add_class') }}</x-button></div>
            </x-empty-state>
        @else
            <p class="text-muted">{{ __('scans.create_intro.'.$kind->value) }}</p>
            <ul class="small text-muted ps-3">
                <li>{{ __('scans.tip_light') }}</li>
                <li>{{ $kind === \App\Enums\ScanKind::ScriptCover ? __('scans.tip_covers', ['max' => $maxPages]) : __('scans.tip_page') }}</li>
            </ul>
            <p class="small">{{ __('scans.allowance', ['remaining' => $remaining, 'total' => $perTerm]) }}</p>

            <form
                method="POST"
                action="{{ route('scans.store') }}"
                enctype="multipart/form-data"
                data-teos-scan-form
                data-max-pages="{{ $maxPages }}"
                data-max-side="{{ (int) config('teos.scans.photo_max_side') }}"
                data-msg-too-many="{{ __('scans.too_many_photos', ['max' => $maxPages]) }}"
                data-msg-none="{{ __('scans.photos_required') }}"
                data-msg-uploading="{{ __('scans.uploading') }}"
                data-msg-network="{{ __('scans.upload_failed') }}"
                data-msg-server="{{ __('ui.form.server_error') }}"
                data-msg-too-many-tries="{{ __('ui.form.too_many_attempts') }}"
                data-msg-retry="{{ __('ui.form.retry') }}"
                data-msg-remove="{{ __('scans.remove_photo') }}"
                data-msg-page="{{ __('scans.page') }}"
            >
                @csrf
                <input type="hidden" name="kind" value="{{ $kind->value }}">
                <div class="teos-form-status" data-teos-scan-status aria-live="polite">
                    @error('photos')<x-alert type="danger">{{ $message }}</x-alert>@enderror
                </div>

                @if ($assessment)
                    <input type="hidden" name="assessment_id" value="{{ $assessment->id }}">
                    <p class="fw-semibold mb-3">{{ __('scans.into_assessment', ['name' => $assessment->name, 'subject' => $assessment->subject(), 'out_of' => $assessment->out_of]) }}</p>
                @else
                    <x-select name="class_id" :label="$kind === \App\Enums\ScanKind::Register ? __('attendance.which_register') : __('learners.class')" :placeholder="__('learners.choose')" :options="$classes" :selected="$classId" required />
                @endif
                @if ($kind === \App\Enums\ScanKind::Register)
                    <x-input name="date" type="date" :label="__('scans.register_day')" :value="$date" max="{{ now()->toDateString() }}" required />
                @endif

                <div class="mb-3">
                    <span class="form-label d-block">{{ __('scans.photos') }}</span>
                    <div class="d-grid gap-2">
                        <label class="btn btn-outline-primary mb-0">
                            {{ __('scans.take_photo') }}
                            <input type="file" accept="image/*" capture="environment" class="visually-hidden" data-teos-scan-input>
                        </label>
                        <label class="btn btn-outline-primary mb-0">
                            {{ __('scans.choose_photos') }}
                            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="visually-hidden" data-teos-scan-input>
                        </label>
                    </div>
                    <x-field-error for="photos" />
                    <div class="teos-scan-pages mt-2" data-teos-scan-pages></div>
                </div>

                <div class="progress mb-3 d-none" role="progressbar" aria-label="{{ __('scans.uploading') }}" data-teos-scan-progress>
                    <div class="progress-bar" style="width: 0%"></div>
                </div>

                <div class="d-grid"><x-button>{{ __('scans.read_photos') }}</x-button></div>
            </form>

            <p class="small text-muted mt-3">{{ __('scans.privacy_note') }}</p>
        @endif
    </div>
@endsection
