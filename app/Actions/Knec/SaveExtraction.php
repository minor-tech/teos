<?php

// app/Actions/Knec/SaveExtraction.php

namespace App\Actions\Knec;

use App\Enums\ScanStatus;
use App\Models\KnecExtraction;
use App\Models\SbaScheduleEntry;
use App\Models\User;
use App\Support\Audit;
use App\Support\Knec\ExtractionReview;
use App\Support\Scans\ScanImages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves the rows the super admin checked on the extraction review as SBA schedule entries linked to the
 * circular (with their page). Every ticked row is checked again; one bad row saves nothing and points at
 * the cell. Rows already saved from this document are skipped. Or the reading is discarded.
 */
class SaveExtraction
{
    /**
     * @param  array<int, array<string, mixed>>  $rows  rows[i][key] and rows[i][include]
     * @return int entries saved
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function confirm(User $actor, KnecExtraction $extraction, array $rows): int
    {
        ManageScheduleEntries::authorize($actor);

        if ($extraction->status !== ScanStatus::Ready) {
            throw ValidationException::withMessages(['rows' => __('scans.not_ready')]);
        }

        $values = [];
        $problems = [];

        foreach ($rows as $index => $row) {
            if (! is_array($row) || empty($row['include'])) {
                continue;
            }

            $checked = ExtractionReview::check(array_intersect_key($row, array_flip(ExtractionReview::KEYS)));
            foreach ($checked['problems'] as $key => $message) {
                $problems["rows.{$index}.{$key}"] = $message;
            }

            if ($checked['entry'] !== null) {
                $values[] = $checked['entry'];
            }
        }

        if ($problems !== []) {
            throw ValidationException::withMessages($problems);
        }

        return DB::transaction(function () use ($actor, $extraction, $values): int {
            $existing = SbaScheduleEntry::query()->where('knec_document_id', $extraction->knec_document_id)->get();
            $saved = 0;

            foreach ($values as $entryValues) {
                if ($existing->contains(fn (SbaScheduleEntry $entry) => ExtractionReview::same($entry, $entryValues))) {
                    continue;
                }

                $entry = (new SbaScheduleEntry)->forceFill([...$entryValues, 'knec_document_id' => $extraction->knec_document_id, 'created_by' => $actor->id]);
                $entry->save();
                $existing->push($entry);
                $saved++;
            }

            $extraction->forceFill(['status' => ScanStatus::Saved->value, 'saved_at' => now()])->save();
            Audit::record('knec_extraction.saved', $actor, $extraction, ['entries' => $saved, 'rows_read' => count($extraction->result['rows'] ?? [])]);

            return $saved;
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function discard(User $actor, KnecExtraction $extraction): void
    {
        ManageScheduleEntries::authorize($actor);

        if (! $extraction->status->closed()) {
            ScanImages::deletePaths($extraction->images ?? []);
            $extraction->forceFill(['status' => ScanStatus::Cancelled->value, 'images' => null])->save();
            Audit::record('knec_extraction.discarded', $actor, $extraction);
        }
    }
}
