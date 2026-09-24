<?php

// app/Providers/AppServiceProvider.php

namespace App\Providers;

use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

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
