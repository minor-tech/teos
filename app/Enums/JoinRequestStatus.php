<?php

// app/Enums/JoinRequestStatus.php

namespace App\Enums;

enum JoinRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';

    public function label(): string
    {
        return __('schools.join.status.'.$this->value);
    }
}
