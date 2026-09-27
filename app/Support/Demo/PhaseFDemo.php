<?php

// app/Support/Demo/PhaseFDemo.php

namespace App\Support\Demo;

use App\Actions\Rubrics\ManageRubrics;
use App\Enums\AssessmentType;
use App\Enums\Grade;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Enums\Scoring;
use App\Enums\TaskRepeat;
use App\Models\Assessment;
use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentMark;
use App\Models\BehaviourEntry;
use App\Models\CocurricularAchievement;
use App\Models\CocurricularActivity;
use App\Models\CocurricularMember;
use App\Models\ExamAnalysis;
use App\Models\ExamQuestion;
use App\Models\ExamQuestionMark;
use App\Models\FormDocument;
use App\Models\Homework;
use App\Models\HomeworkMiss;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\LessonNote;
use App\Models\ParentContact;
use App\Models\Rubric;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SubStrand;
use App\Models\Task;
use App\Models\TeachingAssignment;
use App\Models\Term;
use App\Models\TimetableSlot;
use App\Models\TlarEntry;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Exams\ExamMetrics;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormData;
use App\Support\Forms\ReportAreas;
use App\Support\LessonNotes\LessonNoteHtml;
use App\Support\LessonNotes\LessonNotePreferences;
use App\Support\SchoolCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Demo data for the Phase F screens, for one teacher's class (the one they're class teacher of): learner record
 * fields (clearly fake, marked DEMO), homework with some non-submissions, behaviour notes (mostly positive), parent
 * contacts with a follow-up task, co-curricular activities, a rubric-scored assessment, termly reports (draft,
 * approved, issued), KJSEA/KPSEA certificates for Grade 9 and 6 classes, a week of the TLAR, lesson notes in several
 * styles and one analysed exam. Every row is registered with DemoTracker (children go with their parents).
 */
final class PhaseFDemo
{
    public function __construct(private DemoTracker $tracker) {}

    /**
     * @param  list<SchoolClass>  $classes  the teacher's demo classes (the first is theirs as class teacher)
     */
    public function forTeacher(User $teacher, array $classes, bool $full): void
    {
        $class = $classes[0] ?? null;
        if ($class === null || Homework::acrossSchools()->where('school_class_id', $class->id)->whereKey(array_map('intval', $this->tracker->ids('homework')))->exists()) {
            return;
        }

        $learners = $this->learners($class);
        $areas = LearningArea::acrossSchools()->whereIn('id', TeachingAssignment::acrossSchools()->where('school_class_id', $class->id)->where('teacher_id', $teacher->id)->pluck('learning_area_id'))->orderBy('sort_order')->get()->values();
        if ($learners->isEmpty() || $areas->isEmpty()) {
            return;
        }

        $this->learnerRecords($class, $learners);
        $this->homework($teacher, $class, $areas[0], $learners);
        $this->behaviour($teacher, $class, $learners);
        $this->parentLog($teacher, $class, $learners);
        $this->cocurricular($teacher, $learners);
        $this->rubricAssessment($teacher, $class, $areas[1] ?? $areas[0], $learners);
        $this->exam($teacher, $class, $areas[0], $learners);
        $this->termlyReports($teacher, $class, $learners);
        if ($class->grade === Grade::Nine) {
            $this->certificates($teacher, $class, $learners, FormCatalog::KJSEA);
        }
        $this->tlarWeek($teacher, $class);
        $this->lessonNotes($teacher, $class, $areas[0], $full);
    }

    /**
     * The KPSEA leaving certificate for a Grade 6 class.
     */
    public function kpseaClass(User $teacher, SchoolClass $class): void
    {
        $learners = $this->learners($class);
        if ($learners->isEmpty() || FormDocument::acrossSchools()->where('school_class_id', $class->id)->where('form_key', FormCatalog::KPSEA)->exists()) {
            return;
        }

        $this->learnerRecords($class, $learners);
        $this->certificates($teacher, $class, $learners, FormCatalog::KPSEA);
    }

    /**
     * @return Collection<int, Learner> the class's active demo learners
     */
    private function learners(SchoolClass $class): Collection
    {
        return ClassRoll::learners($class)->whereIn('id', array_map('intval', $this->tracker->ids('learners')))->values()->toBase();
    }

    /**
     * Clearly fake record fields (DEMO) on the first twelve learners; the rest left to fill, as in real schools.
     *
     * @param  Collection<int, Learner>  $learners
     */
    private function learnerRecords(SchoolClass $class, Collection $learners): void
    {
        $birthYear = now()->year - $class->grade->value - 6;

        foreach ($learners->take(12) as $n => $learner) {
            $learner->forceFill([
                'upi' => 'DEMO-UPI-'.str_pad((string) $learner->id, 5, '0', STR_PAD_LEFT),
                'date_of_birth' => Carbon::create($birthYear, 1 + ($n % 12), 1 + ($n * 2) % 27)->toDateString(),
                'birth_certificate_number' => 'DEMO-BC-'.$learner->id,
                'assessment_number' => $class->grade->value >= 6 ? 'DEMO-ASN-'.str_pad((string) $learner->id, 6, '0', STR_PAD_LEFT) : null,
                'kpsea_index_number' => $class->grade->value >= 7 ? 'DEMO-KPSEA-'.$learner->id : null,
                'admitted_on' => Carbon::create($birthYear + ($class->grade->value >= 7 ? 13 : 7), 1, 8)->toDateString(),
                'admitted_grade' => ($class->grade->value >= 7 ? Grade::Seven : Grade::One)->value,
                'guardian_name' => 'DEMO Parent of '.$learner->first_name,
                'guardian_phone' => '+2547009'.str_pad((string) ($learner->id % 100000), 5, '0', STR_PAD_LEFT),
            ])->save();
        }
    }

    /**
     * @param  Collection<int, Learner>  $learners
     */
    private function homework(User $teacher, SchoolClass $class, LearningArea $area, Collection $learners): void
    {
        foreach ([['DEMO: Exercise 4.2, questions 1–10', 9, 7, true], ['DEMO: Read chapter 5 and answer the questions', 5, 3, true], ['DEMO: Project sketch', 1, -2, false]] as $index => [$title, $setAgo, $dueAgo, $checked]) {
            $homework = (new Homework)->forceFill([
                'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'school_class_id' => $class->id, 'learning_area_id' => $area->id,
                'title' => $title, 'set_on' => DemoBuilder::schoolDay(now()->subDays($setAgo))->toDateString(), 'due_on' => DemoBuilder::schoolDay(now()->subDays($dueAgo))->toDateString(),
                'checked' => $checked, 'created_by' => $teacher->id,
            ]);
            $homework->save();
            $this->tracker->add($homework);

            if ($checked) {
                foreach ($learners->filter(fn (Learner $learner, int $n) => $n % 7 === $index + 2)->all() as $learner) {
                    (new HomeworkMiss)->forceFill(['homework_id' => $homework->id, 'learner_id' => $learner->id])->save();
                }
            }
        }
    }

    /**
     * @param  Collection<int, Learner>  $learners
     */
    private function behaviour(User $teacher, SchoolClass $class, Collection $learners): void
    {
        $notes = [
            ['positive', 'leadership', 'DEMO: Led the group experiment and made sure everyone had a turn.', null, 'responsibility', 2],
            ['positive', 'kindness', 'DEMO: Helped a new classmate find their way around the school.', null, 'love', 4],
            ['positive', 'participation', 'DEMO: Asked thoughtful questions in the science lesson.', null, null, 6],
            ['positive', 'respect', 'DEMO: Listened well and waited for their turn in the debate.', null, 'respect', 8],
            ['concern', 'punctuality', 'DEMO: Late to class three times this week.', 'DEMO: Talked with the learner; will check again next week.', null, 3],
        ];

        foreach ($notes as $index => [$kind, $category, $note, $action, $value, $daysAgo]) {
            $entry = (new BehaviourEntry)->forceFill([
                'school_id' => $class->school_id, 'author_id' => $teacher->id, 'learner_id' => $learners[$index * 2 % $learners->count()]->id, 'school_class_id' => $class->id,
                'kind' => $kind, 'category' => $category, 'note' => $note, 'action_taken' => $action, 'value' => $value, 'happened_on' => now()->subDays($daysAgo)->toDateString(),
            ]);
            $entry->save();
            $this->tracker->add($entry);
        }
    }

    /**
     * @param  Collection<int, Learner>  $learners
     */
    private function parentLog(User $teacher, SchoolClass $class, Collection $learners): void
    {
        foreach ([[1, 'call', 'Missed homework', 'DEMO: Parent will check homework each evening.', 7], [3, 'meeting', 'Progress in Mathematics', 'DEMO: Agreed on extra practice with fractions at home.', null]] as [$index, $channel, $reason, $outcome, $followUpDays]) {
            $learner = $learners[$index % $learners->count()];
            $task = null;
            if ($followUpDays !== null) {
                $task = (new Task)->forceFill([
                    'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'school_class_id' => $class->id, 'repeat' => TaskRepeat::None->value,
                    'title' => __('records.parents.task_title', ['name' => $learner->first_name, 'reason' => $reason]),
                    'due_on' => now()->addDays($followUpDays)->toDateString(),
                ]);
                $task->save();
                $this->tracker->add($task);
            }

            $contact = (new ParentContact)->forceFill([
                'school_id' => $class->school_id, 'author_id' => $teacher->id, 'learner_id' => $learner->id, 'school_class_id' => $class->id,
                'contacted_on' => now()->subDays(2 + $index)->toDateString(), 'guardian_name' => $learner->guardian_name ?? 'DEMO Parent',
                'channel' => $channel, 'reason' => $reason, 'summary' => 'DEMO: Spoke about '.mb_strtolower($reason).'.', 'outcome' => $outcome,
                'follow_up_on' => $followUpDays !== null ? now()->addDays($followUpDays)->toDateString() : null, 'task_id' => $task?->id,
            ]);
            $contact->save();
            $this->tracker->add($contact);
        }
    }

    /**
     * The school's DEMO science club and football team (made once per school), with members from the class.
     *
     * @param  Collection<int, Learner>  $learners
     */
    private function cocurricular(User $teacher, Collection $learners): void
    {
        foreach ([['DEMO Science Club', 'club', 0], ['DEMO Football', 'sport', 1]] as [$name, $kind, $offset]) {
            $activity = CocurricularActivity::acrossSchools()->where('school_id', $teacher->school_id)->where('name', $name)->first();
            if ($activity === null) {
                $activity = (new CocurricularActivity)->forceFill(['school_id' => $teacher->school_id, 'name' => $name, 'kind' => $kind, 'created_by' => $teacher->id]);
                $activity->save();
                $this->tracker->add($activity);
            }

            foreach ($learners->filter(fn (Learner $learner, int $n) => $n % 4 === $offset)->values() as $n => $learner) {
                if (CocurricularMember::query()->where('activity_id', $activity->id)->where('learner_id', $learner->id)->exists()) {
                    continue;
                }
                (new CocurricularMember)->forceFill(['activity_id' => $activity->id, 'learner_id' => $learner->id, 'role' => $n === 0 ? ($kind === 'sport' ? 'captain' : 'chairperson') : 'member', 'joined_on' => now()->subMonths(4)->toDateString()])->save();

                if ($n === 0) {
                    (new CocurricularAchievement)->forceFill([
                        'activity_id' => $activity->id, 'learner_id' => $learner->id, 'title' => $kind === 'sport' ? 'DEMO: Zone football runners-up' : 'DEMO: Science fair, best project',
                        'level' => $kind === 'sport' ? 'zone' : 'sub_county', 'achieved_on' => now()->subMonth()->toDateString(), 'created_by' => $teacher->id,
                    ])->save();
                }
            }
        }
    }

    /**
     * The school's starter rubrics (added now if missing), and an oral presentation scored with the oral rubric.
     *
     * @param  Collection<int, Learner>  $learners
     */
    private function rubricAssessment(User $teacher, SchoolClass $class, LearningArea $area, Collection $learners): void
    {
        $before = Rubric::acrossSchools()->where('school_id', $class->school_id)->pluck('id')->all();
        ManageRubrics::ensureStarters($class->school_id);
        foreach (Rubric::acrossSchools()->where('school_id', $class->school_id)->whereNotIn('id', $before)->get() as $rubric) {
            $this->tracker->add($rubric);
        }

        $oral = Rubric::acrossSchools()->where('school_id', $class->school_id)->where('starter_key', 'oral')->with('criteria')->first();
        if ($oral === null) {
            return;
        }

        $assessment = (new Assessment)->forceFill([
            'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'created_by' => $teacher->id,
            'school_class_id' => $class->id, 'learning_area_id' => $area->id, 'term_id' => $this->term()?->id,
            'name' => 'DEMO Oral presentation', 'type' => AssessmentType::Project->value, 'scoring' => Scoring::Criteria->value,
            'rubric_id' => $oral->id, 'assessed_on' => DemoBuilder::schoolDay(now()->subDays(4))->toDateString(),
        ]);
        $assessment->save();
        $this->tracker->add($assessment);

        $levels = ['EE', 'ME', 'ME', 'AE', 'ME', 'EE', 'BE', 'ME'];
        foreach ($learners->take(20) as $n => $learner) {
            foreach ($oral->criteria as $c => $criterion) {
                (new AssessmentCriterionLevel)->forceFill([
                    'assessment_id' => $assessment->id, 'learner_id' => $learner->id, 'rubric_criterion_id' => $criterion->id,
                    'level' => $levels[($n + $c) % count($levels)], 'updated_by' => $teacher->id,
                ])->save();
            }
        }
    }

    /**
     * One analysed exam: five questions mapped to DEMO sub-strands, marks per question, the exam's totals, and DEMO
     * insights (codes mapped to names on screen).
     *
     * @param  Collection<int, Learner>  $learners
     */
    private function exam(User $teacher, SchoolClass $class, LearningArea $area, Collection $learners): void
    {
        $subStrands = SubStrand::query()->whereHas('strand', fn ($query) => $query->withoutGlobalScopes()->where('learning_area_id', $area->id))->with(['strand' => fn ($query) => $query->withoutGlobalScopes()])->orderBy('id')->get()->values();
        $spec = [['1', 6, 'DEMO: Add and subtract fractions'], ['2', 8, 'DEMO: Word problem on fractions'], ['3a', 6, 'DEMO: Name the shapes'], ['3b', 10, 'DEMO: Find the perimeter'], ['4', 10, 'DEMO: Interpret a bar graph']];

        $assessment = (new Assessment)->forceFill([
            'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'created_by' => $teacher->id,
            'school_class_id' => $class->id, 'learning_area_id' => $area->id, 'term_id' => $this->term()?->id,
            'name' => 'DEMO Mid-term exam', 'type' => AssessmentType::Exam->value, 'scoring' => Scoring::Marks->value, 'out_of' => 40,
            'assessed_on' => DemoBuilder::schoolDay(now()->subDays(6))->toDateString(),
        ]);
        $assessment->save();
        $this->tracker->add($assessment);

        $analysis = (new ExamAnalysis)->forceFill([
            'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'school_class_id' => $class->id, 'learning_area_id' => $area->id,
            'assessment_id' => $assessment->id, 'name' => 'DEMO Mid-term exam', 'assessed_on' => $assessment->assessed_on,
            'status' => ExamAnalysis::READY, 'threshold_percent' => 50, 'created_by' => $teacher->id, 'papers_deleted_at' => now()->subDays(5),
        ]);
        $analysis->save();
        $this->tracker->add($analysis);

        $questions = [];
        foreach ($spec as $index => [$number, $marks, $text]) {
            $sub = $subStrands[min($index < 2 ? 0 : ($index < 4 ? 2 : 3), max(0, $subStrands->count() - 1))] ?? null;
            $question = (new ExamQuestion)->forceFill([
                'exam_analysis_id' => $analysis->id, 'sort_order' => $index + 1, 'number' => $number, 'marks' => $marks, 'text' => $text,
                'strand_id' => $sub?->strand_id, 'sub_strand_id' => $sub?->id,
            ]);
            $question->save();
            $questions[] = $question;
        }

        // Fractions come out hardest (question 2), shapes easiest: something for the insights to say.
        $shares = [0.55, 0.35, 0.85, 0.6, 0.7];
        foreach ($learners->take(26) as $n => $learner) {
            $ability = 0.45 + (($learner->id * 37) % 60) / 100;
            $total = 0.0;
            foreach ($questions as $q => $question) {
                $mark = max(0, min($question->marks, round($question->marks * min(1, $shares[$q] * $ability * 1.35) * 2) / 2));
                (new ExamQuestionMark)->forceFill(['exam_question_id' => $question->id, 'learner_id' => $learner->id, 'mark' => $mark])->save();
                $total += $mark;
            }
            (new AssessmentMark)->forceFill(['assessment_id' => $assessment->id, 'learner_id' => $learner->id, 'mark' => $total, 'absent' => false, 'updated_by' => $teacher->id])->save();
        }

        $metrics = ExamMetrics::for($analysis->fresh());
        $support = array_slice(array_column($metrics['below'], 'code'), 0, 5);
        $analysis->forceFill([
            'insights_status' => 'ready',
            'insights' => [
                'summary' => 'DEMO: The class did well on shapes and graphs, but found fractions harder, especially the word problem in question 2.',
                'struggles' => ['DEMO: Question 2 (fractions word problem): the lowest facility.', 'DEMO: Fractions overall were below the class\'s other strands.'],
                'misconceptions' => ['DEMO: Possibly adding the denominators together when adding fractions.', 'DEMO: Possibly unsure which operation a word problem needs.'],
                'revision_focus' => ['DEMO: Adding fractions with pictures and fraction strips.', 'DEMO: Underlining the key words in word problems before solving.'],
                'groups' => $support === [] ? [] : [['focus' => 'DEMO: More support in fractions', 'learner_codes' => $support]],
                'written_at' => now()->subDays(4)->toIso8601String(),
            ],
        ])->save();
    }

    /**
     * Termly reports for the class this term: two issued, two approved by the class teacher, the rest drafts with
     * some learning-area comments approved and others still AI drafts.
     *
     * @param  Collection<int, Learner>  $learners
     */
    private function termlyReports(User $teacher, SchoolClass $class, Collection $learners): void
    {
        $term = $this->term();
        $school = School::query()->findOrFail($class->school_id);
        $definition = FormCatalog::find(FormCatalog::TERMLY_REPORT);
        $areas = ReportAreas::areas($class);
        $issuer = $this->issuer($school, $class, $teacher);

        foreach ($learners->take(10) as $n => $learner) {
            $state = $n < 2 ? 'issued' : ($n < 4 ? 'approved' : 'draft');
            $comments = [];
            foreach ($areas as $a => $area) {
                $approved = $state !== 'draft' || ($n + $a) % 3 !== 0;
                $comments[$area['id']] = ['text' => 'DEMO: '.$learner->first_name.' works steadily in '.$area['name'].'. Next: practise a little every day.', 'approved' => $approved, 'drafted' => ! $approved];
            }

            $data = [
                'auto' => [],
                'input' => ['closing_date' => $term?->ends_on?->translatedFormat('j F Y') ?? '', 'opening_date' => 'DEMO: 5 January'],
                'ticks' => ['competencies' => ['communication', 'learning_to_learn'], 'values' => ['respect', 'responsibility']],
                'suggested' => ['competencies' => ['communication'], 'values' => ['respect']],
                'ai' => [
                    'cocurricular' => ['text' => 'DEMO: Takes part in the Science Club.', 'approved' => true, 'drafted' => false],
                    'class_teacher_comment' => ['text' => 'DEMO: '.$learner->first_name.' is a friendly, hard-working member of the class. Keep reading every day.', 'approved' => $state !== 'draft', 'drafted' => $state === 'draft'],
                    'head_comment' => ['text' => 'DEMO: A good term. Keep it up.', 'approved' => $state !== 'draft', 'drafted' => false],
                ],
                'areas' => $comments,
            ];
            if ($state !== 'draft') {
                $data['class_approved'] = ['by' => $class->class_teacher_id ?? $teacher->id, 'at' => now()->subDays(2)->toIso8601String()];
            }
            if ($state === 'issued') {
                $data['auto'] = FormData::auto($definition, $school, $learner, $class, $class->year, $term);
                $data['area_results'] = ReportAreas::snapshot($learner, $class, $class->year, $term);
            }

            $this->document($teacher, $class, $learner, FormCatalog::TERMLY_REPORT, $term, $data, $state === 'issued' ? $issuer : null, 'RPT');
        }
    }

    /**
     * KJSEA (Grade 9) or KPSEA (Grade 6) leaving certificates: one issued, two drafts with AI texts to approve.
     *
     * @param  Collection<int, Learner>  $learners
     */
    private function certificates(User $teacher, SchoolClass $class, Collection $learners, string $formKey): void
    {
        $school = School::query()->findOrFail($class->school_id);
        $definition = FormCatalog::find($formKey);
        $issuer = $this->issuer($school, $class, $teacher);

        foreach ($learners->take(3) as $n => $learner) {
            $issued = $n === 0;
            $text = fn (string $what) => ['text' => 'DEMO: '.$learner->first_name.' '.$what, 'approved' => $issued, 'drafted' => ! $issued];
            $ai = $formKey === FormCatalog::KJSEA
                ? [
                    'pci_citizenship' => $text('took part in the school clean-up and the tree-planting day.'),
                    'pci_health' => $text('led the class health talk on clean water.'),
                    'pci_life_skills' => $text('solves problems calmly and helps others to do the same.'),
                    'pci_social_economic' => $text('ran the class savings table with care.'),
                    'cocurricular' => $text('was chairperson of the Science Club.'),
                ]
                : [
                    'head_report' => $text('communicates clearly and works well with others.'),
                    'behaviour_report' => $text('is respectful and responsible.'),
                    'csl' => $text('joined the community tree-planting project.'),
                ];

            $data = [
                'auto' => $issued ? FormData::auto($definition, $school, $learner, $class, $class->year, null) : [],
                'input' => $formKey === FormCatalog::KPSEA ? ['course_completed' => 'DEMO: Upper primary (Grades 4–6)'] : [],
                'ticks' => ['competencies' => ['communication', 'critical_thinking', 'citizenship'], 'values' => ['respect', 'responsibility', 'integrity']],
                'suggested' => ['competencies' => ['communication', 'critical_thinking'], 'values' => ['respect']],
                'ai' => $ai,
            ];

            $this->document($teacher, $class, $learner, $formKey, null, $data, $issued ? $issuer : null, $definition->numberPrefix);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function document(User $teacher, SchoolClass $class, Learner $learner, string $formKey, ?Term $term, array $data, ?User $issuer, string $prefix): void
    {
        $number = null;
        if ($issuer !== null) {
            $count = FormDocument::acrossSchools()->where('school_id', $class->school_id)->where('form_key', $formKey)->where('year', $class->year)->whereNotNull('issue_number')->count();
            $number = sprintf('%s-%d-%04d', $prefix, $class->year, $count + 1);
        }

        $document = (new FormDocument)->forceFill([
            'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'form_key' => $formKey, 'learner_id' => $learner->id,
            'school_class_id' => $class->id, 'term_id' => $term?->id, 'year' => $class->year,
            'status' => $issuer !== null ? FormDocument::ISSUED : FormDocument::DRAFT, 'version' => 1,
            'issue_number' => $number, 'issued_at' => $issuer !== null ? now()->subDay() : null, 'issued_by' => $issuer?->id,
            'prepared_by' => $teacher->id, 'data' => $data,
        ]);
        $document->save();
        $this->tracker->add($document);
    }

    /**
     * The head of institution: a claimed school's admin, or (teacher mode) the class's owner.
     */
    private function issuer(School $school, SchoolClass $class, User $teacher): User
    {
        if ($school->status === SchoolStatus::Claimed) {
            $admin = User::query()->where('school_id', $school->id)->role(Role::SchoolAdmin->value)->first();
            if ($admin !== null) {
                return $admin;
            }
        }

        return User::query()->find($class->owner_id) ?? $teacher;
    }

    /**
     * This week's TLAR for the class, from Monday to today: most lessons taught with times, one not taught.
     */
    private function tlarWeek(User $teacher, SchoolClass $class): void
    {
        $monday = now()->startOfWeek();
        $slots = TimetableSlot::acrossSchools()->where('school_class_id', $class->id)->get(['day', 'lesson']);

        foreach ($slots as $index => $slot) {
            $date = $monday->copy()->addDays($slot->day - 1);
            if ($slot->day > 5 || $date->isAfter(now()) || TlarEntry::acrossSchools()->where('school_class_id', $class->id)->whereDate('date', $date->toDateString())->where('lesson', $slot->lesson)->exists()) {
                continue;
            }

            $taught = $index % 9 !== 4;
            $start = Carbon::createFromTime(7, 40)->addMinutes(($slot->lesson - 1) * 40);
            $entry = (new TlarEntry)->forceFill([
                'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'school_class_id' => $class->id, 'date' => $date->toDateString(), 'lesson' => $slot->lesson,
                'taught' => $taught, 'time_in' => $taught ? $start->format('H:i') : null, 'time_out' => $taught ? $start->copy()->addMinutes(40)->format('H:i') : null,
                'assignment_given' => $taught ? $index % 3 === 0 : null, 'recorded_by' => $teacher->id,
            ]);
            $entry->save();
            $this->tracker->add($entry);
        }
    }

    /**
     * Three sets of lesson notes in different styles: an AI draft, an edited one, and one shared with colleagues.
     */
    private function lessonNotes(User $teacher, SchoolClass $class, LearningArea $area, bool $full): void
    {
        $sub = SubStrand::query()->whereHas('strand', fn ($query) => $query->withoutGlobalScopes()->where('learning_area_id', $area->id))->orderBy('id')->first();
        $notes = [
            ['DEMO: Adding fractions with the same denominator', ['style' => 'summary', 'language' => 'learners', 'length' => 'short'], true, false],
            ['DEMO: Perimeter of rectangles and squares', ['style' => 'detailed', 'language' => 'teacher', 'length' => 'medium'], false, true],
            ['DEMO: Reading bar graphs', ['style' => 'detailed', 'language' => 'learners', 'length' => 'long'], false, false],
        ];

        foreach ($notes as $index => [$topic, $preferences, $aiDrafted, $shared]) {
            $content = LessonNoteHtml::fromAi([
                'introduction' => 'DEMO notes for '.$topic.'.',
                'sections' => [
                    ['heading' => 'DEMO: Key idea', 'paragraphs' => ['DEMO: A short explanation of the key idea, in language for this grade.'], 'points' => ['DEMO: First point', 'DEMO: Second point'], 'from_material' => $index === 2],
                    ['heading' => 'DEMO: Worked example', 'paragraphs' => ['DEMO: A step-by-step example with a Kenyan context.'], 'points' => [], 'from_material' => false],
                ],
                'examples' => ['DEMO: Sharing a loaf of bread equally.'],
                'activities' => $preferences['style'] === 'detailed' ? ['DEMO: In pairs, measure the classroom door.'] : [],
                'questions' => [['question' => 'DEMO: A practice question?', 'answer' => 'DEMO: Its answer.']],
            ]);

            $note = (new LessonNote)->forceFill([
                'school_id' => $teacher->school_id, 'owner_id' => $teacher->id, 'school_class_id' => $class->id, 'learning_area_id' => $area->id,
                'strand_id' => $sub?->strand_id, 'sub_strand_id' => $sub?->id, 'topic' => $topic,
                'preferences' => LessonNotePreferences::clean($preferences + ['examples' => true, 'activities' => true, 'questions' => true]),
                'content' => $content, 'status' => LessonNote::READY, 'ai_drafted' => $aiDrafted, 'from_material' => $index === 2,
                'material_names' => $index === 2 ? ['DEMO textbook page 42.jpg'] : null, 'materials_deleted_at' => $index === 2 ? now()->subDay() : null,
                'shared' => $shared,
            ]);
            $note->save();
            $this->tracker->add($note);
        }

        if ($full) {
            $teacher->forceFill(['lesson_note_preferences' => LessonNotePreferences::defaults()])->save();
        }
    }

    private function term(): ?Term
    {
        return app(SchoolCalendar::class)->currentTerm()
            ?? Term::query()->whereDate('starts_on', '<=', now()->toDateString())->orderByDesc('starts_on')->first();
    }
}
