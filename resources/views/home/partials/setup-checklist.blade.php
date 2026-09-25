{{-- resources/views/home/partials/setup-checklist.blade.php --}}
{{-- "Get started" steps; hidden once classes and learners exist. --}}
<div class="card mb-3" data-teos-setup-checklist>
    <div class="card-body">
        <h2 class="h6 mb-3">{{ __('home.setup.title') }}</h2>
        <ol class="list-unstyled mb-0">
            @foreach ($steps as $step)
                <li @class(['d-flex align-items-center justify-content-between gap-2', 'mb-2' => ! $loop->last, 'text-muted' => $step['soon']])>
                    <span>
                        <span class="me-1" aria-hidden="true">{{ $step['done'] ? '✓' : $loop->iteration.'.' }}</span>
                        <span @class(['text-decoration-line-through' => $step['done'], 'fw-semibold' => $step['next']])>{{ __('home.setup.'.$step['key']) }}</span>
                        @if ($step['done'])
                            <span class="visually-hidden">{{ __('home.setup.done') }}</span>
                        @endif
                        @if ($step['soon'])
                            <span class="small">· {{ __('home.setup.soon') }}</span>
                        @endif
                    </span>
                    @if ($step['next'] && $step['href'])
                        <x-button size="sm" :href="$step['href']">{{ __('home.setup.start') }}</x-button>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</div>
