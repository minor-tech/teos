<?php

// database/migrations/2026_09_25_000023_create_tasks.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A teacher's own planner tasks. A repeating task makes its next one when marked done
        // (previous_id points back, so "not done after all" can take the next one away again).
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->text('note')->nullable();
            $table->date('due_on');
            $table->time('due_time')->nullable();
            $table->foreignId('school_class_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('repeat', 10)->default('none');
            $table->foreignId('previous_id')->nullable()->index()->constrained('tasks')->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'done_at', 'due_on']);
            $table->index(['due_on', 'done_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
