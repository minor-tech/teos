<?php

// app/Support/SetupChecklist.php

namespace App\Support;

use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The "get started" steps on the teacher home: add your classes -> add learners -> set your timetable.
 * Shown to whoever can add classes (own-records teachers, claimed-school admins) until classes and
 * learners exist. Counts follow the school filter, so a teacher's own records are what count.
 */
final class SetupChecklist
{
    /**
     * @return list<array{key: string, done: bool, next: bool, href: string|null, soon: bool}>|null null when hidden
     */
    public static function for(User $user): ?array
    {
        if (! Gate::forUser($user)->allows('create', SchoolClass::class)) {
            return null;
        }

        $hasClasses = SchoolClass::query()->exists();
        $hasLearners = $hasClasses && Learner::query()->exists();

        if ($hasClasses && $hasLearners) {
            return null;
        }

        $canAddLearners = Gate::forUser($user)->allows('create', Learner::class);

        return [
            ['key' => 'classes', 'done' => $hasClasses, 'next' => ! $hasClasses, 'href' => route('classes.create'), 'soon' => false],
            ['key' => 'learners', 'done' => false, 'next' => $hasClasses, 'href' => $canAddLearners ? route('learners.create') : null, 'soon' => false],
            ['key' => 'timetable', 'done' => false, 'next' => false, 'href' => null, 'soon' => true],
        ];
    }
}
