<?php

// app/Actions/Curriculum/ManageSchoolCurriculum.php

namespace App\Actions\Curriculum;

use App\Enums\Grade;
use App\Models\Assessment;
use App\Models\LearningArea;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use App\Support\Audit;
use App\Support\Curriculum\SchoolCurriculum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A school's own curriculum, kept by its teachers: quick-add a learning area (no strands needed),
 * add strands and sub-strands, rename, delete. Anyone at the school may add; changing or deleting
 * is for whoever added the entry and for a claimed school's admins (LearningAreaPolicy::change).
 */
class ManageSchoolCurriculum
{
    private const NUMBER = ['required', 'string', 'max:10', 'regex:/^\d{1,3}(\.\d{1,3})?$/'];

    /**
     * Adds a learning area by grade and name. If the school already has it (ignoring case),
     * nothing is created and the existing one is returned.
     *
     * @param  array<string, mixed>  $input  grade, name
     * @return array{0: LearningArea, 1: bool} the area, and whether it was created now
     *
     * @throws ValidationException
     */
    public function addArea(User $actor, array $input): array
    {
        Gate::forUser($actor)->authorize('create', LearningArea::class);

        $data = Validator::make($input, [
            'grade' => ['required', Rule::enum(Grade::class)],
            'name' => ['required', 'string', 'max:100'],
        ])->validate();

        [$area, $created] = SchoolCurriculum::findOrCreateArea($actor->school_id, (int) $data['grade'], $data['name'], $actor->id);

        if ($created) {
            Audit::record('curriculum.area_added', $actor, $area, ['grade' => $area->grade->value, 'name' => $area->name]);
        }

        return [$area, $created];
    }

    /**
     * Adds a strand (no strand_id) or a sub-strand (with strand_id) to one of the school's learning areas.
     *
     * @param  array<string, mixed>  $input  strand_id, number, name
     *
     * @throws ValidationException
     */
    public function addItem(User $actor, LearningArea $area, array $input): Strand|SubStrand
    {
        Gate::forUser($actor)->authorize('create', LearningArea::class);

        if ($area->school_id !== $actor->school_id) {
            abort(404);
        }

        $data = Validator::make($input, [
            'strand_id' => ['nullable', 'integer'],
            'number' => self::NUMBER,
            'name' => ['required', 'string', 'max:150'],
        ])->validate();

        $strand = null;

        if (! empty($data['strand_id'])) {
            $strand = $area->strands()->whereKey((int) $data['strand_id'])->first()
                ?? throw ValidationException::withMessages(['strand_id' => __('curriculum.strand_invalid')]);
        }

        $item = $strand ? new SubStrand : new Strand;
        $item->forceFill([
            ...($strand ? ['strand_id' => $strand->id] : ['learning_area_id' => $area->id]),
            'number' => $this->number($data['number'], $strand === null),
            'name' => trim($data['name']),
            'sort_order' => (int) $item->newQuery()->max('sort_order') + 1,
            'created_by' => $actor->id,
        ]);

        $this->ensureUniqueNumber($item);
        $item->save();

        Audit::record($strand ? 'curriculum.sub_strand_added' : 'curriculum.strand_added', $actor, $area, ['number' => $item->number, 'name' => $item->name]);

        return $item;
    }

    /**
     * @param  array<string, mixed>  $input  name, and number for strands and sub-strands
     *
     * @throws ValidationException
     */
    public function rename(User $actor, LearningArea $area, LearningArea|Strand|SubStrand $item, array $input): void
    {
        Gate::forUser($actor)->authorize('change', [$area, $item]);

        $isArea = $item instanceof LearningArea;

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:'.($isArea ? 100 : 150)],
            'number' => $isArea ? ['prohibited'] : self::NUMBER,
        ])->validate();

        $before = ['name' => $item->name, 'number' => $isArea ? null : $item->number];

        if ($isArea) {
            $same = SchoolCurriculum::findArea($area->school_id, $area->grade->value, $data['name']);

            if ($same !== null && ! $same->is($area)) {
                throw ValidationException::withMessages(['name' => __('curriculum.area_taken')]);
            }

            $item->forceFill(['name' => trim($data['name'])]);
        } else {
            $item->forceFill(['name' => trim($data['name']), 'number' => $this->number($data['number'], $item instanceof Strand)]);
            $this->ensureUniqueNumber($item);
        }

        $item->save();

        Audit::record('curriculum.renamed', $actor, $area, [
            'item' => class_basename($item).':'.$item->getKey(),
            'from' => array_filter($before),
            'to' => array_filter(['name' => $item->name, 'number' => $isArea ? null : $item->number]),
        ]);
    }

    /**
     * Deletes the learning area (with its strands) or one strand (with its sub-strands) or a sub-strand.
     * A learning area used in teaching assignments can't be deleted. A teacher can't delete, along
     * with their own entry, strands or sub-strands a colleague added; a school admin can.
     *
     * @throws ValidationException
     */
    public function delete(User $actor, LearningArea $area, LearningArea|Strand|SubStrand $item): void
    {
        Gate::forUser($actor)->authorize('change', [$area, $item]);

        if ($item instanceof LearningArea && TeachingAssignment::acrossSchools()->where('learning_area_id', $item->id)->exists()) {
            throw ValidationException::withMessages(['item' => __('curriculum.in_use')]);
        }

        if ($this->assessed($item)) {
            throw ValidationException::withMessages(['item' => __('curriculum.assessed')]);
        }

        if (! SchoolClassPolicy::managesSchoolClasses($actor) && $this->hasEntriesByOthers($actor, $item)) {
            throw ValidationException::withMessages(['item' => __('curriculum.has_others')]);
        }

        Audit::record('curriculum.deleted', $actor, $area, array_filter([
            'item' => class_basename($item).':'.$item->getKey(),
            'number' => $item instanceof LearningArea ? null : $item->number,
            'name' => $item->name,
        ]));

        $item->delete();
    }

    /**
     * Used by an assessment: the learning area, or a (sub-)strand an assessment covers.
     */
    private function assessed(LearningArea|Strand|SubStrand $item): bool
    {
        return match (true) {
            $item instanceof LearningArea => Assessment::acrossSchools()->where('learning_area_id', $item->id)->exists(),
            $item instanceof Strand => DB::table('assessment_sub_strands')->whereIn('sub_strand_id', $item->subStrands()->pluck('id'))->exists(),
            default => DB::table('assessment_sub_strands')->where('sub_strand_id', $item->id)->exists(),
        };
    }

    private function hasEntriesByOthers(User $actor, LearningArea|Strand|SubStrand $item): bool
    {
        $byOthers = fn ($query) => $query->where(fn ($who) => $who->whereNull('created_by')->orWhere('created_by', '!=', $actor->id));

        return match (true) {
            $item instanceof LearningArea => $byOthers(Strand::query()->where('learning_area_id', $item->id))->exists()
                || $byOthers(SubStrand::query()->whereHas('strand', fn ($strand) => $strand->where('learning_area_id', $item->id)))->exists(),
            $item instanceof Strand => $byOthers(SubStrand::query()->where('strand_id', $item->id))->exists(),
            default => false,
        };
    }

    /**
     * "1" for a strand means "1.0", as the curriculum designs write it.
     */
    private function number(string $number, bool $isStrand): string
    {
        return $isStrand && preg_match('/^\d{1,3}$/', $number) === 1 ? $number.'.0' : $number;
    }

    /**
     * @throws ValidationException
     */
    private function ensureUniqueNumber(Strand|SubStrand $item): void
    {
        $parent = $item instanceof SubStrand ? 'strand_id' : 'learning_area_id';

        $taken = $item->newQuery()
            ->where($parent, $item->getAttribute($parent))
            ->where('number', $item->number)
            ->when($item->exists, fn ($query) => $query->whereKeyNot($item->getKey()))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['number' => __('curriculum.number_taken')]);
        }
    }
}
