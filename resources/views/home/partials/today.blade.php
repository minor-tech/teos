{{-- resources/views/home/partials/today.blade.php --}}
{{-- Waiting for you: only what needs doing, each row with its action. The button's colour matches the icon on
     the left: scans solid blue, tasks light blue, SBA gaps soft red, an unmarked register soft amber. --}}
@php
    $kinds = [
        'register' => ['icon' => 'attendance', 'tone' => 'is-warning', 'button' => 'soft-warning', 'action' => __('today.actions.register')],
        'scans' => ['icon' => 'scan', 'tone' => 'is-solid', 'button' => 'primary', 'action' => __('today.actions.scans')],
        'tasks' => ['icon' => 'planner', 'tone' => '', 'button' => 'secondary', 'action' => __('today.actions.tasks')],
        'sba' => ['icon' => 'sba', 'tone' => 'is-danger', 'button' => 'soft-danger', 'action' => __('today.actions.sba')],
    ];
@endphp

<section class="teos-card" aria-labelledby="todo-title">
    <div class="teos-card-head">
        <div>
            <h2 id="todo-title" class="teos-card-title">{{ __('today.to_do') }}</h2>
            <p class="teos-card-subtitle">{{ __('today.to_do_help') }}</p>
        </div>
        @if ($pending !== [])
            <span class="teos-card-count">{{ count($pending) }}</span>
        @endif
    </div>

    @if ($pending !== [])
        <ul class="teos-todo">
            @foreach ($pending as $item)
                @php
                    $kind = $kinds[\Illuminate\Support\Str::before($item['key'], '-')] ?? $kinds['tasks'];
                @endphp
                <li data-teos-today-item="{{ $item['key'] }}">
                    <span class="teos-todo-icon {{ $kind['tone'] }}"><x-icon :name="$kind['icon']" :size="20" /></span>
                    <span class="teos-todo-text">{{ $item['text'] }}</span>
                    <a href="{{ $item['url'] }}" class="btn btn-sm btn-{{ $kind['button'] }}">{{ $kind['action'] }}</a>
                </li>
            @endforeach
        </ul>
    @elseif (! $setupSteps)
        <div class="teos-all-clear" data-teos-today-clear>
            <span class="teos-todo-icon is-success"><x-icon name="success" :size="20" /></span>
            <span>
                <span class="d-block fw-semibold">{{ __('today.all_clear') }}</span>
                <span class="small text-muted">{{ __('today.all_clear_help') }}</span>
            </span>
        </div>
    @endif
</section>
