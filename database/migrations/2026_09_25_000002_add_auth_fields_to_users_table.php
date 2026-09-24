<?php

// database/migrations/2026_09_25_000002_add_auth_fields_to_users_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nullable only because SQLite cannot add a required column to an existing table;
            // the app requires a phone for every user (see App\Models\User).
            $table->string('phone', 13)->nullable()->unique()->after('name');
            $table->string('email')->nullable()->change();

            // Null only for the super admin (enforced in the app, Sprint 0.2 Batch 3).
            $table->foreignId('school_id')->nullable()->after('id')->index()->constrained()->restrictOnDelete();

            $table->boolean('is_active')->default(true)->index()->after('password');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_id');
            $table->dropUnique(['phone']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['phone', 'is_active', 'must_change_password', 'password_changed_at']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
