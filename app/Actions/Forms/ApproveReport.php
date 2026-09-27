<?php

// app/Actions/Forms/ApproveReport.php

namespace App\Actions\Forms;

use App\Models\FormDocument;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Audit;
use App\Support\Forms\FormAccess;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\ReportAreas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * The class teacher approves a learner's termly report once every learning-area comment and their own comment is
 * approved (or left empty). The head then issues it. Any later change asks for their approval again (PrepareForm).
 */
class ApproveReport
{
    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $actor, FormDocument $document): FormDocument
    {
        $class = SchoolClass::acrossSchools()->findOrFail($document->school_class_id);
        if ($document->form_key !== FormCatalog::TERMLY_REPORT || ! FormAccess::canPrepare($actor, $class)) {
            throw new AuthorizationException;
        }

        if ($document->isLocked()) {
            throw ValidationException::withMessages(['form' => __('forms.locked')]);
        }

        $waiting = self::waiting($document, $class);
        if ($waiting !== []) {
            throw ValidationException::withMessages(['form' => __('forms.report.approve_comments_first', ['areas' => implode(', ', $waiting)])]);
        }

        $data = $document->data;
        $data['class_approved'] = ['by' => $actor->id, 'at' => now()->toIso8601String()];
        $document->forceFill(['data' => $data])->save();

        Audit::record('form.report_approved', $actor, $document);

        return $document;
    }

    /**
     * What still needs approving: learning areas with a comment not approved, and the class teacher's comment.
     *
     * @return list<string>
     */
    public static function waiting(FormDocument $document, SchoolClass $class): array
    {
        $waiting = [];
        foreach (ReportAreas::areas($class) as $area) {
            $entry = (array) ($document->data['areas'][$area['id']] ?? []);
            if (trim((string) ($entry['text'] ?? '')) !== '' && ! ($entry['approved'] ?? false)) {
                $waiting[] = $area['name'];
            }
        }

        $own = (array) ($document->data['ai']['class_teacher_comment'] ?? []);
        if (trim((string) ($own['text'] ?? '')) !== '' && ! ($own['approved'] ?? false)) {
            $waiting[] = __('forms.fields.class_teacher_comment');
        }

        return $waiting;
    }
}
