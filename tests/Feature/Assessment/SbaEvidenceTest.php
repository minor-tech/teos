<?php

// tests/Feature/Assessment/SbaEvidenceTest.php

namespace Tests\Feature\Assessment;

use App\Enums\Role;
use App\Models\Assessment;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SbaEvidence;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Evidence photos on an SBA assessment: private disk, school-only, same photo rules as scans, never pruned.
 */
class SbaEvidenceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /**
     * @return array{Assessment, Learner}
     */
    private function sbaAssessment(): array
    {
        $teacher = auth()->user();
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => now()->year])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();
        $area = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => 7, 'name' => 'Test Area', 'created_by' => $teacher->id]);
        $area->save();
        $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => '0001', 'first_name' => 'Amani', 'last_name' => 'Otieno', 'gender' => 'female'])->assertOk();
        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$area->id]])->assertOk();
        $this->postJson(route('assessments.store'), ['subject' => $class->id.'-'.$area->id, 'name' => 'SBA 1', 'type' => 'sba', 'assessed_on' => now()->toDateString(), 'scoring' => 'marks', 'out_of' => 20])->assertOk();

        return [Assessment::acrossSchools()->latest('id')->firstOrFail(), Learner::acrossSchools()->sole()];
    }

    private function switchTo(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->signIn($user);
    }

    public function test_a_teacher_keeps_photos_of_work_on_an_sba_assessment(): void
    {
        $this->signInAsTeacher();
        [$assessment, $amani] = $this->sbaAssessment();

        $this->get(route('assessments.show', $assessment))->assertSee(route('assessments.evidence', $assessment));
        $this->get(route('assessments.evidence', $assessment))->assertOk()->assertSee(__('sba.evidence.none'));

        $this->post(route('assessments.evidence.store', $assessment), [
            'photos' => [UploadedFile::fake()->image('work-1.jpg', 2400, 3200), UploadedFile::fake()->image('work-2.png', 800, 600)],
            'learner_id' => $amani->id,
            'caption' => 'Project model',
        ], ['Accept' => 'application/json'])->assertOk()->assertJson(['message' => trans_choice('sba.evidence.added', 2, ['count' => 2])]);

        $photos = SbaEvidence::query()->orderBy('id')->get();
        $this->assertCount(2, $photos);
        $this->assertSame([$amani->id, 'Project model', $assessment->owner_id], [$photos[0]->learner_id, $photos[0]->caption, $photos[0]->owner_id]);
        $this->assertStringStartsWith('sba-evidence/'.$assessment->school_id.'/', $photos[0]->path);
        Storage::disk('local')->assertExists($photos[0]->path);

        // Shrunk like scan photos (1600px on the longest side).
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($photos[0]->path));
        $this->assertSame(1600, max($width, $height));

        $this->get(route('assessments.evidence', $assessment))->assertSee(route('evidence.show', $photos[0]))->assertSee('Amani Otieno');
        $this->get(route('evidence.show', $photos[0]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        // Kept: the scan pruning never touches evidence.
        $this->travel(30)->days();
        $this->artisan('teos:prune-scans')->assertSuccessful();
        Storage::disk('local')->assertExists($photos[0]->path);

        $this->deleteJson(route('evidence.destroy', $photos[0]))->assertOk();
        Storage::disk('local')->assertMissing($photos[0]->path);
        $this->assertSame(1, SbaEvidence::query()->count());
    }

    public function test_only_photos_of_the_class_are_accepted(): void
    {
        $this->signInAsTeacher();
        [$assessment] = $this->sbaAssessment();

        $this->postJson(route('assessments.evidence.store', $assessment), ['photos' => []])->assertJsonValidationErrors('photos');
        $this->post(route('assessments.evidence.store', $assessment), ['photos' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]], ['Accept' => 'application/json'])->assertJsonValidationErrors('photos.0');
        $this->post(route('assessments.evidence.store', $assessment), ['photos' => [UploadedFile::fake()->image('a.jpg')], 'learner_id' => 999999], ['Accept' => 'application/json'])->assertJsonValidationErrors('learner_id');
        $this->assertSame(0, SbaEvidence::query()->count());
    }

    public function test_evidence_stays_in_the_school(): void
    {
        $teacher = $this->signInAsTeacher();
        [$assessment] = $this->sbaAssessment();
        $this->post(route('assessments.evidence.store', $assessment), ['photos' => [UploadedFile::fake()->image('a.jpg')]], ['Accept' => 'application/json'])->assertOk();
        $photo = SbaEvidence::query()->sole();

        // Another school: not found.
        $this->switchTo($this->userWithRole(Role::Teacher));
        $this->get(route('evidence.show', $photo))->assertNotFound();
        $this->get(route('assessments.evidence', $assessment))->assertNotFound();

        // A colleague in a teacher-mode school doesn't see another teacher's own records at all.
        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $teacher->school_id]));
        $this->get(route('evidence.show', $photo))->assertNotFound();
        $this->deleteJson(route('evidence.destroy', $photo))->assertNotFound();

        // Deleting the assessment deletes its photos.
        $this->switchTo($teacher);
        $this->deleteJson(route('assessments.destroy', $assessment))->assertOk();
        $this->assertSame(0, SbaEvidence::acrossSchools()->count());
        Storage::disk('local')->assertMissing($photo->path);
    }
}
