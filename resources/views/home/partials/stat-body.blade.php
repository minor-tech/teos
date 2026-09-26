{{-- resources/views/home/partials/stat-body.blade.php --}}
{{-- Inside one Today number card ($card from home/partials/stats). --}}
<span class="teos-stat-top">
    <span class="teos-stat-label">{{ $card['label'] }}</span>
    <span class="teos-stat-icon is-{{ $card['tone'] }}"><x-icon :name="$card['icon']" :size="18" /></span>
</span>
<span class="teos-stat-value">{{ $card['value'] }}</span>
<span class="teos-stat-note">{{ $card['note'] }}</span>
