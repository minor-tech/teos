<?php

// app/Support/SchoolOwnedModels.php

namespace App\Support;

use App\Models\SchoolClaim;
use App\Models\SchoolJoinRequest;
use Illuminate\Database\Eloquent\Model;

/**
 * Every model that uses BelongsToSchool. Merging schools moves all of these, so nothing
 * is left behind at a merged school. A test fails if a BelongsToSchool model is missing here:
 * add every new school-owned model (classes, learners, marks, ...) to this list.
 */
final class SchoolOwnedModels
{
    /**
     * @return list<class-string<Model>>
     */
    public static function all(): array
    {
        return [
            SchoolClaim::class,
            SchoolJoinRequest::class,
        ];
    }
}
