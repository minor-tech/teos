<?php

// database/factories/SchoolFactory.php

namespace Database\Factories;

use App\Enums\SchoolPlan;
use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test data only; there is no school seeder.
 *
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->lastName().' Junior School',
            'county' => fake()->randomElement(config('teos.counties')),
            'sub_county' => null,
            'type' => fake()->randomElement(SchoolType::cases()),
            'status' => SchoolStatus::TeacherMode,
            'plan' => SchoolPlan::None,
            'knec_code' => null,
        ];
    }

    public function claimed(): static
    {
        return $this->state(['status' => SchoolStatus::Claimed]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => SchoolStatus::Suspended]);
    }
}
