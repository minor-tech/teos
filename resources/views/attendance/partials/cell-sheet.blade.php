{{-- resources/views/attendance/partials/cell-sheet.blade.php --}}
{{-- Changing one mark on a day already saved: a tap on a cell opens this sheet with the learner and day filled
     in (features/attendance/register.js). The change is recorded with who and when. Safe form: kept on screen if it fails. --}}
<dialog class="teos-sheet" id="teos-cell-sheet" aria-labelledby="teos-cell-title">
    <span class="teos-sheet-handle" aria-hidden="true"></span>
    <div class="teos-sheet-head">
        <h2 id="teos-cell-title" class="teos-sheet-title">{{ __('attendance.cell.title') }}</h2>
        <button type="button" class="teos-icon-btn" data-teos-sheet-close aria-label="{{ __('nav.close') }}"><x-icon name="close" /></button>
    </div>
    <div class="teos-sheet-body">
        <x-safe-form :action="route('attendance.update', $register->params())" method="PUT" data-teos-cell-form>
            <input type="hidden" name="date" value="" data-teos-cell-date>
            <input type="hidden" name="learner" value="" data-teos-cell-learner>
            <input type="hidden" name="block" value="{{ $grid['block'] }}">
            <p class="mb-3"><strong data-teos-cell-name></strong><br><span class="text-muted" data-teos-cell-day></span></p>
            <x-field-error for="date" class="d-block mb-2" />
            <div class="teos-cell-choices" role="radiogroup" aria-label="{{ __('attendance.cell.title') }}">
                @foreach ($statuses as $status)
                    <input type="radio" class="btn-check" name="status" id="cell-{{ $status->value }}" value="{{ $status->value }}" autocomplete="off">
                    <label class="btn teos-mark teos-mark-{{ $status->value }}" for="cell-{{ $status->value }}">
                        <span aria-hidden="true">{{ $status->symbol() }}</span> {{ $status->label() }}
                    </label>
                @endforeach
            </div>
            <p class="small text-muted mt-2">{{ __('attendance.cell.help') }}</p>
            <div class="d-grid"><x-button>{{ __('attendance.cell.save') }}</x-button></div>
        </x-safe-form>
    </div>
</dialog>
