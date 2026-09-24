<?php

// app/Enums/SchoolType.php

namespace App\Enums;

enum SchoolType: string
{
    case Public = 'public';
    case Private = 'private';

    public function label(): string
    {
        return __('schools.type.'.$this->value);
    }
}
