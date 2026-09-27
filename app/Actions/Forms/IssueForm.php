<?php

// app/Actions/Forms/IssueForm.php

namespace App\Actions\Forms;

use App\Models\FormDocument;
use App\Models\Learner;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Support\Audit;
use App\Support\Forms\FormAccess;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormData;
use App\Support\Forms\FormField;
use App\Support\Forms\ReportAreas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The head of institution issues a form: every AI-drafted text must be approved (or cleared) first, and a termly
 * report approved by the class teacher; the auto values (and a report's learning-area results) are snapshotted; it gets an issue number ("KJSEA-2026-0007", "-V2" for a correction) and date and is
 * locked. Issuing a correction supersedes the version it corrects.
 */
class IssueForm
{
    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function issue(User $actor, FormDocument $document): FormDocument
    {
        $class = SchoolClass::acrossSchools()->with('stream')->findOrFail($document->school_class_id);
        if (! FormAccess::canIssue($actor, $class)) {
            throw new AuthorizationException;
        }

        if ($document->isLocked()) {
            throw ValidationException::withMessages(['form' => __('forms.locked')]);
        }

        $definition = $document->definition();
        if (! $definition->issued) {
            throw ValidationException::withMessages(['form' => __('forms.not_issued_kind')]);
        }

        $unapproved = array_filter($definition->fieldsOfKind(FormField::AI), function (FormField $field) use ($document): bool {
            $entry = $document->value('ai', $field->key, []);

            return trim((string) ($entry['text'] ?? '')) !== '' && ! ($entry['approved'] ?? false);
        });
        if ($unapproved !== []) {
            throw ValidationException::withMessages(['form' => __('forms.approve_first', ['fields' => implode(', ', array_map(fn (FormField $field) => $field->label, $unapproved))])]);
        }

        // A termly report: the class teacher approves it first (every learning-area comment approved).
        if ($document->form_key === FormCatalog::TERMLY_REPORT && ! isset($document->data['class_approved'])) {
            throw ValidationException::withMessages(['form' => __('forms.report.class_approval_first')]);
        }

        return DB::transaction(function () use ($actor, $document, $definition, $class): FormDocument {
            $school = School::query()->findOrFail($document->school_id);
            $learner = $document->learner_id ? Learner::acrossSchools()->find($document->learner_id) : null;
            $term = $document->term_id ? Term::query()->find($document->term_id) : null;

            $data = $document->data;
            $data['auto'] = FormData::auto($definition, $school, $learner, $class, $document->year, $term);
            if ($document->form_key === FormCatalog::TERMLY_REPORT && $learner !== null) {
                $data['area_results'] = ReportAreas::snapshot($learner, $class, $document->year, $term);
            }

            $previous = $document->supersedes_id ? FormDocument::acrossSchools()->find($document->supersedes_id) : null;
            $number = $previous?->issue_number !== null
                ? preg_replace('/-V\d+$/', '', $previous->issue_number).'-V'.$document->version
                : self::nextNumber($definition->numberPrefix, $document->school_id, $document->form_key, $document->year);

            $document->forceFill([
                'data' => $data,
                'status' => FormDocument::ISSUED,
                'issue_number' => $number,
                'issued_at' => now(),
                'issued_by' => $actor->id,
            ])->save();

            $previous?->forceFill(['status' => FormDocument::SUPERSEDED])->save();

            Audit::record('form.issued', $actor, $document, ['form' => $document->form_key, 'issue_number' => $number]);

            return $document;
        });
    }

    private static function nextNumber(string $prefix, int $schoolId, string $formKey, int $year): string
    {
        $count = FormDocument::acrossSchools()
            ->where('school_id', $schoolId)
            ->where('form_key', $formKey)
            ->where('year', $year)
            ->whereNotNull('issue_number')
            ->where('version', 1)
            ->lockForUpdate()
            ->count();

        return sprintf('%s-%d-%04d', $prefix, $year, $count + 1);
    }
}
