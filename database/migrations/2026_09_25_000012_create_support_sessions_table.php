<?php

// database/migrations/2026_09_25_000012_create_support_sessions_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every time the super admin signs in as a teacher or school admin to help them.
        Schema::create('support_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('super_admin_id')->index()->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable()->index();
            $table->string('ended_by', 20)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_sessions');
    }
};
