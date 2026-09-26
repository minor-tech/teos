{{-- resources/views/attendance/partials/mark-chip.blade.php --}}
{{-- One learner on the absent list: the chip shows A, L or E and switches on a tap; ✕ removes it. The hidden
     input is what is saved (marks[learner id] = status). $learner is null in the JavaScript template. --}}
<li class="teos-marking-chip is-{{ $status->value }}" data-teos-marking-chip="{{ $learner?->id }}">
    <input type="hidden" name="marks[{{ $learner?->id }}]" value="{{ $status->value }}" data-teos-marking-value>
    <button type="button" class="teos-marking-chip-toggle" data-teos-marking-cycle>
        <span class="teos-marking-chip-letter" data-teos-marking-letter aria-hidden="true">{{ $status->letter() }}</span>
        <span data-teos-marking-name>{{ $learner?->full_name }}</span>
        <span class="visually-hidden" data-teos-marking-status>: {{ $status->label() }}</span>
    </button>
    <button type="button" class="teos-marking-chip-remove" data-teos-marking-remove aria-label="{{ __('attendance.today.remove', ['name' => $learner?->full_name]) }}">
        <x-icon name="close" :size="14" />
    </button>
</li>
