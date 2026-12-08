<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercise_attempts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->foreignId('exercise_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('daily_session_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('session_item_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_attempt_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('mode', 20);
            $table->json('response');
            $table->char('response_hash', 64);
            $table->boolean('is_correct')->nullable();
            $table->decimal('score', 5, 4)->default(0);
            $table->string('evaluation_status', 20);
            $table->string('evaluator', 80);
            $table->string('mistake_tag', 80)->nullable();
            $table->unsignedTinyInteger('hints_used')->default(0);
            $table->boolean('answer_revealed')->default(false);
            $table->unsignedTinyInteger('difficulty');
            $table->unsignedInteger('response_ms')->nullable();
            $table->unsignedInteger('active_ms')->nullable();
            $table->timestamp('shown_at')->nullable();
            $table->timestamp('submitted_at');
            $table->string('source', 20)->default('online');
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'exercise_id']);
            $table->index(['user_id', 'is_correct']);
            $table->index(['assessment_attempt_id']);
        });

        Schema::create('attempt_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->json('content');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('attempt_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('daily_session_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_attempt_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('session_item_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->json('payload')->nullable();
            $table->unsignedInteger('client_seq')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['daily_session_id', 'occurred_at']);
        });

        Schema::create('user_skill_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->decimal('mastery', 5, 4);
            $table->decimal('prior', 5, 4);
            $table->string('prior_source', 30)->default('default');
            $table->unsignedInteger('evidence_count')->default(0);
            $table->unsignedInteger('sessions_count')->default(0);
            $table->unsignedTinyInteger('recommended_difficulty')->default(1);
            $table->timestamp('difficulty_changed_at')->nullable();
            $table->string('band', 20);
            $table->decimal('accuracy_recent', 5, 4)->nullable();
            $table->decimal('hint_rate', 5, 4)->nullable();
            $table->timestamp('last_practiced_at')->nullable();
            $table->string('algorithm_version', 30);
            $table->timestamps();

            $table->unique(['user_id', 'skill_id']);
        });

        Schema::create('skill_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_attempt_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->decimal('mastery_before', 5, 4);
            $table->decimal('mastery_after', 5, 4);
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'skill_id', 'created_at']);
        });

        Schema::create('review_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->date('due_on');
            $table->unsignedSmallInteger('interval_days')->default(1);
            $table->decimal('ease', 4, 2)->default(2.30);
            $table->unsignedSmallInteger('repetitions')->default(0);
            $table->decimal('last_quality', 5, 4)->nullable();
            $table->unsignedInteger('completed_reviews')->default(0);
            $table->string('status', 20)->default('pending');
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'topic_id']);
            $table->index(['user_id', 'due_on', 'status']);
        });

        Schema::create('adaptive_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('daily_session_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('decision_type', 20);
            $table->string('rule', 40);
            $table->json('state_before')->nullable();
            $table->json('evidence');
            $table->json('recommendation');
            $table->json('state_after')->nullable();
            $table->string('algorithm_version', 30);
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adaptive_decisions');
        Schema::dropIfExists('review_schedules');
        Schema::dropIfExists('skill_events');
        Schema::dropIfExists('user_skill_states');
        Schema::dropIfExists('attempt_events');
        Schema::dropIfExists('attempt_feedback');
        Schema::dropIfExists('exercise_attempts');
    }
};
