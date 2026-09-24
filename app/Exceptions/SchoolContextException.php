<?php

// app/Exceptions/SchoolContextException.php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A programming error in multi-school code: saving school-owned data
 * without a school, or for a different school than the current one.
 */
class SchoolContextException extends LogicException
{
    public static function missing(Model $model): self
    {
        return new self('Cannot save ['.$model::class.'] without a school: no current school is set and no school_id was given.');
    }

    public static function mismatch(Model $model, int $given, int $current): self
    {
        return new self('Cannot save ['.$model::class."] for school [{$given}] while working for school [{$current}].");
    }
}
