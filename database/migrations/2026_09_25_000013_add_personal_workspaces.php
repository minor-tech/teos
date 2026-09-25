<?php

// database/migrations/2026_09_25_000013_add_personal_workspaces.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // A private "school" for one teacher who started on their own. Never searchable or claimable.
            $table->boolean('is_personal')->default(false)->index()->after('plan');
            // A personal workspace is neither public nor private.
            $table->string('type', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropIndex(['is_personal']);
            $table->dropColumn('is_personal');
            $table->string('type', 30)->nullable(false)->change();
        });
    }
};
