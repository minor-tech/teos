<?php

// app/Actions/Records/ManageParentContacts.php

namespace App\Actions\Records;

use App\Actions\Planner\ManageTasks;
use App\Models\Learner;
use App\Models\ParentContact;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Records\RecordAccess;
use App\Support\Records\RecordOptions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The parent communication log: a teacher of the learner's class records a contact (date, parent or guardian,
 * channel, reason, summary, outcome). A follow-up date makes a task in the teacher's planner for that day.
 */
class ManageParentContacts
{
    public function __construct(private ManageTasks $tasks) {}

    /**
     * @param  array<string, mixed>  $input  contacted_on, guardian_name, channel, reason, summary, outcome, follow_up_on
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function add(User $actor, Learner $learner, array $input): ParentContact
    {
        $class = RecordAccess::canUse($actor) ? RecordAccess::classOf($actor, $learner) : null;
        if ($class === null) {
            throw new AuthorizationException;
        }

        $data = Validator::make($input, [
            'contacted_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'channel' => ['required', Rule::in(RecordOptions::CHANNELS)],
            'reason' => ['required', 'string', 'max:150'],
            'summary' => ['required', 'string', 'max:2000'],
            'outcome' => ['nullable', 'string', 'max:300'],
            'follow_up_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:contacted_on'],
        ])->validate();

        return DB::transaction(fn () => app(CurrentSchool::class)->runFor((int) $actor->school_id, function () use ($actor, $learner, $class, $data): ParentContact {
            $taskId = null;
            if (! empty($data['follow_up_on'])) {
                $taskId = $this->tasks->save($actor, [
                    'title' => __('records.parents.task_title', ['name' => $learner->first_name, 'reason' => mb_substr($data['reason'], 0, 80)]),
                    'note' => trim((string) ($data['outcome'] ?? '')) ?: null,
                    'due_on' => $data['follow_up_on'],
                    'school_class_id' => $class->id,
                ])->id;
            }

            $contact = (new ParentContact)->forceFill([
                'school_id' => $actor->school_id,
                'author_id' => $actor->id,
                'learner_id' => $learner->id,
                'school_class_id' => $class->id,
                'contacted_on' => $data['contacted_on'],
                'guardian_name' => trim((string) ($data['guardian_name'] ?? '')) ?: $learner->guardian_name,
                'channel' => $data['channel'],
                'reason' => trim($data['reason']),
                'summary' => trim($data['summary']),
                'outcome' => trim((string) ($data['outcome'] ?? '')) ?: null,
                'follow_up_on' => $data['follow_up_on'] ?? null,
                'task_id' => $taskId,
            ]);
            $contact->save();
            Audit::record('parent_contact.added', $actor, $contact, ['channel' => $contact->channel]);

            return $contact;
        }));
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $actor, ParentContact $contact): void
    {
        if ($contact->author_id !== $actor->id && ! SchoolClassPolicy::managesSchoolClasses($actor)) {
            throw new AuthorizationException;
        }

        Audit::record('parent_contact.deleted', $actor, $contact);
        $contact->delete();
    }
}
