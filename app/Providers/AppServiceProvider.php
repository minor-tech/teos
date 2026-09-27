<?php

// app/Providers/AppServiceProvider.php

namespace App\Providers;

use App\Listeners\RecordAuditLog;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use App\Support\CurrentSchool;
use App\Support\Knec\LearningAreaMatcher;
use App\Support\SchoolCalendar;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request or queued job; reset between them so a school never leaks into the next.
        $this->app->scoped(CurrentSchool::class);
        $this->app->scoped(SchoolCalendar::class);
        $this->app->scoped(LearningAreaMatcher::class);

        $this->app->bind(SmsSender::class, fn () => match (config('teos.sms.driver')) {
            'log' => new LogSmsSender,
            default => throw new InvalidArgumentException('Unknown TEOS_SMS_DRIVER ['.config('teos.sms.driver').'].'),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureModels();

        // Local QA only (config teos.qa_now): run the whole app as if it were that moment.
        if ($this->app->environment('local') && filled(config('teos.qa_now'))) {
            Carbon::setTestNow(Carbon::parse((string) config('teos.qa_now')));
        }

        Event::subscribe(RecordAuditLog::class);

        Paginator::useBootstrapFive();

        // Backstop for signup routes on top of the per-phone and per-IP limits in the actions.
        RateLimiter::for('signup', fn (Request $request) => Limit::perMinute(30)->by((string) $request->ip()));
        RateLimiter::for('signup-search', fn (Request $request) => Limit::perMinute(60)->by((string) $request->ip()));
        // Curriculum uploads are read in full on the server: a few a minute per teacher is plenty.
        RateLimiter::for('curriculum-upload', fn (Request $request) => Limit::perMinute(10)->by('user:'.$request->user()?->getAuthIdentifier()));
        // Each scan upload is several photos and an AI call.
        RateLimiter::for('scan-upload', fn (Request $request) => Limit::perMinute(6)->by('user:'.$request->user()?->getAuthIdentifier()));
        // The public contact form: a few messages an hour per network.
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour((int) config('teos.contact.per_hour'))->by('contact:'.$request->ip()));
        RateLimiter::for('learner-upload', fn (Request $request) => Limit::perMinute(10)->by('user:'.$request->user()?->getAuthIdentifier()));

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
