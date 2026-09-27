<?php

// app/Support/SchoolOwnedModels.php

namespace App\Support;

use App\Models\CocurricularActivity;
use App\Models\LearningArea;
use App\Models\LearningAreaLink;
use App\Models\Rubric;
use App\Models\SchoolClaim;
use App\Models\SchoolJoinRequest;
use App\Models\Stream;
use Illuminate\Database\Eloquent\Model;

/**
 * Every model that uses BelongsToSchool. Merging schools moves all of these, so nothing is left
 * behind at a merged school. A test fails if a BelongsToSchool model is missing here.
 *
 * Two kinds:
 * - school records: about the school itself (claims, join requests); they stay when a teacher moves.
 * - teacher records: a teacher's own work (classes, learners, marks from Sprint 0.5); they move
 *   with the teacher when the teacher changes school. Listed in config('teos.teacher_records').
 */
final class SchoolOwnedModels
{
    /** @var list<class-string<Model>> */
    private const SCHOOL_RECORDS = [
        SchoolClaim::class,
        SchoolJoinRequest::class,
        Stream::class,
        LearningArea::class,
        LearningAreaLink::class,
        CocurricularActivity::class,
        Rubric::class,
    ];

    /**
     * @return list<class-string<Model>>
     */
    public static function all(): array
    {
        return array_values(array_unique([...self::SCHOOL_RECORDS, ...self::teacherRecords()]));
    }

    /**
     * @return list<class-string<Model>>
     */
    public static function teacherRecords(): array
    {
        return array_values(config('teos.teacher_records', []));
    }
}
