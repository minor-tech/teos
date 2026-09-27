<?php

// database/migrations/2026_09_27_000034_add_all_grades.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PP1 and PP2 are stored as -1 and 0 (App\Enums\Grade), so the grade columns become signed.
        // Existing Grades 7–9 keep their values.
        Schema::table('school_classes', function (Blueprint $table) {
            $table->tinyInteger('grade')->change();
        });

        Schema::table('learning_areas', function (Blueprint $table) {
            $table->tinyInteger('grade')->change();
        });

        // The grades a school uses (list of grade numbers); null = Grades 7–9, as before.
        Schema::table('schools', function (Blueprint $table) {
            $table->json('grades')->nullable()->after('assessment_settings');
        });

        // The grades a teacher says they teach, on top of the grades of their classes; null = none chosen.
        Schema::table('users', function (Blueprint $table) {
            $table->json('grades')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('grades');
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('grades');
        });

        Schema::table('learning_areas', function (Blueprint $table) {
            $table->unsignedTinyInteger('grade')->change();
        });

        Schema::table('school_classes', function (Blueprint $table) {
            $table->unsignedTinyInteger('grade')->change();
        });
    }
};
