<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v1.2 (docs/UPDATED_IMPLEMENTATION_ROADMAP.md): Cognitive Evaluation module (the original test, item-level
 * responses kept apart from the training bank), task formats and secondary skills for transfer and Level 4,
 * transfer probes, item statistics and explanation scores. Additive and reversible: no existing data changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->char('form', 1)->nullable()->after('status');
            $table->unsignedInteger('seed')->nullable()->after('form');
            $table->string('engine_version', 20)->nullable()->after('seed');
            $table->string('source', 20)->default('platform')->after('engine_version');
            $table->string('scoring_status', 20)->nullable()->after('source');
            $table->decimal('global_index', 5, 1)->nullable()->after('scoring_status');
            $table->decimal('global_index_se', 5, 1)->nullable()->after('global_index');
            $table->longText('engine_state')->nullable()->after('global_index_se');
            $table->string('external_session_id', 64)->nullable()->after('engine_state');
            $table->timestamp('state_saved_at')->nullable()->after('external_session_id');
            $table->unique(['user_id', 'external_session_id']);
        });

        // Creativity is descriptive (outside the global index): its result has no 0–100 score.
        Schema::table('assessment_results', function (Blueprint $table) {
            $table->decimal('normalized', 5, 2)->nullable()->change();
        });

        Schema::create('evaluation_responses', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('module_id', 30);
            $table->unsignedSmallInteger('step');
            $table->json('item_ref');
            $table->string('item_id', 80)->nullable();
            $table->unsignedTinyInteger('level');
            $table->json('response')->nullable();
            $table->boolean('correct')->nullable();
            $table->decimal('partial', 5, 4)->nullable();
            $table->unsignedInteger('rt_ms')->nullable();
            $table->boolean('omitted')->default(false);
            $table->boolean('timed_out')->default(false);
            $table->string('error_type', 30)->nullable();
            $table->string('source', 20)->default('online');
            $table->timestamp('created_at')->nullable();

            $table->unique(['assessment_attempt_id', 'module_id', 'step']);
            $table->index(['user_id', 'module_id']);
        });

        Schema::table('exercises', function (Blueprint $table) {
            $table->string('format', 20)->nullable()->after('context');
            $table->json('quality')->nullable()->after('tags');
            $table->index(['skill_id', 'format']);
        });

        Schema::table('exercise_versions', function (Blueprint $table) {
            $table->text('rationale')->nullable()->after('solution_steps');
        });

        Schema::create('exercise_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->decimal('weight', 4, 2)->default(0.4);
            $table->timestamps();
            $table->unique(['exercise_id', 'skill_id']);
        });

        Schema::create('exercise_item_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('first_attempts')->default(0);
            $table->decimal('p_correct', 5, 4)->nullable();
            $table->decimal('p_first', 5, 4)->nullable();
            $table->unsignedInteger('median_ms')->nullable();
            $table->decimal('time_ratio', 6, 3)->nullable();
            $table->json('flags')->nullable();
            $table->timestamp('computed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('exercise_attempts', function (Blueprint $table) {
            $table->unsignedTinyInteger('explanation_score')->nullable()->after('self_explanation');
        });

        Schema::create('transfer_probes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->string('source_format', 20);
            $table->string('target_format', 20);
            $table->date('due_on');
            $table->string('status', 20)->default('pending');
            $table->foreignId('exercise_attempt_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'status', 'due_on']);
            $table->index(['user_id', 'skill_id', 'source_format']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_probes');
        Schema::table('exercise_attempts', fn (Blueprint $table) => $table->dropColumn('explanation_score'));
        Schema::dropIfExists('exercise_item_stats');
        Schema::dropIfExists('exercise_skills');
        Schema::table('exercise_versions', fn (Blueprint $table) => $table->dropColumn('rationale'));
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropIndex(['skill_id', 'format']);
            $table->dropColumn(['format', 'quality']);
        });
        Schema::dropIfExists('evaluation_responses');
        DB::table('assessment_results')->whereNull('normalized')->update(['normalized' => 0]);
        Schema::table('assessment_results', function (Blueprint $table) {
            $table->decimal('normalized', 5, 2)->nullable(false)->change();
        });
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'external_session_id']);
            $table->dropColumn(['form', 'seed', 'engine_version', 'source', 'scoring_status', 'global_index', 'global_index_se',
                'engine_state', 'external_session_id', 'state_saved_at']);
        });
    }
};
