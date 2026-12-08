<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_prompt_versions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60);
            $table->unsignedInteger('version');
            $table->text('system_prompt');
            $table->text('template');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();

            $table->unique(['key', 'version']);
        });

        Schema::create('ai_interactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('thread_uuid');
            $table->string('kind', 40);
            $table->foreignId('exercise_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('exercise_attempt_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_prompt_version_id')->nullable()->constrained()->nullOnDelete();
            $table->string('language', 5)->default('es');
            $table->text('user_message')->nullable();
            $table->text('response_text')->nullable();
            $table->string('status', 20);
            $table->json('validation')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'thread_uuid']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_interaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 30);
            $table->string('model', 80);
            $table->string('kind', 40);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->decimal('cost_usd', 12, 6)->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->string('status', 20);
            $table->string('error_code', 80)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('ai_generated_content', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ai_interaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('content_type', 30)->default('exercise');
            $table->foreignId('topic_id')->nullable()->constrained()->nullOnDelete();
            $table->json('payload');
            $table->string('validation_status', 20)->default('pending');
            $table->json('validation_report')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('published_exercise_id')->nullable()->constrained('exercises')->nullOnDelete();
            $table->timestamps();

            $table->index('validation_status');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_streaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('current_days')->default(0);
            $table->unsignedSmallInteger('longest_days')->default(0);
            $table->date('last_active_on')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80);
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
            $table->index('action');
        });

        Schema::create('sync_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_device_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('client_uuid');
            $table->string('item_type', 30);
            $table->char('payload_hash', 64);
            $table->string('status', 20);
            $table->json('result')->nullable();
            $table->timestamp('received_at');

            $table->unique(['user_id', 'client_uuid']);
        });

        Schema::create('progress_reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('period_type', 20);
            $table->date('period_start');
            $table->date('period_end');
            $table->json('data');
            $table->text('narrative')->nullable();
            $table->foreignId('ai_interaction_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'period_type', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_reports');
        Schema::dropIfExists('sync_events');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('user_streaks');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('ai_generated_content');
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_interactions');
        Schema::dropIfExists('ai_prompt_versions');
    }
};
