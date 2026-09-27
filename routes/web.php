<?php

// routes/web.php
// Every route needs a row in docs/PERMISSIONS.md.

use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\ClaimController;
use App\Http\Controllers\Admin\ConsoleController;
use App\Http\Controllers\Admin\CurriculumController as AdminCurriculumController;
use App\Http\Controllers\Admin\ExtractionController;
use App\Http\Controllers\Admin\FormTemplateController;
use App\Http\Controllers\Admin\KnecDocumentController as AdminKnecDocumentController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\SbaScheduleController;
use App\Http\Controllers\Admin\ScanAccuracyController;
use App\Http\Controllers\Admin\SchoolController;
use App\Http\Controllers\Admin\SchoolMergeController;
use App\Http\Controllers\Admin\SchoolStatusController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BehaviourController;
use App\Http\Controllers\CatController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\CocurricularController;
use App\Http\Controllers\CurriculumController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\FormsController;
use App\Http\Controllers\GradesController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HomeworkController;
use App\Http\Controllers\KnecDocumentController;
use App\Http\Controllers\LearnerController;
use App\Http\Controllers\LearnerDetailsController;
use App\Http\Controllers\LearnerImportController;
use App\Http\Controllers\LearnerMoveController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LessonNoteController;
use App\Http\Controllers\MoreController;
use App\Http\Controllers\ParentLogController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RubricController;
use App\Http\Controllers\SbaController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SchoolClaimController;
use App\Http\Controllers\SchoolMembershipController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SignupController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\DemoController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TlarController;
use App\Http\Controllers\UiKitController;
use App\Support\Forms\FormCatalog;
use Illuminate\Support\Facades\Route;

Route::get('/terms', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');

// The public website: open to everyone, signed in or not.
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
Route::get('/contact/thanks', [ContactController::class, 'thanks'])->name('contact.thanks');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

// "Try the demo": fixed sample data, read-only (nothing on these pages saves).
Route::prefix('demo')->name('demo')->controller(DemoController::class)->group(function () {
    Route::get('/', 'today');
    Route::get('/attendance', 'attendance')->name('.attendance');
    Route::get('/rubric', 'rubric')->name('.rubric');
    Route::get('/progress', 'progress')->name('.progress');
});

// Plain-text health check for hosting monitors; no HTML and no external assets.
Route::get('/up', fn () => response('OK', 200, ['Content-Type' => 'text/plain']))->name('health');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/signup', [SignupController::class, 'create'])->name('signup');
    Route::get('/signup/verify', [SignupController::class, 'showVerify'])->name('signup.verify');

    Route::get('/password/forgot', [PasswordResetController::class, 'create'])->name('password.forgot');
    Route::get('/password/forgot/verify', [PasswordResetController::class, 'showVerify'])->name('password.forgot.verify');
    Route::get('/password/forgot/new', [PasswordResetController::class, 'showNew'])->name('password.forgot.new');

    Route::middleware('throttle:signup')->group(function () {
        Route::post('/password/forgot', [PasswordResetController::class, 'store'])->name('password.forgot.store');
        Route::post('/password/forgot/verify', [PasswordResetController::class, 'verify'])->name('password.forgot.verify.check');
        Route::post('/password/forgot/verify/resend', [PasswordResetController::class, 'resend'])->name('password.forgot.verify.resend');
        Route::post('/password/forgot/new', [PasswordResetController::class, 'update'])->name('password.forgot.update');

        Route::post('/signup', [SignupController::class, 'store'])->name('signup.store');
        Route::post('/signup/verify', [SignupController::class, 'verify'])->name('signup.verify.check');
        Route::post('/signup/verify/resend', [SignupController::class, 'resend'])->name('signup.verify.resend');
        Route::post('/signup/school/join', [SignupController::class, 'join'])->name('signup.school.join');
        Route::post('/signup/school/create', [SignupController::class, 'createSchool'])->name('signup.school.store');
        Route::post('/signup/school/own', [SignupController::class, 'startOnMyOwn'])->name('signup.school.own');
    });

    Route::get('/signup/school', [SignupController::class, 'showSchool'])->name('signup.school');
    Route::get('/signup/school/new', [SignupController::class, 'showCreateSchool'])->name('signup.school.create');
    Route::get('/signup/school/{school}/join', [SignupController::class, 'confirmJoin'])->whereNumber('school')->name('signup.school.confirm');
    Route::get('/signup/school/search', [SignupController::class, 'searchSchools'])
        ->middleware('throttle:signup-search')
        ->name('signup.school.search');
});

// Guests see the TEOS website; signed-in teachers see Today (the super admin goes to the console).
Route::get('/', HomeController::class)->name('home');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/legal/accept', [LegalController::class, 'showAccept'])->name('legal.accept');
    Route::post('/legal/accept', [LegalController::class, 'accept'])->name('legal.accept.store');

    // Only does something in support mode (404 otherwise).
    Route::post('/support/exit', [SupportController::class, 'exit'])->name('support.exit');

    // In-app reminders and reminder settings: always the signed-in user's own.
    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('/reminders/read', [ReminderController::class, 'readAll'])->name('reminders.read-all');
    Route::get('/reminders/settings', [ReminderController::class, 'settings'])->name('reminders.settings');
    Route::put('/reminders/settings', [ReminderController::class, 'updateSettings'])->name('reminders.settings.update');
    Route::get('/reminders/{id}/open', [ReminderController::class, 'open'])->whereUuid('id')->name('reminders.open');

    // Everything that doesn't fit the bottom bar.
    Route::get('/more', MoreController::class)->name('more');

    // How TEOS looks on this device (theme, 3D touches).
    Route::get('/settings', SettingsController::class)->name('settings');

    // A teacher in a personal workspace joins their real school.
    Route::get('/school/join', [SchoolMembershipController::class, 'join'])->name('school.join');
    Route::post('/school/join', [SchoolMembershipController::class, 'storeJoin'])->name('school.join.store');

    Route::middleware('permission:classes.manage-own|classes.manage')->group(function () {
        Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
        Route::get('/classes/create', [ClassController::class, 'create'])->name('classes.create');
        Route::post('/classes', [ClassController::class, 'store'])->name('classes.store');
        Route::get('/classes/{class}/edit', [ClassController::class, 'edit'])->whereNumber('class')->name('classes.edit');
        Route::put('/classes/{class}', [ClassController::class, 'update'])->whereNumber('class')->name('classes.update');
        Route::delete('/classes/{class}', [ClassController::class, 'destroy'])->whereNumber('class')->name('classes.destroy');

        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->whereNumber('assignment')->name('assignments.destroy');

        // The school's own curriculum, added by its teachers.
        Route::get('/curriculum', [CurriculumController::class, 'index'])->name('curriculum.index');
        Route::post('/curriculum', [CurriculumController::class, 'store'])->name('curriculum.store');
        Route::get('/curriculum/template', [CurriculumController::class, 'template'])->name('curriculum.template');
        Route::get('/curriculum/upload', [CurriculumController::class, 'upload'])->name('curriculum.upload');
        Route::post('/curriculum/upload', [CurriculumController::class, 'storeUpload'])->middleware('throttle:curriculum-upload')->name('curriculum.upload.store');
        Route::post('/curriculum/upload/confirm', [CurriculumController::class, 'confirmUpload'])->name('curriculum.upload.confirm');
        Route::delete('/curriculum/upload', [CurriculumController::class, 'cancelUpload'])->name('curriculum.upload.cancel');
        Route::get('/curriculum/{learningArea}', [CurriculumController::class, 'show'])->whereNumber('learningArea')->name('curriculum.show');
        Route::post('/curriculum/{learningArea}/items', [CurriculumController::class, 'storeItem'])->whereNumber('learningArea')->name('curriculum.items.store');
        Route::put('/curriculum/{learningArea}/items', [CurriculumController::class, 'updateItem'])->whereNumber('learningArea')->name('curriculum.items.update');
        Route::delete('/curriculum/{learningArea}/items', [CurriculumController::class, 'destroyItem'])->whereNumber('learningArea')->name('curriculum.items.destroy');
    });

    Route::middleware('permission:learners.manage-own|learners.manage')->group(function () {
        Route::get('/learners', [LearnerController::class, 'index'])->name('learners.index');
        Route::get('/learners/create', [LearnerController::class, 'create'])->name('learners.create');
        Route::post('/learners', [LearnerController::class, 'store'])->name('learners.store');
        Route::get('/learners/{learner}/edit', [LearnerController::class, 'edit'])->whereNumber('learner')->name('learners.edit');
        Route::put('/learners/{learner}', [LearnerController::class, 'update'])->whereNumber('learner')->name('learners.update');
        Route::delete('/learners/{learner}', [LearnerController::class, 'destroy'])->whereNumber('learner')->name('learners.destroy');

        // Many learners at once: paste or upload, check on the review screen, save.
        Route::get('/learners/import', [LearnerImportController::class, 'start'])->name('learners.import');
        Route::delete('/learners/import', [LearnerImportController::class, 'cancel'])->name('learners.import.cancel');
        Route::post('/learners/import/paste', [LearnerImportController::class, 'paste'])->name('learners.import.paste');
        Route::post('/learners/import/upload', [LearnerImportController::class, 'upload'])->middleware('throttle:learner-upload')->name('learners.import.upload');
        Route::get('/learners/import/template', [LearnerImportController::class, 'template'])->name('learners.import.template');
        Route::get('/learners/import/columns', [LearnerImportController::class, 'columns'])->name('learners.import.columns');
        Route::post('/learners/import/columns', [LearnerImportController::class, 'storeColumns'])->name('learners.import.columns.store');
        Route::get('/learners/import/review', [LearnerImportController::class, 'review'])->name('learners.import.review');
        Route::post('/learners/import/swap-names', [LearnerImportController::class, 'swapNames'])->name('learners.import.swap-names');
        Route::post('/learners/import/confirm', [LearnerImportController::class, 'confirm'])->name('learners.import.confirm');

        // The learner record fields (UPI, date of birth…) from Excel or CSV, for learners already in TEOS.
        Route::get('/learners/details', [LearnerDetailsController::class, 'show'])->name('learners.details');
        Route::get('/learners/details/template', [LearnerDetailsController::class, 'template'])->name('learners.details.template');
        Route::post('/learners/details', [LearnerDetailsController::class, 'upload'])->middleware('throttle:learner-upload')->name('learners.details.upload');
        Route::post('/learners/details/confirm', [LearnerDetailsController::class, 'confirm'])->name('learners.details.confirm');
        Route::delete('/learners/details', [LearnerDetailsController::class, 'cancel'])->name('learners.details.cancel');

        Route::get('/learners/move', [LearnerMoveController::class, 'move'])->name('learners.move');
        Route::post('/learners/move', [LearnerMoveController::class, 'storeMove'])->name('learners.move.store');
        Route::get('/learners/promote', [LearnerMoveController::class, 'promote'])->name('learners.promote');
        Route::post('/learners/promote/{class}', [LearnerMoveController::class, 'storePromote'])->whereNumber('class')->name('learners.promote.store');
    });

    // Official KNEC documents for the grades the teacher teaches (another grade's answers 404).
    Route::middleware('permission:knec-documents.view')->group(function () {
        Route::get('/knec-documents', [KnecDocumentController::class, 'index'])->name('knec-documents.index');
        Route::get('/knec-documents/{document}', [KnecDocumentController::class, 'show'])->whereNumber('document')->name('knec-documents.show');
        Route::get('/knec-documents/{document}/file', [KnecDocumentController::class, 'file'])->whereNumber('document')->name('knec-documents.file');
    });

    // Forms (Phase F): certificates, registers and reports filled from TEOS data. Who prepares and who issues: FormAccess.
    Route::middleware('permission:forms.use')->prefix('forms')->name('forms.')->controller(FormsController::class)->group(function () {
        $forms = implode('|', array_map(fn ($definition) => $definition->key, FormCatalog::all()));

        Route::get('/', 'index')->name('index');
        Route::put('/head', 'updateHead')->name('head');

        // The TSC Teacher Lesson Attendance Register, from the timetable (before /{form}: "tlar" is a form key too).
        Route::get('/tlar', [TlarController::class, 'index'])->name('tlar');
        Route::get('/tlar/print', [TlarController::class, 'print'])->name('tlar.print');
        Route::put('/tlar/settings', [TlarController::class, 'settings'])->name('tlar.settings');
        Route::put('/tlar/classes/{class}', [TlarController::class, 'save'])->whereNumber('class')->name('tlar.save');

        Route::post('/documents/{document}/draft', 'draft')->whereNumber('document')->middleware('throttle:scan-upload')->name('document.draft');
        Route::get('/documents/{document}', 'document')->whereNumber('document')->name('document');
        Route::put('/documents/{document}', 'update')->whereNumber('document')->name('document.update');
        Route::post('/documents/{document}/approve', 'approve')->whereNumber('document')->name('document.approve');
        Route::post('/documents/{document}/issue', 'issue')->whereNumber('document')->name('document.issue');
        Route::post('/documents/{document}/correct', 'correct')->whereNumber('document')->name('document.correct');
        Route::get('/documents/{document}/print', 'print')->whereNumber('document')->name('document.print');
        Route::get('/{form}', 'show')->where('form', $forms)->name('show');
        Route::post('/{form}/classes/{class}/draft', 'draftClass')->where('form', $forms)->whereNumber('class')->middleware('throttle:scan-upload')->name('draft-class');
        Route::post('/{form}/classes/{class}/prepare', 'prepareClass')->where('form', $forms)->whereNumber('class')->name('prepare-class');
        Route::post('/{form}/classes/{class}/learners/{learner}/prepare', 'prepareLearner')->where('form', $forms)->whereNumber(['class', 'learner'])->name('prepare-learner');
        Route::get('/{form}/classes/{class}/print', 'printClass')->where('form', $forms)->whereNumber('class')->name('print-class');
    });

    // Lesson notes (Phase F): generated with AI from the curriculum and the teacher's material; private unless shared.
    Route::middleware('permission:lesson-notes.use')->prefix('lesson-notes')->name('lesson-notes.')->controller(LessonNoteController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:scan-upload')->name('store');
        Route::get('/{note}', 'show')->whereNumber('note')->name('show');
        Route::get('/{note}/status', 'status')->whereNumber('note')->name('status');
        Route::put('/{note}', 'update')->whereNumber('note')->name('update');
        Route::delete('/{note}', 'destroy')->whereNumber('note')->name('destroy');
        Route::post('/{note}/again', 'again')->whereNumber('note')->middleware('throttle:scan-upload')->name('again');
        Route::get('/{note}/print', 'print')->whereNumber('note')->name('print');
    });

    // Termly reports (Phase F): each subject teacher's comments for their learning area (ReportAreas::canComment).
    Route::middleware('permission:forms.use')->prefix('reports')->name('reports.')->controller(ReportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/classes/{class}/areas/{area}', 'comments')->whereNumber(['class', 'area'])->name('comments');
        Route::put('/classes/{class}/areas/{area}', 'save')->whereNumber(['class', 'area'])->name('comments.update');
        Route::post('/classes/{class}/areas/{area}/draft', 'draft')->whereNumber(['class', 'area'])->middleware('throttle:scan-upload')->name('comments.draft');
    });

    // Classroom records (Phase F): homework, behaviour, parent log, co-curricular. Behaviour and parent contacts are
    // restricted to their author, the class teacher and school admins (RecordAccess).
    Route::middleware('permission:records.use')->group(function () {
        Route::get('/homework', [HomeworkController::class, 'index'])->name('homework.index');
        Route::post('/homework', [HomeworkController::class, 'store'])->name('homework.store');
        Route::get('/homework/{homework}', [HomeworkController::class, 'show'])->whereNumber('homework')->name('homework.show');
        Route::put('/homework/{homework}/missed', [HomeworkController::class, 'updateMisses'])->whereNumber('homework')->name('homework.misses');
        Route::delete('/homework/{homework}', [HomeworkController::class, 'destroy'])->whereNumber('homework')->name('homework.destroy');

        Route::get('/behaviour', [BehaviourController::class, 'index'])->name('behaviour.index');
        Route::get('/behaviour/learners/{learner}', [BehaviourController::class, 'learner'])->whereNumber('learner')->name('behaviour.learner');
        Route::post('/behaviour/learners/{learner}', [BehaviourController::class, 'store'])->whereNumber('learner')->name('behaviour.store');
        Route::delete('/behaviour/{entry}', [BehaviourController::class, 'destroy'])->whereNumber('entry')->name('behaviour.destroy');

        Route::get('/parent-log', [ParentLogController::class, 'index'])->name('parent-log.index');
        Route::get('/parent-log/learners/{learner}', [ParentLogController::class, 'learner'])->whereNumber('learner')->name('parent-log.learner');
        Route::post('/parent-log/learners/{learner}', [ParentLogController::class, 'store'])->whereNumber('learner')->name('parent-log.store');
        Route::delete('/parent-log/{contact}', [ParentLogController::class, 'destroy'])->whereNumber('contact')->name('parent-log.destroy');

        Route::get('/cocurricular', [CocurricularController::class, 'index'])->name('cocurricular.index');
        Route::post('/cocurricular', [CocurricularController::class, 'store'])->name('cocurricular.store');
        Route::get('/cocurricular/{activity}', [CocurricularController::class, 'show'])->whereNumber('activity')->name('cocurricular.show');
        Route::post('/cocurricular/{activity}/members', [CocurricularController::class, 'addMembers'])->whereNumber('activity')->name('cocurricular.members');
        Route::delete('/cocurricular/members/{member}', [CocurricularController::class, 'removeMember'])->whereNumber('member')->name('cocurricular.members.destroy');
        Route::post('/cocurricular/{activity}/achievements', [CocurricularController::class, 'addAchievement'])->whereNumber('activity')->name('cocurricular.achievements');
    });

    // A page image of an official form template (blank; the print background). FormsController checks forms.use or the super admin.
    Route::get('/form-templates/{template}/pages/{page}', [FormsController::class, 'templatePage'])->whereNumber(['template', 'page'])->name('forms.template-page');

    // The teacher's own timetable.
    Route::middleware('permission:timetable.own')->group(function () {
        Route::get('/timetable', [TimetableController::class, 'today'])->name('timetable.today');
        Route::get('/timetable/week', [TimetableController::class, 'week'])->name('timetable.week');
        Route::get('/timetable/edit', [TimetableController::class, 'edit'])->name('timetable.edit');
        Route::put('/timetable/days/{day}', [TimetableController::class, 'updateDay'])->whereNumber('day')->name('timetable.days.update');
        Route::post('/timetable/days/{day}/copy', [TimetableController::class, 'copyDay'])->whereNumber('day')->name('timetable.days.copy');
    });

    // Assessments: create in seconds, enter marks or rubric levels, results worked out (AssessmentPolicy).
    Route::middleware('permission:assessments.manage')->group(function () {
        Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.index');
        Route::get('/assessments/create', [AssessmentController::class, 'create'])->name('assessments.create');
        Route::post('/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
        Route::get('/assessments/settings', [AssessmentController::class, 'settings'])->name('assessments.settings');
        Route::put('/assessments/settings', [AssessmentController::class, 'updateSettings'])->name('assessments.settings.update');
        Route::get('/assessments/{assessment}', [AssessmentController::class, 'show'])->whereNumber('assessment')->name('assessments.show');
        Route::put('/assessments/{assessment}', [AssessmentController::class, 'update'])->whereNumber('assessment')->name('assessments.update');
        Route::delete('/assessments/{assessment}', [AssessmentController::class, 'destroy'])->whereNumber('assessment')->name('assessments.destroy');
        Route::get('/assessments/{assessment}/edit', [AssessmentController::class, 'edit'])->whereNumber('assessment')->name('assessments.edit');
        Route::put('/assessments/{assessment}/marks', [AssessmentController::class, 'saveMarks'])->whereNumber('assessment')->name('assessments.marks.update');
        Route::put('/assessments/{assessment}/levels', [AssessmentController::class, 'saveLevels'])->whereNumber('assessment')->name('assessments.levels.update');
        Route::get('/assessments/{assessment}/results', [AssessmentController::class, 'results'])->whereNumber('assessment')->name('assessments.results');
        Route::get('/assessments/{assessment}/fill', [AssessmentController::class, 'fill'])->whereNumber('assessment')->name('assessments.fill');
        Route::put('/assessments/{assessment}/criteria', [AssessmentController::class, 'saveCriterion'])->whereNumber('assessment')->name('assessments.criteria.update');

        // The performance tracker: exams read into questions, marks per question, metrics by TEOS, AI insights.
        Route::controller(ExamController::class)->prefix('performance')->name('exams.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->middleware('throttle:scan-upload')->name('store');
            Route::get('/{exam}', 'show')->whereNumber('exam')->name('show');
            Route::get('/{exam}/status', 'status')->whereNumber('exam')->name('status');
            Route::get('/{exam}/questions', 'questions')->whereNumber('exam')->name('questions');
            Route::put('/{exam}/questions', 'saveQuestions')->whereNumber('exam')->name('questions.update');
            Route::get('/{exam}/marks', 'marks')->whereNumber('exam')->name('marks');
            Route::put('/{exam}/marks', 'saveMarks')->whereNumber('exam')->name('marks.update');
            Route::put('/{exam}/threshold', 'threshold')->whereNumber('exam')->name('threshold');
            Route::post('/{exam}/insights', 'insights')->whereNumber('exam')->middleware('throttle:scan-upload')->name('insights');
            Route::delete('/{exam}', 'destroy')->whereNumber('exam')->name('destroy');
            Route::get('/{exam}/print', 'print')->whereNumber('exam')->name('print');
        });

        // CATs: assessments of type CAT, with a quick-create preset (marks, then enter or scan them).
        Route::get('/cats', [CatController::class, 'index'])->name('cats.index');
        Route::post('/cats', [CatController::class, 'store'])->name('cats.store');

        Route::controller(RubricController::class)->prefix('rubrics')->name('rubrics.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/draft', 'draft')->middleware('throttle:scan-upload')->name('draft');
            Route::get('/{rubric}', 'edit')->whereNumber('rubric')->name('edit');
            Route::get('/{rubric}/status', 'status')->whereNumber('rubric')->name('status');
            Route::put('/{rubric}', 'update')->whereNumber('rubric')->name('update');
            Route::delete('/{rubric}', 'destroy')->whereNumber('rubric')->name('destroy');
            Route::get('/{rubric}/print', 'print')->whereNumber('rubric')->name('print');
        });
        // The SBA tracker: a card per KNEC schedule entry, class and learning area, following the circular.
        Route::get('/sba', [SbaController::class, 'index'])->name('sba.index');
        Route::get('/sba/links', [SbaController::class, 'links'])->name('sba.links');
        Route::put('/sba/links', [SbaController::class, 'saveLinks'])->name('sba.links.update');
        Route::get('/sba/{entry}/{class}', [SbaController::class, 'show'])->whereNumber(['entry', 'class'])->name('sba.show');
        Route::get('/sba/{entry}/{class}/keying-sheet', [SbaController::class, 'keyingSheet'])->whereNumber(['entry', 'class'])->name('sba.keying-sheet');
        Route::get('/sba/{entry}/{class}/export', [SbaController::class, 'export'])->whereNumber(['entry', 'class'])->name('sba.export');
        Route::put('/sba/{entry}/{class}/uploaded', [SbaController::class, 'markUploaded'])->whereNumber(['entry', 'class'])->name('sba.uploaded');
        Route::delete('/sba/{entry}/{class}/uploaded', [SbaController::class, 'unmarkUploaded'])->whereNumber(['entry', 'class'])->name('sba.uploaded.destroy');
        Route::put('/sba/{entry}/{class}/link', [SbaController::class, 'link'])->whereNumber(['entry', 'class'])->name('sba.link');
        // Evidence photos on an SBA assessment (school-only, private disk, kept until deleted).
        Route::get('/assessments/{assessment}/evidence', [EvidenceController::class, 'index'])->whereNumber('assessment')->name('assessments.evidence');
        Route::post('/assessments/{assessment}/evidence', [EvidenceController::class, 'store'])->whereNumber('assessment')->middleware('throttle:scan-upload')->name('assessments.evidence.store');
        Route::get('/evidence/{evidence}', [EvidenceController::class, 'show'])->whereNumber('evidence')->name('evidence.show');
        Route::delete('/evidence/{evidence}', [EvidenceController::class, 'destroy'])->whereNumber('evidence')->name('evidence.destroy');
        Route::get('/progress', [ProgressController::class, 'index'])->name('progress.index');
        Route::get('/progress/learners/{learner}', [ProgressController::class, 'learner'])->whereNumber('learner')->name('progress.learner');
        Route::get('/progress/learners/{learner}/print', [ProgressController::class, 'print'])->whereNumber('learner')->name('progress.print');
        Route::post('/assessments/{assessment}/upload', [AssessmentController::class, 'upload'])->whereNumber('assessment')->middleware('throttle:learner-upload')->name('assessments.upload');
    });

    // Daily registers: the class teacher and the class's teachers mark them (AttendanceRegisterPolicy).
    Route::middleware('permission:attendance.mark')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/{class}', [AttendanceController::class, 'show'])->whereNumber('class')->name('attendance.show');
        Route::put('/attendance/{class}', [AttendanceController::class, 'update'])->whereNumber('class')->name('attendance.update');
        Route::get('/attendance/{class}/summary', [AttendanceController::class, 'summary'])->whereNumber('class')->name('attendance.summary');
        Route::get('/attendance/{class}/print', [AttendanceController::class, 'print'])->whereNumber('class')->name('attendance.print');
        Route::get('/attendance/{class}/export', [AttendanceController::class, 'export'])->whereNumber('class')->name('attendance.export');
    });

    // The teacher's own planner (tasks are private: TaskPolicy).
    Route::middleware('permission:planner.own')->group(function () {
        Route::get('/planner', [PlannerController::class, 'index'])->name('planner.index');
        Route::get('/planner/week', [PlannerController::class, 'week'])->name('planner.week');
        Route::post('/planner/tasks', [PlannerController::class, 'store'])->name('planner.tasks.store');
        Route::get('/planner/tasks/{task}/edit', [PlannerController::class, 'edit'])->whereNumber('task')->name('planner.tasks.edit');
        Route::put('/planner/tasks/{task}', [PlannerController::class, 'update'])->whereNumber('task')->name('planner.tasks.update');
        Route::delete('/planner/tasks/{task}', [PlannerController::class, 'destroy'])->whereNumber('task')->name('planner.tasks.destroy');
        Route::post('/planner/tasks/{task}/toggle', [PlannerController::class, 'toggle'])->whereNumber('task')->name('planner.tasks.toggle');
    });

    // The school day (lesson times), shared by the school; who may change it is decided by SaveSchoolDay::allowed().
    Route::middleware('permission:school-day.manage')->group(function () {
        Route::get('/school-day', [TimetableController::class, 'schoolDay'])->name('school-day.edit');
        Route::put('/school-day', [TimetableController::class, 'updateSchoolDay'])->name('school-day.update');

        // The grades the school uses (SaveGrades::school, same rule as the school day) and the teacher's own.
        Route::get('/grades', [GradesController::class, 'edit'])->name('grades.edit');
        Route::put('/grades', [GradesController::class, 'update'])->name('grades.update');
        Route::put('/grades/mine', [GradesController::class, 'updateMine'])->name('grades.mine.update');
    });

    // Photograph -> AI reads -> teacher reviews -> save. Each scan is private to its teacher (ScanPolicy).
    Route::middleware('permission:scans.use')->group(function () {
        Route::get('/scans', [ScanController::class, 'index'])->name('scans.index');
        Route::get('/scans/create', [ScanController::class, 'create'])->name('scans.create');
        Route::post('/scans', [ScanController::class, 'store'])->middleware('throttle:scan-upload')->name('scans.store');
        Route::get('/scans/{scan}', [ScanController::class, 'show'])->whereNumber('scan')->name('scans.show');
        Route::delete('/scans/{scan}', [ScanController::class, 'destroy'])->whereNumber('scan')->name('scans.destroy');
        Route::get('/scans/{scan}/status', [ScanController::class, 'status'])->whereNumber('scan')->name('scans.status');
        Route::post('/scans/{scan}/confirm', [ScanController::class, 'confirm'])->whereNumber('scan')->name('scans.confirm');
        Route::post('/scans/{scan}/retry', [ScanController::class, 'retry'])->whereNumber('scan')->middleware('throttle:scan-upload')->name('scans.retry');
    });

    Route::middleware('permission:school.members.approve')->group(function () {
        Route::get('/school/join-requests', [SchoolMembershipController::class, 'requests'])->name('school.join-requests');
        Route::post('/school/join-requests/{joinRequest}/approve', [SchoolMembershipController::class, 'approve'])->whereNumber('joinRequest')->name('school.join-requests.approve');
        Route::post('/school/join-requests/{joinRequest}/decline', [SchoolMembershipController::class, 'decline'])->whereNumber('joinRequest')->name('school.join-requests.decline');
    });

    Route::middleware('permission:schools.request-claim')->group(function () {
        Route::get('/school/claim', [SchoolClaimController::class, 'create'])->name('school.claim');
        Route::post('/school/claim', [SchoolClaimController::class, 'store'])->name('school.claim.store');
        Route::post('/school/claim/{claim}/cancel', [SchoolClaimController::class, 'cancel'])->whereNumber('claim')->name('school.claim.cancel');
    });

    // Super admin console. Each route checks its own permission.
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', ConsoleController::class)->middleware('permission:admin.console')->name('home');
        Route::get('/scan-accuracy', ScanAccuracyController::class)->middleware('permission:admin.console')->name('scan-accuracy');
        Route::get('/messages', [MessageController::class, 'index'])->middleware('permission:admin.console')->name('messages.index');
        Route::get('/messages/{message}', [MessageController::class, 'show'])->middleware('permission:admin.console')->whereNumber('message')->name('messages.show');

        Route::middleware('permission:calendar.manage')->group(function () {
            Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
            Route::get('/calendar/create', [CalendarController::class, 'create'])->name('calendar.create');
            Route::post('/calendar', [CalendarController::class, 'store'])->name('calendar.store');
            Route::get('/calendar/{year}/edit', [CalendarController::class, 'edit'])->whereNumber('year')->name('calendar.edit');
            Route::put('/calendar/{year}', [CalendarController::class, 'update'])->whereNumber('year')->name('calendar.update');
        });

        // KNEC's SBA schedule (entries typed from a circular or saved from an extraction's review).
        Route::middleware('permission:sba.deadlines.manage')->group(function () {
            Route::get('/sba-schedule', [SbaScheduleController::class, 'index'])->name('sba-schedule.index');
            Route::get('/sba-schedule/create', [SbaScheduleController::class, 'create'])->name('sba-schedule.create');
            Route::post('/sba-schedule', [SbaScheduleController::class, 'store'])->name('sba-schedule.store');
            Route::get('/sba-schedule/{entry}/edit', [SbaScheduleController::class, 'edit'])->whereNumber('entry')->name('sba-schedule.edit');
            Route::put('/sba-schedule/{entry}', [SbaScheduleController::class, 'update'])->whereNumber('entry')->name('sba-schedule.update');
            Route::delete('/sba-schedule/{entry}', [SbaScheduleController::class, 'destroy'])->whereNumber('entry')->name('sba-schedule.destroy');
        });

        // Official form templates: upload, detect fields (AI), map, switch on (super admin only).
        Route::middleware('permission:form-templates.manage')->group(function () {
            Route::get('/form-templates', [FormTemplateController::class, 'index'])->name('form-templates.index');
            Route::post('/form-templates', [FormTemplateController::class, 'store'])->name('form-templates.store');
            Route::get('/form-templates/{template}', [FormTemplateController::class, 'show'])->whereNumber('template')->name('form-templates.show');
            Route::get('/form-templates/{template}/status', [FormTemplateController::class, 'status'])->whereNumber('template')->name('form-templates.status');
            Route::post('/form-templates/{template}/detect', [FormTemplateController::class, 'detect'])->whereNumber('template')->middleware('throttle:scan-upload')->name('form-templates.detect');
            Route::put('/form-templates/{template}/mapping', [FormTemplateController::class, 'map'])->whereNumber('template')->name('form-templates.map');
            Route::delete('/form-templates/{template}', [FormTemplateController::class, 'destroy'])->whereNumber('template')->name('form-templates.destroy');
        });

        // Official KNEC documents, and "Extract SBA schedule" on a circular (super admin only).
        Route::middleware('permission:knec-documents.manage')->group(function () {
            Route::get('/knec-documents', [AdminKnecDocumentController::class, 'index'])->name('knec-documents.index');
            Route::get('/knec-documents/create', [AdminKnecDocumentController::class, 'create'])->name('knec-documents.create');
            Route::post('/knec-documents', [AdminKnecDocumentController::class, 'store'])->name('knec-documents.store');
            Route::get('/knec-documents/{document}', [AdminKnecDocumentController::class, 'show'])->whereNumber('document')->name('knec-documents.show');
            Route::get('/knec-documents/{document}/edit', [AdminKnecDocumentController::class, 'edit'])->whereNumber('document')->name('knec-documents.edit');
            Route::put('/knec-documents/{document}', [AdminKnecDocumentController::class, 'update'])->whereNumber('document')->name('knec-documents.update');
            Route::delete('/knec-documents/{document}', [AdminKnecDocumentController::class, 'destroy'])->whereNumber('document')->name('knec-documents.destroy');
            Route::get('/knec-documents/{document}/file', [AdminKnecDocumentController::class, 'file'])->whereNumber('document')->name('knec-documents.file');
            Route::post('/knec-documents/{document}/extract', [ExtractionController::class, 'store'])->whereNumber('document')->middleware('throttle:scan-upload')->name('knec-documents.extract');
            Route::get('/extractions/{extraction}', [ExtractionController::class, 'show'])->whereNumber('extraction')->name('extractions.show');
            Route::get('/extractions/{extraction}/status', [ExtractionController::class, 'status'])->whereNumber('extraction')->name('extractions.status');
            Route::post('/extractions/{extraction}/confirm', [ExtractionController::class, 'confirm'])->whereNumber('extraction')->name('extractions.confirm');
            Route::post('/extractions/{extraction}/retry', [ExtractionController::class, 'retry'])->whereNumber('extraction')->middleware('throttle:scan-upload')->name('extractions.retry');
            Route::delete('/extractions/{extraction}', [ExtractionController::class, 'destroy'])->whereNumber('extraction')->name('extractions.destroy');
        });

        Route::middleware('permission:curriculum.manage')->group(function () {
            Route::get('/curriculum', [AdminCurriculumController::class, 'index'])->name('curriculum.index');
            Route::post('/curriculum', [AdminCurriculumController::class, 'store'])->name('curriculum.store');
            Route::get('/curriculum/{area}', [AdminCurriculumController::class, 'show'])->whereNumber('area')->name('curriculum.show');
            Route::post('/curriculum/{area}/items', [AdminCurriculumController::class, 'storeItem'])->whereNumber('area')->name('curriculum.items.store');
            Route::put('/curriculum/{area}/items', [AdminCurriculumController::class, 'updateItem'])->whereNumber('area')->name('curriculum.items.update');
        });

        Route::middleware('permission:schools.view-any')->group(function () {
            Route::get('/schools', [SchoolController::class, 'index'])->name('schools.index');
            Route::get('/schools/{school}', [SchoolController::class, 'show'])->whereNumber('school')->name('schools.show');
        });

        Route::middleware('permission:schools.change-status')->group(function () {
            Route::get('/schools/{school}/suspend', [SchoolStatusController::class, 'confirmSuspend'])->whereNumber('school')->name('schools.suspend.confirm');
            Route::post('/schools/{school}/suspend', [SchoolStatusController::class, 'suspend'])->whereNumber('school')->name('schools.suspend');
            Route::post('/schools/{school}/unsuspend', [SchoolStatusController::class, 'unsuspend'])->whereNumber('school')->name('schools.unsuspend');
        });

        Route::middleware('permission:schools.approve-claims')->group(function () {
            Route::get('/claims', [ClaimController::class, 'index'])->name('claims.index');
            Route::get('/claims/{claim}', [ClaimController::class, 'show'])->whereNumber('claim')->name('claims.show');
            Route::post('/claims/{claim}/approve', [ClaimController::class, 'approve'])->whereNumber('claim')->name('claims.approve');
            Route::post('/claims/{claim}/reject', [ClaimController::class, 'reject'])->whereNumber('claim')->name('claims.reject');
        });

        Route::middleware('permission:schools.merge')->group(function () {
            Route::get('/schools/{school}/merge/{into}', [SchoolMergeController::class, 'preview'])->whereNumber(['school', 'into'])->name('schools.merge');
            Route::post('/schools/{school}/merge/{into}', [SchoolMergeController::class, 'merge'])->whereNumber(['school', 'into'])->name('schools.merge.store');
        });

        Route::middleware('permission:support.impersonate')->group(function () {
            Route::get('/users/{user}/support', [SupportController::class, 'confirm'])->whereNumber('user')->name('support.confirm');
            Route::post('/users/{user}/support', [SupportController::class, 'start'])->whereNumber('user')->name('support.start');
        });

        Route::post('/schools/{school}/plan', [SchoolStatusController::class, 'plan'])
            ->middleware('permission:schools.change-plan')
            ->whereNumber('school')
            ->name('schools.plan');
    });

    Route::get('/password/change', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])->name('password.change.update');
});

Route::middleware('local.only')
    ->prefix('ui-kit')
    ->name('ui-kit.')
    ->controller(UiKitController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/demo-save', 'demoSave')->name('demo-save');
        Route::get('/errors/{code}', 'errorPage')->whereNumber('code')->name('error-page');
    });
