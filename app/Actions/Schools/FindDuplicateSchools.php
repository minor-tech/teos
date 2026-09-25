<?php

// app/Actions/Schools/FindDuplicateSchools.php

namespace App\Actions\Schools;

use App\Models\School;
use App\Support\SchoolName;
use Illuminate\Support\Collection;

/**
 * Schools in the same county whose name is the same (after simplifying) or close to a new name.
 * Loads only one county's schools, with only the columns needed.
 */
class FindDuplicateSchools
{
    /**
     * @return array{exact: Collection<int, School>, close: Collection<int, School>}
     */
    public function handle(string $name, string $county): array
    {
        $normalised = SchoolName::normalise($name);

        $candidates = School::query()
            ->select(['id', 'name', 'name_normalized', 'county', 'sub_county', 'status'])
            ->where('county', $county)
            ->where('is_personal', false)
            ->orderBy('name')
            ->get();

        return [
            'exact' => $candidates->filter(fn (School $school) => $school->name_normalized === $normalised)->values(),
            'close' => $candidates->filter(fn (School $school) => SchoolName::isClose($normalised, (string) $school->name_normalized))->values(),
        ];
    }
}
