<?php

// tests/Feature/Tenancy/BelongsToSchoolTest.php

namespace Tests\Feature\Tenancy;

use App\Exceptions\SchoolContextException;
use App\Models\School;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Tests\Fixtures\SchoolNote;
use Tests\TestCase;

class BelongsToSchoolTest extends TestCase
{
    private School $schoolA;

    private School $schoolB;

    protected function setUp(): void
    {
        parent::setUp();

        SchoolNote::createTable();

        $this->schoolA = School::factory()->create();
        $this->schoolB = School::factory()->create();

        $this->currentSchool()->runFor($this->schoolA, fn () => SchoolNote::create(['body' => 'A note']));
        $this->currentSchool()->runFor($this->schoolB, fn () => SchoolNote::create(['body' => 'B note']));
    }

    private function currentSchool(): CurrentSchool
    {
        return app(CurrentSchool::class);
    }

    public function test_queries_only_see_the_current_schools_rows(): void
    {
        $this->currentSchool()->set($this->schoolA);

        $this->assertSame(['A note'], SchoolNote::query()->pluck('body')->all());
    }

    public function test_another_schools_row_cannot_be_found_by_id(): void
    {
        $this->currentSchool()->set($this->schoolA);
        $bNoteId = SchoolNote::acrossSchools()->where('body', 'B note')->value('id');

        $this->assertNull(SchoolNote::query()->find($bNoteId));
    }

    public function test_nothing_is_visible_without_a_current_school(): void
    {
        $this->currentSchool()->clear();

        $this->assertSame(0, SchoolNote::query()->count());
    }

    public function test_school_id_is_filled_from_the_current_school(): void
    {
        $this->currentSchool()->set($this->schoolB);

        $note = SchoolNote::create(['body' => 'New']);

        $this->assertSame($this->schoolB->id, $note->school_id);
    }

    public function test_school_id_cannot_be_mass_assigned(): void
    {
        $this->currentSchool()->set($this->schoolA);

        $this->expectException(MassAssignmentException::class);

        SchoolNote::create(['body' => 'Sneaky', 'school_id' => $this->schoolB->id]);
    }

    public function test_saving_for_a_different_school_throws(): void
    {
        $this->currentSchool()->set($this->schoolA);

        $note = new SchoolNote(['body' => 'Wrong school']);
        $note->school_id = $this->schoolB->id;

        $this->expectException(SchoolContextException::class);

        $note->save();
    }

    public function test_moving_a_row_to_a_different_school_throws(): void
    {
        $this->currentSchool()->set($this->schoolA);
        $note = SchoolNote::query()->firstOrFail();
        $note->school_id = $this->schoolB->id;

        $this->expectException(SchoolContextException::class);

        $note->save();
    }

    public function test_creating_without_any_school_throws(): void
    {
        $this->currentSchool()->clear();

        $this->expectException(SchoolContextException::class);

        SchoolNote::create(['body' => 'Orphan']);
    }

    public function test_across_schools_is_an_explicit_bypass(): void
    {
        $this->currentSchool()->set($this->schoolA);

        $this->assertSame(2, SchoolNote::acrossSchools()->count());
    }

    public function test_run_for_restores_the_previous_school(): void
    {
        $this->currentSchool()->set($this->schoolA);

        $inside = $this->currentSchool()->runFor($this->schoolB, fn () => $this->currentSchool()->id());

        $this->assertSame($this->schoolB->id, $inside);
        $this->assertSame($this->schoolA->id, $this->currentSchool()->id());
    }

    public function test_school_relation_points_to_the_owner(): void
    {
        $this->currentSchool()->set($this->schoolA);

        $note = SchoolNote::query()->with('school')->firstOrFail();

        $this->assertTrue($note->school->is($this->schoolA));
    }
}
