<?php

// tests/Feature/Console/DemoDataTest.php

namespace Tests\Feature\Console;

use App\Enums\AttendanceStatus;
use App\Enums\LearnerStatus;
use App\Enums\Role;
use App\Enums\SbaStatus;
use App\Enums\ScanStatus;
use App\Enums\SchoolStatus;
use App\Models\AiCall;
use App\Models\Assessment;
use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\AttendanceBook;
use App\Models\AttendanceChange;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\AuditLog;
use App\Models\BehaviourEntry;
use App\Models\CocurricularAchievement;
use App\Models\ContactMessage;
use App\Models\DailyStat;
use App\Models\ExamAnalysis;
use App\Models\FormDocument;
use App\Models\Homework;
use App\Models\HomeworkMiss;
use App\Models\KnecDocument;
use App\Models\KnecUpload;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\LearningArea;
use App\Models\LessonNote;
use App\Models\ParentContact;
use App\Models\Rubric;
use App\Models\SbaEvidence;
use App\Models\SbaScheduleEntry;
use App\Models\Scan;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\Task;
use App\Models\TeachingAssignment;
use App\Models\Term;
use App\Models\TimetableSlot;
use App\Models\TlarEntry;
use App\Models\User;
use App\Support\Assessment\LevelMapping;
use App\Support\Assessment\SbaTracker;
use App\Support\Demo\DemoBuilder;
use App\Support\Today\TodayList;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    private const PASSWORD = 'demo-pass-123';

    /** Tables the demo data fills; after --remove only the developer's own rows may remain. */
    private const TABLES = [
        'schools', 'users', 'school_classes', 'learners', 'learner_classes', 'learning_areas', 'strands', 'sub_strands',
        'teaching_assignments', 'timetable_slots', 'attendance_registers', 'attendance_marks', 'attendance_changes',
        'tasks', 'notifications', 'scans', 'ai_calls', 'school_claims', 'streams', 'terms', 'academic_years',
        'assessments', 'assessment_sub_strands', 'assessment_marks', 'assessment_levels', 'knec_uploads', 'contact_messages', 'daily_stats',
        'knec_documents', 'knec_document_grades', 'sba_schedule_entries', 'sba_evidence',
        'form_documents', 'tlar_entries', 'homework', 'homework_misses', 'behaviour_entries', 'parent_contacts',
        'cocurricular_activities', 'cocurricular_members', 'cocurricular_achievements', 'rubrics', 'rubric_criteria',
        'assessment_criterion_levels', 'lesson_notes', 'exam_analyses', 'exam_questions', 'exam_question_marks',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // A Monday in term 3, so there is attendance history up to yesterday.
        $this->travelTo(Carbon::parse('2026-09-28 10:00'));
        $this->syncPermissions();
        Storage::fake('local');
    }

    private function demo(array $options = [], bool $asksPassword = true): PendingCommand
    {
        $this->app['env'] = 'local';
        $command = $this->artisan('teos:demo-data', $options);

        return $asksPassword
            ? $command->expectsQuestion('Password for all demo teachers (at least 8 characters)', self::PASSWORD)->doesntExpectOutputToContain(self::PASSWORD)
            : $command;
    }

    /**
     * A teacher the developer made, with a class, a learner and a task of their own.
     */
    private function ownTeacher(string $phone, string $stream = 'North'): User
    {
        $school = School::factory()->create(['name' => 'My School '.$phone]);
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id, 'phone' => $phone]);
        $class = (new SchoolClass)->forceFill(['school_id' => $school->id, 'owner_id' => $teacher->id, 'year' => 2026, 'grade' => 7, 'stream_id' => null, 'class_teacher_id' => $teacher->id]);
        $class->save();
        $learner = (new Learner)->forceFill(['school_id' => $school->id, 'owner_id' => $teacher->id, 'admission_number' => 'MINE-'.$phone, 'first_name' => 'Own', 'last_name' => 'Learner', 'gender' => 'female', 'status' => 'active']);
        $learner->save();
        (new LearnerClass)->forceFill(['learner_id' => $learner->id, 'school_class_id' => $class->id, 'year' => 2026])->save();
        (new Task)->forceFill(['school_id' => $school->id, 'user_id' => $teacher->id, 'title' => 'My own task', 'due_on' => '2026-09-28', 'repeat' => 'none'])->save();

        return $teacher;
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return collect(self::TABLES)->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])->all();
    }

    private function signInFresh(User $user): void
    {
        $this->app['env'] = 'testing';
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($user->fresh());
    }

    public function test_it_refuses_outside_the_local_environment(): void
    {
        $this->artisan('teos:demo-data')->expectsOutputToContain('APP_ENV=local')->assertFailed();
        $this->artisan('teos:demo-data', ['--remove' => true])->assertFailed();
        $this->artisan('teos:demo-data', ['--existing' => true])->assertFailed();

        $this->assertSame(0, School::query()->count());
    }

    public function test_the_standalone_demo_covers_every_feature(): void
    {
        $this->demo()->assertSuccessful();

        $mwangaza = School::query()->where('name', DemoBuilder::SCHOOL_PREFIX.'Mwangaza Junior School')->sole();
        $this->assertSame(SchoolStatus::Claimed, $mwangaza->status);
        $this->assertNotNull($mwangaza->school_day);
        $this->assertSame(4, $mwangaza->users()->count());
        $principal = $mwangaza->users()->where('name', 'Grace Wanjiru')->sole();
        $this->assertTrue($principal->hasRole(Role::SchoolAdmin->value) && $principal->hasRole(Role::Teacher->value));
        $this->assertTrue(Hash::check(self::PASSWORD, $principal->password));

        $this->assertSame(1, School::query()->where('status', SchoolStatus::Suspended->value)->count());
        $this->assertEqualsCanonicalizing(['approved', 'pending', 'rejected'], SchoolClaim::acrossSchools()->pluck('status')->map->value->all());

        // Every feature has data, in every state that matters.
        $this->assertGreaterThan(0, Term::query()->count());
        $this->assertTrue(Learner::acrossSchools()->where('status', LearnerStatus::Transferred->value)->exists());
        $this->assertTrue(Learner::acrossSchools()->where('status', LearnerStatus::Left->value)->exists());
        $this->assertTrue(LearnerClass::query()->where('year', 2025)->exists(), 'class history');
        $this->assertGreaterThan(0, LearningArea::acrossSchools()->where('name', 'like', 'DEMO %')->count());
        $this->assertGreaterThan(0, Strand::query()->count());
        $this->assertGreaterThan(0, SubStrand::query()->count());
        $this->assertGreaterThan(0, TeachingAssignment::acrossSchools()->count());
        $this->assertGreaterThan(0, TimetableSlot::acrossSchools()->count());
        $this->assertGreaterThan(0, AttendanceRegister::acrossSchools()->count());
        $this->assertEqualsCanonicalizing(array_map(fn ($status) => $status->value, AttendanceStatus::cases()), AttendanceMark::query()->distinct()->pluck('status')->map->value->all());
        $this->assertGreaterThan(0, AttendanceChange::query()->count());
        $this->assertTrue(Task::acrossSchools()->whereNotNull('done_at')->exists() && Task::acrossSchools()->whereNull('done_at')->exists() && Task::acrossSchools()->whereNotNull('previous_id')->exists());
        $this->assertTrue(DatabaseNotification::query()->whereNull('read_at')->exists() && DatabaseNotification::query()->whereNotNull('read_at')->exists());
        $this->assertEqualsCanonicalizing(['reading', 'ready', 'saved', 'failed'], Scan::acrossSchools()->distinct()->pluck('status')->map->value->all());
        $this->assertGreaterThan(0, AiCall::query()->count());
        $this->assertTrue(AuditLog::query()->where('action', 'user.login')->exists() && AuditLog::query()->where('action', 'user.login_failed')->exists());
        $this->assertNotNull($principal->fresh()->reminder_settings);
        $this->assertFalse(LevelMapping::for($mwangaza->fresh())->isSample);
        $this->assertEqualsCanonicalizing(['cat', 'sba', 'project', 'exam'], Assessment::acrossSchools()->distinct()->pluck('type')->map->value->all());
        $this->assertEqualsCanonicalizing(['marks', 'rubric', 'criteria'], Assessment::acrossSchools()->distinct()->pluck('scoring')->map->value->all());
        $this->assertTrue(AssessmentMark::query()->where('absent', true)->exists() && AssessmentLevel::query()->exists());
        $this->assertSame(2, KnecDocument::query()->count());
        $this->assertSame(9, SbaScheduleEntry::query()->whereNotNull('knec_document_id')->count());
        $this->assertSame(7, SbaScheduleEntry::query()->where('level_label', 'like', 'DEMO —%')->count());
        $this->assertGreaterThan(0, SbaEvidence::acrossSchools()->count());
        $this->assertSame(range(-1, 9), $mwangaza->fresh()->grades);
        $this->assertEqualsCanonicalizing([3, 4, 5, 6, 7, 8, 9], SchoolClass::acrossSchools()->where('school_id', $mwangaza->id)->where('year', 2026)->pluck('grade')->map->value->unique()->values()->all());
        $this->assertGreaterThan(0, KnecUpload::acrossSchools()->count());
        $this->assertTrue(Scan::acrossSchools()->where('kind', 'mark_sheet')->whereNotNull('fields_read')->exists());

        // Phase F: learner records (DEMO numbers), classroom records, rubrics, reports and certificates, TLAR, notes, an exam.
        $this->assertTrue(Learner::acrossSchools()->where('upi', 'like', 'DEMO-UPI-%')->exists());
        $this->assertTrue(HomeworkMiss::query()->exists() && Homework::acrossSchools()->where('checked', false)->exists());
        $this->assertTrue(BehaviourEntry::acrossSchools()->where('kind', 'positive')->count() > BehaviourEntry::acrossSchools()->where('kind', 'concern')->count());
        $this->assertTrue(ParentContact::acrossSchools()->whereNotNull('task_id')->exists());
        $this->assertTrue(CocurricularAchievement::query()->exists());
        $this->assertSame(3, Rubric::acrossSchools()->where('school_id', $mwangaza->id)->where('source', 'starter')->count());
        $this->assertTrue(AssessmentCriterionLevel::query()->exists());
        $this->assertEqualsCanonicalizing(['draft', 'issued'], FormDocument::acrossSchools()->where('form_key', 'termly_report')->distinct()->pluck('status')->all());
        $this->assertTrue(FormDocument::acrossSchools()->where('form_key', 'kjsea_certificate')->where('status', 'issued')->exists());
        $this->assertTrue(FormDocument::acrossSchools()->where('form_key', 'kpsea_certificate')->where('status', 'issued')->exists());
        $this->assertTrue(TlarEntry::acrossSchools()->exists());
        $this->assertTrue(LessonNote::acrossSchools()->where('shared', true)->exists() && LessonNote::acrossSchools()->where('ai_drafted', true)->exists());
        $this->assertTrue(ExamAnalysis::acrossSchools()->where('status', 'ready')->whereNotNull('insights')->exists());

        // Every screen opens with the data, for a teacher, the school admin and the super admin.
        $this->signInFresh($principal);
        $class = SchoolClass::acrossSchools()->where('class_teacher_id', $principal->id)->where('grade', 9)->sole();
        $ready = Scan::acrossSchools()->where('user_id', $principal->id)->where('status', ScanStatus::Ready->value)->where('kind', 'class_list')->sole();
        $markScan = Scan::acrossSchools()->where('user_id', $principal->id)->where('status', ScanStatus::Ready->value)->where('kind', 'mark_sheet')->sole();
        $circular = KnecDocument::query()->where('type', 'circular')->sole();
        $sbaWithEvidence = Assessment::acrossSchools()->whereIn('id', SbaEvidence::acrossSchools()->pluck('assessment_id'))->where('school_class_id', $class->id)->firstOrFail();
        $card = ['entry' => $sbaWithEvidence->sba_schedule_entry_id, 'class' => $class->id, 'area' => $sbaWithEvidence->learning_area_id];
        $assessment = Assessment::acrossSchools()->where('school_class_id', $class->id)->where('name', 'DEMO CAT 3')->sole();
        $learner = AssessmentMark::query()->where('assessment_id', $assessment->id)->firstOrFail()->learner_id;
        foreach ([
            '/', route('attendance.index'), route('attendance.show', $class), route('attendance.summary', [$class, 'period' => 'term']),
            route('attendance.print', $class), route('timetable.today'), route('timetable.week'), route('timetable.edit'),
            route('planner.index'), route('planner.week'), route('learners.index'), route('classes.index'), route('assignments.index'),
            route('curriculum.index'), route('scans.index'), route('scans.show', $ready), route('reminders.index'),
            route('reminders.settings'), route('school-day.edit'), route('more'),
            route('assessments.index'), route('assessments.show', $assessment), route('assessments.results', $assessment), route('assessments.settings'),
            route('assessments.fill', $assessment), route('scans.show', $markScan), route('sba.index'), route('sba.show', $card), route('sba.links'),
            route('sba.keying-sheet', $card), route('assessments.evidence', $sbaWithEvidence), route('knec-documents.index'), route('grades.edit'), route('progress.index'), route('progress.learner', $learner), route('progress.print', $learner),
        ] as $url) {
            $this->get($url)->assertOk();
        }
        // Phase F screens.
        $report = FormDocument::acrossSchools()->where('form_key', 'termly_report')->where('school_class_id', $class->id)->where('status', 'issued')->firstOrFail();
        $certificate = FormDocument::acrossSchools()->where('form_key', 'kjsea_certificate')->where('status', 'issued')->firstOrFail();
        $exam = ExamAnalysis::acrossSchools()->where('school_class_id', $class->id)->sole();
        $note = LessonNote::acrossSchools()->where('owner_id', $principal->id)->firstOrFail();
        $oral = Assessment::acrossSchools()->where('school_class_id', $class->id)->where('scoring', 'criteria')->sole();
        foreach ([
            route('forms.index'), route('forms.show', ['form' => 'termly_report', 'class' => $class->id]), route('forms.document', $report), route('forms.document.print', $report),
            route('forms.document', $certificate), route('forms.document.print', $certificate), route('forms.tlar', ['class' => $class->id]),
            route('homework.index'), route('behaviour.index'), route('parent-log.index'), route('cocurricular.index'),
            route('rubrics.index'), route('assessments.show', $oral), route('assessments.results', $oral), route('rubrics.print', [$oral->rubric_id, 'assessment' => $oral->id]),
            route('cats.index'), route('reports.index'), route('lesson-notes.index'), route('lesson-notes.show', $note), route('lesson-notes.print', $note),
            route('exams.index'), route('exams.show', $exam), route('exams.marks', $exam), route('exams.print', $exam),
        ] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('exams.show', $exam))->assertSee('DEMO: More support in fractions');

        $this->get('/')->assertSee(__('today.to_do'))->assertSee(__('timetable.next'))->assertSee(route('sba.index'));
        // Six days of history: the small number cards show sparklines and trends straight away.
        $this->assertSame(7, DailyStat::acrossSchools()->where('user_id', $principal->id)->count(), 'Six demo days plus today, written when Today opened.');
        $this->get('/')->assertSee('teos-sparkline', false)->assertSee(__('today.trend.since_yesterday'));
        $tracker = $this->get(route('sba.index'))->assertSee(__('sba.unmatched_action'));
        foreach (SbaStatus::cases() as $status) {
            $tracker->assertSee($status->label());
        }
        $this->get(route('progress.index', ['subject' => $class->id.'-'.$assessment->learning_area_id]))->assertSee(__('progress.falling_title'))->assertDontSee(__('progress.falling_none'));

        // The Grade 4 teacher (a comprehensive school): the 2024 circular for her grade, its closed schedule, the DEMO projects card.
        $gradeFour = SchoolClass::acrossSchools()->where('school_id', $mwangaza->id)->where('grade', 4)->sole();
        $this->signInFresh(User::query()->findOrFail($gradeFour->owner_id));
        $this->get(route('knec-documents.index'))->assertOk()->assertSee('Administration of the year 2024 Competency Based Assessments');
        $this->get(route('knec-documents.show', $circular))->assertOk()->assertSee(__('knec.closed'));
        $this->get(route('sba.index'))->assertOk()->assertSee('Grade 4 East · DEMO Science and Technology');
        $this->get(route('sba.index', ['view' => 'past']))->assertOk()->assertSee('2024')->assertSee(__('knec.closed'));

        // The Grade 3 class teacher: the integrated assessment for the whole class.
        $gradeThree = SchoolClass::acrossSchools()->where('school_id', $mwangaza->id)->where('grade', 3)->sole();
        $this->signInFresh(User::query()->findOrFail($gradeThree->class_teacher_id));
        $this->get(route('sba.index'))->assertOk()->assertSee('Grade 3 East · '.__('sba.whole_class'));

        $this->signInFresh(User::role(Role::SuperAdmin->value)->first() ?? $this->userWithRole(Role::SuperAdmin));
        foreach ([route('admin.home'), route('admin.schools.index'), route('admin.claims.index'), route('admin.schools.show', $mwangaza), route('admin.scan-accuracy'), route('admin.sba-schedule.index'), route('admin.knec-documents.index'), route('admin.knec-documents.show', $circular), route('admin.messages.index')] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('admin.messages.index'))->assertSee('DEMO Wanjiku Mwangi');
        $this->assertSame(4, ContactMessage::query()->count());
    }

    public function test_existing_fills_every_teacher_without_changing_their_own_data(): void
    {
        $amina = $this->ownTeacher('+254711000001');
        $brian = $this->ownTeacher('+254711000002');

        $this->demo(['--existing' => true])->expectsOutputToContain('Added demo records for 2 existing teachers')->assertSuccessful();

        foreach ([$amina, $brian] as $teacher) {
            $this->assertSame(4, SchoolClass::acrossSchools()->where('owner_id', $teacher->id)->count(), 'their own class, two DEMO classes, and last year\'s Grade 7 for the class history');
            $this->assertSame(1, Learner::acrossSchools()->where('owner_id', $teacher->id)->where('admission_number', 'not like', DemoBuilder::ADMISSION_PREFIX.'%')->count());
            $this->assertGreaterThan(50, Learner::acrossSchools()->where('owner_id', $teacher->id)->count());
            $this->assertGreaterThan(0, TimetableSlot::acrossSchools()->where('teacher_id', $teacher->id)->count());
            $this->assertGreaterThan(0, AttendanceRegister::acrossSchools()->where('marked_by', $teacher->id)->count());
            $this->assertGreaterThan(1, Task::acrossSchools()->where('user_id', $teacher->id)->count());
            $this->assertGreaterThan(0, Scan::acrossSchools()->where('user_id', $teacher->id)->count());
            $this->assertGreaterThan(0, DatabaseNotification::query()->where('notifiable_id', $teacher->id)->count());
            $this->assertNull($teacher->fresh()->reminder_settings, 'Their own settings are left alone.');
            $this->assertSame('My School '.$teacher->phone, $teacher->school->fresh()->name);
        }
    }

    public function test_teacher_option_fills_only_that_teacher(): void
    {
        $amina = $this->ownTeacher('+254711000001');
        $brian = $this->ownTeacher('+254711000002');

        $this->demo(['--teacher' => '0711000001'], asksPassword: false)->assertSuccessful();

        $this->assertGreaterThan(1, SchoolClass::acrossSchools()->where('owner_id', $amina->id)->count());
        $this->assertSame(1, SchoolClass::acrossSchools()->where('owner_id', $brian->id)->count());
        $this->assertSame(0, School::query()->where('name', 'like', DemoBuilder::SCHOOL_PREFIX.'%')->count(), 'No standalone schools with --teacher.');

        $this->demo(['--teacher' => '0799999999'], asksPassword: false)->expectsOutputToContain('No teacher account')->assertFailed();
    }

    public function test_a_same_named_class_is_reused_and_only_gets_demo_learners(): void
    {
        $teacher = $this->ownTeacher('+254711000001');
        $this->demo(['--teacher' => '0711000001'], asksPassword: false)->assertSuccessful();
        $this->demo(['--remove' => true], asksPassword: false)->assertSuccessful();

        // The developer now has their own "Grade 7 DEMO" class.
        $stream = DB::table('streams')->insertGetId(['school_id' => $teacher->school_id, 'name' => DemoBuilder::STREAM, 'created_at' => now(), 'updated_at' => now()]);
        $mine = (new SchoolClass)->forceFill(['school_id' => $teacher->school_id, 'owner_id' => $teacher->id, 'year' => 2026, 'grade' => 7, 'stream_id' => $stream, 'class_teacher_id' => $teacher->id]);
        $mine->save();

        $this->demo(['--teacher' => '0711000001'], asksPassword: false)->assertSuccessful();

        $this->assertSame(1, SchoolClass::acrossSchools()->where('owner_id', $teacher->id)->where('year', 2026)->where('grade', 7)->where('stream_id', $stream)->count());
        $this->assertSame(28, LearnerClass::query()->where('school_class_id', $mine->id)->count());

        $this->demo(['--remove' => true], asksPassword: false)->assertSuccessful();
        $this->assertNotNull($mine->fresh(), 'The reused class is the developer\'s: it stays.');
        $this->assertSame(0, LearnerClass::query()->where('school_class_id', $mine->id)->count());
        $this->assertSame(1, DB::table('streams')->where('id', $stream)->count());
    }

    public function test_running_twice_creates_no_duplicates(): void
    {
        $this->ownTeacher('+254711000001');
        $this->demo(['--existing' => true])->assertSuccessful();
        $before = $this->counts();

        $this->demo(['--existing' => true], asksPassword: false)
            ->expectsOutputToContain('already there')
            ->expectsOutputToContain('all done already')
            ->assertSuccessful();
        $this->demo(['--teacher' => '0711000001'], asksPassword: false)->assertSuccessful();

        $this->assertSame($before, $this->counts());
    }

    public function test_remove_deletes_every_demo_record_and_nothing_else(): void
    {
        $teacher = $this->ownTeacher('+254711000001');
        $before = $this->counts();

        $this->demo(['--existing' => true])->assertSuccessful();
        $this->assertNotSame($before, $this->counts());

        $this->demo(['--remove' => true], asksPassword: false)->assertSuccessful();

        $this->assertSame($before, $this->counts());
        $this->assertSame(0, DB::table('demo_records')->count());
        $this->assertSame('My own task', Task::acrossSchools()->sole()->title);
        $this->assertSame('MINE-+254711000001', Learner::acrossSchools()->sole()->admission_number);
        $this->assertTrue($teacher->fresh()->hasRole(Role::Teacher->value));
    }

    public function test_fresh_removes_and_creates_again(): void
    {
        $this->demo()->assertSuccessful();
        $firstMwangaza = School::query()->where('name', 'like', '%Mwangaza%')->sole()->id;
        $before = $this->counts();

        $this->demo(['--fresh' => true])->assertSuccessful();

        $this->assertNotSame($firstMwangaza, School::query()->where('name', 'like', '%Mwangaza%')->sole()->id);
        $this->assertSame($before, $this->counts());
    }

    public function test_fresh_rebuilds_everything_even_when_demo_records_were_used(): void
    {
        $this->demo()->assertSuccessful();
        $mwangaza = School::query()->where('name', DemoBuilder::SCHOOL_PREFIX.'Mwangaza Junior School')->sole();
        $grace = User::query()->where('phone', '+254700800001')->sole();
        $peter = User::query()->where('phone', '+254700800002')->sole();
        $petersClass = SchoolClass::acrossSchools()->where('class_teacher_id', $peter->id)->firstOrFail();

        // Using the demo leaves rows TEOS and the demo teachers wrote: terms accepted, sign-ins, Today's numbers,
        // a register book and a register marked on a colleague's class.
        DB::table('legal_acceptances')->insert(['user_id' => $grace->id, 'document' => 'terms', 'version' => 'DRAFT-1', 'accepted_at' => now()]);
        $book = (new AttendanceBook)->forceFill(['school_id' => $mwangaza->id, 'owner_id' => $peter->id, 'school_class_id' => $petersClass->id]);
        $book->save();
        (new AttendanceRegister)->forceFill(['school_id' => $mwangaza->id, 'owner_id' => $peter->id, 'school_class_id' => $petersClass->id, 'attendance_book_id' => $book->id, 'date' => '2026-09-25', 'marked_by' => $grace->id, 'marked_at' => now()])->save();
        AuditLog::query()->insert(['actor_id' => $grace->id, 'school_id' => $mwangaza->id, 'action' => 'user.login', 'created_at' => now()]);

        // One of the developer's own accounts joined the demo school.
        $mine = $this->userWithRole(Role::Teacher, ['school_id' => $mwangaza->id, 'phone' => '+254711000009', 'name' => 'My own account']);

        $this->demo(['--fresh' => true])
            ->expectsOutputToContain('Kept 1 demo records')
            ->expectsOutputToContain('users#'.$mine->id.' (school_id)')
            ->assertSuccessful();

        // The kept school is reused and complete again: four demo teachers (the same phones) plus the developer's own.
        $this->assertSame($mwangaza->id, School::query()->where('name', DemoBuilder::SCHOOL_PREFIX.'Mwangaza Junior School')->sole()->id);
        $this->assertSame(5, User::query()->where('school_id', $mwangaza->id)->count());
        $this->assertSame($mwangaza->id, $mine->fresh()->school_id);
        foreach (['+254700800001', '+254700800002', '+254700800003', '+254700800004'] as $phone) {
            $teacher = User::query()->where('phone', $phone)->sole();
            $this->assertSame($mwangaza->id, $teacher->school_id);
            $this->assertTrue(SchoolClass::acrossSchools()->where('class_teacher_id', $teacher->id)->exists(), $phone.' has a class');
            $this->assertTrue(Task::acrossSchools()->where('user_id', $teacher->id)->exists(), $phone.' has tasks');
            $this->assertTrue(Scan::acrossSchools()->where('user_id', $teacher->id)->where('status', ScanStatus::Ready->value)->exists(), $phone.' has scans');
        }
        $this->assertSame(SchoolStatus::Claimed, $mwangaza->fresh()->status);
        $this->assertSame(7, SbaScheduleEntry::query()->where('level_label', 'like', 'DEMO —%')->count());
        $this->assertTrue(Strand::query()->whereIn('learning_area_id', LearningArea::acrossSchools()->where('school_id', $mwangaza->id)->pluck('id'))->exists());

        // A second run finds it complete.
        $this->demo(asksPassword: false)->expectsOutputToContain('already there')->assertSuccessful();

        // Removing everything keeps only what the developer's account still uses.
        $this->demo(['--remove' => true], asksPassword: false)->assertSuccessful();
        $this->assertSame(1, DB::table('demo_records')->count());
        $this->assertTrue($mine->fresh()->exists);
    }

    public function test_the_demo_looks_alive_on_a_weekend(): void
    {
        // A Sunday in term: yesterday was Saturday, the last school day Friday 25 September.
        $this->travelTo(Carbon::parse('2026-09-27 10:00'));
        $this->demo()->assertSuccessful();

        foreach (User::query()->where('phone', 'like', DemoBuilder::PHONE_PREFIX.'%')->with('school')->get() as $teacher) {
            $keys = array_map(fn (array $item) => Str::before($item['key'], '-'), TodayList::pending($teacher));
            foreach (['register', 'scans', 'tasks', 'sba'] as $kind) {
                $this->assertContains($kind, $keys, $teacher->name.' has '.$kind.' waiting on a Sunday');
            }
            $this->assertTrue(Task::acrossSchools()->where('user_id', $teacher->id)->whereNull('done_at')->whereDate('due_on', '>', now()->toDateString())->exists(), $teacher->name.' has upcoming tasks');

            $statuses = collect(SbaTracker::forUser($teacher))->map(fn ($card) => $card['status'])->unique();
            foreach (SbaStatus::cases() as $status) {
                $this->assertTrue($statuses->contains($status), $teacher->name.' has a '.$status->value.' card');
            }
        }

        // Demo assessments fall on school days.
        $this->assertFalse(Assessment::acrossSchools()->get()->contains(fn (Assessment $assessment) => $assessment->assessed_on->isWeekend()));

        $grace = User::query()->where('phone', '+254700800001')->sole();
        $this->signInFresh($grace);
        $this->get('/')->assertOk()
            ->assertSee(__('today.lesson.weekend'))
            ->assertSee('register for Friday 25 Sep not marked yet')
            ->assertDontSee(__('today.all_clear'));
    }
}
