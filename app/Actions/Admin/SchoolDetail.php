<?php

// app/Actions/Admin/SchoolDetail.php

namespace App\Actions\Admin;

use App\Actions\Schools\FindDuplicateSchools;
use App\Enums\JoinRequestStatus;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Everything the super admin sees about one school. Fixed number of queries.
 */
class SchoolDetail
{
    public function __construct(private FindDuplicateSchools $findDuplicates) {}

    /**
     * @return array{similar: Collection<int, School>, teachers: LengthAwarePaginator<int, User>, claims: Collection<int, SchoolClaim>, joinRequests: Collection<int, SchoolJoinRequest>, approved_teachers: int, has_school_admin: bool}
     */
    public function handle(School $school): array
    {
        $school->loadMissing('creator:id,name');

        // The count on the page leaves out teachers waiting for approval; the list shows them with a badge.
        $teachers = $school->users()
            ->with('roles:id,name')
            ->addSelect([
                'last_login_at' => AuditLog::query()
                    ->select('created_at')
                    ->whereColumn('actor_id', 'users.id')
                    ->where('action', 'user.login')
                    ->latest('id')
                    ->limit(1),
            ])
            ->orderBy('name')
            ->paginate((int) config('teos.pagination.per_page'), pageName: 'teachers')
            ->withQueryString();

        $claims = $school->claims()
            ->with('user:id,name,phone')
            ->latest('id')
            ->limit(20)
            ->get();

        $joinRequests = SchoolJoinRequest::acrossSchools()
            ->with('user:id,name')
            ->where('school_id', $school->id)
            ->where('status', JoinRequestStatus::Pending->value)
            ->oldest('id')
            ->limit(20)
            ->get();

        $duplicates = $this->findDuplicates->handle($school->name, $school->county);
        $similar = $duplicates['exact']->merge($duplicates['close'])
            ->reject(fn (School $other) => $other->is($school))
            ->unique('id')
            ->values();

        return [
            'similar' => $similar,
            'teachers' => $teachers,
            'claims' => $claims,
            'joinRequests' => $joinRequests,
            'approved_teachers' => $school->users()->where('awaiting_approval', false)->count(),
            'has_school_admin' => $school->hasSchoolAdmin(),
        ];
    }
}
