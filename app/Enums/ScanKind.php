<?php

// app/Enums/ScanKind.php

namespace App\Enums;

use App\Services\Ai\Readers\ClassListReader;
use App\Services\Ai\Readers\MarkListReader;
use App\Services\Ai\Readers\RegisterReader;
use App\Services\Ai\Readers\ScanReader;

/**
 * What a scan is a photo of. Each kind has a reader (prompt, schema, checks) in app/Services/Ai/Readers.
 * Mark sheets and script covers fill an assessment's marks (Sprint 2.2).
 */
enum ScanKind: string
{
    case ClassList = 'class_list';
    case Register = 'register';
    case MarkSheet = 'mark_sheet';
    case ScriptCover = 'script_cover';

    public function label(): string
    {
        return __('scans.kind.'.$this->value);
    }

    public function reader(): ScanReader
    {
        return match ($this) {
            self::ClassList => app(ClassListReader::class),
            self::Register => app(RegisterReader::class),
            self::MarkSheet => new MarkListReader,
            self::ScriptCover => MarkListReader::scriptCovers(),
        };
    }

    /**
     * Photos one scan may have: a script cover is one photo per learner.
     */
    public function maxPages(): int
    {
        return $this === self::ScriptCover ? 60 : (int) config('teos.scans.max_pages');
    }

    /**
     * Kinds that fill an assessment's marks.
     */
    public function fillsMarks(): bool
    {
        return $this === self::MarkSheet || $this === self::ScriptCover;
    }
}
