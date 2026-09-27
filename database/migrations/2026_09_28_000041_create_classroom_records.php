<?php

// database/migrations/2026_09_28_000041_create_classroom_records.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Homework for a class and learning area. Only who did NOT submit is recorded (homework_misses); everyone
        // else counts as submitted. owner_id follows the class's owner (a teacher record).
        Schema::create('homework', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_area_id')->index()->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->date('set_on')->index();
            $table->date('due_on')->index();
            $table->boolean('checked')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_class_id', 'due_on']);
        });

        Schema::create('homework_misses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homework_id')->constrained('homework')->cascadeOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->cascadeOnDelete();
            $table->unique(['homework_id', 'learner_id']);
        });

        // A behaviour note about a learner: positive or a concern, a category, a short note, action taken, and a
        // national value where it fits. Restricted: the author, the class teacher and school admins.
        Schema::create('behaviour_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('kind', 10)->index();
            $table->string('category', 30);
            $table->string('note', 300);
            $table->string('action_taken', 300)->nullable();
            $table->string('value', 30)->nullable();
            $table->date('happened_on')->index();
            $table->timestamps();
        });

        // A contact with a learner's parent or guardian; a follow-up date makes a planner task. Restricted like behaviour.
        Schema::create('parent_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->date('contacted_on')->index();
            $table->string('guardian_name', 120)->nullable();
            $table->string('channel', 20);
            $table->string('reason', 150);
            $table->text('summary');
            $table->string('outcome', 300)->nullable();
            $table->date('follow_up_on')->nullable()->index();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->timestamps();
        });

        // Clubs, sports, societies and events, their members (with a role) and achievements (with a level).
        // School records: every teacher of the school sees them.
        Schema::create('cocurricular_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('kind', 20);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('cocurricular_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('cocurricular_activities')->cascadeOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->cascadeOnDelete();
            $table->string('role', 30);
            $table->date('joined_on')->nullable();
            $table->date('left_on')->nullable();
            $table->timestamps();
            $table->unique(['activity_id', 'learner_id']);
        });

        Schema::create('cocurricular_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('cocurricular_activities')->cascadeOnDelete();
            $table->foreignId('learner_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('level', 20);
            $table->date('achieved_on');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cocurricular_achievements');
        Schema::dropIfExists('cocurricular_members');
        Schema::dropIfExists('cocurricular_activities');
        Schema::dropIfExists('parent_contacts');
        Schema::dropIfExists('behaviour_entries');
        Schema::dropIfExists('homework_misses');
        Schema::dropIfExists('homework');
    }
};
