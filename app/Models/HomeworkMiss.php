<?php

// app/Models/HomeworkMiss.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A learner who did not submit a homework.
 *
 * @property int $id
 * @property int $homework_id
 * @property int $learner_id
 */
class HomeworkMiss extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [];
}
