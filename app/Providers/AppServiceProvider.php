<?php

// app/Providers/AppServiceProvider.php

namespace App\Providers;

use App\Listeners\RecordAuditLog;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request or queued job; reset between them so a school never leaks into the next.
        $this->app->scoped(CurrentSchool::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureModels();

        Event::subscribe(RecordAuditLog::class);

        // At least 8 characters. No "leaked password" check: it calls an external service.
        Password::defaults(fn () => Password::min(8)->max(255));
    }

    /**
     * Outside production, fail loudly on lazy loading (N+1 queries), on
     * attributes silently dropped by mass assignment, and on reading
     * attributes that were not loaded.
     */
    protected function configureModels(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
