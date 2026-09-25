<?php

// tests/Support/RouteCoverage.php

namespace Tests\Support;

use Illuminate\Routing\Route;

/**
 * Compares the registered routes with the tables in docs/PERMISSIONS.md.
 *
 * Every route needs a row; every row needs a route (rows marked "Local only" may be
 * missing outside local/debug); and each route must carry the middleware its row claims:
 *
 *   Public            -> no sign-in required (no "auth")
 *   Guest             -> "guest"
 *   Signed in         -> "auth"
 *   Local only        -> "local.only" (package routes: registered by the package only in local/debug)
 *   Permission: `x`   -> "auth" and "permission:x"
 */
final class RouteCoverage
{
    /** Tables in docs/PERMISSIONS.md that list routes. */
    private const ROUTE_SECTIONS = ['Routes', 'Package routes'];

    /**
     * @param  iterable<Route>  $routes
     * @return list<string> One clear message per problem; empty when everything is covered.
     */
    public static function problems(iterable $routes, string $markdown): array
    {
        $rows = self::rows($markdown);
        $problems = [];
        $seen = [];

        foreach ($routes as $route) {
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $key = $method.' /'.ltrim($route->uri(), '/');
                $label = "Route [{$key}]".($route->getName() ? " ({$route->getName()})" : '');
                $seen[$key] = true;

                if (! isset($rows[$key])) {
                    $problems[] = "{$label} has no permission rule in docs/PERMISSIONS.md. Add a row to the Routes table.";

                    continue;
                }

                $problems = [...$problems, ...self::checkRow($label, $route, $rows[$key])];
            }
        }

        foreach ($rows as $key => $row) {
            if (! isset($seen[$key]) && $row['access'] !== 'Local only') {
                $problems[] = "docs/PERMISSIONS.md lists [{$key}] but no such route exists. Remove or fix the row.";
            }
        }

        return $problems;
    }

    /**
     * @param  array{name: string, access: string, section: string}  $row
     * @return list<string>
     */
    private static function checkRow(string $label, Route $route, array $row): array
    {
        $middleware = $route->gatherMiddleware();
        $has = fn (string $name): bool => in_array($name, $middleware, true);
        $problems = [];

        if ($row['name'] !== '' && $row['name'] !== (string) $route->getName()) {
            $problems[] = "{$label} is named [{$row['name']}] in docs/PERMISSIONS.md.";
        }

        $access = $row['access'];

        if (preg_match('/^Permission:\s*`?([^`]+)`?$/', $access, $matches) === 1) {
            foreach (['auth', 'permission:'.trim($matches[1])] as $required) {
                if (! $has($required)) {
                    $problems[] = "{$label} is marked '{$access}' in docs/PERMISSIONS.md but is missing the [{$required}] middleware.";
                }
            }

            return $problems;
        }

        $required = match ($access) {
            'Guest' => 'guest',
            'Signed in' => 'auth',
            'Local only' => $row['section'] === 'Package routes' ? null : 'local.only',
            'Public' => null,
            default => false,
        };

        if ($required === false) {
            $problems[] = "{$label} has an unknown access level [{$access}] in docs/PERMISSIONS.md.";
        } elseif ($required !== null && ! $has($required)) {
            $problems[] = "{$label} is marked '{$access}' in docs/PERMISSIONS.md but is missing the [{$required}] middleware.";
        }

        if ($access === 'Public' && $has('auth')) {
            $problems[] = "{$label} is marked 'Public' in docs/PERMISSIONS.md but requires sign-in.";
        }

        return $problems;
    }

    /**
     * Rows keyed by "METHOD /uri". Columns: Method | URI | Route name | Who can access | ...
     *
     * @return array<string, array{name: string, access: string, section: string}>
     */
    private static function rows(string $markdown): array
    {
        $rows = [];
        $section = null;

        foreach (preg_split('/\R/', $markdown) as $line) {
            if (preg_match('/^##\s+(.+?)\s*$/', $line, $heading) === 1) {
                $section = in_array($heading[1], self::ROUTE_SECTIONS, true) ? $heading[1] : null;

                continue;
            }

            if ($section === null || ! str_starts_with(trim($line), '|')) {
                continue;
            }

            // "\|" is a pipe inside a cell (e.g. permission:a\|b), not a column break.
            $line = str_replace('\|', "\u{E000}", $line);
            $cells = array_map(
                fn (string $cell) => trim(str_replace(['`', "\u{E000}"], ['', '|'], $cell)),
                explode('|', trim(trim($line), '|'))
            );

            if (count($cells) < 4 || $cells[0] === 'Method' || str_starts_with($cells[0], '---')) {
                continue;
            }

            foreach (array_map('trim', explode(',', $cells[0])) as $method) {
                $rows[strtoupper($method).' '.$cells[1]] = [
                    'name' => $cells[2] === '—' ? '' : $cells[2],
                    'access' => $cells[3],
                    'section' => $section,
                ];
            }
        }

        return $rows;
    }
}
