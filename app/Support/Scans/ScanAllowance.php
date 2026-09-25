<?php

// app/Support/Scans/ScanAllowance.php

namespace App\Support\Scans;

use App\Enums\ScanStatus;
use App\Models\Scan;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Pages a teacher may scan this term (config('teos.scans.pages_per_term'), a placeholder until
 * plans are priced). Pages count once read, or while being read; a scan that failed before the
 * AI read it doesn't count.
 */
final class ScanAllowance
{
    public static function perTerm(): int
    {
        return (int) config('teos.scans.pages_per_term');
    }

    public static function used(User $user): int
    {
        return (int) Scan::acrossSchools()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', self::since())
            ->where(fn (Builder $query) => $query
                ->whereNotNull('read_at')
                ->orWhereIn('status', [ScanStatus::Waiting->value, ScanStatus::Reading->value]))
            ->sum('pages');
    }

    public static function remaining(User $user): int
    {
        return max(0, self::perTerm() - self::used($user));
    }

    /**
     * The start of the term we're in (or the last one that started); 1 January without a calendar.
     */
    public static function since(): Carbon
    {
        $start = Term::query()->whereDate('starts_on', '<=', now()->toDateString())->orderByDesc('starts_on')->value('starts_on');

        return $start !== null ? Carbon::parse($start)->startOfDay() : now()->startOfYear();
    }
}
