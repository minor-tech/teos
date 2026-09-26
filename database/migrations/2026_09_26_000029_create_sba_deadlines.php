<?php

// database/migrations/2026_09_26_000029_create_sba_deadlines.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // KNEC SBA deadlines, published centrally by the super admin so every teacher gets them.
        // grade null = every Junior School grade; learning_area null = every learning area, otherwise
        // matched by name to each school's own learning areas. Not school-owned.
        Schema::create('sba_deadlines', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->unsignedTinyInteger('grade')->nullable();
            $table->string('learning_area', 100)->nullable();
            $table->date('due_on')->index();
            $table->unsignedTinyInteger('required_assessments')->default(1);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['grade', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sba_deadlines');
    }
};
