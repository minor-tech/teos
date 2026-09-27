<?php

// app/Actions/Forms/ReportComments.php

namespace App\Actions\Forms;

use App\Jobs\DraftFormTexts;
use App\Models\FormDocument;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormDraftExtras;
use App\Support\Forms\FormSuggestions;
use App\Support\Forms\ReportAreas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * A subject teacher's part of the termly reports: the comment for their learning area on each learner's report in
 * a class. Opening the page starts the reports that aren't there yet (drafts), so subject teachers never wait for
 * the class teacher. AI drafts only the comments not approved, from first names and levels (DraftFormTexts).
 */
class ReportComments
{
    public function __construct(private PrepareForm $prepare) {}

    /**
     * Every learner's report for the term (drafts made where missing), keyed by learner id.
     *
     * @return Collection<int, FormDocument>
     *
     * @throws AuthorizationException
     */
    public function documents(User $actor, SchoolClass $class, LearningArea $area, ?Term $term): Collection
    {
        self::authorize($actor, $class, $area);

        $definition = FormCatalog::find(FormCatalog::TERMLY_REPORT);
        $documents = collect();
        foreach (ClassRoll::learners($class) as $learner) {
            $documents[$learner->id] = $this->prepare->findOrMake($actor, $definition, $learner, $class, $term, FormSuggestions::for($definition, $learner, $class));
        }

        return $documents;
    }

    /**
     * @param  array<int|string, mixed>  $comments  learner id => [text, approved]
     * @return int comments approved for this area in the class
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(User $actor, SchoolClass $class, LearningArea $area, ?Term $term, array $comments): int
    {
        self::authorize($actor, $class, $area);

        $valid = Validator::make(['comments' => $comments], [
            'comments' => ['array'],
            'comments.*.text' => ['nullable', 'string', 'max:'.FormDraftExtras::AREA_COMMENT_LENGTH],
            'comments.*.approved' => ['nullable', 'boolean'],
        ])->validate()['comments'] ?? [];

        $documents = self::current($class, $term);
        foreach ($valid as $learnerId => $entry) {
            $document = $documents->get((int) $learnerId);
            if ($document === null || $document->isLocked()) {
                continue;
            }

            PrepareForm::saveAreaComments($document, [$area->id => $entry]);
        }

        return self::current($class, $term)->filter(fn (FormDocument $document) => $document->data['areas'][$area->id]['approved'] ?? false)->count();
    }

    /**
     * @return int reports queued for drafting
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function draft(User $actor, SchoolClass $class, LearningArea $area, ?Term $term): int
    {
        self::authorize($actor, $class, $area);
        DraftForms::checkAi();

        $count = 0;
        foreach (self::current($class, $term) as $document) {
            if ($document->isLocked() || ($document->data['areas'][$area->id]['approved'] ?? false)) {
                continue;
            }

            $data = $document->data;
            $data['ai_status'] = ['state' => 'drafting', 'message' => null];
            $document->forceFill(['data' => $data])->save();
            DraftFormTexts::dispatch($document->id, $area->id);
            $count++;
        }

        return $count;
    }

    /**
     * @return Collection<int, FormDocument> the class's current reports for the term, keyed by learner id
     */
    public static function current(SchoolClass $class, ?Term $term): Collection
    {
        return FormDocument::acrossSchools()
            ->where('form_key', FormCatalog::TERMLY_REPORT)
            ->where('school_class_id', $class->id)
            ->where('term_id', $term?->id)
            ->where('status', '!=', FormDocument::SUPERSEDED)
            ->orderBy('version')
            ->get()
            ->keyBy('learner_id');
    }

    /**
     * @throws AuthorizationException
     */
    private static function authorize(User $actor, SchoolClass $class, LearningArea $area): void
    {
        if (! ReportAreas::areas($class)->contains('id', $area->id) || ! ReportAreas::canComment($actor, $class, $area->id)) {
            throw new AuthorizationException;
        }
    }
}
