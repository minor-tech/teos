<?php

// app/Actions/Admin/AdminSchoolList.php

namespace App\Actions\Admin;

use App\Enums\ClaimStatus;
use App\Enums\SchoolStatus;
use App\Models\School;
use App\Support\SchoolName;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The super admin's list of schools: newest first, searchable, with teacher and
 * pending-claim counts in the same query.
 */
class AdminSchoolList
{
    /**
     * @return LengthAwarePaginator<int, School>
     */
    public function handle(?string $search, ?string $county, ?string $status, bool $personal = false): LengthAwarePaginator
    {
        $search = trim((string) $search);

        return School::query()
            ->withCount([
                'users as teachers_count' => fn (Builder $query) => $query->where('awaiting_approval', false),
                'claims as pending_claims_count' => fn (Builder $query) => $query->where('status', ClaimStatus::Pending->value),
            ])
            // Personal workspaces are listed separately (filter), never mixed with real schools.
            ->where('is_personal', $personal)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$this->escapeLike($search).'%');

                    $normalised = SchoolName::normalise($search);

                    if ($normalised !== '') {
                        $query->orWhere('name_normalized', 'like', '%'.$this->escapeLike($normalised).'%');
                    }
                });
            })
            ->when(in_array($county, config('teos.counties'), true), fn (Builder $query) => $query->where('county', $county))
            ->when(SchoolStatus::tryFrom((string) $status) !== null, fn (Builder $query) => $query->where('status', $status))
            ->latest('id')
            ->paginate((int) config('teos.pagination.per_page'))
            ->withQueryString();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
