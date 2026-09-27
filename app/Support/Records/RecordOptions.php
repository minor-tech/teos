<?php

// app/Support/Records/RecordOptions.php

namespace App\Support\Records;

/**
 * The fixed lists of the classroom records (labels in lang/en/records.php): behaviour categories, parent contact
 * channels, co-curricular kinds, roles and achievement levels.
 */
final class RecordOptions
{
    public const BEHAVIOUR_KINDS = ['positive', 'concern'];

    public const CATEGORIES = ['participation', 'effort', 'leadership', 'kindness', 'responsibility', 'respect', 'punctuality', 'conduct', 'other'];

    public const CHANNELS = ['call', 'sms', 'whatsapp', 'meeting', 'letter'];

    public const ACTIVITY_KINDS = ['club', 'sport', 'society', 'event'];

    public const ROLES = ['member', 'captain', 'chairperson', 'secretary', 'treasurer', 'other'];

    public const LEVELS = ['school', 'zone', 'sub_county', 'county', 'national'];

    /**
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    public static function options(string $group, array $keys): array
    {
        return array_combine($keys, array_map(fn (string $key) => __('records.'.$group.'.'.$key), $keys));
    }
}
