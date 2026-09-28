<?php

// app/Models/SbaTool.php

namespace App\Models;

use App\Enums\Grade;
use App\Enums\SbaToolStatus;
use App\Enums\SbaToolType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A KNEC SBA tool: the assessment document itself (parts, tasks, criteria, marks and range tables), read from
 * the official document and checked by the super admin. Platform-owned and never invented by TEOS. Changed only
 * by App\Actions\Sba\SaveSbaTool. The shape of toData() is documented in App\Support\Sba\ToolData.
 *
 * @property int $id
 * @property int|null $knec_document_id
 * @property int|null $sba_schedule_entry_id the KNEC schedule entry it was matched to (upload deadline)
 * @property string $title
 * @property string $learning_area as KNEC names it
 * @property list<int> $grades
 * @property int $year
 * @property SbaToolType $tool_type
 * @property Carbon|null $completes_by the date printed on the tool ("must be completed by")
 * @property int $total_marks
 * @property int $level_scale
 * @property list<string>|null $guidelines
 * @property list<array{level: string, min: int, max: int}> $ranges overall total => level
 * @property list<array{number: int, max: int}>|null $score_sheet the score sheet's criterion columns
 * @property int|null $pages
 * @property SbaToolStatus $status
 * @property list<array{code: string, message: string, where: string}>|null $warnings
 * @property Carbon|null $published_at
 * @property-read KnecDocument|null $document
 */
class SbaTool extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grades' => 'array',
            'year' => 'integer',
            'tool_type' => SbaToolType::class,
            'completes_by' => 'date',
            'total_marks' => 'integer',
            'level_scale' => 'integer',
            'guidelines' => 'array',
            'ranges' => 'array',
            'score_sheet' => 'array',
            'pages' => 'integer',
            'status' => SbaToolStatus::class,
            'warnings' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<KnecDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(KnecDocument::class, 'knec_document_id');
    }

    /**
     * @return BelongsTo<SbaScheduleEntry, $this>
     */
    public function scheduleEntry(): BelongsTo
    {
        return $this->belongsTo(SbaScheduleEntry::class, 'sba_schedule_entry_id');
    }

    /**
     * @return HasMany<SbaToolPart, $this>
     */
    public function parts(): HasMany
    {
        return $this->hasMany(SbaToolPart::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<SbaToolCriterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(SbaToolCriterion::class)->orderBy('number');
    }

    public function isPublished(): bool
    {
        return $this->status === SbaToolStatus::Published;
    }

    /**
     * @return list<Grade>
     */
    public function gradeList(): array
    {
        return Grade::list($this->grades);
    }

    /**
     * The tool as plain data (see App\Support\Sba\ToolData), for the checker, the review screen and copies.
     * Needs parts.tasks.criteria loaded.
     *
     * @return array<string, mixed>
     */
    public function toData(): array
    {
        return [
            'title' => $this->title,
            'learning_area' => $this->learning_area,
            'grades' => array_map('intval', $this->grades ?? []),
            'year' => $this->year,
            'tool_type' => $this->tool_type->value,
            'completes_by' => $this->completes_by?->toDateString(),
            'total_marks' => $this->total_marks,
            'level_scale' => $this->level_scale,
            'pages' => $this->pages,
            'guidelines' => $this->guidelines ?? [],
            'ranges' => $this->ranges ?? [],
            'score_sheet' => $this->score_sheet,
            'parts' => $this->parts->map(fn (SbaToolPart $part) => [
                'number' => $part->number,
                'title' => $part->title,
                'marks' => $part->marks,
                'ranges' => $part->ranges,
                'instructions' => $part->instructions ?? [],
                'tasks' => $part->tasks->map(fn (SbaToolTask $task) => [
                    'number' => $task->number,
                    'title' => $task->title,
                    'marks' => $task->marks,
                    'expectation' => $task->expectation,
                    'materials' => $task->materials ?? [],
                    'options' => $task->options ?? [],
                    'grouping' => $task->grouping,
                    'group_min' => $task->group_min,
                    'group_max' => $task->group_max,
                    'instructions' => $task->instructions ?? [],
                    'criteria' => $task->criteria->map(fn (SbaToolCriterion $criterion) => [
                        'number' => $criterion->number,
                        'name' => $criterion->name,
                        'max_marks' => $criterion->max_marks,
                        'method' => $criterion->method->value,
                        'page' => $criterion->page,
                        'bands' => $criterion->bands,
                        'items' => $criterion->items,
                    ])->values()->all(),
                ])->values()->all(),
            ])->values()->all(),
        ];
    }
}
