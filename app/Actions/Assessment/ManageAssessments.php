<?php

// app/Actions/Assessment/ManageAssessments.php

namespace App\Actions\Assessment;

use App\Enums\AssessmentType;
use App\Enums\Scoring;
use App\Models\Assessment;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\LearningArea;
use App\Models\Rubric;
use App\Models\SbaEvidence;
use App\Models\SbaScheduleEntry;
use App\Models\SchoolClass;
use App\Models\SubStrand;
use App\Models\User;
use App\Support\Assessment\SbaTracker;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\SchoolCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Creates an assessment in seconds (class + learning area, name, type, date, marks out of X or rubric
 * sub-strands, or a rubric from the library; the term is found from the date), changes it, deletes it. Once results exist the
 * scoring can't change, and "out of" can't go below the highest mark entered.
 */
class ManageAssessments
{
    public function __construct(private SchoolCalendar $calendar) {}

    /**
     * @param  array<string, mixed>  $input  subject ("classId-areaId", new only), name, type, assessed_on, scoring, out_of, sub_strand_ids[]
     *
     * @throws ValidationException
     */
    public function save(User $actor, array $input, ?Assessment $existing = null): Assessment
    {
        $data = Validator::make($input, [
            'subject' => [$existing ? 'nullable' : 'required', 'string', 'regex:/^\d+-\d+$/'],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(AssessmentType::class)],
            'assessed_on' => ['required', 'date_format:Y-m-d'],
            'scoring' => [$existing ? 'nullable' : 'required', Rule::enum(Scoring::class)],
            'out_of' => ['nullable', 'integer', 'between:1,1000'],
            'sub_strand_ids' => ['nullable', 'array', 'max:40'],
            'sub_strand_ids.*' => ['integer', 'distinct'],
            'sba_schedule_entry_id' => ['nullable', 'integer'],
            'rubric_id' => ['nullable', 'integer'],
        ], ['subject.required' => __('assessments.choose_subject')])->validate();

        if ($existing !== null) {
            Gate::forUser($actor)->authorize('update', $existing);
            $class = SchoolClass::acrossSchools()->findOrFail($existing->school_class_id);
            $area = LearningArea::acrossSchools()->findOrFail($existing->learning_area_id);
            $scoring = $existing->scoring;
        } else {
            [$classId, $areaId] = array_map('intval', explode('-', $data['subject']));
            $class = SchoolClass::acrossSchools()->where('school_id', $actor->school_id)->find($classId);
            $area = LearningArea::acrossSchools()->where('school_id', $actor->school_id)->find($areaId);

            if ($class === null || $area === null) {
                throw ValidationException::withMessages(['subject' => __('assessments.choose_subject')]);
            }

            Gate::forUser($actor)->authorize('create', [Assessment::class, $class, $area]);
            $scoring = Scoring::from($data['scoring']);
        }

        $outOf = null;
        $subStrandIds = [];
        $rubricId = null;

        if ($scoring === Scoring::Marks) {
            $outOf = (int) ($data['out_of'] ?? 0);
            if ($outOf < 1) {
                throw ValidationException::withMessages(['out_of' => __('assessments.out_of_required')]);
            }

            $highest = $existing ? AssessmentMark::query()->where('assessment_id', $existing->id)->max('mark') : null;
            if ($highest !== null && (float) $highest > $outOf) {
                throw ValidationException::withMessages(['out_of' => __('assessments.out_of_below_marks', ['mark' => (float) $highest])]);
            }
        } elseif ($scoring === Scoring::Criteria) {
            // The rubric can't change once levels are entered against its criteria.
            $hasLevels = $existing !== null && $existing->criterionLevels()->exists();
            $rubricId = $hasLevels ? $existing->rubric_id : (int) ($data['rubric_id'] ?? $existing?->rubric_id ?? 0);
            $rubric = Rubric::acrossSchools()->where('school_id', $actor->school_id)->find($rubricId);

            if ($rubric === null || ! $rubric->isReady() || ! $rubric->criteria()->exists()) {
                throw ValidationException::withMessages(['rubric_id' => __('assessments.choose_rubric')]);
            }
        } else {
            $subStrandIds = array_map('intval', $data['sub_strand_ids'] ?? []);
            $valid = SubStrand::query()->whereKey($subStrandIds)->whereHas('strand', fn ($query) => $query->where('learning_area_id', $area->id))->count();

            if ($subStrandIds === [] || $valid !== count($subStrandIds)) {
                throw ValidationException::withMessages(['sub_strand_ids' => __('assessments.choose_sub_strands')]);
            }
        }

        $date = Carbon::createFromFormat('Y-m-d', $data['assessed_on'])->startOfDay();
        $term = $this->calendar->currentTerm($date);
        $entryId = $this->scheduleEntry($data, $class, $area, $existing);

        return DB::transaction(fn () => app(CurrentSchool::class)->runFor($actor->school_id, function () use ($actor, $existing, $class, $area, $data, $scoring, $outOf, $subStrandIds, $rubricId, $date, $term, $entryId): Assessment {
            $assessment = $existing ?? new Assessment;
            $assessment->forceFill([
                'school_id' => $class->school_id,
                'owner_id' => $class->owner_id,
                'created_by' => $existing?->created_by ?? $actor->id,
                'school_class_id' => $class->id,
                'learning_area_id' => $area->id,
                'term_id' => $term?->id,
                'name' => trim($data['name']),
                'type' => $data['type'],
                'scoring' => $scoring->value,
                'out_of' => $outOf,
                'rubric_id' => $rubricId,
                'assessed_on' => $date->toDateString(),
                'sba_schedule_entry_id' => $entryId,
            ])->save();

            if ($scoring === Scoring::Rubric) {
                // Sub-strands that already have levels stay.
                $kept = AssessmentLevel::query()->where('assessment_id', $assessment->id)->distinct()->pluck('sub_strand_id')->all();
                $assessment->subStrands()->sync(array_values(array_unique([...$subStrandIds, ...$kept])));
            }

            Audit::record($existing ? 'assessment.updated' : 'assessment.created', $actor, $assessment);

            return $assessment;
        }));
    }

    /**
     * The KNEC schedule entry an SBA assessment is the scores for: given when it's made from a tracker card,
     * kept when it's changed, dropped when it's no longer SBA. The entry must apply to the class and learning area.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function scheduleEntry(array $data, SchoolClass $class, LearningArea $area, ?Assessment $existing): ?int
    {
        if ($data['type'] !== AssessmentType::Sba->value) {
            return null;
        }

        $id = $data['sba_schedule_entry_id'] ?? null;
        if ($id === null || $id === '') {
            return $existing?->sba_schedule_entry_id;
        }

        $entry = SbaScheduleEntry::query()->find((int) $id);
        $fits = $entry !== null && (SbaTracker::fits($entry, $class, $area) || ($entry->isWholeClass() && SbaTracker::fits($entry, $class, null)));

        if (! $fits) {
            throw ValidationException::withMessages(['sba_schedule_entry_id' => __('sba.linking.not_this')]);
        }

        return $entry->id;
    }

    /**
     * @throws ValidationException
     */
    public function delete(User $actor, Assessment $assessment): void
    {
        Gate::forUser($actor)->authorize('delete', $assessment);

        Audit::record('assessment.deleted', $actor, $assessment, ['name' => $assessment->name]);

        // Evidence photos go with it (their rows by the database, their files here).
        $evidence = SbaEvidence::acrossSchools()->where('assessment_id', $assessment->id)->pluck('path')->all();
        $assessment->delete();
        Storage::disk('local')->delete($evidence);
    }
}
