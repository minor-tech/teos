<?php

// app/Actions/Admin/SchoolDetail.php

namespace App\Actions\Admin;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Everything the super admin sees about one school. Fixed number of queries.
 */
class SchoolDetail
{
    /**
     * @return array{teachers: LengthAwarePaginator<int, User>, claims: Collection<int, SchoolClaim>, has_school_admin: bool}
     */
    public function handle(School $school): array
    {
        $school->loadMissing('creator:id,name');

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

        return [
            'teachers' => $teachers,
            'claims' => $claims,
            'has_school_admin' => $school->hasSchoolAdmin(),
        ];
    }
}
