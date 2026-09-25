{{-- resources/views/signup/partials/school-row.blade.php --}}
{{-- One tappable school row leading to the confirm screen. Also cloned by school-search.js for live results. --}}
<a href="{{ $school ? route('signup.school.confirm', $school) : '' }}" class="teos-school-row-btn" data-field="url">
    <span class="teos-school-row-name" data-field="name">{{ $school?->name }}</span>
    <span class="teos-school-row-meta" data-field="sub_county">{{ $school?->sub_county }}</span>
    <span class="teos-school-row-meta" data-field="colleagues">{{ $school ? trans_choice('signup.colleagues', $school->colleagues_count ?? 0, ['count' => $school->colleagues_count ?? 0]) : '' }}</span>
    <span class="teos-school-row-action">{{ __('signup.join') }}</span>
</a>
