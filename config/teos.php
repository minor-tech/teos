<?php

use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;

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
    | Counties
    |--------------------------------------------------------------------------
    |
    | Kenya's 47 counties, in the order and spelling of the First Schedule of
    | the Constitution of Kenya (2010). A school's county must be one of these.
    |
    */

    'counties' => [
        'Mombasa', 'Kwale', 'Kilifi', 'Tana River', 'Lamu', 'Taita/Taveta',
        'Garissa', 'Wajir', 'Mandera', 'Marsabit', 'Isiolo', 'Meru',
        'Tharaka-Nithi', 'Embu', 'Kitui', 'Machakos', 'Makueni', 'Nyandarua',
        'Nyeri', 'Kirinyaga', "Murang'a", 'Kiambu', 'Turkana', 'West Pokot',
        'Samburu', 'Trans Nzoia', 'Uasin Gishu', 'Elgeyo/Marakwet', 'Nandi',
        'Baringo', 'Laikipia', 'Nakuru', 'Narok', 'Kajiado', 'Kericho', 'Bomet',
        'Kakamega', 'Vihiga', 'Bungoma', 'Busia', 'Siaya', 'Kisumu', 'Homa Bay',
        'Migori', 'Kisii', 'Nyamira', 'Nairobi City',
    ],

    /*
    |--------------------------------------------------------------------------
    | Teacher records
    |--------------------------------------------------------------------------
    |
    | School-owned models whose rows belong to one teacher (the owner column,
    | see BelongsToSchool::ownerColumn()) and move with that teacher when they
    | change school. Sprint 0.5 adds classes, learners, etc. here.
    |
    */

    'teacher_records' => [
        SchoolClass::class,
        Learner::class,
        TeachingAssignment::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Terms and privacy notice
    |--------------------------------------------------------------------------
    |
    | The text lives in resources/legal/{locale}/{document}-{version}.md.
    | Changing a version makes every signed-in user (except the super admin)
    | accept the new text before continuing.
    |
    */

    'legal' => [
        'terms_version' => 'v1-draft',
        'privacy_version' => 'v1-draft',
    ],

    /*
    |--------------------------------------------------------------------------
    | Schools
    |--------------------------------------------------------------------------
    |
    | Words ignored when comparing school names for search and duplicate
    | checks (App\Support\SchoolName). Edit freely; no code change needed.
    |
    */

    'schools' => [
        'ignored_name_words' => [
            'school', 'junior', 'secondary', 'primary', 'comprehensive',
            'jss', 'js', 'mixed', 'day', 'boarding', 'the',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS
    |--------------------------------------------------------------------------
    |
    | "log" writes each SMS to the Laravel log instead of sending it (local
    | development, until a provider is chosen). Never use "log" in production.
    |
    */

    'sms' => [
        'driver' => env('TEOS_SMS_DRIVER', 'log'),
        'per_phone_per_hour' => 3,
        'per_phone_per_day' => 5,
        'daily_cap' => (int) env('TEOS_SMS_DAILY_CAP', 500),
    ],

    /*
    |--------------------------------------------------------------------------
    | Signup
    |--------------------------------------------------------------------------
    */

    'signup' => [
        'pending_minutes' => 60,
        'code_minutes' => 10,
        'max_code_attempts' => 5,
        'resend_seconds' => 60,
        'max_per_ip_per_hour' => 10,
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
