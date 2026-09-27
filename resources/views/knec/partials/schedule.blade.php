{{-- resources/views/knec/partials/schedule.blade.php --}}
{{-- The SBA schedule entries saved from a circular: section, grade or level, tool, learning areas, variants,
     dates, the page it came from, and "Closed" once the last upload date has passed. --}}
<section class="teos-section mt-4" aria-labelledby="schedule-title">
    <h2 id="schedule-title" class="teos-section-title">{{ __('knec.schedule_title') }}</h2>
    @if ($entries->isEmpty())
        <p class="small text-muted">{{ __('knec.no_schedule') }}</p>
    @else
        <p class="small text-muted">{{ __('knec.schedule_intro') }}</p>
        <ul class="teos-schedule-list">
            @foreach ($entries as $entry)
                <li class="teos-schedule-item">
                    <div class="teos-schedule-head">
                        <span class="fw-semibold">
                            @if ($entry->section)<span class="teos-num text-muted">{{ $entry->section }}</span>@endif
                            {{ $entry->level_label }}
                        </span>
                        @if ($entry->isPast())
                            <span class="teos-chip">{{ __('knec.closed') }}</span>
                        @endif
                    </div>
                    <p class="mb-1 small"><strong>{{ $entry->tool_type->label() }}</strong> · {{ $entry->areasText() }}</p>
                    @if ($entry->learner_variants)
                        <p class="mb-1 small text-muted">{{ implode(', ', $entry->learner_variants) }}</p>
                    @endif
                    <p class="mb-0 small teos-num">
                        {{ __('knec.schedule.dates', ['opens' => $entry->opens_on->translatedFormat('j M Y'), 'upload' => $entry->upload_by->translatedFormat('j M Y')]) }}
                        @if ($entry->page)
                            · <a href="{{ $documentUrl }}?page={{ $entry->page }}">{{ __('knec.from_page', ['page' => $entry->page]) }}</a>
                        @endif
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
</section>
