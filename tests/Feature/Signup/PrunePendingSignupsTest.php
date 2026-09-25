<?php

// tests/Feature/Signup/PrunePendingSignupsTest.php

namespace Tests\Feature\Signup;

use App\Models\PendingSignup;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class PrunePendingSignupsTest extends TestCase
{
    private function pending(string $phone, \DateTimeInterface $expiresAt): PendingSignup
    {
        $signup = new PendingSignup;
        $signup->forceFill([
            'name' => 'Test',
            'phone' => $phone,
            'password' => 'secret-pass-1',
            'expires_at' => $expiresAt,
        ])->save();

        return $signup;
    }

    public function test_it_deletes_only_expired_signups(): void
    {
        $expired = $this->pending('+254700000001', now()->subMinute());
        $active = $this->pending('+254700000002', now()->addMinutes(30));

        $this->artisan('teos:prune-pending-signups')->assertSuccessful();

        $this->assertNull(PendingSignup::query()->find($expired->id));
        $this->assertNotNull(PendingSignup::query()->find($active->id));
    }

    public function test_it_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command ?? '', 'teos:prune-pending-signups'));

        $this->assertCount(1, $events);
        $this->assertSame('0 0 * * *', $events->first()->expression);
    }
}
