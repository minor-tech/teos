<?php

// app/Actions/Knec/ManageScheduleEntries.php

namespace App\Actions\Knec;

use App\Enums\Grade;
use App\Enums\Permission;
use App\Enums\SbaToolType;
use App\Models\SbaScheduleEntry;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The super admin keeps KNEC's SBA schedule: adds an entry by hand from a circular (the fast manual
 * fallback to extraction), corrects or deletes one. Only official dates: TEOS never makes them up.
 */
class ManageScheduleEntries
{
    /**
     * @param  array<string, mixed>  $input  knec_document_id, section, page, level_label, grades[], tool_type,
     *                                       learning_areas (one per line), learner_variants (one per line), opens_on, upload_by, notes
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(User $actor, array $input, ?SbaScheduleEntry $existing = null): SbaScheduleEntry
    {
        self::authorize($actor);

        $data = Validator::make($input, [
            'knec_document_id' => ['nullable', 'integer', Rule::exists('knec_documents', 'id')],
            'section' => ['nullable', 'string', 'max:10'],
            'page' => ['nullable', 'integer', 'between:1,999'],
            'level_label' => ['required', 'string', 'max:120'],
            'grades' => ['nullable', 'array'],
            'grades.*' => [Rule::enum(Grade::class)],
            'tool_type' => ['required', Rule::enum(SbaToolType::class)],
            'learning_areas' => ['nullable', 'string', 'max:2000'],
            'learner_variants' => ['nullable', 'string', 'max:2000'],
            'opens_on' => ['required', 'date_format:Y-m-d'],
            'upload_by' => ['required', 'date_format:Y-m-d', 'after_or_equal:opens_on'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['upload_by.after_or_equal' => __('knec.extract.dates_order')])->validate();

        $entry = $existing ?? new SbaScheduleEntry;
        $entry->forceFill([
            'knec_document_id' => $data['knec_document_id'] ?? null,
            'section' => trim((string) ($data['section'] ?? '')) ?: null,
            'page' => isset($data['page']) ? (int) $data['page'] : null,
            'level_label' => trim($data['level_label']),
            'grades' => array_map(fn (Grade $grade) => $grade->value, Grade::list(array_map('intval', $data['grades'] ?? []))),
            'tool_type' => $data['tool_type'],
            'learning_areas' => self::lines($data['learning_areas'] ?? ''),
            'learner_variants' => self::lines($data['learner_variants'] ?? '') ?: null,
            'opens_on' => $data['opens_on'],
            'upload_by' => $data['upload_by'],
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'created_by' => $existing?->created_by ?? $actor->id,
        ])->save();

        Audit::record($existing ? 'sba_schedule.updated' : 'sba_schedule.created', $actor, $entry, ['level' => $entry->level_label, 'upload_by' => $entry->upload_by->toDateString()]);

        return $entry;
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $actor, SbaScheduleEntry $entry): void
    {
        self::authorize($actor);

        Audit::record('sba_schedule.deleted', $actor, $entry, ['level' => $entry->level_label]);
        $entry->delete();
    }

    /**
     * @throws AuthorizationException
     */
    public static function authorize(User $actor): void
    {
        if (! $actor->checkPermissionTo(Permission::SbaDeadlinesManage->value)) {
            throw new AuthorizationException;
        }
    }

    /**
     * Lines (or "; " separated parts) as a list, trimmed and without blanks or repeats.
     *
     * @return list<string>
     */
    public static function lines(string $text): array
    {
        $parts = preg_split('/\s*(?:\r\n|\n|\r|;)\s*/', trim($text)) ?: [];

        return array_values(array_unique(array_filter(array_map(fn (string $part) => mb_substr(trim($part), 0, 100), $parts), fn (string $part) => $part !== '')));
    }
}
