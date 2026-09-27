<?php

// app/Support/Forms/FormDraftExtras.php

namespace App\Support\Forms;

use App\Models\FormDocument;
use App\Models\SchoolClass;

/**
 * Extra texts a form asks AI for besides its own AI fields: the termly report's comment per learning area. Keys
 * start "area_" followed by the learning area's id. Comments already approved are left alone.
 */
final class FormDraftExtras
{
    public const AREA_COMMENT_LENGTH = 250;

    /**
     * @param  int|null  $areaId  only this learning area's comment (a subject teacher drafting their own)
     * @return array<string, string> key => what to write
     */
    public static function for(FormDocument $document, SchoolClass $class, ?int $areaId = null): array
    {
        if ($document->form_key !== FormCatalog::TERMLY_REPORT) {
            return [];
        }

        $extra = [];
        foreach (ReportAreas::areas($class) as $area) {
            if (($areaId !== null && $area['id'] !== $areaId) || ($document->data['areas'][$area['id']]['approved'] ?? false)) {
                continue;
            }

            $extra['area_'.$area['id']] = __('forms.report.area_prompt', ['area' => $area['name'], 'length' => self::AREA_COMMENT_LENGTH]);
        }

        return $extra;
    }
}
