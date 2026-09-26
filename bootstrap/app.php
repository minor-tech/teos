<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\LocalOnly;
use App\Http\Middleware\RequireLegalAcceptance;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\SetCurrentSchool;
use App\Http\Middleware\SupportModeGuard;
use App\Support\Appearance;
use App\Support\NavState;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'local.only' => LocalOnly::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
        ]);

        // Run on every web request, so new routes are covered without remembering to add them.
        $middleware->web(append: [
            AuthenticateSession::class, // signs out other devices after a password change
            SupportModeGuard::class,
            EnsureUserIsActive::class,
            RequirePasswordChange::class,
            RequireLegalAcceptance::class,
            SetCurrentSchool::class,
        ]);

        // Route model binding must see the current school, so these run before SubstituteBindings.
        foreach ([SupportModeGuard::class, EnsureUserIsActive::class, RequirePasswordChange::class, RequireLegalAcceptance::class, SetCurrentSchool::class] as $class) {
            $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: $class);
        }

        // Look-and-feel choices are written by the browser (Settings), so they can't be encrypted.
        $middleware->encryptCookies(except: [Appearance::THEME_COOKIE, Appearance::EFFECTS_COOKIE, NavState::COOKIE]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
