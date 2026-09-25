<?php

// app/Services/Ai/AiException.php

namespace App\Services\Ai;

use RuntimeException;

/**
 * An AI call that didn't give a usable answer. $retryable: worth trying again later (busy, rate
 * limited, connection lost). The message is for logs; teachers see a friendly text per $reason.
 */
final class AiException extends RuntimeException
{
    public const NOT_CONFIGURED = 'not_configured';

    public const OVER_BUDGET = 'over_budget';

    public const TEST_MODE = 'test_mode';

    public const UNAVAILABLE = 'unavailable';

    public const REFUSED = 'refused';

    public const INVALID = 'invalid';

    public const FAILED = 'failed';

    public function __construct(public readonly string $reason, string $message, public readonly bool $retryable = false)
    {
        parent::__construct($message);
    }

    public function teacherMessage(): string
    {
        return __('scans.errors.'.$this->reason);
    }
}
