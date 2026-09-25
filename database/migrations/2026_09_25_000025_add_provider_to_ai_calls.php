<?php

// database/migrations/2026_09_25_000025_add_provider_to_ai_calls.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which provider answered (nvidia, gemini, anthropic), to watch each one's usage and free credits.
        Schema::table('ai_calls', function (Blueprint $table) {
            $table->string('provider', 20)->nullable()->after('school_id');
            $table->index(['provider', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('ai_calls', function (Blueprint $table) {
            $table->dropIndex(['provider', 'created_at']);
            $table->dropColumn('provider');
        });
    }
};
