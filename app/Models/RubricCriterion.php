<?php

// app/Models/RubricCriterion.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row of a rubric: what is assessed, a descriptor for each level (EE, ME, AE, BE) and, for the "core
 * competency" row a task chooses, which competency it is.
 *
 * @property int $id
 * @property int $rubric_id
 * @property int $sort_order
 * @property string $name
 * @property string|null $competency a key of forms.competencies
 * @property array<string, string> $descriptors level code => descriptor
 */
class RubricCriterion extends Model
{
    protected $table = 'rubric_criteria';

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['descriptors' => 'array', 'sort_order' => 'integer'];
    }
}
