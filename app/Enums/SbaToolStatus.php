<?php

// app/Enums/SbaToolStatus.php

namespace App\Enums;

/**
 * A tool is a draft while the super admin checks it against the document, and only published tools reach teachers.
 */
enum SbaToolStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return __('sba_tools.statuses.'.$this->value);
    }
}
