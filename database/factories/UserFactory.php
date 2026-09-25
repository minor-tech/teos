<?php

// database/factories/UserFactory.php

namespace Database\Factories;

use App\Models\LegalAcceptance;
use App\Models\School;
use App\Models\User;
use App\Support\LegalDocuments;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Test data only; there is no user seeder.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Real users accept the terms and privacy notice at signup, so factory users have too.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            foreach (LegalDocuments::currentVersions() as $document => $version) {
                (new LegalAcceptance)->forceFill([
                    'user_id' => $user->id,
                    'document' => $document,
                    'version' => $version,
                    'accepted_at' => now(),
                ])->save();
            }
        });
    }

    /**
     * A user who has not accepted the current terms (runs after configure()'s callback).
     */
    public function withoutLegalAcceptance(): static
    {
        return $this->afterCreating(function (User $user): void {
            LegalAcceptance::query()->where('user_id', $user->id)->delete();
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->name(),
            'phone' => '+2547'.fake()->unique()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(['must_change_password' => true]);
    }

    public function withoutSchool(): static
    {
        return $this->state(['school_id' => null]);
    }
}
