{{-- resources/views/records/partials/class-picker.blade.php --}}
{{-- Choose one of the teacher's classes (submits on change; a button without JavaScript). --}}
<form method="GET" action="{{ $action }}" class="mb-3">
    <x-select name="class" :label="__('records.class')" :options="$classes->mapWithKeys(fn ($option) => [$option->id => $option->name])->all()" :selected="$class?->id" data-teos-submit-on-change />
    <noscript><x-button variant="outline-primary">{{ __('learners.move.load') }}</x-button></noscript>
</form>
