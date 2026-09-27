<?php

// app/Support/Demo/DemoBuilder.php

namespace App\Support\Demo;

use App\Enums\AssessmentType;
use App\Enums\AttendanceStatus;
use App\Enums\ClaimPosition;
use App\Enums\ClaimStatus;
use App\Enums\Gender;
use App\Enums\Grade;
use App\Enums\LearnerStatus;
use App\Enums\ReminderType;
use App\Enums\Role;
use App\Enums\SbaToolType;
use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Enums\Scoring;
use App\Enums\TaskRepeat;
use App\Models\AcademicYear;
use App\Models\AiCall;
use App\Models\Assessment;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\AttendanceBook;
use App\Models\AttendanceChange;
use App\Models\AttendanceRegister;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\DailyStat;
use App\Models\KnecUpload;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\LearningArea;
use App\Models\SbaEvidence;
use App\Models\SbaScheduleEntry;
use App\Models\Scan;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\Stream;
use App\Models\SubStrand;
use App\Models\Task;
use App\Models\TeachingAssignment;
use App\Models\Term;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Notifications\ReminderNotification;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\Register;
use App\Support\Attendance\RegisterDays;
use App\Support\Knec\OfficialDocuments;
use App\Support\SchoolGrades;
use App\Support\Timetable\SchoolDay;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Builds the demo data: the national calendar when there is none, the standalone demo schools and
 * their teachers, and for any teacher (demo or the developer's own) a full set of their own records
 * — classes, learners, teaching, timetable, registers, tasks, reminders, scans, AI log, and the Phase F records
 * (PhaseFDemo). Every row
 * made is registered with DemoTracker. Nothing that already exists is changed; same-named classes
 * and learning areas are reused. Local only (the command checks).
 */
final class DemoBuilder
{
    public const SCHOOL_PREFIX = 'DEMO — ';

    /** Demo teachers' phones: +254700800001, +254700800002... */
    public const PHONE_PREFIX = '+2547008';

    /** Marks demo learners' admission numbers: "DM" + class + number. */
    public const ADMISSION_PREFIX = 'DM';

    /** Stream used for demo classes added to a real school. */
    public const STREAM = 'DEMO';

    private const LEARNING_AREAS = ['DEMO Mathematics', 'DEMO English', 'DEMO Integrated Science', 'DEMO Kiswahili'];

    /** DEMO learning areas for Grades 3–5 (made up; "&" in the DEMO schedule shows the name matching). */
    private const PRIMARY_LEARNING_AREAS = ['DEMO Mathematics', 'DEMO English', 'DEMO Science and Technology', 'DEMO Agriculture and Nutrition'];

    /** The DEMO schedule entries, one per tracker status (their labels find them again). */
    private const DEMO_ENTRIES = [
        'not_open' => 'DEMO — Grades 4, 5, 7–9 (not open yet)',
        'open' => 'DEMO — Grades 4, 5, 7–9 (open)',
        'scoring' => 'DEMO — Grades 4, 5, 7–9 (scores in progress)',
        'uploaded' => 'DEMO — Grades 4, 5, 7–9 (uploaded)',
        'overdue' => 'DEMO — Grades 4, 5, 7–9 (overdue)',
        'primary' => 'DEMO — Grades 4 and 5 projects',
        'integrated' => 'DEMO — Grade 3 integrated assessment',
    ];

    private const FIRST_NAMES = ['Amani', 'Baraka', 'Chebet', 'Daudi', 'Esther', 'Faith', 'Gideon', 'Halima', 'Imani', 'Jabari', 'Kendi', 'Lemayian', 'Makena', 'Nia', 'Omari', 'Pendo', 'Rehema', 'Sifa', 'Tumaini', 'Wanjiru', 'Zawadi', 'Kipchoge', 'Achieng', 'Mwende'];

    private const MIDDLE_NAMES = ['Njeri', '', 'Wambui', '', 'Akinyi', 'Muthoni', '', 'Nekesa'];

    private const LAST_NAMES = ['Otieno', 'Kamau', 'Wanjiku', 'Kiprop', 'Mwangi', 'Ochieng', 'Njoroge', 'Wafula', 'Mutua', 'Chebet', 'Barasa', 'Omondi'];

    private int $phoneNumber = 0;

    public function __construct(private DemoTracker $tracker, private RegisterDays $days, private PhaseFDemo $phaseF) {}

    // --- The standalone demo schools -------------------------------------------------------------

    /**
     * Mwangaza (claimed, 4 teachers, the school admin among them), and small schools for the
     * super admin screens: a pending claim, a near-duplicate to merge, a rejected claim, a suspended school.
     *
     * @return list<User> the demo teachers
     */
    public function standalone(string $password): array
    {
        $this->tracker->scope('standalone');
        $this->phoneNumber = 0;

        $mwangaza = $this->school('Mwangaza Junior School', 'Nairobi City', 'Westlands', SchoolType::Public);
        $principal = $this->teacher($mwangaza, 'Grace Wanjiru', $password, [Role::Teacher, Role::SchoolAdmin]);
        $teachers = [
            $principal,
            $this->teacher($mwangaza, 'Peter Odhiambo', $password),
            $this->teacher($mwangaza, 'Mary Chebet', $password),
            $this->teacher($mwangaza, 'John Kamau', $password, email: 'john.kamau.demo@example.com'),
        ];
        $mwangaza->forceFill(['status' => SchoolStatus::Claimed->value, 'created_by' => $principal->id])->save();
        $this->claim($mwangaza, $principal, ClaimStatus::Approved);

        // Lesson times of its own, so the school day screen shows a school's settings.
        $mwangaza->forceFill(['school_day' => [
            'start' => '07:40', 'lesson_minutes' => 40, 'lessons' => 9, 'days' => [1, 2, 3, 4, 5],
            'breaks' => ['short' => ['after' => 2, 'minutes' => 10], 'long' => ['after' => 5, 'minutes' => 30], 'lunch' => ['after' => 7, 'minutes' => 50]],
        ]])->save();
        // Its own marks-to-level mapping (DEMO values) with positions shown, for the settings and results screens.
        $mwangaza->forceFill(['assessment_settings' => ['levels' => ['EE' => 80, 'ME' => 60, 'AE' => 40, 'BE' => 0], 'show_positions' => true]])->save();
        // A comprehensive school: every grade from PP1 to Grade 9.
        $mwangaza->forceFill(['grades' => array_map(fn (Grade $grade) => $grade->value, Grade::cases())])->save();

        $tumaini = $this->school('Tumaini Junior School', 'Kisumu', 'Kisumu Central', SchoolType::Public);
        $tumainiTeachers = [$this->teacher($tumaini, 'Joseph Otieno', $password), $this->teacher($tumaini, 'Ruth Akinyi', $password)];
        $this->claim($tumaini, $tumainiTeachers[0], ClaimStatus::Pending);

        $duplicate = $this->school('Tumaini JS', 'Kisumu', 'Kisumu Central', SchoolType::Public);
        $duplicateTeachers = [$this->teacher($duplicate, 'Samuel Ouma', $password)];

        $baraka = $this->school('Baraka Junior School', 'Nakuru', 'Nakuru Town East', SchoolType::Private);
        $barakaTeachers = [$this->teacher($baraka, 'Lucy Wairimu', $password)];
        $this->claim($baraka, $barakaTeachers[0], ClaimStatus::Rejected);

        $pwani = $this->school('Pwani Junior School', 'Mombasa', 'Mvita', SchoolType::Public);
        $pwaniTeachers = [$this->teacher($pwani, 'Hassan Juma', $password)];

        // Mwangaza: one class each, the principal teaching Grade 9, and everyone teaching in a colleague's class.
        $plan = [[9, 'East'], [7, 'East'], [7, 'West'], [8, 'East']];
        $classes = [];
        foreach ($teachers as $index => $teacher) {
            $classes[$index] = $this->fillTeacher($teacher, [$plan[$index]], full: true)[0];
        }
        foreach ($teachers as $index => $teacher) {
            $colleaguesClass = $classes[($index + 1) % count($teachers)];
            $this->assign($teacher, $colleaguesClass, $this->areas($mwangaza, $colleaguesClass->grade->value)[2] ?? null);
            $this->timetable($teacher);
        }

        // Primary classes (Phase K): Grade 3 (integrated assessment), Grades 4 and 5 (KNEC projects and written tests).
        foreach ([[1, 3], [2, 4], [3, 5]] as [$index, $grade]) {
            $this->primaryClass($teachers[$index], $grade);
        }
        // Phase F: the principal's Grade 6 class (the KPSEA leaving certificate), and the school's head of institution.
        $this->phaseF->kpseaClass($teachers[0], $this->primaryClass($teachers[0], 6));
        $mwangaza->forceFill(['head_name' => 'Grace Wanjiru (DEMO)', 'tlar_entries_enabled' => true])->save();

        foreach ([...$tumainiTeachers, ...$duplicateTeachers, ...$barakaTeachers, ...$pwaniTeachers] as $teacher) {
            $this->fillTeacher($teacher, [[7, 'Blue'], [8, 'Blue']], full: true);
        }

        $pwani->forceFill(['status' => SchoolStatus::Suspended->value])->save();
        $this->tracker->markDone('standalone');

        return [...$teachers, ...$tumainiTeachers, ...$duplicateTeachers, ...$barakaTeachers, ...$pwaniTeachers];
    }

    // --- A teacher's own records ------------------------------------------------------------------

    /**
     * Fills one teacher's school and account with demo records: the school's DEMO curriculum (once
     * per school), classes (reused when the school already has one with that name), learners with
     * class history, teaching, timetable, registers, tasks, reminders, scans and AI calls.
     *
     * @param  list<array{0: int, 1: string}>  $classes  grade, stream
     * @param  bool  $full  a demo teacher: also reminder settings and login history
     * @return list<SchoolClass>
     */
    public function fillTeacher(User $teacher, array $classes = [[7, self::STREAM], [8, self::STREAM]], bool $full = false): array
    {
        $school = $teacher->school;
        $this->calendar();
        $this->knec();
        $this->curriculum($school);
        $this->tracker->scope('teacher:'.$teacher->id);

        $made = [];
        foreach ($classes as $index => [$grade, $streamName]) {
            $class = $this->schoolClass($teacher, $grade, $streamName, classTeacher: $index === 0);
            $this->learners($teacher, $class);

            foreach (array_slice($this->areas($school, $grade), 0, 2) as $area) {
                $this->assign($teacher, $class, $area);
            }

            $made[] = $class;
        }

        $this->timetable($teacher);
        $this->attendance($teacher, $made);
        $this->tasks($teacher, $made);
        $this->notifications($teacher, $made[0]);
        $this->scans($teacher, $made[0]);
        $this->assessments($teacher, $made[0]);
        $this->dailyStats($teacher);
        $this->phaseF->forTeacher($teacher, $made, $full);

        if ($full) {
            $teacher->forceFill(['reminder_settings' => [
                'next_lesson' => true, 'next_lesson_minutes' => 15, 'attendance' => true, 'attendance_time' => '09:30',
                'scans_waiting' => true, 'task_due' => true, 'morning_summary' => $teacher->email !== null, 'morning_summary_time' => '06:15',
                'quiet_start' => '19:00', 'quiet_end' => '05:45', 'email' => null,
            ]])->save();
            $this->logins($teacher);
        }

        $this->tracker->markDone('teacher:'.$teacher->id);

        return $made;
    }

    /**
     * The date itself on a weekday, otherwise the Friday before: demo work done "on a day" happens on a school day.
     */
    public static function schoolDay(Carbon $date): Carbon
    {
        return $date->isWeekend() ? $date->copy()->previous(Carbon::FRIDAY) : $date->copy();
    }

    // --- Schools, people, claims ------------------------------------------------------------------

    private function school(string $name, string $county, string $subCounty, SchoolType $type): School
    {
        // A demo school kept by the last removal (something still used it) is reused, not made twice.
        $kept = School::query()->where('name', self::SCHOOL_PREFIX.$name)->whereIn('id', $this->tracker->ids('schools'))->first();
        if ($kept !== null) {
            $kept->forceFill(['county' => $county, 'sub_county' => $subCounty, 'type' => $type->value, 'status' => SchoolStatus::TeacherMode->value])->save();

            return $kept;
        }

        $school = new School(['name' => self::SCHOOL_PREFIX.$name, 'county' => $county, 'sub_county' => $subCounty, 'type' => $type]);
        $school->save();
        $this->tracker->add($school);
        $this->audit('school.created', null, $school);

        return $school;
    }

    /**
     * @param  list<Role>  $roles
     */
    private function teacher(School $school, string $name, string $password, array $roles = [Role::Teacher], ?string $email = null): User
    {
        $demoUsers = $this->tracker->ids('users');
        do {
            $this->phoneNumber++;
            $phone = self::PHONE_PREFIX.str_pad((string) $this->phoneNumber, 5, '0', STR_PAD_LEFT);
            $owner = User::query()->where('phone', $phone)->first();
        } while ($owner !== null && ! in_array((string) $owner->id, $demoUsers, true));

        // A demo teacher kept by the last removal is reused: same phone, the new password, back in their school.
        if ($owner !== null) {
            $owner->forceFill(['school_id' => $school->id, 'name' => $name, 'email' => $email, 'password' => $password, 'is_active' => true, 'awaiting_approval' => false])->save();
            foreach ($roles as $role) {
                $owner->assignRole($role->value);
            }

            return $owner->load('school');
        }

        $user = User::factory()->create([
            'school_id' => $school->id,
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'password' => $password,
            'phone_verified_at' => now(),
        ]);
        $this->tracker->add($user);

        foreach ($roles as $role) {
            $user->assignRole($role->value);
        }

        $this->audit('user.signed_up', $user, $user);

        return $user->load('school');
    }

    private function claim(School $school, User $claimant, ClaimStatus $status): void
    {
        $claim = new SchoolClaim(['position' => ClaimPosition::Principal, 'note' => 'DEMO claim: please call me after 4 pm.']);
        $claim->forceFill([
            'school_id' => $school->id,
            'user_id' => $claimant->id,
            'status' => $status->value,
            'decided_at' => $status === ClaimStatus::Pending ? null : now()->subDays(3),
            'decision_reason' => $status === ClaimStatus::Rejected ? 'DEMO: we could not confirm you work at this school.' : null,
        ])->save();
        $this->tracker->add($claim);
    }

    // --- Calendar and curriculum ---------------------------------------------------------------

    /**
     * The national calendar for this year when none is loaded (placeholder dates, removed with the
     * demo data); an existing calendar is never changed.
     */
    private function calendar(): void
    {
        $year = now()->year;

        if (Term::query()->whereHas('academicYear', fn ($query) => $query->where('year', $year))->exists()) {
            return;
        }

        $academicYear = AcademicYear::query()->where('year', $year)->first();
        if ($academicYear === null) {
            $academicYear = (new AcademicYear)->forceFill(['year' => $year]);
            $academicYear->save();
            $this->tracker->add($academicYear);
        }

        foreach ([
            [1, "{$year}-01-05", "{$year}-04-02", "{$year}-02-23", "{$year}-02-27"],
            [2, "{$year}-04-27", "{$year}-07-31", "{$year}-06-22", "{$year}-06-26"],
            [3, "{$year}-08-24", "{$year}-10-30", "{$year}-10-12", "{$year}-10-16"],
        ] as [$number, $starts, $ends, $halfStarts, $halfEnds]) {
            $term = (new Term)->forceFill([
                'academic_year_id' => $academicYear->id, 'number' => $number, 'starts_on' => $starts, 'ends_on' => $ends,
                'half_term_starts_on' => $halfStarts, 'half_term_ends_on' => $halfEnds,
            ]);
            $term->save();
            $this->tracker->add($term);
        }

        app()->forgetScopedInstances();
    }

    /**
     * DEMO learning areas for the school's Grades 3–5 and 7–9, each with two DEMO strands of two sub-strands. Made up
     * and labelled DEMO: the real curriculum only ever comes from the school's teachers.
     */
    private function curriculum(School $school): void
    {
        $scope = 'school:'.$school->id;
        if ($this->tracker->isDone($scope)) {
            return;
        }
        $this->tracker->scope($scope);

        $grades = array_values(array_intersect([3, 4, 5, 6, 7, 8, 9], array_map(fn (Grade $grade) => $grade->value, SchoolGrades::for($school->fresh()))));

        foreach ($grades as $grade) {
            foreach (self::areaNames($grade) as $order => $name) {
                $area = LearningArea::acrossSchools()->where('school_id', $school->id)->where('grade', $grade)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
                // The school's own learning area of that name is left as it is; a kept DEMO one gets its strands back.
                if ($area !== null && (! $this->tracker->isDemo('learning_areas', $area->id) || Strand::query()->withoutGlobalScopes()->where('learning_area_id', $area->id)->exists())) {
                    continue;
                }

                if ($area === null) {
                    $area = (new LearningArea)->forceFill(['school_id' => $school->id, 'grade' => $grade, 'name' => $name, 'sort_order' => $order]);
                    $area->save();
                    $this->tracker->add($area);
                }

                foreach ([1, 2] as $s) {
                    $strand = (new Strand)->forceFill(['learning_area_id' => $area->id, 'number' => "{$s}.0", 'name' => "DEMO strand {$s}", 'sort_order' => $s]);
                    $strand->save();
                    $this->tracker->add($strand);

                    foreach ([1, 2] as $ss) {
                        $sub = (new SubStrand)->forceFill(['strand_id' => $strand->id, 'number' => "{$s}.{$ss}", 'name' => "DEMO sub-strand {$s}.{$ss}", 'sort_order' => $ss]);
                        $sub->save();
                        $this->tracker->add($sub);
                    }
                }
            }
        }

        $this->tracker->markDone($scope);
    }

    /**
     * The school's DEMO learning areas for a grade (existing same-named ones included).
     *
     * @return list<LearningArea>
     */
    private function areas(School $school, int $grade): array
    {
        return LearningArea::acrossSchools()
            ->where('school_id', $school->id)
            ->where('grade', $grade)
            ->whereIn('name', self::areaNames($grade))
            ->orderBy('sort_order')
            ->get()
            ->all();
    }

    /**
     * @return list<string>
     */
    private static function areaNames(int $grade): array
    {
        return $grade >= 7 ? self::LEARNING_AREAS : self::PRIMARY_LEARNING_AREAS;
    }

    // --- Classes and learners ----------------------------------------------------------------------

    /**
     * The teacher's class of this grade and stream: reused if the school already has it (a claimed
     * school's class, or the teacher's own in teacher mode), otherwise made.
     */
    private function schoolClass(User $teacher, int $grade, string $streamName, bool $classTeacher, ?int $year = null): SchoolClass
    {
        $school = $teacher->school;
        $year ??= now()->year;

        $stream = Stream::acrossSchools()->where('school_id', $school->id)->whereRaw('lower(name) = ?', [mb_strtolower($streamName)])->first();
        if ($stream === null) {
            $stream = (new Stream)->forceFill(['school_id' => $school->id, 'name' => $streamName]);
            $stream->save();
            $this->tracker->add($stream);
        }

        $existing = SchoolClass::acrossSchools()
            ->where('school_id', $school->id)
            ->where('year', $year)->where('grade', $grade)->where('stream_id', $stream->id)
            ->when($school->status !== SchoolStatus::Claimed, fn ($query) => $query->where('owner_id', $teacher->id))
            ->first();

        if ($existing !== null) {
            return $existing->load('stream');
        }

        $class = (new SchoolClass)->forceFill([
            'school_id' => $school->id, 'owner_id' => $teacher->id, 'year' => $year, 'grade' => $grade,
            'stream_id' => $stream->id, 'class_teacher_id' => $classTeacher ? $teacher->id : null,
        ]);
        $class->save();
        $this->tracker->add($class);

        return $class->load('stream');
    }

    /**
     * 28 demo learners in the class (only if it has none from the demo yet), one transferred and one
     * left, and for Grade 8 and 9 a class history row for last year.
     */
    private function learners(User $teacher, SchoolClass $class): void
    {
        $demoLearners = $this->tracker->ids('learners');
        $hasDemo = LearnerClass::query()->where('school_class_id', $class->id)->whereIn('learner_id', $demoLearners)->exists();
        if ($hasDemo) {
            return;
        }

        $lastYear = $class->grade->value > 7
            ? $this->schoolClass($teacher, $class->grade->value - 1, (string) $class->stream?->name, classTeacher: false, year: $class->year - 1)
            : null;

        for ($n = 1; $n <= 28; $n++) {
            $seed = $class->id * 31 + $n;
            $learner = (new Learner)->forceFill([
                'school_id' => $class->school_id,
                'owner_id' => $teacher->id,
                'admission_number' => self::ADMISSION_PREFIX.str_pad((string) $class->id, 3, '0', STR_PAD_LEFT).str_pad((string) $n, 2, '0', STR_PAD_LEFT),
                'first_name' => self::FIRST_NAMES[$seed % count(self::FIRST_NAMES)],
                'middle_name' => self::MIDDLE_NAMES[$seed % count(self::MIDDLE_NAMES)] ?: null,
                'last_name' => self::LAST_NAMES[($seed * 7) % count(self::LAST_NAMES)],
                'gender' => $n % 2 === 0 ? Gender::Female->value : Gender::Male->value,
                'status' => match ($n) {
                    27 => LearnerStatus::Transferred->value,
                    28 => LearnerStatus::Left->value,
                    default => LearnerStatus::Active->value,
                },
            ]);
            $learner->save();
            $this->tracker->add($learner);

            (new LearnerClass)->forceFill(['learner_id' => $learner->id, 'school_class_id' => $class->id, 'year' => $class->year])->save();

            if ($lastYear !== null) {
                (new LearnerClass)->forceFill(['learner_id' => $learner->id, 'school_class_id' => $lastYear->id, 'year' => $lastYear->year])->save();
            }
        }
    }

    private function assign(User $teacher, SchoolClass $class, ?LearningArea $area): void
    {
        if ($area === null || TeachingAssignment::acrossSchools()->where('school_class_id', $class->id)->where('learning_area_id', $area->id)->exists()) {
            return;
        }

        $assignment = (new TeachingAssignment)->forceFill([
            'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'teacher_id' => $teacher->id,
            'school_class_id' => $class->id, 'learning_area_id' => $area->id,
        ]);
        $assignment->save();
        $this->tracker->add($assignment);
    }

    // --- Timetable and registers --------------------------------------------------------------------

    /**
     * Lessons on every school day from the teacher's assignments, only in lessons that are still free.
     */
    private function timetable(User $teacher): void
    {
        $assignments = TeachingAssignment::acrossSchools()->where('teacher_id', $teacher->id)->where('school_id', $teacher->school_id)->orderBy('id')->get();
        if ($assignments->isEmpty()) {
            return;
        }

        $settings = SchoolDay::settings($teacher->school);
        $taken = TimetableSlot::acrossSchools()->where('teacher_id', $teacher->id)->get()->map(fn ($slot) => $slot->day.'-'.$slot->lesson)->flip();
        $turn = 0;

        foreach ($settings['days'] as $day) {
            foreach ([1, 2, 4, 5, 7] as $lesson) {
                if ($lesson > $settings['lessons'] || $taken->has($day.'-'.$lesson)) {
                    continue;
                }

                $assignment = $assignments[($turn + $day) % $assignments->count()];
                $turn++;
                $slot = (new TimetableSlot)->forceFill([
                    'school_id' => $teacher->school_id, 'teacher_id' => $teacher->id, 'day' => $day, 'lesson' => $lesson,
                    'school_class_id' => $assignment->school_class_id, 'learning_area_id' => $assignment->learning_area_id,
                ]);
                $slot->save();
                $this->tracker->add($slot);
            }
        }
    }

    /**
     * Registers like the paper book, for this term so far: the Class register of the teacher's first class and a
     * register for each class and learning area they teach. Most days marked (a few absences, lates and excused,
     * one learner absent three days running), a few past days left unmarked, today left for the teacher to try,
     * and two corrections recorded. A book already there is left alone.
     *
     * @param  list<SchoolClass>  $classes
     */
    private function attendance(User $teacher, array $classes): void
    {
        $term = $this->days->currentTerm();
        if ($term === null || $classes === []) {
            return;
        }

        $registers = [new Register($classes[0])];
        $assignments = TeachingAssignment::acrossSchools()
            ->where('teacher_id', $teacher->id)
            ->whereIn('school_class_id', array_map(fn (SchoolClass $class) => $class->id, $classes))
            ->with(['schoolClass' => fn ($query) => $query->withoutGlobalScopes(), 'learningArea'])
            ->get();
        foreach ($assignments as $assignment) {
            $registers[] = new Register($assignment->schoolClass, $assignment->learningArea);
        }

        foreach ($registers as $number => $register) {
            $this->book($teacher, $register, $term[0], $number);
        }
    }

    private function book(User $teacher, Register $register, Carbon $termStart, int $number): void
    {
        $class = $register->class;
        if ($register->book() !== null) {
            return;
        }

        $learners = ClassRoll::inRegisterOrder($class)->pluck('id')->all();
        $days = $this->days->between($class, $termStart, now()->subDay());
        if ($learners === [] || $days === []) {
            return;
        }

        $book = (new AttendanceBook)->forceFill([
            'school_id' => $class->school_id, 'owner_id' => $class->owner_id,
            'school_class_id' => $class->id, 'learning_area_id' => $register->area?->id,
        ]);
        $book->save();
        $this->tracker->add($book);

        $streakLearner = $learners[2] ?? $learners[0];
        $leaveOpen = $number === 0 && $this->days->problem($class, now()) !== null ? end($days)->toDateString() : null;
        $lastDays = array_map(fn (Carbon $day) => $day->toDateString(), array_slice($days, -3));
        $made = [];

        foreach ($days as $index => $day) {
            $date = $day->toDateString();
            // A few past days never marked (a lesson missed, a busy morning), never in the last three days.
            $skip = ($index * 7 + $number * 3 + $class->id) % 11 === 0 && ! in_array($date, $lastDays, true);
            if ($skip || $date === $leaveOpen) {
                continue;
            }

            $sheet = (new AttendanceRegister)->forceFill([
                'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'school_class_id' => $class->id,
                'attendance_book_id' => $book->id, 'date' => $date,
                'marked_by' => $teacher->id, 'marked_at' => $day->copy()->setTime(8 + $number % 6, 5 + $index % 20),
            ]);
            $sheet->save();
            $this->tracker->add($sheet);
            $made[] = $sheet;

            $rows = [];
            foreach ($learners as $position => $learnerId) {
                $roll = ($class->id * 97 + $index * 31 + $position * 17 + $number * 13) % 100;
                $status = match (true) {
                    $learnerId === $streakLearner && in_array($date, $lastDays, true) => AttendanceStatus::Absent,
                    $roll < 5 => AttendanceStatus::Absent,
                    $roll < 9 => AttendanceStatus::Late,
                    $roll < 11 => AttendanceStatus::Excused,
                    default => AttendanceStatus::Present,
                };
                $rows[] = ['attendance_register_id' => $sheet->id, 'learner_id' => $learnerId, 'status' => $status->value];
            }
            DB::table('attendance_marks')->insert($rows); // go with their day when it is removed
        }

        // Two corrections on the first day, as a colleague would make them.
        if ($made !== [] && $number === 0) {
            foreach (array_slice($learners, 0, 2) as $learnerId) {
                DB::table('attendance_marks')->where('attendance_register_id', $made[0]->id)->where('learner_id', $learnerId)->update(['status' => AttendanceStatus::Late->value]);
                $change = (new AttendanceChange)->forceFill([
                    'attendance_register_id' => $made[0]->id, 'learner_id' => $learnerId,
                    'from_status' => AttendanceStatus::Absent->value, 'to_status' => AttendanceStatus::Late->value, 'user_id' => $teacher->id,
                ]);
                $change->save();
                $this->tracker->add($change);
            }
            $made[0]->forceFill(['updated_by' => $teacher->id])->save();
        }
    }

    // --- Planner, reminders, scans, logs --------------------------------------------------------------

    /**
     * @param  list<SchoolClass>  $classes
     */
    private function tasks(User $teacher, array $classes): void
    {
        $today = now()->startOfDay();
        $specs = [
            ['DEMO: Hand in SBA forms', $today->copy()->subDays(2), null, null, TaskRepeat::None, false],
            ['DEMO: Mark Grade '.$classes[0]->grade->value.' books', $today, '16:00', $classes[0]->id, TaskRepeat::None, false],
            ['DEMO: Buy chalk and markers', $today, null, null, TaskRepeat::None, false],
            ['DEMO: Staff meeting', $today->copy()->addDay(), '15:30', null, TaskRepeat::Weekly, false],
            ['DEMO: Prepare end of term exam', $today->copy()->addWeek(), null, ($classes[1] ?? $classes[0])->id, TaskRepeat::None, false],
            ['DEMO: Photocopy worksheets', $today->copy()->subDay(), '07:30', null, TaskRepeat::None, true],
        ];

        foreach ($specs as [$title, $due, $time, $classId, $repeat, $done]) {
            $task = (new Task)->forceFill([
                'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'title' => $title,
                'note' => $classId ? 'DEMO note: remember the red pen.' : null, 'due_on' => $due->toDateString(), 'due_time' => $time,
                'school_class_id' => $classId, 'repeat' => $repeat->value, 'done_at' => $done ? now()->subDay() : null,
            ]);
            $task->save();
            $this->tracker->add($task);
        }

        // A daily task ticked yesterday, and the next one it made.
        $yesterday = (new Task)->forceFill([
            'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'title' => 'DEMO: Check the duty roster',
            'due_on' => $today->copy()->subDay()->toDateString(), 'repeat' => TaskRepeat::Daily->value, 'done_at' => now()->subDay(),
        ]);
        $yesterday->save();
        $this->tracker->add($yesterday);
        $next = $yesterday->replicate(['done_at']);
        $next->forceFill(['due_on' => $today->toDateString(), 'previous_id' => $yesterday->id, 'done_at' => null])->save();
        $this->tracker->add($next);
    }

    /**
     * The last six days of Today's small numbers (scans to check, SBA gaps, tasks due), so the cards show
     * sparklines and trends straight away. Today's own row is written when the teacher opens Today. A day the
     * teacher already has a row for is left alone.
     */
    private function dailyStats(User $teacher): void
    {
        $series = ['scans' => [3, 4, 2, 3, 1, 3], 'sba' => [10, 10, 9, 9, 8, 9], 'tasks' => [3, 4, 4, 6, 3, 4]];

        foreach (range(6, 1) as $index => $daysAgo) {
            $date = now()->subDays($daysAgo)->toDateString();

            if (DailyStat::acrossSchools()->where('user_id', $teacher->id)->whereDate('date', $date)->exists()) {
                continue;
            }

            $row = (new DailyStat)->forceFill([
                'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'date' => $date,
                'scans' => $series['scans'][$index], 'sba' => $series['sba'][$index], 'tasks' => $series['tasks'][$index],
            ]);
            $row->save();
            $this->tracker->add($row);
        }
    }

    /**
     * In-app reminders of every kind, some read, some not.
     */
    private function notifications(User $teacher, SchoolClass $class): void
    {
        $name = $class->loadMissing('stream')->name;
        $items = [
            [ReminderType::NextLesson, __('reminders.next_lesson', ['lesson' => $name.' · DEMO Mathematics', 'time' => '09:30']), route('timetable.today'), 3, true],
            [ReminderType::Attendance, __('reminders.attendance', ['class' => $name]), route('attendance.show', $class), 1, false],
            [ReminderType::ScansWaiting, __('reminders.scan_ready', ['kind' => ScanKind::ClassList->label()]), route('scans.index'), 2, false],
            [ReminderType::TaskDue, __('reminders.task_due_today', ['title' => 'DEMO: Buy chalk and markers']), route('planner.index'), 5, true],
            [ReminderType::TaskDue, __('reminders.task_due_at', ['title' => 'DEMO: Staff meeting', 'time' => '15:30']), route('planner.index'), 26, true],
        ];

        foreach ($items as [$type, $title, $url, $hoursAgo, $read]) {
            $id = (string) Str::uuid();
            DB::table('notifications')->insert([
                'id' => $id,
                'type' => ReminderNotification::class,
                'notifiable_type' => $teacher->getMorphClass(),
                'notifiable_id' => $teacher->id,
                'data' => json_encode(['type' => $type->value, 'title' => $title, 'body' => null, 'url' => $url]),
                'read_at' => $read ? now()->subHours($hoursAgo - 1) : null,
                'created_at' => now()->subHours($hoursAgo),
                'updated_at' => now()->subHours($hoursAgo),
            ]);
            $this->tracker->add('notifications', $id);
        }
    }

    /**
     * Scans in every state (no photos: demo scans never reach the AI), each with its AI log row.
     */
    private function scans(User $teacher, SchoolClass $class): void
    {
        $rows = [
            ['admission_number' => 'DS0101', 'full_name' => 'Neema Atieno Odhiambo', 'gender' => 'F', 'doubtful' => []],
            ['admission_number' => 'DS0102', 'full_name' => 'Kiprotich Langat', 'gender' => 'M', 'doubtful' => ['gender']],
            ['admission_number' => 'DS01O3', 'full_name' => 'Wairimu Ndungu', 'gender' => 'F', 'doubtful' => ['admission_number']],
        ];
        $specs = [
            [ScanStatus::Reading, null, null, 0],
            [ScanStatus::Ready, ['rows' => $rows, 'note' => 'DEMO: the third row was hard to read.'], null, 20],
            [ScanStatus::Saved, null, null, 26],
            [ScanStatus::Failed, null, __('scans.errors.invalid'), 50],
        ];

        foreach ($specs as [$status, $result, $error, $minutesAgo]) {
            $scan = (new Scan)->forceFill([
                'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'kind' => ScanKind::ClassList->value,
                'status' => $status->value, 'context' => ['class_id' => $class->id], 'pages' => 1, 'images' => null,
                'result' => $result, 'error' => $error,
                'read_at' => in_array($status, [ScanStatus::Ready, ScanStatus::Saved], true) ? now()->subMinutes($minutesAgo) : null,
                'images_deleted_at' => $status === ScanStatus::Reading ? null : now()->subMinutes($minutesAgo),
            ]);
            $scan->save();
            $scan->forceFill(['created_at' => now()->subMinutes($minutesAgo + 1)])->save();
            $this->tracker->add($scan);

            if ($status !== ScanStatus::Reading) {
                $call = (new AiCall)->forceFill([
                    'user_id' => $teacher->id, 'school_id' => $teacher->school_id, 'provider' => 'nvidia', 'feature' => 'scan.class_list',
                    'model' => 'meta/llama-3.2-11b-vision-instruct', 'status' => $status === ScanStatus::Failed ? 'invalid' : 'ok',
                    'input_tokens' => 6700, 'output_tokens' => $status === ScanStatus::Failed ? 90 : 320, 'cost_micro_usd' => 0,
                    'duration_ms' => 9000 + $minutesAgo * 10, 'error' => $status === ScanStatus::Failed ? 'not json' : null,
                    'created_at' => now()->subMinutes($minutesAgo),
                ]);
                $call->save();
                $this->tracker->add($call);
            }
        }
    }

    // --- Assessment, SBA and progress (Phase 2) -----------------------------------------------------

    /**
     * Four DEMO contact page messages for the super admin's Messages screen (once): two unread, two read.
     * Recorded in the "site" scope so they are added on any run and removed with --remove.
     */
    public function contactMessages(): int
    {
        if (DB::table('demo_records')->where('table_name', (new ContactMessage)->getTable())->exists()) {
            return 0;
        }

        $this->tracker->scope('site');

        foreach ([
            ['DEMO Wanjiku Mwangi', '+254711000101', 'wanjiku.demo@example.com', 'Mwangaza Junior School', 'Our Grade 7 and 8 teachers want to try TEOS together. How does the school plan work?', 2, false],
            ['DEMO Otieno Ouma', '+254711000102', null, 'Tumaini Junior School', 'Can I photograph a mark list written in pencil? Some of our lists are faint.', 20, false],
            ['DEMO Chebet Rotich', '+254711000103', null, null, 'I signed up but my school is not in the list. What should I do?', 50, true],
            ['DEMO Hassan Ali', '+254711000104', 'hassan.demo@example.com', 'Pwani Junior School', 'Thank you, the register works well on my phone.', 120, true],
        ] as [$name, $phone, $email, $school, $text, $hoursAgo, $read]) {
            $message = new ContactMessage;
            $message->forceFill([
                'name' => $name, 'phone' => $phone, 'email' => $email, 'school' => $school, 'message' => $text,
                'read_at' => $read ? now()->subHours($hoursAgo - 1) : null,
                'created_at' => now()->subHours($hoursAgo), 'updated_at' => now()->subHours($hoursAgo),
            ])->save();
            $this->tracker->add($message);
        }

        return 4;
    }

    /**
     * The KNEC documents and SBA schedule (once): the two official documents with the 2024 circular's entries
     * (real, closed: history) when they aren't loaded yet, and DEMO entries that put every tracker status on
     * screen for Grades 3–5 and 7–9. DEMO entries are labelled DEMO and have no document: they are not KNEC dates.
     */
    private function knec(): void
    {
        if ($this->tracker->isDone('knec')) {
            return;
        }
        $this->tracker->scope('knec');

        foreach (OfficialDocuments::load() as $made) {
            $this->tracker->add($made);
        }

        $notes = 'DEMO entry for trying the tracker. Not a KNEC date.';
        $all = [4, 5, 7, 8, 9];

        foreach ([
            // label, grades, tool, learning areas, opens (days from today), last upload date (days from today)
            [self::DEMO_ENTRIES['not_open'], $all, SbaToolType::Project, ['DEMO Mathematics'], 12, 45],
            [self::DEMO_ENTRIES['open'], $all, SbaToolType::WrittenTest, ['DEMO English', 'DEMO Creative Arts & Sports'], -3, 25],
            [self::DEMO_ENTRIES['scoring'], $all, SbaToolType::WrittenTest, ['DEMO Mathematics'], -10, 6],
            [self::DEMO_ENTRIES['uploaded'], $all, SbaToolType::Project, ['DEMO English'], -30, 2],
            [self::DEMO_ENTRIES['overdue'], $all, SbaToolType::Project, ['DEMO Mathematics'], -40, -3],
            [self::DEMO_ENTRIES['primary'], [4, 5], SbaToolType::Project, ['DEMO Science & Technology', 'DEMO Agriculture & Nutrition'], -2, 30],
            [self::DEMO_ENTRIES['integrated'], [3], SbaToolType::Integrated, [], -5, 20],
        ] as [$label, $grades, $tool, $areas, $opens, $upload]) {
            $entry = (new SbaScheduleEntry)->forceFill([
                'knec_document_id' => null, 'section' => null, 'page' => null, 'level_label' => $label, 'grades' => $grades,
                'tool_type' => $tool->value, 'learning_areas' => $areas,
                'learner_variants' => $tool === SbaToolType::Integrated ? ['Regular Learners'] : null,
                'opens_on' => now()->addDays($opens)->toDateString(), 'upload_by' => now()->addDays($upload)->toDateString(), 'notes' => $notes,
            ]);
            $entry->save();
            $this->tracker->add($entry);
        }

        $this->tracker->markDone('knec');
    }

    private function demoEntry(string $key): ?SbaScheduleEntry
    {
        return SbaScheduleEntry::query()->where('level_label', self::DEMO_ENTRIES[$key])->whereIn('id', $this->tracker->ids('sba_schedule_entries'))->first();
    }

    /**
     * Results in the teacher's first class, only for the DEMO learners: in the first learning area three
     * CATs (some learners falling), an SBA with scores missing and an SBA rubric project; in the second two
     * SBAs fully entered and marked uploaded to KNEC. Plus mark scans for the scan screens and accuracy log.
     */
    private function assessments(User $teacher, SchoolClass $class): void
    {
        $demoAssessments = array_map('intval', $this->tracker->ids('assessments'));
        if (Assessment::acrossSchools()->where('school_class_id', $class->id)->whereKey($demoAssessments)->exists()) {
            return;
        }

        $demoLearners = array_map('intval', $this->tracker->ids('learners'));
        $learners = ClassRoll::learners($class)->whereIn('id', $demoLearners)->values();
        $areas = array_slice($this->areas($teacher->school, $class->grade->value), 0, 2);
        if ($learners->isEmpty() || count($areas) < 2) {
            return;
        }
        [$first, $second] = $areas;

        // Learning area 1: CATs with a few learners falling, an SBA with gaps, an SBA rubric project.
        $cats = [];
        foreach ([['DEMO CAT 1', 35], ['DEMO CAT 2', 21], ['DEMO CAT 3', 7]] as $index => [$name, $daysAgo]) {
            $cat = $this->assessment($teacher, $class, $first, $name, AssessmentType::Cat, 50, $daysAgo);
            foreach ($learners as $n => $learner) {
                $base = 18 + (($learner->id * 7) % 30);
                $mark = $n % 6 === 0 ? max(4, $base - $index * 9) : min(50, $base + $index);
                $this->mark($cat, $learner, $n === 5 && $index === 1 ? null : $mark, $teacher);
            }
            $cats[] = $cat;
        }

        // The scores for the DEMO "scores in progress" schedule entry: some learners still missing.
        $sba = $this->assessment($teacher, $class, $first, 'DEMO SBA 1', AssessmentType::Sba, 20, 12, $this->demoEntry('scoring'));
        foreach ($learners as $n => $learner) {
            if ($n % 5 !== 3) {
                $this->mark($sba, $learner, 6 + (($learner->id * 3) % 15), $teacher);
            }
        }
        $this->evidence($teacher, $sba, $learners->take(2)->all());

        $project = $this->assessment($teacher, $class, $first, 'DEMO SBA project', AssessmentType::Sba, null, 5);
        $subStrands = SubStrand::query()->whereHas('strand', fn ($query) => $query->withoutGlobalScopes()->where('learning_area_id', $first->id))->orderBy('id')->pluck('id');
        foreach ($subStrands as $subStrandId) {
            DB::table('assessment_sub_strands')->insert(['assessment_id' => $project->id, 'sub_strand_id' => $subStrandId]);
        }
        $levels = ['EE', 'ME', 'ME', 'AE', 'ME', 'BE', 'ME', 'EE', 'AE'];
        foreach ($learners as $n => $learner) {
            if ($n % 7 === 6) {
                continue; // missing: shows on the SBA tracker
            }
            foreach ($subStrands as $s => $subStrandId) {
                (new AssessmentLevel)->forceFill([
                    'assessment_id' => $project->id, 'learner_id' => $learner->id, 'sub_strand_id' => $subStrandId,
                    'level' => $levels[($learner->id + $s) % count($levels)], 'updated_by' => $teacher->id,
                ])->save();
            }
        }

        // Learning area 2: two SBAs for the DEMO "uploaded" entry, everyone scored, keyed into the KNEC portal two days ago.
        $uploadedEntry = $this->demoEntry('uploaded');
        foreach ([['DEMO SBA 1', 20], ['DEMO SBA 2', 9]] as [$name, $daysAgo]) {
            $done = $this->assessment($teacher, $class, $second, $name, AssessmentType::Sba, 30, $daysAgo, $uploadedEntry);
            foreach ($learners as $learner) {
                $this->mark($done, $learner, 10 + (($learner->id * 5) % 20), $teacher);
            }
        }
        if ($uploadedEntry !== null && $uploadedEntry->appliesToGrade($class->grade)) {
            $upload = (new KnecUpload)->forceFill([
                'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'school_class_id' => $class->id, 'learning_area_id' => $second->id,
                'sba_schedule_entry_id' => $uploadedEntry->id,
                'uploaded_on' => now()->subDays(2)->toDateString(), 'uploaded_by' => $teacher->id,
            ]);
            $upload->save();
            $this->tracker->add($upload);
        }

        $this->markScans($teacher, $cats[2], $learners->take(4)->all());
    }

    /**
     * A primary class for a Mwangaza teacher (the school is comprehensive): 28 learners, every DEMO learning area
     * of the grade taught by them; Grade 4 also gets an SBA assessment for the DEMO Grades 4 and 5 projects entry
     * with scores still coming in. Grade 3's class teacher gets the DEMO integrated assessment card.
     */
    private function primaryClass(User $teacher, int $grade): SchoolClass
    {
        $this->tracker->scope('teacher:'.$teacher->id);
        $class = $this->schoolClass($teacher, $grade, 'East', classTeacher: true);
        $this->learners($teacher, $class);

        $areas = $this->areas($teacher->school, $grade);
        foreach ($areas as $area) {
            $this->assign($teacher, $class, $area);
        }

        $scienceTech = collect($areas)->firstWhere('name', 'DEMO Science and Technology');
        if ($grade === 4 && $scienceTech !== null) {
            $project = $this->assessment($teacher, $class, $scienceTech, 'DEMO SBA Science project', AssessmentType::Sba, 20, 1, $this->demoEntry('primary'));
            foreach (ClassRoll::learners($class)->whereIn('id', array_map('intval', $this->tracker->ids('learners')))->values() as $n => $learner) {
                if ($n % 3 !== 0) {
                    $this->mark($project, $learner, 8 + (($learner->id * 3) % 12), $teacher);
                }
            }
        }

        return $class;
    }

    /**
     * Two DEMO evidence photos (drawn here, labelled DEMO) on an SBA assessment, one per learner given.
     *
     * @param  list<Learner>  $learners
     */
    private function evidence(User $teacher, Assessment $assessment, array $learners): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            return;
        }

        foreach ($learners as $index => $learner) {
            $image = imagecreatetruecolor(600, 800);
            imagefill($image, 0, 0, (int) imagecolorallocate($image, 245, 245, 245));
            $ink = (int) imagecolorallocate($image, 60, 60, 60);
            imagerectangle($image, 30, 30, 569, 769, $ink);
            imagestring($image, 5, 60, 70, 'DEMO evidence photo', $ink);
            imagestring($image, 4, 60, 110, $assessment->name, $ink);
            imagestring($image, 4, 60, 140, $learner->full_name, $ink);
            ob_start();
            imagejpeg($image, null, 80);
            $bytes = (string) ob_get_clean();
            imagedestroy($image);

            $path = 'sba-evidence/'.$assessment->school_id.'/'.Str::uuid().'.jpg';
            Storage::disk('local')->put($path, $bytes);

            $evidence = (new SbaEvidence)->forceFill([
                'school_id' => $assessment->school_id, 'owner_id' => $assessment->owner_id, 'assessment_id' => $assessment->id,
                'learner_id' => $learner->id, 'path' => $path, 'size' => strlen($bytes),
                'caption' => $index === 0 ? 'DEMO: scored project sheet' : null, 'uploaded_by' => $teacher->id,
            ]);
            $evidence->save();
            $this->tracker->add($evidence);
        }
    }

    private function assessment(User $teacher, SchoolClass $class, LearningArea $area, string $name, AssessmentType $type, ?int $outOf, int $daysAgo, ?SbaScheduleEntry $entry = null): Assessment
    {
        $date = self::schoolDay(now()->subDays($daysAgo));
        $assessment = (new Assessment)->forceFill([
            'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'created_by' => $teacher->id,
            'school_class_id' => $class->id, 'learning_area_id' => $area->id,
            'term_id' => Term::query()->whereDate('starts_on', '<=', $date->toDateString())->whereDate('ends_on', '>=', $date->toDateString())->value('id'),
            'name' => $name, 'type' => $type->value, 'scoring' => ($outOf === null ? Scoring::Rubric : Scoring::Marks)->value,
            'out_of' => $outOf, 'assessed_on' => $date->toDateString(),
            // Linked to a DEMO schedule entry only where the entry applies to the class's grade.
            'sba_schedule_entry_id' => $entry !== null && $entry->appliesToGrade($class->grade) ? $entry->id : null,
        ]);
        $assessment->save();
        $this->tracker->add($assessment);

        return $assessment;
    }

    /**
     * @param  int|null  $mark  null = absent
     */
    private function mark(Assessment $assessment, Learner $learner, ?int $mark, User $teacher): void
    {
        (new AssessmentMark)->forceFill([
            'assessment_id' => $assessment->id, 'learner_id' => $learner->id, 'mark' => $mark, 'absent' => $mark === null, 'updated_by' => $teacher->id,
        ])->save();
    }

    /**
     * A mark sheet scan ready to check (one doubtful mark, one row that matches nobody) and a saved
     * one with accuracy counts, each with its AI log row. No photos: demo scans never reach the AI.
     *
     * @param  list<Learner>  $learners
     */
    private function markScans(User $teacher, Assessment $assessment, array $learners): void
    {
        $rows = array_map(fn (Learner $learner) => [
            'admission_number' => $learner->admission_number, 'name' => $learner->full_name, 'mark' => (string) (20 + ($learner->id % 25)), 'unsure' => false,
        ], $learners);
        $rows[1]['mark'] = '4?';
        $rows[1]['unsure'] = true;
        $rows[] = ['admission_number' => '', 'name' => 'DEMO Unknown Learner', 'mark' => 'ABS', 'unsure' => false];

        foreach ([
            [ScanStatus::Ready, ['rows' => $rows, 'note' => 'DEMO: one mark was written over.'], 15, null, null],
            [ScanStatus::Saved, null, 180, count($rows) - 1, 1],
        ] as [$status, $result, $minutesAgo, $read, $corrected]) {
            $scan = (new Scan)->forceFill([
                'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'kind' => ScanKind::MarkSheet->value,
                'status' => $status->value, 'context' => ['assessment_id' => $assessment->id, 'out_of' => $assessment->out_of],
                'pages' => 1, 'images' => null, 'result' => $result, 'error' => null,
                'provider' => 'nvidia', 'model' => 'meta/llama-3.2-11b-vision-instruct', 'fields_read' => $read, 'fields_corrected' => $corrected,
                'read_at' => now()->subMinutes($minutesAgo), 'images_deleted_at' => now()->subMinutes($minutesAgo),
            ]);
            $scan->save();
            $scan->forceFill(['created_at' => now()->subMinutes($minutesAgo + 1)])->save();
            $this->tracker->add($scan);

            $call = (new AiCall)->forceFill([
                'user_id' => $teacher->id, 'school_id' => $teacher->school_id, 'provider' => 'nvidia', 'feature' => 'scan.mark_sheet',
                'model' => 'meta/llama-3.2-11b-vision-instruct', 'status' => 'ok', 'input_tokens' => 6900, 'output_tokens' => 410,
                'cost_micro_usd' => 0, 'duration_ms' => 11000, 'error' => null, 'created_at' => now()->subMinutes($minutesAgo),
            ]);
            $call->save();
            $this->tracker->add($call);
        }
    }

    /**
     * Sign-in history for the super admin's screens: a few sign-ins and one wrong password.
     */
    private function logins(User $teacher): void
    {
        foreach ([[1, 'user.login'], [2, 'user.login_failed'], [2, 'user.login'], [4, 'user.login']] as [$daysAgo, $action]) {
            $this->audit($action, $teacher, $teacher, now()->subDays($daysAgo)->setTime(7, 10 + $daysAgo));
        }
    }

    private function audit(string $action, ?User $actor, ?Model $subject, ?Carbon $at = null): void
    {
        $log = new AuditLog;
        $log->forceFill([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'school_id' => $subject instanceof School ? $subject->id : $actor?->school_id,
            'details' => ['demo' => true],
            'ip_address' => '127.0.0.1',
        ]);
        $log->save();
        if ($at !== null) {
            DB::table('audit_logs')->where('id', $log->id)->update(['created_at' => $at]);
        }
        $this->tracker->add($log);
    }
}
