<?php

// app/Enums/SchoolStatus.php

namespace App\Enums;

enum SchoolStatus: string
{
    /** Created by a teacher; no school admin has claimed it yet. */
    case TeacherMode = 'teacher_mode';

    /** A school admin's claim was approved by the super admin. */
    case Claimed = 'claimed';

    case Suspended = 'suspended';

    public function label(): string
    {
        return __('schools.status.'.$this->value);
    }
}
