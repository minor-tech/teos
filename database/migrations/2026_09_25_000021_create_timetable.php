<?php

// database/migrations/2026_09_25_000021_create_timetable.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The school day (start, lesson length, breaks, school days), shared by the school's teachers.
        // Null = TEOS's defaults (config('teos.school_day')).
        Schema::table('schools', function (Blueprint $table) {
            $table->json('school_day')->nullable()->after('plan');
        });

        // A teacher's own timetable: what they teach in each lesson of each school day.
        Schema::create('timetable_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('day'); // 1 = Monday ... 6 = Saturday
            $table->unsignedTinyInteger('lesson'); // 1 = the first lesson of the day
            $table->foreignId('school_class_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('learning_area_id')->index()->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['teacher_id', 'day', 'lesson']);
            $table->index(['school_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_slots');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('school_day');
        });
    }
};
