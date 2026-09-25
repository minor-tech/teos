{{-- resources/views/scans/partials/test-mode.blade.php --}}
{{-- Shown on every scan screen while TEOS_AI_REAL_DATA_ALLOWED is false. --}}
@if (\App\Services\Ai\AiSpend::testMode())
    <div class="alert alert-warning fw-semibold" role="alert" data-teos-test-mode>{{ __('scans.test_mode_banner') }}</div>
@endif
