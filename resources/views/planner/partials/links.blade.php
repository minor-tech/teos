{{-- resources/views/planner/partials/links.blade.php --}}
{{-- Tasks · Week, as tabs. $active: index | week --}}
<nav class="teos-tabs" aria-label="{{ __('planner.title') }}">
    @foreach (['index' => route('planner.index'), 'week' => route('planner.week')] as $key => $href)
        <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif>{{ __('planner.tabs.'.$key) }}</a>
    @endforeach
</nav>
