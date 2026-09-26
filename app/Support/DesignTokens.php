<?php

// app/Support/DesignTokens.php

namespace App\Support;

/**
 * Read-only access to resources/design/tokens.json (the only place TEOS colour values live)
 * for the few places PHP needs a colour: the browser theme-color and the share image.
 */
class DesignTokens
{
    /** @var array<string, mixed>|null */
    private static ?array $tokens = null;

    public static function get(string $key): string
    {
        self::$tokens ??= json_decode((string) file_get_contents(resource_path('design/tokens.json')), true, flags: JSON_THROW_ON_ERROR);

        return (string) data_get(self::$tokens, $key);
    }
}
