<?php

// app/Support/Attendance/Register.php

namespace App\Support\Attendance;

use App\Models\AttendanceBook;
use App\Models\AttendanceRegister;
use App\Models\LearningArea;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * One register as a teacher sees it: a class and a learning area (null = the Class register, the daily roll
 * the class teacher keeps). The book row (App\Models\AttendanceBook) is made on the first save, so a register
 * exists for every class and learning area a teacher teaches from the start.
 */
final class Register
{
    public function __construct(
        public readonly SchoolClass $class,
        public readonly ?LearningArea $area = null,
    ) {}

    public function isClassRegister(): bool
    {
        return $this->area === null;
    }

    /**
     * What goes after "LEARNING AREA" on the register ("Class register" for the daily roll).
     */
    public function areaName(): string
    {
        return $this->area?->name ?? __('attendance.class_register');
    }

    /**
     * "Grade 7 East · Mathematics", "Grade 7 East · Class register".
     */
    public function title(): string
    {
        return $this->class->name.' · '.$this->areaName();
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed> route parameters (the area goes in the query string)
     */
    public function params(array $extra = []): array
    {
        return array_filter(['class' => $this->class->id, 'area' => $this->area?->id, ...$extra], fn ($value) => $value !== null);
    }

    public function book(): ?AttendanceBook
    {
        return AttendanceBook::lookup($this->class, $this->area);
    }

    /**
     * The teacher who keeps it: the teacher of the learning area, or the class teacher (the owner when the
     * class has none).
     */
    public function keeper(): ?User
    {
        if ($this->area === null) {
            $id = $this->class->class_teacher_id ?? $this->class->owner_id;
        } else {
            $id = TeachingAssignment::acrossSchools()
                ->where('school_class_id', $this->class->id)
                ->where('learning_area_id', $this->area->id)
                ->value('teacher_id');
        }

        return $id ? User::query()->find($id, ['id', 'name', 'tsc_number']) : null;
    }

    /**
     * The register for a class page (?area= a learning area id, missing = the Class register), checked.
     *
     * @throws ValidationException
     */
    public static function resolve(User $user, SchoolClass $class, mixed $areaId): self
    {
        $area = null;

        if (filled($areaId)) {
            $area = LearningArea::acrossSchools()
                ->whereKey((int) $areaId)
                ->where(fn (Builder $query) => $query->whereNull('school_id')->orWhere('school_id', $class->school_id))
                ->first() ?? abort(404);
        }

        $register = new self($class, $area);
        Gate::forUser($user)->authorize('mark', [AttendanceRegister::class, $class, $area]);

        return $register;
    }

    /**
     * A short key for forms and scans: "7" (class 7's Class register) or "7:12" (class 7, learning area 12).
     */
    public function key(): string
    {
        return $this->class->id.($this->area ? ':'.$this->area->id : '');
    }

    /**
     * The register for a key() value, checked like resolve(); null when the key doesn't name a class of this school.
     */
    public static function fromKey(User $user, mixed $key): ?self
    {
        if (! is_string($key) && ! is_int($key)) {
            return null;
        }

        [$classId, $areaId] = array_pad(explode(':', (string) $key, 2), 2, null);
        $class = SchoolClass::acrossSchools()->where('school_id', $user->school_id)->with('stream')->find((int) $classId);

        return $class ? self::resolve($user, $class, $areaId) : null;
    }

    /**
     * The register a paper-register scan fills (its context: class_id, area_id), checked like resolve().
     */
    public static function forScan(User $user, Scan $scan): ?self
    {
        $area = $scan->contextValue('area_id');

        return self::fromKey($user, $scan->contextValue('class_id').($area ? ':'.$area : ''));
    }

    /**
     * Every register this user can mark, as key => title (the Class registers a school admin can open too).
     *
     * @return array<string, string>
     */
    public static function options(User $user): array
    {
        return self::keptBy($user)
            ->concat(self::schoolClassRegisters($user))
            ->unique(fn (self $register) => $register->key())
            ->mapWithKeys(fn (self $register) => [$register->key() => $register->title()])
            ->all();
    }

    /**
     * The registers a teacher keeps this year: the Class register of each class they are class teacher of
     * (or own without a class teacher), then one per class and learning area they teach. Ordered by class.
     *
     * @return Collection<int, self>
     */
    public static function keptBy(User $user, ?int $year = null): Collection
    {
        $year ??= now()->year;
        $registers = collect();

        foreach (ClassRoll::classTeacherOf($user, $year)->orderBy('grade')->orderBy('stream_id')->get() as $class) {
            $registers->push(new self($class));
        }

        $assignments = TeachingAssignment::acrossSchools()
            ->where('teacher_id', $user->id)
            ->where('school_id', $user->school_id)
            ->whereHas('schoolClass', fn (Builder $query) => $query->withoutGlobalScopes()->where('year', $year))
            ->with(['schoolClass' => fn ($query) => $query->withoutGlobalScopes()->with('stream'), 'learningArea'])
            ->get();

        foreach ($assignments as $assignment) {
            if ($assignment->schoolClass && $assignment->learningArea) {
                $registers->push(new self($assignment->schoolClass, $assignment->learningArea));
            }
        }

        return $registers
            ->sortBy(fn (self $register) => sprintf('%02d-%010d-%d-%s', $register->class->grade->value, $register->class->stream_id ?? 0, $register->area ? 1 : 0, $register->area?->name))
            ->values();
    }

    /**
     * For a school admin: every class's Class register in the school this year (to open and check).
     *
     * @return Collection<int, self>
     */
    public static function schoolClassRegisters(User $user, ?int $year = null): Collection
    {
        if (! SchoolClassPolicy::managesSchoolClasses($user)) {
            return collect();
        }

        return SchoolClass::acrossSchools()
            ->where('school_id', $user->school_id)
            ->where('year', $year ?? now()->year)
            ->with('stream')
            ->orderBy('grade')
            ->orderBy('stream_id')
            ->get()
            ->map(fn (SchoolClass $class) => new self($class));
    }
}
