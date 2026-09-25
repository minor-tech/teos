<?php

// app/Actions/Curriculum/UploadCurriculum.php

namespace App\Actions\Curriculum;

use App\Models\LearningArea;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use App\Support\Audit;
use App\Support\Curriculum\CurriculumSheet;
use App\Support\Curriculum\SchoolCurriculum;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * A teacher uploads the curriculum template (.xlsx or .csv) for their school:
 * 1. read(): check every row; nothing is saved. Bad rows are returned with their reasons.
 * 2. plan(): what the good rows would add to the school's list (shown as the preview).
 * 3. save(): after the teacher confirms. Learning areas the school already has are reused
 *    (grade + name, ignoring case); only missing strands and sub-strands are added; existing
 *    names are never changed by an upload.
 */
class UploadCurriculum
{
    /**
     * @return array{error: string|null, valid: array<int, array<string, string>>, invalid: array<int, array{cells: array<string, string>, problems: list<string>}>}
     */
    public function read(User $actor, UploadedFile $file): array
    {
        Gate::forUser($actor)->authorize('create', LearningArea::class);

        $read = CurriculumSheet::read((string) $file->getRealPath(), $file->getClientOriginalExtension());

        if ($read['error'] !== null) {
            return ['error' => $read['error'], 'valid' => [], 'invalid' => []];
        }

        return ['error' => null, ...CurriculumSheet::check($read['rows'])];
    }

    /**
     * Per learning area in the file: whether it's new to the school, and how many strands and
     * sub-strands would be added. Read-only; one query per learning area, not per row.
     *
     * @param  array<int, array<string, string>>  $rows
     * @return array{areas: list<array{grade: int, name: string, new: bool, strands: int, sub_strands: int}>, totals: array{areas: int, strands: int, sub_strands: int}}
     */
    public function plan(int $schoolId, array $rows): array
    {
        $areas = [];

        foreach ($rows as $row) {
            $key = $row['grade'].'|'.mb_strtolower($row['learning_area']);

            if (! isset($areas[$key])) {
                $model = SchoolCurriculum::findArea($schoolId, (int) $row['grade'], $row['learning_area']);
                $areas[$key] = [
                    'grade' => (int) $row['grade'],
                    'name' => $model?->name ?? $row['learning_area'],
                    'new' => $model === null,
                    'existing' => $this->existingNumbers($model),
                    'strands' => [],
                    'sub_strands' => [],
                ];
            }

            $existing = $areas[$key]['existing'];

            if (! isset($existing[$row['strand_number']])) {
                $areas[$key]['strands'][$row['strand_number']] = true;
            }

            if ($row['sub_strand_number'] !== '' && ! isset($existing[$row['strand_number']][$row['sub_strand_number']])) {
                $areas[$key]['sub_strands'][$row['strand_number'].'|'.$row['sub_strand_number']] = true;
            }
        }

        $summary = array_values(array_map(fn (array $area) => [
            'grade' => $area['grade'],
            'name' => $area['name'],
            'new' => $area['new'],
            'strands' => count($area['strands']),
            'sub_strands' => count($area['sub_strands']),
        ], $areas));

        return [
            'areas' => $summary,
            'totals' => [
                'areas' => count(array_filter($summary, fn (array $area) => $area['new'])),
                'strands' => array_sum(array_column($summary, 'strands')),
                'sub_strands' => array_sum(array_column($summary, 'sub_strands')),
            ],
        ];
    }

    /**
     * Strand numbers of a learning area, each with its sub-strand numbers: ['1.0' => ['1.1' => true]].
     *
     * @return array<string, array<string, true>>
     */
    private function existingNumbers(?LearningArea $area): array
    {
        if ($area === null) {
            return [];
        }

        $numbers = [];
        foreach ($area->strands()->with('subStrands:id,strand_id,number')->get(['id', 'learning_area_id', 'number']) as $strand) {
            $numbers[$strand->number] = $strand->subStrands->mapWithKeys(fn (SubStrand $sub) => [$sub->number => true])->all();
        }

        return $numbers;
    }

    /**
     * Saves the good rows (checked again first). Returns what was added.
     *
     * @param  array<int, array<string, string>>  $rows
     * @return array{areas: int, strands: int, sub_strands: int}
     */
    public function save(User $actor, array $rows, string $fileName): array
    {
        Gate::forUser($actor)->authorize('create', LearningArea::class);

        $rows = CurriculumSheet::check($rows)['valid'];
        $counts = ['areas' => 0, 'strands' => 0, 'sub_strands' => 0];

        DB::transaction(function () use ($actor, $rows, &$counts): void {
            $order = (int) Strand::query()->max('sort_order');
            /** @var array<string, array{area: LearningArea, strands: array<string, Strand>, subs: array<string, true>}> $cache */
            $cache = [];

            foreach ($rows as $row) {
                $order++;
                $key = $row['grade'].'|'.mb_strtolower($row['learning_area']);

                if (! isset($cache[$key])) {
                    [$area, $created] = SchoolCurriculum::findOrCreateArea($actor->school_id, (int) $row['grade'], $row['learning_area'], $actor->id);
                    $counts['areas'] += (int) $created;
                    $strands = $area->strands()->with('subStrands')->get();
                    $cache[$key] = [
                        'area' => $area,
                        'strands' => $strands->keyBy('number')->all(),
                        'subs' => $strands->flatMap(fn (Strand $strand) => $strand->subStrands->mapWithKeys(fn (SubStrand $sub) => [$strand->id.'|'.$sub->number => true]))->all(),
                    ];
                }

                $entry = &$cache[$key];
                $strand = $entry['strands'][$row['strand_number']] ?? null;

                if ($strand === null) {
                    $strand = (new Strand)->forceFill([
                        'learning_area_id' => $entry['area']->id, 'number' => $row['strand_number'], 'name' => $row['strand'],
                        'sort_order' => $order, 'created_by' => $actor->id,
                    ]);
                    $strand->save();
                    $entry['strands'][$row['strand_number']] = $strand;
                    $counts['strands']++;
                }

                $subKey = $strand->id.'|'.$row['sub_strand_number'];

                if ($row['sub_strand_number'] !== '' && ! isset($entry['subs'][$subKey])) {
                    (new SubStrand)->forceFill([
                        'strand_id' => $strand->id, 'number' => $row['sub_strand_number'], 'name' => $row['sub_strand'],
                        'sort_order' => $order, 'created_by' => $actor->id,
                    ])->save();
                    $entry['subs'][$subKey] = true;
                    $counts['sub_strands']++;
                }

                unset($entry);
            }
        });

        Audit::record('curriculum.uploaded', $actor, null, ['file' => $fileName, 'rows' => count($rows), ...$counts], $actor->school_id);

        return $counts;
    }
}
