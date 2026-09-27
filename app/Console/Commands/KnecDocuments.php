<?php

// app/Console/Commands/KnecDocuments.php

namespace App\Console\Commands;

use App\Models\KnecDocument;
use App\Models\SbaScheduleEntry;
use App\Support\Knec\OfficialDocuments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 *   teos:knec-documents --check   what is there and what --load would add (changes nothing)
 *   teos:knec-documents --load    add the KNEC CBA Framework (2021) and circular KNEC/GEN/TD/CIR/CBA/2024/001
 *                                 from docs/knec, with the circular's SBA schedule (section 12.0); safe to run again
 */
#[Signature('teos:knec-documents
    {--load : Add the first two KNEC documents and the 2024 SBA schedule (only what is missing)}
    {--check : Only show what is there and what --load would add}')]
#[Description('Load the first KNEC documents and the 2024 SBA schedule')]
class KnecDocuments extends Command
{
    public function handle(): int
    {
        $rows = [];
        foreach (OfficialDocuments::documents() as $details) {
            $document = OfficialDocuments::find($details);
            $rows[] = [
                $details['reference'] ?? $details['title'],
                $document ? 'in TEOS (#'.$document->id.')' : (is_file(base_path($details['file'])) ? 'will be added' : 'MISSING FILE '.$details['file']),
                $document ? SbaScheduleEntry::query()->where('knec_document_id', $document->id)->count() : 0,
            ];
        }
        $this->table(['Document', 'Status', 'Schedule entries'], $rows);

        if (! $this->option('load')) {
            if (! $this->option('check')) {
                $this->line('  Run with --load to add what is missing.');
            }

            return self::SUCCESS;
        }

        $made = OfficialDocuments::load();
        $documents = count(array_filter($made, fn ($model) => $model instanceof KnecDocument));
        $entries = count($made) - $documents;

        $this->components->info("Added {$documents} documents and {$entries} SBA schedule entries.");

        return self::SUCCESS;
    }
}
