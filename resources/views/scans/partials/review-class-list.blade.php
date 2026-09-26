{{-- resources/views/scans/partials/review-class-list.blade.php --}}
{{-- The learners read from a photo, on the shared review grid. Highlighted boxes: the AI wasn't sure. --}}
<x-page-header :title="__('learners.import.review_title')" />
@if ($class)
    <p class="mb-1">{{ __('learners.import.review_intro', ['class' => \App\Support\Learners\ManagedClasses::label($class)]) }}</p>
@endif
<p class="small text-muted">
    {{ __('learners.import.from_scan') }} · {{ trans_choice('learners.import.summary_new', $toSave, ['count' => $toSave]) }}
    @if ($doubtfulRows > 0)
        · <span class="teos-review-doubtful-note">{{ trans_choice('scans.doubtful_rows', $doubtfulRows, ['count' => $doubtfulRows]) }}</span>
    @endif
</p>
@if (($scan->result['note'] ?? '') !== '')
    <x-alert type="info">{{ __('scans.ai_note', ['note' => $scan->result['note']]) }}</x-alert>
@endif

@if ($rows === [])
    <x-empty-state :title="__('scans.nothing_read')">
        <div class="d-grid"><x-button variant="outline-primary" :href="route('learners.import', ['via' => 'paste', 'class' => $scan->contextValue('class_id')])">{{ __('scans.type_instead') }}</x-button></div>
    </x-empty-state>
@else
    <x-safe-form :action="route('scans.confirm', $scan)">
        <x-field-error for="rows" class="d-block mb-2" />
        <x-review-summary :rows="$rows" />
        <x-review-grid :columns="$columns" :rows="$rows" />

        <div class="teos-sticky-actions d-grid">
            <x-button data-teos-review-submit>
                <span
                    data-teos-review-count
                    data-one="{{ trans_choice('learners.import.save', 1, ['count' => ':count']) }}"
                    data-many="{{ trans_choice('learners.import.save', 2, ['count' => ':count']) }}"
                >{{ trans_choice('learners.import.save', $toSave, ['count' => $toSave]) }}</span>
            </x-button>
        </div>
    </x-safe-form>
@endif

<x-safe-form :action="route('scans.destroy', $scan)" method="DELETE" class="mt-2">
    <div class="d-grid"><x-button variant="outline-secondary">{{ __('scans.discard') }}</x-button></div>
</x-safe-form>
