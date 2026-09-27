<?php

// app/Support/Forms/FormDraftExtras.php

namespace App\Support\Forms;

use App\Models\FormDocument;
use App\Models\SchoolClass;

/**
 * Extra texts a form asks AI for besides its own AI fields: the termly report's comment per learning area
 * (Sprint F5). Keys start "area_" followed by the learning area's id.
 */
final class FormDraftExtras
{
    /**
     * @return array<string, string> key => what to write
     */
    public static function for(FormDocument $document, SchoolClass $class): array
    {
        return [];
    }
}
