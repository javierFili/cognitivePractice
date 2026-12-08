<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60);
            $table->unsignedInteger('version');
            $table->string('kind', 30);
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('criteria');
            $table->unsignedSmallInteger('time_limit_minutes')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['code', 'version']);
            $table->index('kind');
        });

        Schema::create('assessment_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->unsignedSmallInteger('position');
            $table->json('scoring')->nullable();
            $table->timestamps();

            $table->unique(['assessment_id', 'position']);
        });

        Schema::create('assessment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_version_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->decimal('weight', 5, 2)->default(1);
            $table->timestamps();

            $table->unique(['assessment_section_id', 'position']);
        });

        Schema::create('assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('in_progress');
            $table->json('conditions')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'assessment_id']);
        });

        Schema::create('assessment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_section_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('raw_score', 8, 3);
            $table->decimal('max_score', 8, 3);
            $table->decimal('normalized', 5, 2);
            $table->json('details')->nullable();
            $table->timestamps();

            $table->unique(['assessment_attempt_id', 'assessment_section_id'], 'assessment_results_attempt_section_unique');
            $table->unique(['assessment_attempt_id', 'skill_id'], 'assessment_results_attempt_skill_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_results');
        Schema::dropIfExists('assessment_attempts');
        Schema::dropIfExists('assessment_items');
        Schema::dropIfExists('assessment_sections');
        Schema::dropIfExists('assessments');
    }
};
