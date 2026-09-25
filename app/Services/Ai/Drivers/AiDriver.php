<?php

// app/Services/Ai/Drivers/AiDriver.php

namespace App\Services\Ai\Drivers;

use App\Services\Ai\AiProvider;
use App\Services\Ai\AiReply;
use App\Services\Ai\AiRequest;
use Illuminate\Http\Client\ConnectionException;

/**
 * Talks to one kind of AI API and returns its answer as an AiReply. Nothing else: checks, retries
 * and logging are AiClient's, so they are the same for every provider.
 */
interface AiDriver
{
    /**
     * @throws ConnectionException
     */
    public function send(AiProvider $provider, AiRequest $request): AiReply;
}
