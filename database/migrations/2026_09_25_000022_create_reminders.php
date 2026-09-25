<?php

// database/migrations/2026_09_25_000022_create_reminders.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each teacher's reminder choices (App\Support\Reminders\ReminderSettings); null = defaults.
        Schema::table('users', function (Blueprint $table) {
            $table->json('reminder_settings')->nullable();
        });

        // Laravel's database notifications: the in-app reminders a teacher sees in TEOS.
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        // One row per reminder sent, so the engine never sends the same reminder twice.
        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 120);
            $table->timestamp('sent_at')->index();
            $table->unique(['user_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
        Schema::dropIfExists('notifications');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('reminder_settings');
        });
    }
};
