<?php

// app/Enums/ClaimStatus.php

namespace App\Enums;

enum ClaimStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('schools.claim.status.'.$this->value);
    }
}
