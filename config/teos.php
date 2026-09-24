<?php

// config/teos.php

return [

    /*
    |--------------------------------------------------------------------------
    | Lists and search
    |--------------------------------------------------------------------------
    |
    | Lists are always paginated. Dropdowns with many options (learners,
    | classes) use AJAX search and never return more than this many results.
    |
    */

    'pagination' => [
        'per_page' => 25,
    ],

    'search' => [
        'max_results' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Scans
    |--------------------------------------------------------------------------
    |
    | Scanned images are deleted after processing and are never kept longer
    | than this many days.
    |
    */

    'scans' => [
        'max_retention_days' => 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | AI
    |--------------------------------------------------------------------------
    |
    | All AI calls go through app/Services/Ai/ and read these values. The
    | model and limits are not decided yet, so they stay null until set.
    |
    */

    'ai' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('TEOS_AI_MODEL'),
        'max_output_tokens' => env('TEOS_AI_MAX_OUTPUT_TOKENS') !== null && env('TEOS_AI_MAX_OUTPUT_TOKENS') !== ''
            ? (int) env('TEOS_AI_MAX_OUTPUT_TOKENS')
            : null,
    ],

];
