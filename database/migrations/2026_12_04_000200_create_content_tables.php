<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained()->restrictOnDelete();
            $table->string('code', 60)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('baseline_key', 60)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skill_id')->constrained()->restrictOnDelete();
            $table->string('code', 80)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('phase')->default(1);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['skill_id', 'phase']);
        });

        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 120)->unique();
            $table->foreignId('topic_id')->constrained()->restrictOnDelete();
            $table->foreignId('skill_id')->constrained()->restrictOnDelete();
            $table->string('type', 40);
            $table->unsignedTinyInteger('difficulty');
            $table->string('status', 20)->default('draft');
            $table->string('validation_status', 20)->default('unvalidated');
            $table->string('source', 20)->default('seed');
            $table->unsignedSmallInteger('estimated_seconds')->default(60);
            $table->json('tags')->nullable();
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['skill_id', 'status', 'difficulty']);
            $table->index(['topic_id', 'status']);
            $table->index('type');
        });

        Schema::create('exercise_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('learning_objective', 500);
            $table->text('instructions')->nullable();
            $table->text('prompt');
            $table->json('payload');
            $table->json('answer_key');
            $table->text('explanation');
            $table->json('solution_steps');
            $table->json('common_mistakes')->nullable();
            $table->char('content_hash', 64);
            $table->string('change_note')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['exercise_id', 'version']);
            $table->index('content_hash');
        });

        Schema::table('exercises', function (Blueprint $table) {
            $table->foreign('current_version_id')->references('id')->on('exercise_versions')->nullOnDelete();
        });

        Schema::create('exercise_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_version_id')->constrained()->cascadeOnDelete();
            $table->string('option_key', 10);
            $table->text('label');
            $table->boolean('is_correct')->default(false);
            $table->string('mistake_tag', 80)->nullable();
            $table->text('feedback')->nullable();
            $table->unsignedTinyInteger('position')->default(0);

            $table->unique(['exercise_version_id', 'option_key']);
        });

        Schema::create('exercise_hints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_version_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->text('content');

            $table->unique(['exercise_version_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercise_hints');
        Schema::dropIfExists('exercise_options');
        Schema::table('exercises', fn (Blueprint $table) => $table->dropForeign(['current_version_id']));
        Schema::dropIfExists('exercise_versions');
        Schema::dropIfExists('exercises');
        Schema::dropIfExists('topics');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('domains');
    }
};
