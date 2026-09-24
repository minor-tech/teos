<?php

// tests/TestCase.php

namespace Tests;

use App\Actions\Roles\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Fakes\FakeSmsSender;

abstract class TestCase extends BaseTestCase
{
    // A fresh in-memory SQLite database, migrated only for tests that touch it.
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tests never need the built front end.
        $this->withoutVite();
    }

    /**
     * Sign in as the given user, or as a new active user with a school.
     */
    protected function signIn(?User $user = null): User
    {
        $user ??= User::factory()->create();

        $this->actingAs($user);

        return $user;
    }

    /**
     * Create the roles and permissions (the same command a deploy runs).
     */
    protected function syncPermissions(): void
    {
        app(SyncRolesAndPermissions::class)->handle();
    }

    /**
     * A user holding the given role. The super admin has no school; everyone else gets one.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithRole(Role $role, array $attributes = []): User
    {
        $this->syncPermissions();

        $factory = $role === Role::SuperAdmin ? User::factory()->withoutSchool() : User::factory();
        $user = $factory->create($attributes);
        $user->assignRole($role->value);

        return $user;
    }

    protected function signInAsSuperAdmin(): User
    {
        return $this->signIn($this->userWithRole(Role::SuperAdmin));
    }

    protected function signInAsSchoolAdmin(?School $school = null): User
    {
        return $this->signIn($this->userWithRole(Role::SchoolAdmin, $school ? ['school_id' => $school->id] : []));
    }

    protected function signInAsTeacher(?School $school = null): User
    {
        return $this->signIn($this->userWithRole(Role::Teacher, $school ? ['school_id' => $school->id] : []));
    }

    /**
     * Capture SMS instead of sending them.
     */
    protected function fakeSms(): FakeSmsSender
    {
        $fake = new FakeSmsSender;
        $this->app->instance(SmsSender::class, $fake);

        return $fake;
    }

    /**
     * Run the rest of the test as if APP_ENV were "local".
     * CSRF checks are skipped only because Laravel skips them in the "testing" environment too.
     */
    protected function useLocalEnvironment(): void
    {
        $this->app['env'] = 'local';
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    /**
     * Fail if the HTML loads anything (script, style, image, font, form target)
     * from a host other than the app's own.
     */
    protected function assertNoExternalAssets(string $html, string $page): void
    {
        $ownHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        $patterns = [
            '/\b(?:src|href|action|poster)\s*=\s*["\']?\s*([^"\'\s>]+)/i',
            '/\bsrcset\s*=\s*["\']([^"\']+)/i',
            '/url\(\s*["\']?\s*([^"\')\s]+)/i',
            '/@import\s+["\']([^"\']+)/i',
        ];

        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $html, $matches);

            foreach ($matches[1] as $value) {
                foreach (preg_split('/\s*,\s*/', $value) as $candidate) {
                    $url = strtok(trim($candidate), ' ');

                    if (! is_string($url) || ! preg_match('#^(https?:)?//#i', $url)) {
                        continue;
                    }

                    $host = parse_url(str_starts_with($url, '//') ? 'http:'.$url : $url, PHP_URL_HOST);

                    $this->assertSame(
                        $ownHost,
                        $host,
                        "The page [{$page}] loads [{$url}] from an external host; all assets must be bundled locally."
                    );
                }
            }
        }
    }
}
