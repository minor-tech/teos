{{-- resources/views/assessments/partials/links.blade.php --}}
{{-- Enter · Results · Change, as tabs for one assessment. $active: show | results | edit --}}
<nav class="btn-group w-100 mb-3" aria-label="{{ $assessment->name }}">
    @foreach (['show' => route('assessments.show', $assessment), 'results' => route('assessments.results', $assessment), 'edit' => route('assessments.edit', $assessment)] as $key => $href)
        <a href="{{ $href }}" @class(['btn', 'btn-primary' => $active === $key, 'btn-outline-primary' => $active !== $key]) @if ($active === $key) aria-current="page" @endif>{{ __('assessments.tabs.'.$key) }}</a>
    @endforeach
</nav>
