<?php

// app/Actions/Assessment/LinkSbaAssessment.php

namespace App\Actions\Assessment;

use App\Enums\AssessmentType;
use App\Models\Assessment;
use App\Models\LearningArea;
use App\Models\SbaScheduleEntry;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Assessment\SbaTracker;
use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Makes an SBA assessment already in TEOS the scores for a KNEC schedule entry (or takes that back), so the
 * tracker counts who is scored. It must be an SBA assessment of that class (and learning area).
 */
class LinkSbaAssessment
{
    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function link(User $actor, SbaScheduleEntry $entry, SchoolClass $class, ?LearningArea $area, Assessment $assessment, bool $linked = true): void
    {
        if (! SbaTracker::canWork($actor, $class, $area) || ! SbaTracker::fits($entry, $class, $area)) {
            throw new AuthorizationException;
        }

        $fits = $assessment->school_class_id === $class->id
            && ($area === null || $assessment->learning_area_id === $area->id)
            && $assessment->type === AssessmentType::Sba;

        if (! $fits) {
            throw ValidationException::withMessages(['assessment_id' => __('sba.linking.not_this')]);
        }

        if (! $linked && $assessment->sba_schedule_entry_id !== $entry->id) {
            return;
        }

        $assessment->forceFill(['sba_schedule_entry_id' => $linked ? $entry->id : null])->save();

        Audit::record($linked ? 'assessment.linked_to_sba' : 'assessment.unlinked_from_sba', $actor, $assessment, ['entry' => $entry->id]);
    }
}
