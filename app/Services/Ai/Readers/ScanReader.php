<?php

// app/Services/Ai/Readers/ScanReader.php

namespace App\Services\Ai\Readers;

use App\Models\Scan;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;

/**
 * How to read one kind of scan: the instructions and answer schema sent with the photos, and the
 * check of the answer before anything is shown to the teacher.
 */
interface ScanReader
{
    /**
     * @param  list<array{media_type: string, data: string}>  $images
     */
    public function request(Scan $scan, array $images): AiRequest;

    /**
     * Checks the AI's answer and returns what the review screen needs (stored on the scan).
     *
     * @param  array<string, mixed>  $answer
     * @return array<string, mixed>
     *
     * @throws AiException when the answer doesn't match what was asked for
     */
    public function check(Scan $scan, array $answer): array;
}
