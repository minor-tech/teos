<?php

// app/Console/Commands/DemoData.php

namespace App\Console\Commands;

use App\Actions\Roles\SyncRolesAndPermissions;
use App\Enums\ClaimPosition;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;

/**
 * Local-only sample data for trying the super admin console.
 * Demo schools are named "[Demo] …" and demo phones are +2547009xxxxx, so they never mix
 * with real data. Never touches the super admin or real schools. The password is never printed.
 */
#[Signature('teos:demo-data {--remove : Delete all demo schools, teachers and claims}')]
#[Description('Create (or remove) sample schools, teachers and claims for local testing')]
class DemoData extends Command
{
    public const NAME_PREFIX = '[Demo] ';

    public const PHONE_PREFIX = '+2547009';

    /**
     * name, county, sub-county, type, teachers, pending claims, suspended
     *
     * @var list<array{string, string, string|null, string, int, int, bool}>
     */
    private const SCHOOLS = [
        ['Kamukunji Junior School', 'Nairobi City', 'Kamukunji', 'public', 5, 1, false],
        ['Kamukunjii JS', 'Nairobi City', 'Kamukunji', 'public', 1, 0, false], // near-duplicate, for merges
        ['Moi Avenue JS', 'Nairobi City', 'Starehe', 'public', 4, 0, false],
        ['Riverside Academy', 'Kiambu', 'Kiambu Town', 'private', 3, 1, false],
        ['Nakuru West JS', 'Nakuru', 'Nakuru Town West', 'public', 4, 0, false],
        ['Kisumu Central JS', 'Kisumu', 'Kisumu Central', 'public', 4, 1, false],
        ['Mombasa Island JS', 'Mombasa', 'Mvita', 'public', 3, 0, true],
        ['Nyeri Hill JS', 'Nyeri', 'Nyeri Town', 'public', 3, 0, false],
    ];

    /** @var list<string> */
    private const FIRST_NAMES = ['Amina', 'Brian', 'Cynthia', 'David', 'Esther', 'Felix', 'Grace', 'Hassan', 'Irene', 'James', 'Joyce', 'Kevin', 'Lucy', 'Moses', 'Nancy', 'Otieno', 'Purity', 'Samuel', 'Wanjiku', 'Yusuf'];

    /** @var list<string> */
    private const LAST_NAMES = ['Achieng', 'Barasa', 'Chebet', 'Kamau', 'Kiprono', 'Mutua', 'Njeri', 'Ochieng', 'Omondi', 'Wafula'];

    public function handle(SyncRolesAndPermissions $syncRoles): int
    {
        if (! app()->environment('local')) {
            $this->components->error('Demo data can only be used when APP_ENV=local.');

            return self::FAILURE;
        }

        if ($this->option('remove')) {
            return $this->remove();
        }

        if (School::withTrashed()->where('name', 'like', self::NAME_PREFIX.'%')->exists()) {
            $this->components->warn('Demo data already exists. Run with --remove first to start again.');

            return self::SUCCESS;
        }

        $password = password(label: 'Password for all demo teachers (at least 8 characters)', required: true);

        if (Validator::make(['password' => $password], ['password' => [Password::defaults()]])->fails()) {
            $this->components->error('The password must be at least 8 characters.');

            return self::FAILURE;
        }

        $syncRoles->handle();
        [$schools, $teachers, $claims] = DB::transaction(fn () => $this->create($password));

        Audit::record('demo.created', details: ['schools' => $schools, 'teachers' => $teachers, 'claims' => $claims]);

        $this->components->info("Created {$schools} demo schools, {$teachers} teachers and {$claims} pending claims.");
        $this->line('  Sign in as any demo teacher with a phone from 0700900001 to 07009'.str_pad((string) $teachers, 5, '0', STR_PAD_LEFT).' and the password you just chose.');

        return self::SUCCESS;
    }

    /**
     * @return array{int, int, int}
     */
    private function create(string $password): array
    {
        $teacherNumber = 0;
        $claims = 0;

        foreach (self::SCHOOLS as [$name, $county, $subCounty, $type, $teacherCount, $claimCount, $suspended]) {
            $school = new School([
                'name' => self::NAME_PREFIX.$name,
                'county' => $county,
                'sub_county' => $subCounty,
                'type' => SchoolType::from($type),
            ]);
            $school->save();

            $schoolTeachers = [];

            for ($i = 0; $i < $teacherCount; $i++) {
                $teacherNumber++;
                $user = User::factory()->create([
                    'school_id' => $school->id,
                    'name' => self::FIRST_NAMES[$teacherNumber % count(self::FIRST_NAMES)].' '.self::LAST_NAMES[$teacherNumber % count(self::LAST_NAMES)],
                    'phone' => self::PHONE_PREFIX.str_pad((string) $teacherNumber, 5, '0', STR_PAD_LEFT),
                    'email' => null,
                    'password' => $password,
                    'phone_verified_at' => now(),
                ]);
                $user->assignRole(Role::Teacher->value);
                $schoolTeachers[] = $user;
            }

            $school->forceFill(['created_by' => $schoolTeachers[0]->id ?? null])->save();

            for ($c = 0; $c < $claimCount; $c++) {
                app(CurrentSchool::class)->runFor($school, function () use ($schoolTeachers, $c): void {
                    $claim = new SchoolClaim([
                        'position' => ClaimPosition::Principal,
                        'note' => 'Demo claim: call me after 4pm.',
                    ]);
                    $claim->forceFill(['user_id' => $schoolTeachers[$c]->id])->save();
                });
                $claims++;
            }

            if ($suspended) {
                $school->forceFill(['status' => SchoolStatus::Suspended])->save();
            }
        }

        return [count(self::SCHOOLS), $teacherNumber, $claims];
    }

    private function remove(): int
    {
        $schoolIds = School::withTrashed()->where('name', 'like', self::NAME_PREFIX.'%')->pluck('id');

        $counts = DB::transaction(function () use ($schoolIds): array {
            $claims = SchoolClaim::acrossSchools()->whereIn('school_id', $schoolIds)->delete();

            // Only users in demo schools AND in the demo phone range: real numbers can start with 07009 too.
            // Eloquent deletes, so Spatie also removes the users' roles.
            $users = User::query()
                ->whereIn('school_id', $schoolIds)
                ->where('phone', 'like', self::PHONE_PREFIX.'%')
                ->get();
            $users->each(fn (User $user) => $user->delete());

            $schools = School::withTrashed()->whereKey($schoolIds)->forceDelete();

            return [$schools, $users->count(), $claims];
        });

        Audit::record('demo.removed', details: ['schools' => $counts[0], 'teachers' => $counts[1], 'claims' => $counts[2]]);

        $this->components->info("Removed {$counts[0]} demo schools, {$counts[1]} teachers and {$counts[2]} claims.");

        return self::SUCCESS;
    }
}
