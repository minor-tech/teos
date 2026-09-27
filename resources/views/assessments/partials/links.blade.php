{{-- resources/views/assessments/partials/links.blade.php --}}
{{-- Enter · Results · Change (· Evidence for an SBA assessment), as tabs for one assessment. $active: show | results | edit | evidence --}}
@php
    $tabs = ['show' => route('assessments.show', $assessment), 'results' => route('assessments.results', $assessment), 'edit' => route('assessments.edit', $assessment)];
    if ($assessment->type === \App\Enums\AssessmentType::Sba) {
        $tabs['evidence'] = route('assessments.evidence', $assessment);
    }
@endphp
<nav class="teos-tabs" aria-label="{{ $assessment->name }}">
    @foreach ($tabs as $key => $href)
        <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif>{{ __('assessments.tabs.'.$key) }}</a>
    @endforeach
</nav>
