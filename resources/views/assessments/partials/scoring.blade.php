{{-- resources/views/assessments/partials/scoring.blade.php --}}
{{-- Marks out of X, the sub-strands a rubric covers, or a rubric from the library. $strands, $selected (sub-strand ids), $outOf,
     $scoring, $locked (scoring can't change), $rubrics (id => name), $rubricId, $rubricLocked (levels entered) --}}
<fieldset class="mb-3">
    <legend class="form-label">{{ __('assessments.scoring_label') }}</legend>
    @unless ($locked)
        @foreach (\App\Enums\Scoring::cases() as $option)
            <div class="form-check">
                <input class="form-check-input" type="radio" name="scoring" value="{{ $option->value }}" id="scoring-{{ $option->value }}" @checked($scoring === $option->value)>
                <label class="form-check-label" for="scoring-{{ $option->value }}">{{ $option->label() }}</label>
            </div>
        @endforeach
        <x-field-error for="scoring" class="d-block" />
    @endunless

    @if (! $locked || $scoring === 'marks')
        <div class="mt-2">
            <x-input name="out_of" type="number" inputmode="numeric" min="1" max="1000" :label="__('assessments.out_of')" :value="$outOf" :help="$locked ? null : __('assessments.out_of_help')" />
        </div>
    @endif

    @if (! $locked || $scoring === 'rubric')
        <div class="mt-2">
            <span class="form-label d-block">{{ __('assessments.sub_strands') }}</span>
            <x-field-error for="sub_strand_ids" class="d-block" />
            @forelse ($strands as $strand)
                <p class="small fw-semibold mb-1 mt-2">{{ $strand->number }} {{ $strand->name }}</p>
                @foreach ($strand->subStrands as $sub)
                    <label class="teos-check-row">
                        <input class="form-check-input" type="checkbox" name="sub_strand_ids[]" value="{{ $sub->id }}" @checked(in_array($sub->id, $selected, true))>
                        <span>{{ $sub->number }} {{ $sub->name }}</span>
                    </label>
                @endforeach
            @empty
                <p class="small text-muted">{{ __('assessments.no_strands') }}</p>
            @endforelse
        </div>
    @endif

    @if (! $locked || $scoring === 'criteria')
        <div class="mt-2">
            @if ($rubrics === [])
                <p class="small text-muted mb-0">{{ __('assessments.no_rubrics') }} <a href="{{ route('rubrics.index') }}">{{ __('rubrics.title') }}</a></p>
            @elseif ($rubricLocked ?? false)
                <p class="small mb-0"><span class="form-label d-block">{{ __('assessments.rubric_label') }}</span>{{ $rubrics[$rubricId] ?? '' }}</p>
            @else
                <x-select name="rubric_id" :label="__('assessments.rubric_label')" :options="$rubrics" :selected="$rubricId" :placeholder="__('assessments.choose_rubric')" />
                <p class="small mb-0"><a href="{{ route('rubrics.index') }}">{{ __('rubrics.open_library') }}</a></p>
            @endif
        </div>
    @endif
</fieldset>
