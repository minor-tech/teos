{{-- resources/views/planner/partials/links.blade.php --}}
{{-- Tasks · Week, as tabs. $active: index | week --}}
<nav class="btn-group w-100 mb-3" aria-label="{{ __('planner.title') }}">
    @foreach (['index' => route('planner.index'), 'week' => route('planner.week')] as $key => $href)
        <a href="{{ $href }}" @class(['btn', 'btn-primary' => $active === $key, 'btn-outline-primary' => $active !== $key]) @if ($active === $key) aria-current="page" @endif>{{ __('planner.tabs.'.$key) }}</a>
    @endforeach
</nav>
