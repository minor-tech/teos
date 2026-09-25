<?php

// app/Actions/Curriculum/ImportCurriculum.php

namespace App\Actions\Curriculum;

use App\Enums\Grade;
use App\Models\LearningArea;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Loads the national curriculum from a CSV filled in from Kelvoh's source (docs/curriculum-template.csv).
 * Every row is checked first; with any error nothing is saved. Re-running updates names by number and
 * never duplicates or deletes. A dry run does everything and then rolls back.
 */
class ImportCurriculum
{
    public const COLUMNS = ['grade', 'learning_area', 'strand_number', 'strand', 'sub_strand_number', 'sub_strand'];

    private const NUMBER = '/^\d{1,3}(\.\d{1,3})?$/';

    /**
     * @return array{errors: list<string>, counts: array<string, int>}
     */
    public function handle(string $path, bool $dryRun = false, ?User $actor = null): array
    {
        [$rows, $errors] = $this->read($path);

        if ($errors !== []) {
            return ['errors' => $errors, 'counts' => []];
        }

        $counts = array_fill_keys(['learning_areas_added', 'strands_added', 'strands_renamed', 'sub_strands_added', 'sub_strands_renamed'], 0);

        DB::beginTransaction();

        try {
            $this->save($rows, $counts);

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
        $areas = LearningArea::query()->get()->keyBy(fn (LearningArea $area) => $area->grade->value.'|'.mb_strtolower($area->name));
        $strands = Strand::query()->get()->keyBy(fn (Strand $strand) => $strand->learning_area_id.'|'.$strand->number);
        $subStrands = SubStrand::query()->get()->keyBy(fn (SubStrand $sub) => $sub->strand_id.'|'.$sub->number);
        $order = 0;

        foreach ($rows as $row) {
            $order++;
            $areaKey = $row['grade'].'|'.mb_strtolower($row['learning_area']);

            if (! $areas->has($areaKey)) {
                $area = new LearningArea;
                $area->forceFill(['grade' => (int) $row['grade'], 'name' => $row['learning_area'], 'sort_order' => $order])->save();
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

    /**
     * @return array{0: list<array<string, string>>, 1: list<string>}
     */
    private function read(string $path): array
    {
        if (! is_file($path) || ($handle = fopen($path, 'r')) === false) {
            return [[], [__('curriculum.import.no_file', ['path' => $path])]];
        }

        $rows = [];
        $errors = [];
        $seen = [];
        $line = 0;

        try {
            while (($cells = fgetcsv($handle, escape: '')) !== false) {
                $line++;
                $cells = array_map(fn ($cell) => trim((string) $cell), $cells);

                if ($line === 1) {
                    // Excel saves UTF-8 with a byte-order mark.
                    $cells[0] = preg_replace('/^\x{FEFF}/u', '', $cells[0] ?? '');

                    if (array_map('mb_strtolower', $cells) !== self::COLUMNS) {
                        return [[], [__('curriculum.import.bad_header', ['columns' => implode(',', self::COLUMNS)])]];
                    }

                    continue;
                }

                if (implode('', $cells) === '') {
                    continue;
                }

                $row = array_combine(self::COLUMNS, array_pad(array_slice($cells, 0, 6), 6, ''));
                $problems = $this->check($row);

                // The same number must always have the same name within the file.
                $strandKey = $row['grade'].'|'.mb_strtolower($row['learning_area']).'|'.$row['strand_number'];
                if ($problems === [] && isset($seen['s'][$strandKey]) && $seen['s'][$strandKey] !== $row['strand']) {
                    $problems[] = __('curriculum.import.strand_conflict', ['number' => $row['strand_number']]);
                }
                $subKey = $strandKey.'|'.$row['sub_strand_number'];
                if ($problems === [] && $row['sub_strand_number'] !== '' && isset($seen['ss'][$subKey]) && $seen['ss'][$subKey] !== $row['sub_strand']) {
                    $problems[] = __('curriculum.import.sub_strand_conflict', ['number' => $row['sub_strand_number']]);
                }

                foreach ($problems as $problem) {
                    $errors[] = __('curriculum.import.line', ['line' => $line, 'problem' => $problem]);
                }

                if ($problems === []) {
                    $seen['s'][$strandKey] = $row['strand'];
                    if ($row['sub_strand_number'] !== '') {
                        $seen['ss'][$subKey] = $row['sub_strand'];
                    }
                    $rows[] = $row;
                }
            }
        } finally {
            fclose($handle);
        }

        if ($line <= 1) {
            $errors[] = __('curriculum.import.empty');
        }

        return [$rows, $errors];
    }

    /**
     * @param  array<string, string>  $row
     * @return list<string>
     */
    private function check(array $row): array
    {
        $problems = [];

        if (Grade::tryFrom((int) $row['grade']) === null || ! ctype_digit($row['grade'])) {
            $problems[] = __('curriculum.import.bad_grade');
        }

        foreach (['learning_area' => 100, 'strand' => 150, 'sub_strand' => 150] as $column => $max) {
            if (mb_strlen($row[$column]) > $max) {
                $problems[] = __('curriculum.import.too_long', ['column' => $column, 'max' => $max]);
            }
        }

        if ($row['learning_area'] === '' || $row['strand'] === '') {
            $problems[] = __('curriculum.import.missing');
        }

        if (preg_match(self::NUMBER, $row['strand_number']) !== 1) {
            $problems[] = __('curriculum.import.bad_number', ['column' => 'strand_number']);
        }

        if (($row['sub_strand_number'] === '') !== ($row['sub_strand'] === '')) {
            $problems[] = __('curriculum.import.sub_strand_pair');
        } elseif ($row['sub_strand_number'] !== '' && preg_match(self::NUMBER, $row['sub_strand_number']) !== 1) {
            $problems[] = __('curriculum.import.bad_number', ['column' => 'sub_strand_number']);
        }

        return $problems;
    }
}
