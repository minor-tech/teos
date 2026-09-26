{{-- resources/views/home/partials/notices.blade.php --}}
{{-- School notices on Today: joining and claiming the school, colleagues on TEOS, support visits. --}}
@if ($unconfirmed)
    <x-alert type="info">{{ __('schools.join.unconfirmed_notice') }}</x-alert>
@endif

@if ($recentlyRemoved)
    <x-alert type="warning">{{ __('schools.join.removed_notice', ['school' => $recentlyRemoved->school->name, 'reason' => $recentlyRemoved->decision_reason]) }}</x-alert>
@endif

@if ($recentlyApproved)
    <x-alert type="success">{{ __('schools.join.approved_card', ['school' => $school?->name]) }}</x-alert>
@endif

@if ($decidedClaim)
    <x-alert :type="$decidedClaim->status === \App\Enums\ClaimStatus::Approved ? 'success' : 'warning'">
        {{ $decidedClaim->status === \App\Enums\ClaimStatus::Approved
            ? __('schools.claim.approved_card', ['school' => $decidedClaim->school->name])
            : __('schools.claim.rejected_card', ['school' => $decidedClaim->school->name, 'reason' => $decidedClaim->decision_reason]) }}
    </x-alert>
@endif

@if ($pendingJoinRequests > 0)
    <a href="{{ route('school.join-requests') }}" class="teos-list-row">
        <span class="fw-semibold">{{ trans_choice('schools.join.admin_card', $pendingJoinRequests, ['count' => $pendingJoinRequests]) }}</span>
    </a>
@endif

@if ($personal)
    <section class="teos-card teos-card-row">
        <span class="teos-todo-icon"><x-icon name="school" :size="20" /></span>
        <p class="mb-0 flex-grow-1">{{ __('schools.workspace.card') }}</p>
        <x-button variant="outline-secondary" size="sm" :href="route('school.join')">{{ __('schools.workspace.join_action') }}</x-button>
    </section>
@endif

@if ($pendingClaim)
    <section class="teos-card teos-card-row">
        <span class="teos-todo-icon"><x-icon name="waiting" :size="20" /></span>
        <p class="mb-0 flex-grow-1">{{ __('schools.claim.pending_card', ['school' => $school?->name]) }}</p>
        <x-safe-form :action="route('school.claim.cancel', $pendingClaim)">
            <x-button variant="outline-secondary" size="sm">{{ __('schools.claim.cancel') }}</x-button>
        </x-safe-form>
    </section>
@elseif ($canClaim)
    <section class="teos-card teos-card-row">
        <span class="teos-todo-icon"><x-icon name="claims" :size="20" /></span>
        <p class="mb-0 flex-grow-1">{{ __('schools.claim.invite_card') }}</p>
        <x-button variant="outline-secondary" size="sm" :href="route('school.claim')">{{ __('schools.claim.invite_action') }}</x-button>
    </section>
@endif

@if ($school && ! $personal)
    <p class="small text-muted mb-1">{{ trans_choice('home.colleagues', $colleagues, ['count' => $colleagues, 'school' => $school->name]) }}</p>
@endif

@if ($supportVisit)
    <p class="small text-muted">{{ __('admin.support.teacher_notice', ['date' => $supportVisit->started_at->format('j M')]) }}</p>
@endif
