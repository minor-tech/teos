{{-- resources/views/signup/partials/steps.blade.php --}}
{{-- Where the teacher is in sign-up: 1 details, 2 phone code, 3 school. $current: 1-3 --}}
<ol class="teos-progress-steps" aria-label="{{ __('signup.steps.label', ['current' => $current, 'total' => 3]) }}">
    @foreach ([1, 2, 3] as $step)
        <li @class(['is-done' => $step < $current, 'is-current' => $step === $current]) @if ($step === $current) aria-current="step" @endif>
            <span class="visually-hidden">{{ __('signup.steps.'.$step) }}</span>
        </li>
    @endforeach
</ol>
