<?php

// app/Models/Stream.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * A stream name a school uses (East, West, Blue...). A shared school setting: no owner, so every
 * teacher at the school sees the same names, even in teacher mode.
 *
 * @property int $id
 * @property int $school_id
 * @property string $name
 */
class Stream extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = ['name'];

    public function ownerColumn(): ?string
    {
        return null;
    }
}
