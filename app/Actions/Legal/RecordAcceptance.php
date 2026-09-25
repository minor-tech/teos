<?php

// app/Actions/Legal/RecordAcceptance.php

namespace App\Actions\Legal;

use App\Models\LegalAcceptance;
use App\Models\User;
use App\Support\Audit;
use App\Support\LegalDocuments;
use DateTimeInterface;

/**
 * Records that a user accepted the terms and privacy notice (one row per document and version).
 */
class RecordAcceptance
{
    /**
     * @param  array<string, string>|null  $versions  document => version; the current versions when null
     * @param  DateTimeInterface|null  $acceptedAt  when they ticked the box; now when null
     */
    public function handle(User $user, ?array $versions = null, ?DateTimeInterface $acceptedAt = null, ?string $ip = null): void
    {
        $versions ??= LegalDocuments::currentVersions();
        $acceptedAt ??= now();

        foreach ($versions as $document => $version) {
            $exists = LegalAcceptance::query()
                ->where('user_id', $user->id)
                ->where('document', $document)
                ->where('version', $version)
                ->exists();

            if ($exists) {
                continue;
            }

            (new LegalAcceptance)->forceFill([
                'user_id' => $user->id,
                'document' => $document,
                'version' => $version,
                'accepted_at' => $acceptedAt,
                'ip_address' => $ip,
            ])->save();
        }

        Audit::record('legal.accepted', $user, $user, $versions);
    }

    public static function hasAcceptedCurrent(User $user): bool
    {
        $versions = LegalDocuments::currentVersions();

        $accepted = LegalAcceptance::query()
            ->where('user_id', $user->id)
            ->where(function ($query) use ($versions): void {
                foreach ($versions as $document => $version) {
                    $query->orWhere(fn ($q) => $q->where('document', $document)->where('version', $version));
                }
            })
            ->count();

        return $accepted === count($versions);
    }
}
