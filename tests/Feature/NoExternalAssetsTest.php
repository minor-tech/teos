<?php

// tests/Feature/NoExternalAssetsTest.php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\SignupController;
use App\Http\Controllers\UiKitController;
use App\Models\PendingSignup;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\AssertionFailedError;
use Tests\TestCase;

/**
 * No page may load anything from an external CDN or host.
 * Every GET page without parameters is checked automatically, so new pages are covered too.
 */
class NoExternalAssetsTest extends TestCase
{
    public function test_no_get_page_loads_external_assets(): void
    {
        $this->useLocalEnvironment();

        $uris = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route) => in_array('GET', $route->methods(), true))
            ->reject(fn (RoutingRoute $route) => str_contains($route->uri(), '{'))
            ->map(fn (RoutingRoute $route) => '/'.ltrim($route->uri(), '/'))
            ->values();

        $this->assertNotEmpty($uris);

        // A teacher, so pages that need a permission (e.g. /school/claim) load too.
        $user = $this->userWithRole(Role::Teacher);
        $superAdmin = $this->userWithRole(Role::SuperAdmin);
        $schoolAdmin = $this->userWithRole(Role::SchoolAdmin);

        // Pages that need a signup in progress (e.g. /signup/school) get a verified one.
        $signup = new PendingSignup;
        $signup->forceFill([
            'name' => 'Test',
            'phone' => '+254700000001',
            'password' => 'secret-pass-1',
            'phone_verified_at' => now(),
            'expires_at' => now()->addHour(),
        ])->save();
        $this->withSession([SignupController::SESSION_KEY => $signup->id]);

        foreach ($uris as $uri) {
            // Guest pages load as a guest; signed-in pages redirect guests, so try those signed in.
            $this->app['auth']->forgetGuards();
            $response = $this->get($uri);

            if ($response->isRedirect()) {
                $response = $this->actingAs($user)->get($uri);
            }

            // Console pages need the super admin; school admin pages need a school admin.
            if ($response->isForbidden() || ($response->isRedirect() && str_starts_with($uri, '/admin'))) {
                $this->app['auth']->forgetGuards();
                $response = $this->actingAs(str_starts_with($uri, '/admin') ? $superAdmin : $schoolAdmin)->get($uri);
            }

            // Still redirecting (e.g. /signup/verify once the phone is verified): check where it leads.
            if ($response->isRedirect()) {
                $this->app['auth']->forgetGuards();
                $response = $this->followingRedirects()->get($uri);
                $this->followRedirects = false;
            }

            $this->assertTrue($response->isSuccessful(), "The page [{$uri}] did not load (status {$response->getStatusCode()}).");
            $this->assertNoExternalAssets((string) $response->getContent(), $uri);
        }
    }

    public function test_error_page_previews_load_no_external_assets(): void
    {
        $this->useLocalEnvironment();

        foreach (UiKitController::ERROR_PAGES as $code) {
            $this->assertNoExternalAssets((string) $this->get("/ui-kit/errors/{$code}")->getContent(), "errors.{$code}");
        }
    }

    public function test_the_check_catches_an_external_script(): void
    {
        $this->expectException(AssertionFailedError::class);

        $this->assertNoExternalAssets('<script src="https://cdn.example.com/x.js"></script>', 'sample');
    }

    public function test_the_check_catches_an_external_stylesheet_import(): void
    {
        $this->expectException(AssertionFailedError::class);

        $this->assertNoExternalAssets('<style>@import url(//fonts.example.com/font.css);</style>', 'sample');
    }

    public function test_the_check_allows_the_apps_own_host(): void
    {
        $this->assertNoExternalAssets('<link rel="icon" href="'.url('/favicon.svg').'"><a href="/ui-kit">Kit</a>', 'sample');
    }
}
