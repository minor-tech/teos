<?php

// tests/Fakes/FakeSmsSender.php

namespace Tests\Fakes;

use App\Services\Sms\SmsSender;

/**
 * Records SMS instead of sending them, so tests can read the code.
 */
class FakeSmsSender implements SmsSender
{
    /** @var list<array{phone: string, message: string}> */
    public array $sent = [];

    public function send(string $phone, string $message): void
    {
        $this->sent[] = ['phone' => $phone, 'message' => $message];
    }

    public function lastCode(): ?string
    {
        $last = end($this->sent);

        return $last !== false && preg_match('/\b(\d{6})\b/', $last['message'], $matches) === 1 ? $matches[1] : null;
    }
}
