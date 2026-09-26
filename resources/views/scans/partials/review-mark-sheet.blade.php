{{-- resources/views/scans/partials/review-mark-sheet.blade.php --}}
{{-- Marks read from a mark sheet, script covers or a mark list file, on the shared review grid: every learner of
     the class, highlighted where the reader wasn't sure, the mark looks wrong, or no row matched the learner. --}}
@if (! isset($assessment))
    <x-alert type="warning">{{ __('assessments.not_marks') }}</x-alert>
@else
    <x-page-header :title="__('scans.marks_review_title')" />
    <p class="mb-1">{{ __('scans.into_assessment', ['name' => $assessment->name, 'subject' => $assessment->subject(), 'out_of' => $assessment->out_of]) }}</p>
    <p class="small text-muted">
        {{ __('scans.marks_review_help') }}
        @if ($doubtfulRows > 0)
            · <span class="teos-review-doubtful-note">{{ trans_choice('scans.doubtful_rows', $doubtfulRows, ['count' => $doubtfulRows]) }}</span>
        @endif
    </p>

    @if (($scan->result['note'] ?? '') !== '')
        <x-alert type="info">{{ __('scans.ai_note', ['note' => $scan->result['note']]) }}</x-alert>
    @endif

    @if ($unmatched !== [])
        <x-alert type="warning">{{ __('scans.unmatched', ['names' => implode(', ', $unmatched)]) }}</x-alert>
    @endif

    <x-safe-form :action="route('scans.confirm', $scan)">
        <x-field-error for="rows" class="d-block mb-2" />
        <x-review-summary :rows="$rows" />
        <x-review-grid :columns="$columns" :rows="$rows" :selectable="false" />
        <div class="teos-sticky-actions d-grid"><x-button>{{ __('assessments.save_marks') }}</x-button></div>
    </x-safe-form>
@endif

<x-safe-form :action="route('scans.destroy', $scan)" method="DELETE" class="mt-2">
    <div class="d-grid"><x-button variant="outline-secondary">{{ __('scans.discard') }}</x-button></div>
</x-safe-form>
