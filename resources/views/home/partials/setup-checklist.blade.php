{{-- resources/views/home/partials/setup-checklist.blade.php --}}
{{-- "Get started" as progress: how many steps are done, a bar, and the next step as a button. Hidden once set up. --}}
@php
    $done = count(array_filter($steps, fn ($step) => $step['done']));
    $total = count($steps);
    $next = collect($steps)->first(fn ($step) => $step['next']);
@endphp

<section class="teos-card teos-setup" data-teos-setup-checklist aria-labelledby="setup-title">
    <div class="teos-card-head">
        <h2 id="setup-title" class="teos-card-title">{{ __('home.setup.title') }}</h2>
        <span class="teos-setup-count">{{ __('today.setup.progress', ['done' => $done, 'total' => $total]) }}</span>
    </div>
    <div class="progress" role="progressbar" aria-label="{{ __('home.setup.title') }}" aria-valuenow="{{ $done }}" aria-valuemin="0" aria-valuemax="{{ $total }}">
        <div @class(['progress-bar', 'bg-success' => $total > 0 && $done === $total]) style="width: {{ $total ? round($done / $total * 100) : 0 }}%"></div>
    </div>

    <ol class="teos-setup-steps">
        @foreach ($steps as $step)
            <li @class(['is-done' => $step['done'], 'is-next' => $step['next']])>
                <span class="teos-setup-mark" aria-hidden="true">@if ($step['done'])<x-icon name="check" :size="14" />@endif</span>
                <span>{{ __('home.setup.'.$step['key']) }}</span>
                @if ($step['done'])
                    <span class="visually-hidden">{{ __('home.setup.done') }}</span>
                @endif
            </li>
        @endforeach
    </ol>

    @if ($next && $next['href'])
        <div class="d-grid">
            <x-button :href="$next['href']">{{ __('home.setup.'.$next['key']) }}<x-icon name="arrow-right" :size="18" /></x-button>
        </div>
    @endif
</section>
