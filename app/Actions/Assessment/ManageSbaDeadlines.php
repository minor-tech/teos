<?php

// app/Actions/Assessment/ManageSbaDeadlines.php

namespace App\Actions\Assessment;

use App\Enums\Permission;
use App\Models\SbaDeadline;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The super admin publishes KNEC SBA deadlines for every school: title, grade (or all), learning area
 * by name (or all), due date, how many SBA assessments each learner needs a score in, notes.
 */
class ManageSbaDeadlines
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(User $actor, array $input, ?SbaDeadline $existing = null): SbaDeadline
    {
        $this->authorize($actor);

        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:120'],
            'grade' => ['nullable', Rule::in([7, 8, 9])],
            'learning_area' => ['nullable', 'string', 'max:100'],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'required_assessments' => ['required', 'integer', 'between:1,10'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        $deadline = $existing ?? new SbaDeadline;
        $deadline->forceFill([
            'title' => trim($data['title']),
            'grade' => isset($data['grade']) && $data['grade'] !== '' ? (int) $data['grade'] : null,
            'learning_area' => trim((string) ($data['learning_area'] ?? '')) ?: null,
            'due_on' => $data['due_on'],
            'required_assessments' => (int) $data['required_assessments'],
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'created_by' => $existing?->created_by ?? $actor->id,
        ])->save();

        Audit::record($existing ? 'sba_deadline.updated' : 'sba_deadline.created', $actor, $deadline, ['title' => $deadline->title, 'due_on' => $deadline->due_on->toDateString()]);

        return $deadline;
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $actor, SbaDeadline $deadline): void
    {
        $this->authorize($actor);

        Audit::record('sba_deadline.deleted', $actor, $deadline, ['title' => $deadline->title]);
        $deadline->delete();
    }

    /**
     * @throws AuthorizationException
     */
    private function authorize(User $actor): void
    {
        if (! $actor->checkPermissionTo(Permission::SbaDeadlinesManage->value)) {
            throw new AuthorizationException;
        }
    }
}
