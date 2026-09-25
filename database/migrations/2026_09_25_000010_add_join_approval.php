<?php

// database/migrations/2026_09_25_000010_add_join_approval.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // True while a teacher waits for a school admin to approve them. Existing users default to false,
        // so nothing needs backfilling.
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('awaiting_approval')->default(false)->index()->after('is_active');
        });

        // A teacher asking to join a claimed school; approved or declined by that school's admin.
        Schema::create('school_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('decided_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_join_requests');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['awaiting_approval']);
            $table->dropColumn('awaiting_approval');
        });
    }
};
