<?php

// app/Support/SetupChecklist.php

namespace App\Support;

use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The "get started" steps on the teacher home: add your classes -> choose what you teach ->
 * add learners -> set your timetable. Shown to whoever can add classes (own-records teachers,
 * claimed-school admins) until all are done (the timetable step only for those who keep one). Counts follow the school filter,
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

        // Only for someone who keeps a timetable (a school admin who doesn't teach has none).
        $keepsTimetable = Gate::forUser($user)->allows('create', TimetableSlot::class);
        if ($keepsTimetable) {
            $done['timetable'] = TimetableSlot::query()->where('teacher_id', $user->id)->exists();
        }

        if (! in_array(false, $done, true)) {
            return null;
        }

        $next = array_search(false, $done, true);
        $links = [
            'classes' => route('classes.create'),
            'assignments' => route('assignments.create'),
            'learners' => Gate::forUser($user)->allows('create', Learner::class) ? route('learners.import') : null,
            'timetable' => route('timetable.edit'),
        ];

        $steps = [];
        foreach ($done as $key => $isDone) {
            $steps[] = ['key' => $key, 'done' => $isDone, 'next' => $key === $next, 'href' => $links[$key], 'soon' => false];
        }

        return $steps;
    }
}
