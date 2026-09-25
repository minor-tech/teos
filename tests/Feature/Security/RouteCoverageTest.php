<?php

// tests/Feature/Security/RouteCoverageTest.php

namespace Tests\Feature\Security;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\Support\RouteCoverage;
use Tests\TestCase;

/**
 * Every route must have a permission rule in docs/PERMISSIONS.md, and really have the middleware the rule claims.
 */
class RouteCoverageTest extends TestCase
{
    public function test_every_route_has_a_matching_permission_rule(): void
    {
        $problems = RouteCoverage::problems(
            RouteFacade::getRoutes()->getRoutes(),
            (string) file_get_contents(base_path('docs/PERMISSIONS.md')),
        );

        $this->assertSame([], $problems, "Route coverage problems:\n- ".implode("\n- ", $problems));
    }

    // --- The checker itself ---------------------------------------------------

    private const DOC = <<<'MD'
        ## Routes

        | Method | URI | Route name | Who can access | Middleware | Policy / notes |
        |---|---|---|---|---|---|
        | GET | `/` | `home` | Signed in | `web`, `auth` | |
        | POST | `/reports` | `reports.store` | Permission: `reports.create` | `web`, `auth`, `permission:reports.create` | |

        ## Package routes

        | Method | URI | Route name | Who can access | Registered by | Notes |
        |---|---|---|---|---|---|
        | POST | `/_tool/logs` | `tool.logs` | Local only | some/package | |
        MD;

    /**
     * @param  list<string>  $middleware
     */
    private function route(string $method, string $uri, string $name, array $middleware): Route
    {
        return (new Route([$method], $uri, ['uses' => fn () => null]))->name($name)->middleware($middleware);
    }

    public function test_a_route_without_a_rule_fails_with_a_message_naming_it(): void
    {
        $problems = RouteCoverage::problems([
            $this->route('GET', '/', 'home', ['web', 'auth']),
            $this->route('POST', 'reports', 'reports.store', ['web', 'auth', 'permission:reports.create']),
            $this->route('DELETE', 'learners/{learner}', 'learners.destroy', ['web', 'auth']),
        ], self::DOC);

        $this->assertSame([
            'Route [DELETE /learners/{learner}] (learners.destroy) has no permission rule in docs/PERMISSIONS.md. Add a row to the Routes table.',
        ], $problems);
    }

    public function test_a_row_for_a_route_that_no_longer_exists_is_reported(): void
    {
        $problems = RouteCoverage::problems([
            $this->route('GET', '/', 'home', ['web', 'auth']),
        ], self::DOC);

        $this->assertSame([
            'docs/PERMISSIONS.md lists [POST /reports] but no such route exists. Remove or fix the row.',
        ], $problems);
    }

    public function test_a_route_missing_the_middleware_its_row_claims_is_reported(): void
    {
        $problems = RouteCoverage::problems([
            $this->route('GET', '/', 'home', ['web']),
            $this->route('POST', 'reports', 'reports.store', ['web', 'auth']),
        ], self::DOC);

        $this->assertSame([
            "Route [GET /] (home) is marked 'Signed in' in docs/PERMISSIONS.md but is missing the [auth] middleware.",
            "Route [POST /reports] (reports.store) is marked 'Permission: reports.create' in docs/PERMISSIONS.md but is missing the [permission:reports.create] middleware.",
        ], $problems);
    }

    public function test_a_wrong_route_name_is_reported(): void
    {
        $problems = RouteCoverage::problems([
            $this->route('GET', '/', 'dashboard', ['web', 'auth']),
            $this->route('POST', 'reports', 'reports.store', ['web', 'auth', 'permission:reports.create']),
        ], self::DOC);

        $this->assertSame(['Route [GET /] (dashboard) is named [home] in docs/PERMISSIONS.md.'], $problems);
    }

    public function test_an_either_permission_rule_with_an_escaped_pipe_is_understood(): void
    {
        $doc = "## Routes\n\n| Method | URI | Route name | Who can access | Middleware |\n|---|---|---|---|---|\n"
            ."| GET | `/classes` | `classes.index` | Permission: `a\\|b` | `permission:a\\|b` |\n";

        $this->assertSame([], RouteCoverage::problems([$this->route('GET', 'classes', 'classes.index', ['web', 'auth', 'permission:a|b'])], $doc));
        $this->assertNotSame([], RouteCoverage::problems([$this->route('GET', 'classes', 'classes.index', ['web', 'auth', 'permission:a'])], $doc));
    }

    public function test_local_only_package_routes_may_be_absent_or_present(): void
    {
        $base = [
            $this->route('GET', '/', 'home', ['web', 'auth']),
            $this->route('POST', 'reports', 'reports.store', ['web', 'auth', 'permission:reports.create']),
        ];

        $this->assertSame([], RouteCoverage::problems($base, self::DOC));
        $this->assertSame([], RouteCoverage::problems([...$base, $this->route('POST', '_tool/logs', 'tool.logs', [])], self::DOC));
    }
}
