<?php

// app/Actions/Curriculum/ManageCurriculum.php

namespace App\Actions\Curriculum;

use App\Enums\Grade;
use App\Models\LearningArea;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Hand corrections to the optional central curriculum (no school) on the super admin console: add a learning area, add a strand or
 * sub-strand, rename (and renumber) any of them. Nothing is deleted here.
 */
class ManageCurriculum
{
    private const NUMBER = ['required', 'string', 'max:10', 'regex:/^\d{1,3}(\.\d{1,3})?$/'];

    /**
     * @param  array<string, mixed>  $input  grade, name
     *
     * @throws ValidationException
     */
    public function addArea(User $actor, array $input): LearningArea
    {
        Gate::forUser($actor)->authorize('manage', LearningArea::class);

        $data = Validator::make($input, [
            'grade' => ['required', Rule::enum(Grade::class)],
            'name' => ['required', 'string', 'max:100'],
        ])->validate();

        $this->ensureUniqueAreaName((int) $data['grade'], trim($data['name']));

        $area = new LearningArea;
        $area->forceFill([
            'school_id' => null,
            'grade' => (int) $data['grade'],
            'name' => trim($data['name']),
            'sort_order' => (int) LearningArea::central()->max('sort_order') + 1,
        ])->save();

        Audit::record('curriculum.area_added', $actor, $area, ['grade' => $area->grade->value, 'name' => $area->name]);

        return $area;
    }

    /**
     * Adds a strand (no strand_id) or a sub-strand (with strand_id) to a learning area.
     *
     * @param  array<string, mixed>  $input  strand_id, number, name
     *
     * @throws ValidationException
     */
    public function addItem(User $actor, LearningArea $area, array $input): Strand|SubStrand
    {
        Gate::forUser($actor)->authorize('manage', LearningArea::class);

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
            'number' => $data['number'],
            'name' => trim($data['name']),
            'sort_order' => (int) $item->newQuery()->max('sort_order') + 1,
        ]);

        $this->ensureUniqueNumber($item);
        $item->save();

        Audit::record($strand ? 'curriculum.sub_strand_added' : 'curriculum.strand_added', $actor, $item, ['number' => $item->number, 'name' => $item->name]);

        return $item;
    }

    /**
     * @param  array<string, mixed>  $input  name, and number for strands and sub-strands
     *
     * @throws ValidationException
     */
    public function rename(User $actor, LearningArea|Strand|SubStrand $item, array $input): void
    {
        Gate::forUser($actor)->authorize('manage', LearningArea::class);

        $isArea = $item instanceof LearningArea;

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:'.($isArea ? 100 : 150)],
            'number' => $isArea ? ['prohibited'] : self::NUMBER,
        ])->validate();

        $before = ['name' => $item->name, 'number' => $isArea ? null : $item->number];

        if ($isArea) {
            $this->ensureUniqueAreaName($item->grade->value, trim($data['name']), $item->id);
            $item->forceFill(['name' => trim($data['name'])]);
        } else {
            $item->forceFill(['name' => trim($data['name']), 'number' => $data['number']]);
            $this->ensureUniqueNumber($item);
        }

        $item->save();

        Audit::record('curriculum.renamed', $actor, $item, array_filter([
            'from' => $before,
            'to' => ['name' => $item->name, 'number' => $isArea ? null : $item->number],
        ]));
    }

    /**
     * @throws ValidationException
     */
    private function ensureUniqueAreaName(int $grade, string $name, ?int $exceptId = null): void
    {
        $taken = LearningArea::central()
            ->where('grade', $grade)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['name' => __('curriculum.area_taken')]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function ensureUniqueNumber(Model $item): void
    {
        $parent = $item instanceof SubStrand ? 'strand_id' : 'learning_area_id';

        $taken = $item->newQuery()
            ->where($parent, $item->getAttribute($parent))
            ->where('number', $item->getAttribute('number'))
            ->when($item->exists, fn ($query) => $query->whereKeyNot($item->getKey()))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['number' => __('curriculum.number_taken')]);
        }
    }
}
