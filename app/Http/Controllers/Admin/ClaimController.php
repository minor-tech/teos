<?php

// app/Http/Controllers/Admin/ClaimController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Schools\ApproveSchoolClaim;
use App\Actions\Schools\CountColleagues;
use App\Actions\Schools\RejectSchoolClaim;
use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\SchoolClaim;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Claims across all schools. Claims are school-owned, so every lookup here bypasses
 * the school filter on purpose with acrossSchools(); the routes are super admin only.
 */
class ClaimController extends Controller
{
    public function index(Request $request): View
    {
        $status = ClaimStatus::tryFrom($request->string('status')->toString()) ?? ClaimStatus::Pending;

        $claims = SchoolClaim::acrossSchools()
            ->with(['school:id,name,county', 'user:id,name,phone'])
            ->where('status', $status->value)
            // Pending: oldest first, so the earliest request is handled first. Decided: newest first.
            ->orderBy('id', $status === ClaimStatus::Pending ? 'asc' : 'desc')
            ->paginate((int) config('teos.pagination.per_page'))
            ->withQueryString();

        return view('admin.claims.index', [
            'claims' => $claims,
            'status' => $status,
            'statuses' => collect(ClaimStatus::cases())->mapWithKeys(fn (ClaimStatus $s) => [$s->value => $s->label()])->all(),
        ]);
    }

    public function show(int $claimId, CountColleagues $countColleagues): View
    {
        $claim = $this->find($claimId);
        $claim->loadMissing(['school', 'user', 'decidedBy:id,name']);

        return view('admin.claims.show', [
            'claim' => $claim,
            'colleagues' => $countColleagues->handle($claim->school),
            'otherClaims' => SchoolClaim::acrossSchools()
                ->with('user:id,name')
                ->where('school_id', $claim->school_id)
                ->whereKeyNot($claim->id)
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function approve(Request $request, int $claimId, ApproveSchoolClaim $approve): FormSaved
    {
        $claim = $this->find($claimId);
        $approve->handle($this->actor($request), $claim);

        return new FormSaved(__('admin.claims.approved', ['name' => $claim->user->name, 'school' => $claim->school->name]), route('admin.claims.index'));
    }

    public function reject(Request $request, int $claimId, RejectSchoolClaim $reject): FormSaved
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('admin.claims.reason_required')]);

        $claim = $this->find($claimId);
        $reject->handle($this->actor($request), $claim, $request->string('reason')->toString());

        return new FormSaved(__('admin.claims.rejected'), route('admin.claims.index'));
    }

    private function find(int $claimId): SchoolClaim
    {
        return SchoolClaim::acrossSchools()->findOrFail($claimId);
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
