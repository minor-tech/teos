<?php

// app/Actions/Schools/SearchSchools.php

namespace App\Actions\Schools;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Support\SchoolName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Finds schools in one county by part of their name. Suspended schools are never shown.
 */
class SearchSchools
{
    /**
     * @return Collection<int, School>
     */
    public function handle(string $county, string $term): Collection
    {
        $term = trim($term);

        if (mb_strlen($term) < 2 || ! in_array($county, config('teos.counties'), true)) {
            return collect();
        }

        $normalised = SchoolName::normalise($term);

        // Only letters and digits count: "%%" or "--" must not match every school.
        if (preg_match('/[\p{L}\p{N}]/u', $term) !== 1) {
            return collect();
        }

        return School::query()
            ->select(['id', 'name', 'county', 'sub_county'])
            ->withCount(['users as colleagues_count' => fn (Builder $query) => $query->where('is_active', true)->where('awaiting_approval', false)])
            ->where('county', $county)
            ->where('is_personal', false)
            ->where('status', '!=', SchoolStatus::Suspended->value)
            ->where(function (Builder $query) use ($term, $normalised): void {
                $query->where('name', 'like', '%'.$this->escapeLike($term).'%');

                if ($normalised !== '') {
                    $query->orWhere('name_normalized', 'like', '%'.$this->escapeLike($normalised).'%');
                }
            })
            ->orderBy('name')
            ->limit((int) config('teos.search.max_results'))
            ->get();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
