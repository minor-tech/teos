<?php

// app/Support/SetupChecklist.php

namespace App\Support;

use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The "get started" steps on the teacher home: add your classes -> choose what you teach ->
 * add learners -> set your timetable. Shown to whoever can add classes (own-records teachers,
 * claimed-school admins) until the first three are done. Counts follow the school filter,
 * so a teacher's own records are what count.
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

        $done = [
            'classes' => $hasClasses = SchoolClass::query()->exists(),
            'assignments' => $hasClasses && TeachingAssignment::query()->exists(),
            'learners' => $hasClasses && Learner::query()->exists(),
        ];

        if (! in_array(false, $done, true)) {
            return null;
        }

        $next = array_search(false, $done, true);
        $links = [
            'classes' => route('classes.create'),
            'assignments' => route('assignments.create'),
            'learners' => Gate::forUser($user)->allows('create', Learner::class) ? route('learners.create') : null,
        ];

        $steps = [];
        foreach ($done as $key => $isDone) {
            $steps[] = ['key' => $key, 'done' => $isDone, 'next' => $key === $next, 'href' => $links[$key], 'soon' => false];
        }
        $steps[] = ['key' => 'timetable', 'done' => false, 'next' => false, 'href' => null, 'soon' => true];

        return $steps;
    }
}
