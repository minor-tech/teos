<?php

// tests/Feature/Schools/SchoolModelTest.php

namespace Tests\Feature\Schools;

use App\Enums\SchoolPlan;
use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Models\School;
use Illuminate\Database\Eloquent\MassAssignmentException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ValueError;

class SchoolModelTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function validAttributes(): array
    {
        return ['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City', 'type' => 'public'];
    }

    public function test_a_new_school_starts_in_teacher_mode_with_no_plan(): void
    {
        $school = School::create($this->validAttributes())->refresh();

        $this->assertSame(SchoolStatus::TeacherMode, $school->status);
        $this->assertSame(SchoolPlan::None, $school->plan);
        $this->assertSame(SchoolType::Public, $school->type);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function protectedFields(): array
    {
        return [
            'status' => ['status', 'suspended'],
            'plan' => ['plan', 'school'],
        ];
    }

    #[DataProvider('protectedFields')]
    public function test_status_and_plan_cannot_be_mass_assigned(string $field, string $value): void
    {
        $this->expectException(MassAssignmentException::class);

        School::create([...$this->validAttributes(), $field => $value]);
    }

    public function test_county_must_be_one_of_the_47_counties(): void
    {
        $this->assertCount(47, config('teos.counties'));

        $this->expectException(InvalidArgumentException::class);

        School::create([...$this->validAttributes(), 'county' => 'Atlantis']);
    }

    public function test_type_must_be_a_known_school_type(): void
    {
        $this->expectException(ValueError::class);

        School::create([...$this->validAttributes(), 'type' => 'boarding-castle']);
    }

    public function test_schools_are_soft_deleted(): void
    {
        $school = School::factory()->create();

        $school->delete();

        $this->assertSoftDeleted($school);
        $this->assertNull(School::query()->find($school->id));
    }

    public function test_enum_labels_come_from_lang_files(): void
    {
        $this->assertSame(__('schools.status.claimed'), SchoolStatus::Claimed->label());
        $this->assertSame(__('schools.type.private'), SchoolType::Private->label());
        $this->assertSame(__('schools.plan.school'), SchoolPlan::School->label());
    }
}
