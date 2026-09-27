<?php

// app/Jobs/DraftFormTexts.php

namespace App\Jobs;

use App\Models\FormDocument;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\Readers\FormTextDrafter;
use App\Support\Forms\FormDraftExtras;
use App\Support\Forms\FormField;
use App\Support\Forms\LearnerFacts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Drafts one learner form's written parts with AI, in the background. Texts the teacher already approved are
 * kept; the others are replaced by the drafts, marked "AI draft" and not approved. The outcome is kept on the
 * form (data.ai_status: drafting | done | failed, with the reason) for the screen to show.
 */
class DraftFormTexts implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 180;

    /**
     * @param  int|null  $areaId  only this learning area's report comment (a subject teacher drafting their own)
     */
    public function __construct(public int $documentId, public ?int $areaId = null) {}

    public function handle(AiClient $client, FormTextDrafter $drafter): void
    {
        $document = FormDocument::acrossSchools()->find($this->documentId);
        if ($document === null || $document->isLocked() || $document->learner_id === null) {
            return;
        }

        $learner = Learner::acrossSchools()->findOrFail($document->learner_id);
        $class = SchoolClass::acrossSchools()->with('stream')->findOrFail($document->school_class_id);
        $term = $document->term_id ? Term::query()->find($document->term_id) : null;

        $fields = $this->areaId !== null ? [] : array_values(array_filter(
            $document->definition()->fieldsOfKind(FormField::AI),
            fn (FormField $field) => ! ($document->value('ai', $field->key, [])['approved'] ?? false),
        ));
        $extra = FormDraftExtras::for($document, $class, $this->areaId);

        if ($fields === [] && $extra === []) {
            $this->status($document, 'done');

            return;
        }

        try {
            $facts = LearnerFacts::for($learner, $class, $document->year, $term);
            $keys = [...array_map(fn (FormField $field) => $field->key, $fields), ...array_keys($extra)];
            $texts = $drafter->check($client->readJson($drafter->request($document, $fields, $facts, $extra)), $keys);
        } catch (AiException $exception) {
            $this->status($document, 'failed', $exception->teacherMessage());

            return;
        }

        $document->refresh();
        $data = $document->data;
        foreach ($texts as $key => $text) {
            if (str_starts_with($key, 'area_')) {
                if (! ($data['areas'][substr($key, 5)]['approved'] ?? false)) {
                    $data['areas'][substr($key, 5)] = ['text' => mb_substr($text, 0, FormDraftExtras::AREA_COMMENT_LENGTH), 'approved' => false, 'drafted' => true];
                    unset($data['class_approved']);
                }

                continue;
            }
            if (! ($data['ai'][$key]['approved'] ?? false)) {
                $data['ai'][$key] = ['text' => $text, 'approved' => false, 'drafted' => true];
            }
        }
        $data['ai_status'] = ['state' => 'done', 'message' => null];
        $document->forceFill(['data' => $data])->save();
    }

    private function status(FormDocument $document, string $state, ?string $message = null): void
    {
        $data = $document->data;
        $data['ai_status'] = ['state' => $state, 'message' => $message];
        $document->forceFill(['data' => $data])->save();
    }
}
