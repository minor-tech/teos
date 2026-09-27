<?php

use App\Models\Assessment;
use App\Models\AttendanceBook;
use App\Models\AttendanceRegister;
use App\Models\BehaviourEntry;
use App\Models\DailyStat;
use App\Models\ExamAnalysis;
use App\Models\FormDocument;
use App\Models\Homework;
use App\Models\KnecUpload;
use App\Models\Learner;
use App\Models\LessonNote;
use App\Models\ParentContact;
use App\Models\SbaEvidence;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Models\Task;
use App\Models\TeachingAssignment;
use App\Models\TimetableSlot;
use App\Models\TlarEntry;
use App\Services\Reminders\Sources\AttendanceSource;
use App\Services\Reminders\Sources\MorningSummarySource;
use App\Services\Reminders\Sources\NextLessonSource;
use App\Services\Reminders\Sources\SbaDeadlineSource;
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

    /*
    | Local QA only: pretend it is this moment (e.g. "2026-09-28 09:30") so screens that depend on the day
    | (a school day's register) can be checked on any day. Ignored unless APP_ENV=local.
    */
    'qa_now' => env('TEOS_QA_NOW'),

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
        AttendanceBook::class,
        AttendanceRegister::class,
        Assessment::class,
        KnecUpload::class,
        SbaEvidence::class,
        FormDocument::class,
        TlarEntry::class,
        Homework::class,
        BehaviourEntry::class,
        ParentContact::class,
        LessonNote::class,
        ExamAnalysis::class,
        DailyStat::class,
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
    | Assessment
    |--------------------------------------------------------------------------
    |
    | SAMPLE marks-to-level mapping (lowest percentage for each level), used until a school sets
    | its own on the "Levels and positions" screen. NEEDS KELVOH: the official mapping and its
    | source. Positions are off by default: CBE reports levels, not ranks.
    |
    */

    'assessment' => [
        'levels' => ['EE' => 75, 'ME' => 50, 'AE' => 25, 'BE' => 0],
        'show_positions' => false,

        // The performance-level scales (App\Support\Assessment\LevelScale). Sourced, not a placeholder:
        // KNEC Competency Based Assessment Framework for Early Years Education (2021), section 5.2.3
        // (printed page 26): Exceeding Expectation (Level 4), Meeting Expectation (Level 3),
        // Approaching Expectation (Level 2), Below Expectation (Level 1).
        'scales' => [
            'four' => [
                'source' => [
                    'document' => 'KNEC Competency Based Assessment Framework for Early Years Education (2021)',
                    'section' => '5.2.3',
                    'page' => 26,
                    'reference' => null,
                ],
            ],
        ],

        // Which scale each grade band uses. "school" = the school's choice (Grades 7–9); only "four"
        // exists until an 8-level scale is loaded from its official source.
        'bands' => [
            'pre_primary' => 'four',
            'lower_primary' => 'four',
            'upper_primary' => 'four',
            'junior_school' => 'school',
        ],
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
            'sba_deadline' => true,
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
            SbaDeadlineSource::class,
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

    // Lesson notes (Phase F): material the teacher uploads to ground the notes (photos of textbook pages, PDFs, own
    // notes). Kept private, and deleted after max_retention_days (teos:prune-teaching-materials).
    'lesson_notes' => [
        'max_files' => 4,
        'max_file_kb' => 10240,
        'max_retention_days' => 7,
    ],

    // Performance tracker (Phase F): exam papers and marking schemes AI reads into questions. Photos are deleted once
    // the questions are confirmed, and after max_retention_days at most (teos:prune-teaching-materials).
    'exams' => [
        'max_files' => 10,
        'max_file_kb' => 10240,
        'max_questions' => 60,
        'default_threshold' => 50,
        'max_retention_days' => 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | AI
    |--------------------------------------------------------------------------
    |
    | All AI calls go through app/Services/Ai/ and read these values.
    | TEOS_AI_PROVIDER picks who reads the scans: nvidia | gemini | anthropic. Scanning works the
    | same with each (same JSON, same checks, same review screen). Without the chosen provider's
    | key, scanning shows "isn't set up yet" instead of failing.
    |
    */

    'ai' => [
        'provider' => env('TEOS_AI_PROVIDER', 'nvidia'),

        // Test mode until real learner data may be sent: a banner on every scan screen, and in
        // production scanning is refused. Set to true only once a paid provider (or Gemini with
        // billing on) is used: free tiers may use what they're sent to improve their models.
        'real_data_allowed' => (bool) env('TEOS_AI_REAL_DATA_ALLOWED', false),

        // How hard the model thinks (Anthropic only): low | medium | high.
        'effort' => env('TEOS_AI_EFFORT', 'medium'),

        'max_output_tokens' => env('TEOS_AI_MAX_OUTPUT_TOKENS') !== null && env('TEOS_AI_MAX_OUTPUT_TOKENS') !== ''
            ? (int) env('TEOS_AI_MAX_OUTPUT_TOKENS')
            : 8000,

        'timeout_seconds' => 180,

        // PLACEHOLDER (money, Kelvoh to decide): when the month's AI spend reaches this, new scans wait until next month.
        'monthly_budget_usd' => (float) env('TEOS_AI_MONTHLY_BUDGET_USD', 50),

        /*
         | driver: "openai" (the OpenAI-style chat API that NVIDIA and Gemini both offer) or "anthropic".
         | json: how the JSON answer is asked for. "schema" = the API enforces the schema; "prompt" =
         |   the schema is written into the instructions and the answer is checked afterwards (for
         |   models without schema support). Either way each reader checks every value.
         | images_per_call: photos one request may carry; more pages are read one call at a time and joined.
         | free: calls cost nothing (tokens are still logged, to watch free credits).
         | prices: US dollars per million tokens, to log each call's estimated cost.
         */
        'providers' => [
            'nvidia' => [
                'driver' => 'openai',
                'api_key' => env('NVIDIA_API_KEY'),
                'base_url' => env('TEOS_NVIDIA_BASE_URL', 'https://integrate.api.nvidia.com/v1'),
                'model' => env('TEOS_NVIDIA_MODEL', 'meta/llama-3.2-11b-vision-instruct'),
                'json' => 'prompt',
                'images_per_call' => (int) env('TEOS_NVIDIA_IMAGES_PER_CALL', 1),
                'free' => true,
                'prices' => [],
            ],
            'gemini' => [
                'driver' => 'openai',
                'api_key' => env('GEMINI_API_KEY'),
                'base_url' => env('TEOS_GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta/openai'),
                'model' => env('TEOS_GEMINI_MODEL', 'gemini-2.5-flash'),
                'json' => 'schema',
                'images_per_call' => 10,
                'free' => false,
                'prices' => [
                    'gemini-2.5-flash' => ['input' => 0.30, 'output' => 2.50],
                    'gemini-2.5-flash-lite' => ['input' => 0.10, 'output' => 0.40],
                    'gemini-2.5-pro' => ['input' => 1.25, 'output' => 10.00],
                ],
            ],
            'anthropic' => [
                'driver' => 'anthropic',
                'api_key' => env('ANTHROPIC_API_KEY'),
                'base_url' => env('TEOS_ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
                'model' => env('TEOS_ANTHROPIC_MODEL', 'claude-sonnet-5'),
                'json' => 'schema',
                'images_per_call' => 10,
                'free' => false,
                // If the model declines a request for safety reasons, Anthropic re-runs it on its recommended fallback model.
                'fallbacks' => (bool) env('TEOS_AI_FALLBACKS', true),
                'prices' => [
                    'claude-sonnet-5' => ['input' => 2.00, 'output' => 10.00],
                    'claude-haiku-4-5' => ['input' => 1.00, 'output' => 5.00],
                    'claude-opus-5' => ['input' => 5.00, 'output' => 25.00],
                    'claude-opus-4-8' => ['input' => 5.00, 'output' => 25.00],
                ],
            ],
        ],
    ],
    /*
    |--------------------------------------------------------------------------
    | KNEC documents and the SBA schedule
    |--------------------------------------------------------------------------
    |
    | Official KNEC documents uploaded by the super admin (App\Models\KnecDocument), and the SBA
    | schedule entries read from circulars. The portal address and the process come from circular
    | KNEC/GEN/TD/CIR/CBA/2024/001 (sections 2.0–4.0).
    |
    */

    'knec' => [
        'max_file_kb' => 20480,

        // A teacher's first visit shows documents added in the last this many days as "New".
        'new_days' => 30,

        'cba_portal' => 'https://cba.knec.ac.ke',

        // Reminders go out on the day tools open and this many days before the last upload date.
        'reminder_days_before' => [14, 7, 3, 1],

        // Learning area names that mean the same, for matching KNEC's names to each school's own
        // (after lower-casing, "&" read as "and", punctuation and extra spaces removed). Add freely.
        'learning_area_aliases' => [
            ['religious education', 'cre', 'ire', 'hre', 'christian religious education', 'islamic religious education', 'hindu religious education', 'religious education cre ire hre'],
            ['kenyan sign language', 'ksl'],
            ['science and technology', 'science technology', 'science and tech'],
            ['agriculture and nutrition', 'agriculture nutrition'],
            ['mathematics', 'maths', 'math'],
            ['english', 'english language'],
            ['kiswahili', 'swahili', 'kiswahili lugha'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Public website contact
    |--------------------------------------------------------------------------
    |
    | Contact page messages are saved for the super admin and emailed to
    | admin_email (none sent while it is empty). The phone and WhatsApp numbers
    | shown on the page are PLACEHOLDER until Kelvoh sets them.
    |
    */

    'contact' => [
        'admin_email' => env('TEOS_CONTACT_EMAIL'),
        'phone' => env('TEOS_CONTACT_PHONE', '0700 000 000 (PLACEHOLDER)'),
        'whatsapp' => env('TEOS_CONTACT_WHATSAPP', '0700 000 000 (PLACEHOLDER)'),
        'whatsapp_link' => env('TEOS_CONTACT_WHATSAPP_LINK'),
        // Messages per sender per hour (anti-spam, with the honeypot field)
        'per_hour' => 5,
    ],

];
