{{-- resources/views/components/review-grid.blade.php --}}
{{--
    The shared "check before saving" grid for anything TEOS read for the teacher: pasted lists,
    spreadsheets, scans (Sprint 1.2), paper registers (1.6) and, later, mark sheets. Put it inside an
    <x-safe-form>; every row posts as {name}[i][column] plus {name}[i][include] when ticked.

    columns: list of [
        'key', 'label',
        'type' => 'text' | 'select' | 'static' (shown, sent as a hidden value),
        'options' => [value => label] (select), 'placeholder' => '…' (select),
        'span' => 1–6 (width on a phone, out of 6), 'wide' => 1–12 (from 768px, out of 12),
        'maxlength', 'inputmode',
    ]
    rows: list of [
        'cells' => [key => value], 'line' => int|null (where it came from),
        'doubtful' => [keys] (highlighted: "check this"), 'problems' => [key => message],
        'skip' => string|null (not saved; shown with the reason),
    ]
--}}
@props([
    'columns',
    'rows',
    'name' => 'rows',
    'lineLabel' => null,
    // false: every row is saved (a register), so rows have no tick box.
    'selectable' => true,
])

@php
    $lineLabel ??= __('ui.review.line');
@endphp

<div class="teos-review" data-teos-review>
    @foreach ($rows as $index => $row)
        @php
            $problems = $row['problems'] ?? [];
            $doubtful = $row['doubtful'] ?? [];
        @endphp

        @if ($row['skip'] ?? null)
            <div class="teos-review-row is-skipped" data-teos-review-skipped>
                <div class="teos-review-row-head">
                    <span class="badge text-bg-secondary">{{ __('ui.review.skipped') }}</span>
                    <span class="small">{{ implode(' · ', array_filter(array_map(fn ($value) => (string) $value, $row['cells']), fn ($value) => $value !== '')) }}</span>
                </div>
                <p class="small text-muted mb-0">{{ $row['skip'] }}</p>
            </div>

            @continue
        @endif

        <div @class(['teos-review-row', 'has-problems' => $problems !== [], 'has-doubts' => $problems === [] && $doubtful !== []]) data-teos-review-row>
            <div class="teos-review-row-head">
                @if ($selectable)
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="{{ $name }}[{{ $index }}][include]" value="1" id="review-{{ $index }}-include" checked data-teos-review-include>
                        <label class="form-check-label fw-semibold" for="review-{{ $index }}-include">
                            {{ __('ui.review.row', ['number' => $index + 1]) }}
                            @if (($row['line'] ?? null) !== null)
                                <span class="text-muted fw-normal small">· {{ $lineLabel }} {{ $row['line'] }}</span>
                            @endif
                        </label>
                    </div>
                @else
                    <input type="hidden" name="{{ $name }}[{{ $index }}][include]" value="1">
                    <span class="small text-muted">{{ $index + 1 }}</span>
                @endif
                @if ($problems !== [])
                    <span class="small text-danger">{{ __('ui.review.needs_fix') }}</span>
                @elseif ($doubtful !== [])
                    <span class="small teos-review-doubtful-note">{{ __('ui.review.check_highlighted') }}</span>
                @endif
            </div>

            <div class="teos-review-cells">
                @foreach ($columns as $column)
                    @php
                        $key = $column['key'];
                        $id = 'review-'.$index.'-'.$key;
                        $value = (string) ($row['cells'][$key] ?? '');
                        $problem = $problems[$key] ?? null;
                        $isDoubtful = in_array($key, $doubtful, true);
                        $classes = ['is-invalid' => $problem !== null, 'is-doubtful' => $isDoubtful && $problem === null];
                    @endphp
                    <div class="teos-review-cell" style="--span: {{ $column['span'] ?? 3 }}; --span-wide: {{ $column['wide'] ?? 2 }}">
                        <label class="teos-review-label" for="{{ $id }}">
                            {{ $column['label'] }}
                            @if ($isDoubtful)<span class="visually-hidden">({{ __('ui.review.doubtful') }})</span>@endif
                        </label>
                        @if (($column['type'] ?? 'text') === 'select')
                            <select name="{{ $name }}[{{ $index }}][{{ $key }}]" id="{{ $id }}" @class(['form-select form-select-sm', ...$classes]) data-teos-review-input>
                                <option value="">{{ $column['placeholder'] ?? '—' }}</option>
                                @foreach ($column['options'] ?? [] as $optionValue => $optionLabel)
                                    <option value="{{ $optionValue }}" @selected($value === (string) $optionValue)>{{ $optionLabel }}</option>
                                @endforeach
                            </select>
                        @elseif (($column['type'] ?? 'text') === 'static')
                            <input type="hidden" name="{{ $name }}[{{ $index }}][{{ $key }}]" value="{{ $value }}">
                            <div id="{{ $id }}" class="teos-review-static">{{ $row['cells'][$key.'_label'] ?? $value }}</div>
                        @else
                            <input
                                type="text"
                                name="{{ $name }}[{{ $index }}][{{ $key }}]"
                                id="{{ $id }}"
                                value="{{ $value }}"
                                @if ($column['maxlength'] ?? null) maxlength="{{ $column['maxlength'] }}" @endif
                                @if ($column['inputmode'] ?? null) inputmode="{{ $column['inputmode'] }}" @endif
                                autocomplete="off"
                                @class(['form-control form-control-sm', ...$classes])
                                data-teos-review-input
                            >
                        @endif
                        <div class="invalid-feedback" data-teos-error-for="{{ $name }}.{{ $index }}.{{ $key }}">{{ $problem }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
