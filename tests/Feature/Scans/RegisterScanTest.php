<?php

// tests/Feature/Scans/RegisterScanTest.php

namespace Tests\Feature\Scans;

use App\Enums\Role;
use App\Enums\ScanStatus;
use App\Models\AttendanceMark;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * A photo of a paper register -> the day's marks, matched to the class and reviewed before saving.
 * The AI is faked; the class list is never sent to it.
 */
class RegisterScanTest extends TestCase
{
    public function test_a_paper_register_becomes_the_days_marks_after_review(): void
    {
        Storage::fake('local');
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key']);
        $this->travelTo(Carbon::parse('2026-09-28 09:00'));
        $this->signInAsTeacher();

        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->sole();
        foreach ([['0457', 'Amani', 'Otieno'], ['0458', 'Brian', 'Kiprop'], ['0459', 'Chebet', 'Wanjiru']] as [$adm, $first, $last]) {
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => $adm, 'first_name' => $first, 'last_name' => $last, 'gender' => 'male'])->assertOk();
        }
        [$amani, $brian, $chebet] = Learner::acrossSchools()->orderBy('id')->get()->all();

        Http::fake(['https://api.anthropic.com/v1/messages' => Http::response([
            'type' => 'message', 'model' => 'claude-opus-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 800, 'output_tokens' => 200],
            'content' => [['type' => 'text', 'text' => json_encode(['note' => '', 'learners' => [
                ['admission_number' => '457', 'name' => 'Amani Otieno', 'mark' => 'present', 'unsure' => false],   // matched by number (leading zero)
                ['admission_number' => '', 'name' => 'KIPROP Brian', 'mark' => 'absent', 'unsure' => false],     // matched by name
                ['admission_number' => '9999', 'name' => 'Someone Else', 'mark' => 'late', 'unsure' => false],   // no such learner
            ]])]],
        ])]);

        $this->get(route('scans.create', ['kind' => 'register', 'class' => $class->id]))->assertOk()->assertSee(__('scans.register_day'));

        $photo = tempnam(sys_get_temp_dir(), 'teos').'.jpg';
        copy(base_path('tests/Fixtures/scans/class-list-typed.jpg'), $photo);
        $this->post(route('scans.store'), [
            'kind' => 'register', 'class_id' => $class->id, 'date' => '2026-09-28',
            'photos' => [new UploadedFile($photo, 'register.jpg', 'image/jpeg', null, true)],
        ], ['Accept' => 'application/json'])->assertOk();

        $scan = Scan::acrossSchools()->sole();
        $this->assertSame(ScanStatus::Ready, $scan->status);
        Http::assertSent(fn (Request $request) => str_contains($request->data()['messages'][0]['content'][1]['text'], 'day 28')
            && ! str_contains(json_encode($request->data()), 'Chebet'));

        $this->get(route('scans.show', $scan))->assertOk()
            ->assertSee(__('scans.unmatched', ['names' => '9999 Someone Else']))
            ->assertSee('Chebet Wanjiru')
            ->assertSee('is-doubtful', false);

        // Chebet wasn't on the photo: the teacher sets her mark before saving.
        $this->postJson(route('scans.confirm', $scan), ['rows' => [
            ['learner_id' => $amani->id, 'status' => 'present', 'include' => '1'],
            ['learner_id' => $brian->id, 'status' => 'absent', 'include' => '1'],
            ['learner_id' => $chebet->id, 'status' => 'excused', 'include' => '1'],
        ]])->assertOk()->assertJson(['redirect' => route('attendance.index')]);

        $this->assertSame(
            [$amani->id => 'present', $brian->id => 'absent', $chebet->id => 'excused'],
            AttendanceMark::query()->get()->mapWithKeys(fn ($mark) => [$mark->learner_id => $mark->status->value])->sortKeys()->all(),
        );
        $this->assertSame(ScanStatus::Saved, $scan->fresh()->status);
    }

    public function test_a_paper_register_can_be_for_a_learning_area_register_the_teacher_keeps(): void
    {
        Storage::fake('local');
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key']);
        Http::fake(['https://api.anthropic.com/v1/messages' => Http::response([
            'type' => 'message', 'model' => 'claude-opus-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
            'content' => [['type' => 'text', 'text' => json_encode(['note' => '', 'learners' => []])]],
        ])]);
        $this->travelTo(Carbon::parse('2026-09-28 09:00'));
        $teacher = $this->signInAsTeacher();
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->sole();
        $maths = tap(new LearningArea)->forceFill(['school_id' => $class->school_id, 'grade' => 7, 'name' => 'Mathematics']);
        $maths->save();
        $science = tap(new LearningArea)->forceFill(['school_id' => $class->school_id, 'grade' => 7, 'name' => 'Integrated Science']);
        $science->save();
        (new TeachingAssignment)->forceFill(['school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'teacher_id' => $teacher->id, 'school_class_id' => $class->id, 'learning_area_id' => $maths->id])->save();

        // The form lists the teacher's registers: the Class register and Mathematics, not Integrated Science.
        $this->get(route('scans.create', ['kind' => 'register', 'class' => $class->id, 'area' => $maths->id]))->assertOk()
            ->assertSee(__('attendance.which_register'))
            ->assertSee('value="'.$class->id.':'.$maths->id.'"', false)
            ->assertDontSee('Integrated Science');

        $send = fn (string $key) => $this->post(route('scans.store'), [
            'kind' => 'register', 'class_id' => $key, 'date' => '2026-09-28', 'photos' => [UploadedFile::fake()->image('register.jpg')],
        ], ['Accept' => 'application/json']);

        $send($class->id.':'.$maths->id)->assertOk();
        $this->assertSame(['class_id' => $class->id, 'area_id' => $maths->id, 'date' => '2026-09-28'], Scan::acrossSchools()->sole()->context);

        // A colleague's learning-area register is refused.
        $colleague = $this->userWithRole(Role::Teacher, ['school_id' => $class->school_id]);
        (new TeachingAssignment)->forceFill(['school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'teacher_id' => $colleague->id, 'school_class_id' => $class->id, 'learning_area_id' => $science->id])->save();
        $send($class->id.':'.$science->id)->assertForbidden();
        $this->assertSame(1, Scan::acrossSchools()->count());
    }

    public function test_a_register_scan_needs_a_day_that_can_have_a_register(): void
    {
        Storage::fake('local');
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key']);
        Http::fake();
        $this->travelTo(Carbon::parse('2026-09-28 09:00'));
        $this->signInAsTeacher();
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->sole();

        $this->post(route('scans.store'), [
            'kind' => 'register', 'class_id' => $class->id, 'date' => '2026-09-27',
            'photos' => [UploadedFile::fake()->image('register.jpg')],
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.weekend')]);

        Http::assertNothingSent();
    }
}
