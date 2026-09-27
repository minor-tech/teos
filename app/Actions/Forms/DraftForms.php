<?php

// app/Actions/Forms/DraftForms.php

namespace App\Actions\Forms;

use App\Jobs\DraftFormTexts;
use App\Models\FormDocument;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Services\Ai\AiSpend;
use App\Support\Forms\FormAccess;
use App\Support\Forms\FormDefinition;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Asks AI to draft the written parts of one learner's form, or of every draft in a class (one queued job per
 * learner). Learner data follows TEOS_AI_REAL_DATA_ALLOWED: in production test mode it is refused and the
 * teacher writes the texts by hand. Only first names and the records needed are sent (LearnerFacts).
 */
class DraftForms
{
    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function one(User $actor, FormDocument $document): void
    {
        $class = SchoolClass::acrossSchools()->findOrFail($document->school_class_id);
        if (! FormAccess::canPrepare($actor, $class)) {
            throw new AuthorizationException;
        }

        if ($document->isLocked()) {
            throw ValidationException::withMessages(['form' => __('forms.locked')]);
        }

        self::checkAi();
        self::queue($document);
    }

    /**
     * @return int forms queued
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function class(User $actor, FormDefinition $definition, SchoolClass $class, ?Term $term = null): int
    {
        if (! FormAccess::canPrepare($actor, $class)) {
            throw new AuthorizationException;
        }

        self::checkAi();

        $documents = FormDocument::query()->where('form_key', $definition->key)->where('school_class_id', $class->id)->where('term_id', $term?->id)->where('status', FormDocument::DRAFT)->get();
        foreach ($documents as $document) {
            self::queue($document);
        }

        return $documents->count();
    }

    /**
     * @throws ValidationException
     */
    private static function checkAi(): void
    {
        $reason = match (true) {
            AiSpend::blockedHere() => 'scans.errors.test_mode',
            ! AiSpend::configured() => 'scans.errors.not_configured',
            ! AiSpend::withinBudget() => 'scans.errors.over_budget',
            default => null,
        };

        if ($reason !== null) {
            throw ValidationException::withMessages(['form' => __('forms.ai_unavailable', ['reason' => __($reason)])]);
        }
    }

    private static function queue(FormDocument $document): void
    {
        $data = $document->data;
        $data['ai_status'] = ['state' => 'drafting', 'message' => null];
        $document->forceFill(['data' => $data])->save();

        DraftFormTexts::dispatch($document->id);
    }
}
