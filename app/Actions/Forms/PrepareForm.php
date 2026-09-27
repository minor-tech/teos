<?php

// app/Actions/Forms/PrepareForm.php

namespace App\Actions\Forms;

use App\Models\FormDocument;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Forms\FormAccess;
use App\Support\Forms\FormDefinition;
use App\Support\Forms\FormField;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Starts a learner's form (a draft) or finds the one there is, and saves what the teacher adds: short entries,
 * ticks, and the AI-drafted texts as edited, each approved or not. An issued form can't be changed here: it is
 * corrected (CorrectForm). Auto values are worked out when shown and snapshotted when issued.
 */
class PrepareForm
{
    /**
     * The learner's current draft or issued form for this year (and term), made as a draft when there is none.
     *
     * @throws AuthorizationException
     */
    public function start(User $actor, FormDefinition $definition, Learner $learner, SchoolClass $class, ?Term $term = null, array $suggestedTicks = []): FormDocument
    {
        if (! FormAccess::canPrepare($actor, $class) || ($definition->grades !== null && ! $definition->appliesTo($class->grade))) {
            throw new AuthorizationException;
        }

        $existing = self::current($definition->key, $learner->id, $class->year, $term?->id);
        if ($existing !== null) {
            return $existing;
        }

        return app(CurrentSchool::class)->runFor($class->school_id, function () use ($actor, $definition, $learner, $class, $term, $suggestedTicks): FormDocument {
            $defaults = [];
            foreach ($definition->fieldsOfKind(FormField::INPUT) as $field) {
                if ($field->default !== null) {
                    $defaults[$field->key] = $field->default;
                }
            }

            $document = (new FormDocument)->forceFill([
                'school_id' => $class->school_id,
                'owner_id' => $class->owner_id,
                'form_key' => $definition->key,
                'learner_id' => $learner->id,
                'school_class_id' => $class->id,
                'term_id' => $term?->id,
                'year' => $class->year,
                'status' => FormDocument::DRAFT,
                'version' => 1,
                'prepared_by' => $actor->id,
                'data' => ['auto' => [], 'input' => $defaults, 'ticks' => $suggestedTicks, 'suggested' => $suggestedTicks, 'ai' => []],
            ]);
            $document->save();

            Audit::record('form.prepared', $actor, $document, ['form' => $definition->key, 'learner_id' => $learner->id]);

            return $document;
        });
    }

    /**
     * The latest version (draft or issued) of a learner's form, or null.
     */
    public static function current(string $formKey, int $learnerId, int $year, ?int $termId = null): ?FormDocument
    {
        return FormDocument::acrossSchools()
            ->where('form_key', $formKey)
            ->where('learner_id', $learnerId)
            ->where('year', $year)
            ->where('term_id', $termId)
            ->where('status', '!=', FormDocument::SUPERSEDED)
            ->orderByDesc('version')
            ->first();
    }

    /**
     * Saves the teacher's part of a draft.
     *
     * @param  array<string, mixed>  $input  input[key], ticks[key][], ai[key][text], ai[key][approved]
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(User $actor, FormDocument $document, array $input): FormDocument
    {
        $class = SchoolClass::acrossSchools()->findOrFail($document->school_class_id);
        if (! FormAccess::canPrepare($actor, $class)) {
            throw new AuthorizationException;
        }

        if ($document->isLocked()) {
            throw ValidationException::withMessages(['form' => __('forms.locked')]);
        }

        $definition = $document->definition();
        $rules = [];
        foreach ($definition->fields as $field) {
            match ($field->kind) {
                FormField::INPUT => $rules['input.'.$field->key] = ['nullable', 'string', 'max:'.$field->maxLength],
                FormField::TICKS => $rules += ['ticks.'.$field->key => ['nullable', 'array'], 'ticks.'.$field->key.'.*' => ['string', 'in:'.implode(',', array_keys($field->options))]],
                FormField::AI => $rules += ['ai.'.$field->key.'.text' => ['nullable', 'string', 'max:'.$field->maxLength], 'ai.'.$field->key.'.approved' => ['nullable', 'boolean']],
                default => null,
            };
        }
        $valid = Validator::make($input, $rules)->validate();

        $data = $document->data;
        foreach ($definition->fields as $field) {
            if ($field->kind === FormField::INPUT && array_key_exists($field->key, $valid['input'] ?? [])) {
                $data['input'][$field->key] = trim((string) $valid['input'][$field->key]);
            }
            if ($field->kind === FormField::TICKS && array_key_exists('ticks', $input)) {
                $data['ticks'][$field->key] = array_values(array_unique((array) ($valid['ticks'][$field->key] ?? [])));
            }
            if ($field->kind === FormField::AI && isset($valid['ai'][$field->key])) {
                $text = trim((string) ($valid['ai'][$field->key]['text'] ?? ''));
                $before = $data['ai'][$field->key] ?? [];
                $data['ai'][$field->key] = [
                    'text' => $text,
                    'approved' => (bool) ($valid['ai'][$field->key]['approved'] ?? false),
                    // Still marked "AI draft" until the teacher changes or approves it.
                    'drafted' => ($before['drafted'] ?? false) && $text === ($before['text'] ?? null),
                ];
            }
        }

        $document->forceFill(['data' => $data])->save();

        return $document;
    }
}
