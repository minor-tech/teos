{{-- resources/views/scans/partials/review-register.blade.php --}}
{{-- The marks read from a paper register, on the shared review grid: every learner of the class, with
     the ones the photo didn't show clearly (or at all) highlighted. Saved like the on-screen register. --}}
<x-page-header :title="__('scans.register_review_title')" />
@if ($class)
    <p class="mb-1">{{ __('scans.register_review_intro', ['class' => $class->name, 'date' => $date->translatedFormat('l j F')]) }}</p>
@endif
<p class="small text-muted">{{ __('scans.register_review_help') }}</p>

@if (($scan->result['note'] ?? '') !== '')
    <x-alert type="info">{{ __('scans.ai_note', ['note' => $scan->result['note']]) }}</x-alert>
@endif

@if ($unmatched !== [])
    <x-alert type="warning">{{ __('scans.unmatched', ['names' => implode(', ', $unmatched)]) }}</x-alert>
@endif

@if ($rows === [])
    <x-empty-state :title="__('attendance.no_learners')" />
@else
    <x-safe-form :action="route('scans.confirm', $scan)">
        <x-field-error for="rows" class="d-block mb-2" />
        <x-field-error for="date" class="d-block mb-2" />
        <x-review-summary :rows="$rows" />
        <x-review-grid :columns="$columns" :rows="$rows" :selectable="false" />

        <div class="teos-sticky-actions d-grid"><x-button>{{ __('attendance.save') }}</x-button></div>
    </x-safe-form>
@endif

<x-safe-form :action="route('scans.destroy', $scan)" method="DELETE" class="mt-2">
    <div class="d-grid"><x-button variant="outline-secondary">{{ __('scans.discard') }}</x-button></div>
</x-safe-form>
