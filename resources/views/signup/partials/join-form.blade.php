{{-- resources/views/signup/partials/join-form.blade.php --}}
{{-- One tappable school row that joins that school. Also cloned by school-search.js for live results. --}}
<x-safe-form :action="route('signup.school.join')" class="teos-school-row">
    <input type="hidden" name="school_id" value="{{ $school?->id }}" data-field="id">
    <button type="submit" class="teos-school-row-btn">
        <span class="teos-school-row-name" data-field="name">{{ $school?->name }}</span>
        <span class="teos-school-row-meta" data-field="sub_county">{{ $school?->sub_county }}</span>
        <span class="teos-school-row-action">{{ __('signup.join') }}</span>
    </button>
</x-safe-form>
