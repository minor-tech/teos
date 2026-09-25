<?php

// database/migrations/2026_09_26_000028_add_accuracy_to_scans.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The accuracy log: who read the scan (provider, model; "file" for an uploaded mark list), how
        // many values it read, and how many the teacher changed before saving. Used to improve prompts.
        Schema::table('scans', function (Blueprint $table) {
            $table->string('provider', 20)->nullable()->after('error');
            $table->string('model', 60)->nullable()->after('provider');
            $table->unsignedInteger('fields_read')->nullable()->after('model');
            $table->unsignedInteger('fields_corrected')->nullable()->after('fields_read');
            $table->index(['kind', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('scans', function (Blueprint $table) {
            $table->dropIndex(['kind', 'status']);
            $table->dropColumn(['provider', 'model', 'fields_read', 'fields_corrected']);
        });
    }
};
