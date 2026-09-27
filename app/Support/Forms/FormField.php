<?php

// app/Support/Forms/FormField.php

namespace App\Support\Forms;

/**
 * One field of a form:
 *   auto  - filled from TEOS data (source: a FormData key such as "learner.upi"), never typed;
 *   input - a short entry the teacher types;
 *   ticks - choices the teacher ticks (options: value => label), which TEOS may pre-suggest;
 *   ai    - written text AI drafts from the learner's records, always reviewed and edited before use.
 */
final readonly class FormField
{
    public const AUTO = 'auto';

    public const INPUT = 'input';

    public const TICKS = 'ticks';

    public const AI = 'ai';

    /**
     * @param  array<string, string>  $options  for ticks
     */
    public function __construct(
        public string $key,
        public string $kind,
        public string $label,
        public ?string $source = null,
        public array $options = [],
        public int $maxLength = 600,
        public ?string $default = null,
    ) {}

    public static function auto(string $key, string $source, string $label): self
    {
        return new self($key, self::AUTO, $label, source: $source);
    }

    public static function input(string $key, string $label, int $maxLength = 120, ?string $default = null): self
    {
        return new self($key, self::INPUT, $label, maxLength: $maxLength, default: $default);
    }

    /**
     * @param  array<string, string>  $options
     */
    public static function ticks(string $key, string $label, array $options): self
    {
        return new self($key, self::TICKS, $label, options: $options);
    }

    public static function ai(string $key, string $label, int $maxLength = 600): self
    {
        return new self($key, self::AI, $label, maxLength: $maxLength);
    }
}
