<?php

// database/migrations/2026_09_25_000011_add_merged_into_to_schools.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set on a duplicate school when it is merged into another; the duplicate is then soft-deleted.
        Schema::table('schools', function (Blueprint $table) {
            $table->foreignId('merged_into_id')->nullable()->after('created_by')->index()->constrained('schools')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merged_into_id');
        });
    }
};
