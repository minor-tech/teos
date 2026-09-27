{{-- resources/views/lesson-notes/partials/preferences.blade.php --}}
{{-- The teacher's lesson notes preferences (remembered): style, language, length, examples, activities, questions. $preferences, $idPrefix --}}
<fieldset class="mb-3">
    <legend class="form-label mb-1">{{ __('lesson_notes.preferences') }}</legend>
    <p class="form-text mt-0">{{ __('lesson_notes.preferences_help') }}</p>
    @foreach (['style' => 'styles', 'language' => 'languages', 'length' => 'lengths'] as $key => $options)
        <div class="mb-2" role="radiogroup" aria-labelledby="{{ $idPrefix }}-{{ $key }}-label">
            <span class="small fw-semibold d-block mb-1" id="{{ $idPrefix }}-{{ $key }}-label">{{ __('lesson_notes.'.$key) }}</span>
            <div class="teos-chip-checks">
                @foreach (__('lesson_notes.'.$options) as $value => $label)
                    <input type="radio" class="btn-check" name="preferences[{{ $key }}]" id="{{ $idPrefix }}-{{ $key }}-{{ $value }}" value="{{ $value }}" @checked($preferences[$key] === $value)>
                    <label class="btn btn-sm btn-outline-primary" for="{{ $idPrefix }}-{{ $key }}-{{ $value }}">{{ $label }}</label>
                @endforeach
            </div>
        </div>
    @endforeach
    @foreach (['examples', 'activities', 'questions'] as $key)
        <input type="hidden" name="preferences[{{ $key }}]" value="0">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="preferences[{{ $key }}]" value="1" id="{{ $idPrefix }}-{{ $key }}" @checked($preferences[$key])>
            <label class="form-check-label" for="{{ $idPrefix }}-{{ $key }}">{{ __('lesson_notes.'.$key) }}</label>
        </div>
    @endforeach
</fieldset>
