{{-- resources/views/forms/layouts/partials/ticks.blade.php --}}
{{-- A ticks field on paper: every option with a box, ticked ones marked ✓. --}}
@php $field = $definition->field($key); @endphp
@if ($field)
    <div class="teos-form-block">
        <h2 class="teos-form-heading">{{ $field->label }}</h2>
        <ul class="teos-form-ticks">
            @foreach ($field->options as $value => $label)
                <li><span class="teos-form-box">{{ in_array($value, (array) $document->value('ticks', $key, []), true) ? '✓' : '' }}</span>{{ $label }}</li>
            @endforeach
        </ul>
    </div>
@endif
