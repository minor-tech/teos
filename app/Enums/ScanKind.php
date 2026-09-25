<?php

// app/Enums/ScanKind.php

namespace App\Enums;

use App\Services\Ai\Readers\ClassListReader;
use App\Services\Ai\Readers\RegisterReader;
use App\Services\Ai\Readers\ScanReader;

/**
 * What a scan is a photo of. Each kind has a reader (prompt, schema, checks) in app/Services/Ai/Readers.
 * Phase 2 adds mark sheets and script covers.
 */
enum ScanKind: string
{
    case ClassList = 'class_list';
    case Register = 'register';

    public function label(): string
    {
        return __('scans.kind.'.$this->value);
    }

    public function reader(): ScanReader
    {
        return app(match ($this) {
            self::ClassList => ClassListReader::class,
            self::Register => RegisterReader::class,
        });
    }
}
