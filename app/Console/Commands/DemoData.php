<?php

// app/Console/Commands/DemoData.php

namespace App\Console\Commands;

use App\Actions\Roles\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\User;
use App\Support\Audit;
use App\Support\Demo\DemoBuilder;
use App\Support\Demo\DemoTracker;
use App\Support\PhoneNumber;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;

/**
 * Local-only demo data covering every screen built so far. Every row it makes is registered in
 * demo_records, so --remove deletes exactly those rows (including demo rows added to real schools)
 * and nothing else. Running it again adds nothing twice. The password is asked for, never printed.
 *
 *   teos:demo-data                    the standalone demo schools (DEMO — Mwangaza Junior School...)
 *   teos:demo-data --existing         ...and demo records for every existing teacher, in their own school
 *   teos:demo-data --teacher=07...    demo records for one existing teacher only
 *   teos:demo-data --fresh [...]      remove all demo data, then make it again
 *   teos:demo-data --remove           remove all demo data
 *
 * Each phase adds demo data for its new screens here (see CLAUDE.md).
 */
#[Signature('teos:demo-data
    {--existing : Also fill every existing teacher account with demo records}
    {--teacher= : Fill only the existing teacher with this phone number}
    {--fresh : Remove all demo data first, then create it again}
    {--remove : Remove all demo data (and nothing else)}')]
#[Description('Create (or remove) demo data for every screen, locally only')]
class DemoData extends Command
{
    public function handle(SyncRolesAndPermissions $syncRoles, DemoTracker $tracker, DemoBuilder $builder): int
    {
        if (! app()->environment('local')) {
            $this->components->error('Demo data can only be used when APP_ENV=local.');

            return self::FAILURE;
        }

        if ($this->option('remove') || $this->option('fresh')) {
            $result = DB::transaction(fn () => $tracker->removeAll());
            $this->components->info("Removed {$result['deleted']} demo records.");

            if ($result['kept'] > 0) {
                $this->components->warn("Kept {$result['kept']} demo records that your own data now uses (left as they are; the demo reuses them):");
                $this->table(['Demo record', 'What', 'Used by your record'], array_map(fn (array $kept) => [
                    $kept['record'], $kept['label'], implode(', ', $kept['used_by']) ?: '(nothing found)',
                ], $result['details']));
            }

            if ($this->option('remove')) {
                return self::SUCCESS;
            }
        }

        $syncRoles->handle();

        // Website messages for the super admin's Messages screen (Phase D): added once, on any run.
        if (($messages = DB::transaction(fn () => $builder->contactMessages())) > 0) {
            $this->components->info("Added {$messages} demo contact messages.");
        }

        if ($this->option('teacher')) {
            return $this->fillOne($builder, $tracker, (string) $this->option('teacher'));
        }

        if ($tracker->isDone('standalone')) {
            $this->components->info('The standalone demo schools are already there.');
        } else {
            $password = password(label: 'Password for all demo teachers (at least 8 characters)', required: true);

            if (Validator::make(['password' => $password], ['password' => [Password::defaults()]])->fails()) {
                $this->components->error('The password must be at least 8 characters.');

                return self::FAILURE;
            }

            $teachers = DB::transaction(fn () => $builder->standalone($password));
            Audit::record('demo.created', details: ['teachers' => count($teachers)]);

            $this->components->info('Created the standalone demo schools with '.count($teachers).' demo teachers.');
            $this->table(['Demo teacher', 'Phone', 'School'], array_map(fn (User $teacher) => [
                $teacher->name.($teacher->hasRole(Role::SchoolAdmin->value) ? ' (school admin)' : ''),
                PhoneNumber::display($teacher->phone),
                $teacher->school?->name,
            ], $teachers));
            $this->line('  Sign in with any of these phones and the password you just chose.');
        }

        if ($this->option('existing')) {
            $filled = 0;

            foreach ($this->existingTeachers($tracker) as $teacher) {
                if ($tracker->isDone('teacher:'.$teacher->id)) {
                    continue;
                }

                DB::transaction(fn () => $builder->fillTeacher($teacher));
                $filled++;
            }

            $this->components->info("Added demo records for {$filled} existing teachers".($filled === 0 ? ' (all done already).' : '.'));
        }

        return self::SUCCESS;
    }

    private function fillOne(DemoBuilder $builder, DemoTracker $tracker, string $phone): int
    {
        $teacher = User::query()->where('phone', PhoneNumber::normalise($phone) ?? $phone)->first();

        if ($teacher === null || $teacher->isSuperAdmin() || $teacher->school_id === null || ! $teacher->hasRole(Role::Teacher->value)) {
            $this->components->error("No teacher account with the phone {$phone}.");

            return self::FAILURE;
        }

        if ($tracker->isDone('teacher:'.$teacher->id)) {
            $this->components->info("{$teacher->name} already has demo records.");

            return self::SUCCESS;
        }

        DB::transaction(fn () => $builder->fillTeacher($teacher->load('school')));
        $this->components->info("Added demo records for {$teacher->name} ({$teacher->school?->name}).");

        return self::SUCCESS;
    }

    /**
     * Teacher accounts the developer made (not the demo's own teachers, not the super admin), active,
     * in a school that isn't suspended.
     *
     * @return Collection<int, User>
     */
    private function existingTeachers(DemoTracker $tracker): Collection
    {
        $demoUsers = $tracker->ids('users');

        return User::role(Role::Teacher->value)
            ->whereNotNull('school_id')
            ->where('is_active', true)
            ->whereNotIn('id', $demoUsers)
            ->whereHas('school', fn ($query) => $query->where('status', '!=', SchoolStatus::Suspended->value))
            ->with('school')
            ->orderBy('id')
            ->get();
    }
}
