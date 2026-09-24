<?php

// app/Rules/NotPhoneNumber.php

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A password must not be the user's own phone number, in any accepted format.
 */
class NotPhoneNumber implements ValidationRule
{
    public function __construct(private ?string $phone) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->phone !== null && is_string($value) && PhoneNumber::normalise($value) === $this->phone) {
            $fail('validation.not_phone_number')->translate();
        }
    }
}
