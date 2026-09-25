<?php

// app/Actions/Signup/CompleteSignup.php

namespace App\Actions\Signup;

use App\Actions\Legal\RecordAcceptance;
use App\Actions\Schools\CreatePersonalWorkspace;
use App\Actions\Schools\FindDuplicateSchools;
use App\Actions\Schools\RequestToJoinSchool;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Events\UserRoleChanged;
use App\Exceptions\SimilarSchoolsFound;
use App\Models\PendingSignup;
use App\Models\School;
use App\Models\User;
use App\Support\Audit;
use App\Support\LegalDocuments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Step 3 of signup: joins an existing school or adds a new one, then creates the teacher.
 * Everything happens in one transaction; the pending signup is deleted at the end.
 */
class CompleteSignup
{
    public function __construct(
        private FindDuplicateSchools $findDuplicates,
        private RecordAcceptance $recordAcceptance,
        private RequestToJoinSchool $requestToJoin,
        private CreatePersonalWorkspace $createWorkspace,
    ) {}

    /**
     * @throws ValidationException
     */
    public function joinSchool(PendingSignup $signup, int $schoolId): User
    {
        $this->ensureReady($signup);

        $school = School::query()
            ->whereKey($schoolId)
            ->where('is_personal', false)
            ->where('status', '!=', SchoolStatus::Suspended->value)
            ->first();

        if ($school === null) {
            throw ValidationException::withMessages(['school_id' => __('signup.school_not_found')]);
        }

        return DB::transaction(function () use ($signup, $school): User {
            $user = $this->createTeacher($signup, $school);

            // A claimed school's admin approves new members first.
            if ($school->status === SchoolStatus::Claimed) {
                $this->requestToJoin->handle($user, $school);
                Audit::record('user.signed_up', $user, $user, ['school' => 'requested']);

                return $user;
            }

            Audit::record('user.signed_up', $user, $user, ['school' => 'joined']);

            return $user;
        });
    }

    /**
     * "Start on my own for now": a personal workspace in the county the teacher searched in.
     *
     * @throws ValidationException
     */
    public function startOnMyOwn(PendingSignup $signup, string $county): User
    {
        $this->ensureReady($signup);

        if (! in_array($county, config('teos.counties'), true)) {
            throw ValidationException::withMessages(['county' => __('signup.own_needs_county')]);
        }

        return DB::transaction(function () use ($signup, $county): User {
            $workspace = $this->createWorkspace->handle($signup->name, $county);
            $user = $this->createTeacher($signup, $workspace);
            $workspace->forceFill(['created_by' => $user->id])->save();

            Audit::record('school.created', $user, $workspace, ['personal' => true]);
            Audit::record('user.signed_up', $user, $user, ['school' => 'own']);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $input  name, county, sub_county, type, knec_code
     *
     * @throws ValidationException
     * @throws SimilarSchoolsFound when the name matches or is close to a school in the same county
     */
    public function createSchool(PendingSignup $signup, array $input, bool $confirmedDifferent): User
    {
        $this->ensureReady($signup);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'county' => ['required', 'string', Rule::in(config('teos.counties'))],
            'sub_county' => ['nullable', 'string', 'max:100'],
            'type' => ['required', Rule::enum(SchoolType::class)],
            'knec_code' => ['nullable', 'string', 'alpha_num', 'max:20', Rule::unique('schools', 'knec_code')],
        ], [
            'knec_code.unique' => __('signup.knec_code_taken'),
        ])->validate();

        $duplicates = $this->findDuplicates->handle($data['name'], $data['county']);

        if ($duplicates['exact']->isNotEmpty()) {
            throw new SimilarSchoolsFound($duplicates['exact'], blocked: true);
        }

        if ($duplicates['close']->isNotEmpty() && ! $confirmedDifferent) {
            throw new SimilarSchoolsFound($duplicates['close'], blocked: false);
        }

        return DB::transaction(function () use ($signup, $data): User {
            $school = new School([
                'name' => trim($data['name']),
                'county' => $data['county'],
                'sub_county' => filled($data['sub_county'] ?? null) ? trim($data['sub_county']) : null,
                'type' => $data['type'],
                'knec_code' => filled($data['knec_code'] ?? null) ? mb_strtoupper(trim($data['knec_code'])) : null,
            ]);
            $school->save();

            $user = $this->createTeacher($signup, $school);
            $school->forceFill(['created_by' => $user->id])->save();

            Audit::record('school.created', $user, $school);
            Audit::record('user.signed_up', $user, $user, ['school' => 'created']);

            return $user;
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureReady(PendingSignup $signup): void
    {
        if (! $signup->isVerified() || $signup->isExpired() || $signup->legal_accepted_at === null) {
            throw ValidationException::withMessages(['school_id' => __('signup.expired')]);
        }

        if (User::query()->where('phone', $signup->phone)->exists()) {
            throw ValidationException::withMessages(['school_id' => __('signup.phone_taken')]);
        }
    }

    private function createTeacher(PendingSignup $signup, School $school): User
    {
        $user = new User([
            'name' => $signup->name,
            'phone' => $signup->phone,
            // Already hashed in the pending signup; the "hashed" cast keeps it as is.
            'password' => $signup->password,
        ]);
        $user->forceFill([
            'school_id' => $school->id,
            'tsc_number' => $signup->tsc_number,
            'phone_verified_at' => $signup->phone_verified_at,
            'is_active' => true,
            'must_change_password' => false,
        ])->save();

        $user->assignRole(Role::Teacher->value);
        UserRoleChanged::dispatch($user, $user, Role::Teacher, true);

        // The terms and privacy notice were accepted at step 1; keep that version and time.
        $this->recordAcceptance->handle(
            $user,
            [LegalDocuments::TERMS => (string) $signup->terms_version, LegalDocuments::PRIVACY => (string) $signup->privacy_version],
            $signup->legal_accepted_at,
            request()->ip(),
        );

        $signup->delete();

        return $user;
    }
}
