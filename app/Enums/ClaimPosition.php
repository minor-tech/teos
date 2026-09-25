<?php

// app/Enums/ClaimPosition.php

namespace App\Enums;

/**
 * The claimant's position at the school, to help the super admin check a claim.
 */
enum ClaimPosition: string
{
    case Principal = 'principal';
    case DeputyPrincipal = 'deputy_principal';
    case OtherStaff = 'other_staff';

    public function label(): string
    {
        return __('schools.claim.position.'.$this->value);
    }
}
