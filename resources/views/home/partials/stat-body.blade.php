{{-- resources/views/home/partials/stat-body.blade.php --}}
{{-- Inside one Today number card ($card from home/partials/stats). --}}
<span class="teos-stat-top">
    <span class="teos-stat-label">{{ $card['label'] }}</span>
    @if (($card['ring'] ?? null) !== null)
        {{-- A small ring for today's attendance; the number beside it says the same. --}}
        <span class="teos-stat-ring" style="--teos-ring-value: {{ $card['ring'] }}" aria-hidden="true"><x-icon :name="$card['icon']" :size="14" /></span>
    @else
        <span class="teos-stat-icon is-{{ $card['tone'] }}"><x-icon :name="$card['icon']" :size="18" /></span>
    @endif
</span>
<span class="teos-stat-value">{{ $card['value'] }}</span>
<span class="teos-stat-note">{{ $card['note'] }}</span>
