<?php

// app/Console/Commands/ImportCurriculum.php

namespace App\Console\Commands;

use App\Actions\Curriculum\ImportCurriculum as ImportCurriculumAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('teos:import-curriculum {file : CSV in the docs/curriculum-template.csv format} {--dry-run : Check and count without saving}')]
#[Description('Load or update the national curriculum (learning areas, strands, sub-strands) from a CSV')]
class ImportCurriculum extends Command
{
    public function handle(ImportCurriculumAction $import): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $import->handle((string) $this->argument('file'), $dryRun);

        if ($result['errors'] !== []) {
            $this->components->error(__('curriculum.import.failed'));

            foreach ($result['errors'] as $error) {
                $this->line('  '.$error);
            }

            return self::FAILURE;
        }

        foreach ($result['counts'] as $label => $count) {
            $this->components->twoColumnDetail(str_replace('_', ' ', ucfirst($label)), (string) $count);
        }

        $dryRun
            ? $this->components->warn(__('curriculum.import.dry_run'))
            : $this->components->info(__('curriculum.import.done'));

        return self::SUCCESS;
    }
}
