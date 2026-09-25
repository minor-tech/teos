<?php

// app/Exceptions/SimilarSchoolsFound.php

namespace App\Exceptions;

use App\Models\School;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * A new school looks like one already on TEOS. When $blocked is true the name is the
 * same (after simplifying) and it can't be added; otherwise the teacher may confirm it's different.
 */
class SimilarSchoolsFound extends RuntimeException
{
    /**
     * @param  Collection<int, School>  $schools
     */
    public function __construct(public Collection $schools, public bool $blocked)
    {
        parent::__construct($blocked ? 'This school is already on TEOS.' : 'Similar schools are already on TEOS.');
    }
}
