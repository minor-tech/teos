<?php

// app/Services/Ai/AiRequest.php

namespace App\Services\Ai;

/**
 * One request to read something and answer in JSON matching a schema.
 * Only what the task needs goes in: the instructions and the photos, never other school data.
 */
final readonly class AiRequest
{
    /**
     * @param  string  $feature  what it's for, for the cost log ("scan.class_list")
     * @param  array<string, mixed>  $schema  JSON schema of the answer (objects need additionalProperties: false)
     * @param  list<array{media_type: string, data: string}>  $images  base64 photos
     */
    public function __construct(
        public string $feature,
        public ?int $userId,
        public ?int $schoolId,
        public string $system,
        public string $prompt,
        public array $schema,
        public array $images = [],
    ) {}
}
