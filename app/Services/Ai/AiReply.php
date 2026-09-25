<?php

// app/Services/Ai/AiReply.php

namespace App\Services\Ai;

/**
 * What any provider answered, in one shape, so AiClient treats every provider the same.
 * $finish: "stop" (a full answer), "length" (cut off), "refused" (declined for safety), "error".
 */
final readonly class AiReply
{
    public function __construct(
        public int $status,
        public string $finish,
        public string $text,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public ?string $error = null,
    ) {}

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    /**
     * Worth trying again later: rate limited, overloaded, timed out or a server problem.
     */
    public function retryable(): bool
    {
        return $this->status === 429 || $this->status === 408 || $this->status >= 500;
    }
}
