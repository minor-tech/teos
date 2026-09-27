<?php

// app/Actions/Schools/SaveGrades.php

namespace App\Actions\Schools;

use App\Actions\Timetable\SaveSchoolDay;
use App\Enums\Grade;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Audit;
use App\Support\SchoolGrades;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Which grades a school uses (whoever may change the school day: a claimed school's admin, any
 * confirmed teacher in teacher mode), and which grades a teacher teaches (their own choice).
 * A grade with classes this year can't be taken off the school's list.
 */
class SaveGrades
{
    /**
     * @param  array<string, mixed>  $input  grades[] (grade numbers)
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function school(User $actor, array $input): void
    {
        if (! SaveSchoolDay::allowed($actor)) {
            throw new AuthorizationException;
        }

        $grades = $this->validated($input, required: true);
        $school = $actor->school;
        $removed = array_diff(array_map(fn (Grade $grade) => $grade->value, SchoolGrades::for($school)), $grades);

        if ($removed !== []) {
            $inUse = SchoolClass::acrossSchools()->where('school_id', $school->id)->where('year', now()->year)->whereIn('grade', $removed)->distinct()->pluck('grade');
            if ($inUse->isNotEmpty()) {
                throw ValidationException::withMessages(['grades' => __('grades.in_use', ['grades' => $inUse->map(fn ($grade) => Grade::parse($grade instanceof Grade ? $grade->value : $grade)?->label())->implode(', ')])]);
            }
        }

        $before = $school->grades;
        $school->forceFill(['grades' => $grades])->save();

        Audit::record('school.grades_updated', $actor, $school, ['before' => $before, 'after' => $grades]);
    }

    /**
     * @param  array<string, mixed>  $input  grades[] (grade numbers; none = only the grades of my classes)
     *
     * @throws ValidationException
     */
    public function mine(User $actor, array $input): void
    {
        $grades = $this->validated($input, required: false);
        $actor->forceFill(['grades' => $grades === [] ? null : $grades])->save();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<int> in grade order
     *
     * @throws ValidationException
     */
    private function validated(array $input, bool $required): array
    {
        $data = Validator::make($input, [
            'grades' => [$required ? 'required' : 'nullable', 'array'],
            'grades.*' => [Rule::enum(Grade::class)],
        ], ['grades.required' => __('grades.pick_one')])->validate();

        return array_map(fn (Grade $grade) => $grade->value, Grade::list(array_map('intval', $data['grades'] ?? [])));
    }
}
