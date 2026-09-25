<?php

use App\Models\AttendanceRegister;
use App\Models\Learner;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Models\Task;
use App\Models\TeachingAssignment;
use App\Models\TimetableSlot;
use App\Services\Reminders\Sources\AttendanceSource;
use App\Services\Reminders\Sources\MorningSummarySource;
use App\Services\Reminders\Sources\NextLessonSource;
use App\Services\Reminders\Sources\ScansWaitingSource;
use App\Services\Reminders\Sources\TaskDueSource;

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
        Scan::class,
        TimetableSlot::class,
        Task::class,
        AttendanceRegister::class,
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
    | School day
    |--------------------------------------------------------------------------
    |
    | The default lesson times until a school sets its own (App\Support\Timetable\SchoolDay).
    | Days: 1 = Monday ... 6 = Saturday. A break comes after the given lesson.
    |
    */

    'school_day' => [
        'start' => '08:00',
        'lesson_minutes' => 40,
        'lessons' => 8,
        'breaks' => [
            'short' => ['after' => 2, 'minutes' => 10],
            'long' => ['after' => 4, 'minutes' => 30],
            'lunch' => ['after' => 6, 'minutes' => 60],
        ],
        'days' => [1, 2, 3, 4, 5],
    ],

    /*
    |--------------------------------------------------------------------------
    | Reminders
    |--------------------------------------------------------------------------
    |
    | Each teacher's defaults until they change them (App\Support\Reminders\ReminderSettings).
    | Channels: in-app and email; SMS is off (the engine can add it later). No reminder is sent
    | during quiet hours. The engine runs every minute (teos:send-reminders).
    |
    */

    'reminders' => [
        'defaults' => [
            'next_lesson' => true,
            'next_lesson_minutes' => 10,
            'attendance' => true,
            'attendance_time' => '10:00',
            'scans_waiting' => true,
            'task_due' => true,
            'morning_summary' => true,
            'morning_summary_time' => '06:30',
            'quiet_start' => '18:00',
            'quiet_end' => '06:00',
            'email' => null,
        ],

        // A reminder whose moment was missed (the scheduler was down) is still sent this many minutes late, not later.
        'grace_minutes' => 5,

        // Where due reminders come from; each sprint adds its own (planner, attendance...).
        'sources' => [
            NextLessonSource::class,
            ScansWaitingSource::class,
            MorningSummarySource::class,
            TaskDueSource::class,
            AttendanceSource::class,
        ],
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

        // PLACEHOLDER (money, Kelvoh to decide): pages each teacher may scan per term.
        'pages_per_term' => (int) env('TEOS_SCAN_PAGES_PER_TERM', 200),

        // Photos in one scan, and the largest photo accepted (the browser shrinks photos first).
        'max_pages' => 10,
        'max_photo_kb' => 5120,

        // The browser shrinks each photo to this many pixels on its longest side before upload.
        'photo_max_side' => 1600,
    ],

    /*
    |--------------------------------------------------------------------------
    | AI
    |--------------------------------------------------------------------------
    |
    | All AI calls go through app/Services/Ai/ and read these values.
    | Without an API key, scanning shows "isn't set up yet" instead of failing.
    |
    */

    'ai' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'base_url' => env('TEOS_AI_BASE_URL', 'https://api.anthropic.com'),
        'model' => env('TEOS_AI_MODEL', 'claude-opus-5'),

        // How hard the model thinks: low | medium | high. Reading a list needs care, not deep reasoning.
        'effort' => env('TEOS_AI_EFFORT', 'medium'),

        'max_output_tokens' => env('TEOS_AI_MAX_OUTPUT_TOKENS') !== null && env('TEOS_AI_MAX_OUTPUT_TOKENS') !== ''
            ? (int) env('TEOS_AI_MAX_OUTPUT_TOKENS')
            : 16000,

        'timeout_seconds' => 180,

        // If the model declines a request for safety reasons, Anthropic re-runs it on its recommended fallback model.
        'fallbacks' => (bool) env('TEOS_AI_FALLBACKS', true),

        // PLACEHOLDER (money, Kelvoh to decide): when the month's AI spend reaches this, new scans wait until next month.
        'monthly_budget_usd' => (float) env('TEOS_AI_MONTHLY_BUDGET_USD', 50),

        // US dollars per million tokens (Anthropic's published prices), used to log each call's cost.
        'prices' => [
            'claude-opus-5' => ['input' => 5.00, 'output' => 25.00],
            'claude-sonnet-5' => ['input' => 2.00, 'output' => 10.00],
            'claude-haiku-4-5' => ['input' => 1.00, 'output' => 5.00],
            'claude-opus-4-8' => ['input' => 5.00, 'output' => 25.00],
        ],
    ],

];
