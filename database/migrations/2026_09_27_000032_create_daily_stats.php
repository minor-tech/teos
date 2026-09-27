<?php

// database/migrations/2026_09_27_000032_create_daily_stats.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Today's small number cards, one row per teacher per day (written when Today is opened), so the
        // cards can show a real trend: scans waiting, classes with SBA gaps, planner tasks due.
        Schema::create('daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('scans')->default(0);
            $table->unsignedSmallInteger('sba')->default(0);
            $table->unsignedSmallInteger('tasks')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'date']);
            $table->index(['school_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_stats');
    }
};
