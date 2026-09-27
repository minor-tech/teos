<?php

// app/Actions/Records/ManageBehaviour.php

namespace App\Actions\Records;

use App\Models\BehaviourEntry;
use App\Models\Learner;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Forms\FormCatalog;
use App\Support\Records\RecordAccess;
use App\Support\Records\RecordOptions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Behaviour notes: a teacher of the learner's class adds a positive note or a concern (category, short note,
 * action taken, a national value where it fits). Only the author or a school admin deletes it.
 */
class ManageBehaviour
{
    /**
     * @param  array<string, mixed>  $input  kind, category, note, action_taken, value, happened_on
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function add(User $actor, Learner $learner, array $input): BehaviourEntry
    {
        $class = RecordAccess::canUse($actor) ? RecordAccess::classOf($actor, $learner) : null;
        if ($class === null) {
            throw new AuthorizationException;
        }

        $data = Validator::make($input, [
            'kind' => ['required', Rule::in(RecordOptions::BEHAVIOUR_KINDS)],
            'category' => ['required', Rule::in(RecordOptions::CATEGORIES)],
            'note' => ['required', 'string', 'max:300'],
            'action_taken' => ['nullable', 'string', 'max:300'],
            'value' => ['nullable', Rule::in(array_keys(FormCatalog::values()))],
            'happened_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
        ])->validate();

        return app(CurrentSchool::class)->runFor((int) $actor->school_id, function () use ($actor, $learner, $class, $data): BehaviourEntry {
            $entry = (new BehaviourEntry)->forceFill([
                'school_id' => $actor->school_id,
                'author_id' => $actor->id,
                'learner_id' => $learner->id,
                'school_class_id' => $class->id,
                'kind' => $data['kind'],
                'category' => $data['category'],
                'note' => trim($data['note']),
                'action_taken' => trim((string) ($data['action_taken'] ?? '')) ?: null,
                'value' => ($data['value'] ?? '') ?: null,
                'happened_on' => $data['happened_on'],
            ]);
            $entry->save();
            Audit::record('behaviour.added', $actor, $entry, ['kind' => $entry->kind]);

            return $entry;
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $actor, BehaviourEntry $entry): void
    {
        if ($entry->author_id !== $actor->id && ! SchoolClassPolicy::managesSchoolClasses($actor)) {
            throw new AuthorizationException;
        }

        Audit::record('behaviour.deleted', $actor, $entry);
        $entry->delete();
    }
}
