<?php

// app/Actions/Curriculum/ImportCurriculum.php

namespace App\Actions\Curriculum;

use App\Models\LearningArea;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use App\Support\Audit;
use App\Support\Curriculum\CurriculumSheet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Loads the optional central curriculum (no school) from a .csv or .xlsx in the template format.
 * Not required: schools build their own list (see UploadCurriculum). Every row is checked first;
 * with any error nothing is saved. Re-running updates names by number and never duplicates or
 * deletes. A dry run does everything and then rolls back.
 */
class ImportCurriculum
{
    public const COLUMNS = CurriculumSheet::COLUMNS;

    /**
     * @return array{errors: list<string>, counts: array<string, int>}
     */
    public function handle(string $path, bool $dryRun = false, ?User $actor = null): array
    {
        $read = CurriculumSheet::read($path, pathinfo($path, PATHINFO_EXTENSION));

        if ($read['error'] !== null) {
            return ['errors' => [$read['error']], 'counts' => []];
        }

        $checked = CurriculumSheet::check($read['rows']);
        $errors = [];

        foreach ($checked['invalid'] as $line => $bad) {
            foreach ($bad['problems'] as $problem) {
                $errors[] = __('curriculum.import.line', ['line' => $line, 'problem' => $problem]);
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'counts' => []];
        }

        $counts = array_fill_keys(['learning_areas_added', 'strands_added', 'strands_renamed', 'sub_strands_added', 'sub_strands_renamed'], 0);

        DB::beginTransaction();

        try {
            $this->save(array_values($checked['valid']), $counts);

            if ($dryRun) {
                DB::rollBack();
            } else {
                Audit::record('curriculum.imported', $actor, null, ['file' => basename($path), ...$counts]);
                DB::commit();
            }
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        return ['errors' => [], 'counts' => $counts];
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, int>  $counts
     */
    private function save(array $rows, array &$counts): void
    {
        $areas = LearningArea::central()->get()->keyBy(fn (LearningArea $area) => $area->grade->value.'|'.mb_strtolower($area->name));
        $strands = Strand::query()->whereIn('learning_area_id', $areas->modelKeys())->get()
            ->keyBy(fn (Strand $strand) => $strand->learning_area_id.'|'.$strand->number);
        $subStrands = SubStrand::query()->whereIn('strand_id', $strands->modelKeys())->get()
            ->keyBy(fn (SubStrand $sub) => $sub->strand_id.'|'.$sub->number);
        $order = 0;

        foreach ($rows as $row) {
            $order++;
            $areaKey = $row['grade'].'|'.mb_strtolower($row['learning_area']);

            if (! $areas->has($areaKey)) {
                $area = new LearningArea;
                $area->forceFill(['school_id' => null, 'grade' => (int) $row['grade'], 'name' => $row['learning_area'], 'sort_order' => $order])->save();
                $areas->put($areaKey, $area);
                $counts['learning_areas_added']++;
            }

            $area = $areas->get($areaKey);
            $strand = $this->upsert($strands, $area->id.'|'.$row['strand_number'], Strand::class, [
                'learning_area_id' => $area->id, 'number' => $row['strand_number'], 'name' => $row['strand'], 'sort_order' => $order,
            ], $counts, 'strands');

            if ($row['sub_strand_number'] !== '') {
                $this->upsert($subStrands, $strand->id.'|'.$row['sub_strand_number'], SubStrand::class, [
                    'strand_id' => $strand->id, 'number' => $row['sub_strand_number'], 'name' => $row['sub_strand'], 'sort_order' => $order,
                ], $counts, 'sub_strands');
            }
        }
    }

    /**
     * Add the item, or rename it when the file has a new name for the same number.
     *
     * @param  Collection<string, Strand|SubStrand>  $existing
     * @param  class-string<Strand|SubStrand>  $model
     * @param  array<string, mixed>  $attributes
     * @param  array<string, int>  $counts
     */
    private function upsert(Collection $existing, string $key, string $model, array $attributes, array &$counts, string $label): Strand|SubStrand
    {
        $item = $existing->get($key);

        if ($item === null) {
            $item = new $model;
            $item->forceFill($attributes)->save();
            $existing->put($key, $item);
            $counts[$label.'_added']++;

            return $item;
        }

        if ($item->name !== $attributes['name']) {
            $item->forceFill(['name' => $attributes['name']])->save();
            $counts[$label.'_renamed']++;
        }

        return $item;
    }
}
