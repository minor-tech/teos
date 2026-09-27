{{-- resources/views/sba/partials/card.blade.php --}}
{{-- One KNEC schedule entry for one class and learning area: status (in words), where it came from, the steps
     of the circular's process, the countdown and how many learners are scored, and the next action. --}}
@php
    $entry = $card['entry'];
    $status = $card['status'];
    $url = route('sba.show', array_filter(['entry' => $entry->id, 'class' => $card['class']->id, 'area' => $card['area']?->id]));
    $percent = $card['total'] > 0 ? (int) round($card['scored_count'] / $card['total'] * 100) : 0;
    $steps = match ($status) {
        \App\Enums\SbaStatus::NotOpen => 0,
        \App\Enums\SbaStatus::Open => 1,
        \App\Enums\SbaStatus::Scoring, \App\Enums\SbaStatus::Overdue => $card['assessments']->isEmpty() ? 1 : 2,
        \App\Enums\SbaStatus::Uploaded => 4,
    };
    $late = $status === \App\Enums\SbaStatus::Overdue;
@endphp
<article @class(['teos-sba-entry', 'is-overdue' => $late]) aria-labelledby="sba-card-{{ $card['key'] }}">
    <div class="teos-sba-entry-head">
        <div class="min-w-0">
            <h2 id="sba-card-{{ $card['key'] }}" class="teos-sba-entry-title">
                <a href="{{ $url }}">{{ $card['class']->name }} · {{ $card['area']?->name ?? __('sba.whole_class') }}</a>
            </h2>
            <p class="teos-sba-entry-meta">
                {{ $entry->tool_type->label() }}@if ($entry->isWholeClass() && $entry->notes) ({{ $entry->notes }})@endif
                @include('sba.partials.source', ['entry' => $entry])
            </p>
        </div>
        <span class="teos-status teos-status-{{ $status->value }}">{{ $status->label() }}</span>
    </div>

    <ol class="teos-sba-steps" aria-label="{{ $status->label() }}">
        @foreach (['open', 'score', 'in_teos', 'uploaded'] as $index => $step)
            <li @class([
                'is-done' => $index < $steps,
                'is-current' => $index === $steps && ! $late,
                'is-late' => $late && $index === 3,
            ])>{{ __('sba.steps.'.$step) }}</li>
        @endforeach
    </ol>

    <div class="teos-sba-countdown">
        @if ($status === \App\Enums\SbaStatus::NotOpen)
            <span>{{ __('sba.opens_on', ['date' => $entry->opens_on->translatedFormat('D j M')]) }}</span>
            <strong>{{ trans_choice('sba.opens_in', $card['opens_in'], ['count' => $card['opens_in']]) }}</strong>
        @elseif ($status === \App\Enums\SbaStatus::Uploaded)
            <span>{{ __('sba.uploaded_on', ['date' => $card['uploaded']->uploaded_on->translatedFormat('j M Y')]) }}</span>
        @elseif ($late)
            <span>{{ __('sba.upload_by', ['date' => $entry->upload_by->translatedFormat('D j M')]) }}</span>
            <strong class="text-danger">{{ trans_choice('sba.upload_late', -$card['upload_in'], ['count' => -$card['upload_in']]) }}</strong>
        @else
            <span>{{ __('sba.upload_by', ['date' => $entry->upload_by->translatedFormat('D j M')]) }}</span>
            <strong>{{ trans_choice('sba.upload_in', $card['upload_in'], ['count' => $card['upload_in']]) }}</strong>
        @endif
    </div>

    @if ($status !== \App\Enums\SbaStatus::NotOpen)
        <div class="teos-sba-progress">
            <span class="d-flex justify-content-between small">
                <span class="text-muted">{{ __('sba.scored', ['scored' => $card['scored_count'], 'total' => $card['total']]) }}</span>
                <span class="fw-semibold teos-num">{{ $percent }}%</span>
            </span>
            <span class="progress" role="progressbar" aria-label="{{ __('sba.scored', ['scored' => $card['scored_count'], 'total' => $card['total']]) }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                <span @class(['progress-bar', 'bg-success' => $percent === 100]) style="width: {{ $percent }}%"></span>
            </span>
        </div>
    @endif

    <div class="d-grid d-sm-flex gap-2">
        <x-button :variant="$status->needsAttention() ? 'primary' : 'outline-secondary'" size="sm" :href="$url">{{ __('sba.open_card') }}</x-button>
        @if ($status->needsAttention() && $card['assessments']->isNotEmpty() && $card['missing']->isNotEmpty())
            <x-button variant="outline-primary" size="sm" :href="route('assessments.show', $card['assessments']->first())">{{ __('sba.score_now') }}</x-button>
        @endif
    </div>
</article>
