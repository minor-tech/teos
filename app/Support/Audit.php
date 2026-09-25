<?php

// app/Support/Audit.php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The one way to write an audit row, so every feature logs the same way.
 * Written immediately (not queued) so nothing is lost if a queue worker is down.
 */
final class Audit
{
    /**
     * @param  User|null  $actor  Who did it; null for console commands and unknown users.
     * @param  Model|null  $subject  Which record it was about.
     * @param  array<string, mixed>  $details  Small extra facts (from/to values, role, reason). Never passwords.
     */
    public static function record(
        string $action,
        ?User $actor = null,
        ?Model $subject = null,
        array $details = [],
        ?int $schoolId = null,
    ): AuditLog {
        // Done in support mode: the action is under the user's account, but record the super admin too.
        if (SupportMode::active()) {
            $details['support_by'] = SupportMode::adminId();
        }

        $log = new AuditLog;

        $log->forceFill([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'school_id' => $schoolId ?? self::schoolOf($subject) ?? $actor?->school_id,
            'details' => $details === [] ? null : $details,
            'ip_address' => self::ipAddress(),
        ])->save();

        return $log;
    }

    private static function schoolOf(?Model $subject): ?int
    {
        return match (true) {
            $subject instanceof School => $subject->getKey(),
            // Only records that have a school_id column (a calendar year, for example, has none).
            $subject instanceof Model && array_key_exists('school_id', $subject->getAttributes()) => $subject->getAttribute('school_id'),
            default => null,
        };
    }

    /**
     * Only web requests have a meaningful IP; console commands record none.
     */
    private static function ipAddress(): ?string
    {
        $request = request();

        return $request->route() !== null ? $request->ip() : null;
    }
}
