<?php

// app/Actions/Forms/CorrectForm.php

namespace App\Actions\Forms;

use App\Models\FormDocument;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Forms\FormAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * An issued form is never changed ("issued without alteration"): a correction starts a new version as a draft,
 * with the same content to fix, who asked and why. The issued version stays valid until the correction is issued.
 */
class CorrectForm
{
    /**
     * @param  array<string, mixed>  $input  reason
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $actor, FormDocument $issued, array $input): FormDocument
    {
        $class = SchoolClass::acrossSchools()->findOrFail($issued->school_class_id);
        if (! FormAccess::canIssue($actor, $class)) {
            throw new AuthorizationException;
        }

        $data = Validator::make($input, ['reason' => ['required', 'string', 'min:5', 'max:255']])->validate();

        if ($issued->status !== FormDocument::ISSUED) {
            throw ValidationException::withMessages(['reason' => __('forms.only_issued')]);
        }

        $open = FormDocument::acrossSchools()->where('supersedes_id', $issued->id)->where('status', FormDocument::DRAFT)->first();
        if ($open !== null) {
            return $open;
        }

        return app(CurrentSchool::class)->runFor($issued->school_id, function () use ($actor, $issued, $data): FormDocument {
            $content = $issued->data;
            $content['auto'] = [];
            // A corrected report is worked out again and approved again by the class teacher.
            unset($content['area_results'], $content['class_approved']);

            $correction = (new FormDocument)->forceFill([
                'school_id' => $issued->school_id,
                'owner_id' => $issued->owner_id,
                'form_key' => $issued->form_key,
                'learner_id' => $issued->learner_id,
                'school_class_id' => $issued->school_class_id,
                'term_id' => $issued->term_id,
                'year' => $issued->year,
                'status' => FormDocument::DRAFT,
                'version' => $issued->version + 1,
                'prepared_by' => $actor->id,
                'supersedes_id' => $issued->id,
                'correction_reason' => trim($data['reason']),
                'data' => $content,
            ]);
            $correction->save();

            Audit::record('form.correction_started', $actor, $correction, ['corrects' => $issued->issue_number, 'reason' => $correction->correction_reason]);

            return $correction;
        });
    }
}
