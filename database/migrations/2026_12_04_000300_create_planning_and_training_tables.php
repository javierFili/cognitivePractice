<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_programs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('status', 20)->default('active');
            $table->date('starts_on');
            $table->unsignedSmallInteger('length_days')->default(90);
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('program_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_program_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('strategy');
            $table->string('reason');
            $table->unsignedSmallInteger('effective_from_day')->default(1);
            $table->string('algorithm_version', 30);
            $table->timestamp('created_at')->nullable();

            $table->unique(['learning_program_id', 'version']);
        });

        Schema::table('learning_programs', function (Blueprint $table) {
            $table->foreign('current_version_id')->references('id')->on('program_versions')->nullOnDelete();
        });

        Schema::create('program_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_version_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->date('scheduled_on');
            $table->unsignedTinyInteger('phase');
            $table->string('day_type', 20);
            $table->json('focus')->nullable();
            $table->unsignedSmallInteger('planned_minutes')->default(0);
            $table->string('status', 20)->default('planned');
            $table->date('rescheduled_to')->nullable();
            $table->timestamps();

            $table->unique(['program_version_id', 'day_number']);
            $table->index(['program_version_id', 'scheduled_on']);
        });

        Schema::create('learning_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->string('scope', 20);
            $table->unsignedSmallInteger('week_number')->nullable();
            $table->string('title');
            $table->string('metric', 20);
            $table->decimal('target_value', 10, 2);
            $table->decimal('current_value', 10, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->date('due_on')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'scope', 'status']);
            $table->unique(['learning_program_id', 'scope', 'week_number', 'skill_id', 'metric'], 'learning_goals_unique_scope');
        });

        Schema::create('daily_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_day_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->unsignedTinyInteger('planned_minutes');
            $table->string('status', 20)->default('in_progress');
            $table->json('plan');
            $table->string('seed', 64);
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->unsignedInteger('active_seconds')->default(0);
            $table->unsignedInteger('pause_seconds')->default(0);
            $table->text('reflection')->nullable();
            $table->string('algorithm_version', 30);
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'started_at']);
        });

        Schema::create('session_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_session_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('block', 40);
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->foreignId('exercise_version_id')->constrained()->restrictOnDelete();
            $table->string('reason', 30);
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->unique(['daily_session_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_items');
        Schema::dropIfExists('daily_sessions');
        Schema::dropIfExists('learning_goals');
        Schema::dropIfExists('program_days');
        Schema::table('learning_programs', fn (Blueprint $table) => $table->dropForeign(['current_version_id']));
        Schema::dropIfExists('program_versions');
        Schema::dropIfExists('learning_programs');
    }
};
