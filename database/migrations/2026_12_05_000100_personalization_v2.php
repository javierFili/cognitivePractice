<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Personalization v2 (docs/PERSONALIZATION_CHANGELOG.md): item families and contexts, error taxonomy,
 * micro-lessons, indicator-based skill/topic states, session modules, verification reviews, notebook,
 * per-user assessments and no-help mode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->string('family_code', 120)->nullable()->after('code');
            $table->string('context', 20)->nullable()->after('family_code');
            $table->index('family_code');
        });

        Schema::table('exercise_options', function (Blueprint $table) {
            $table->string('error_category', 20)->nullable()->after('mistake_tag');
        });

        Schema::create('error_taxonomy', function (Blueprint $table) {
            $table->id();
            $table->string('mistake_tag', 80)->unique();
            $table->string('category', 20);
            $table->timestamps();
        });

        Schema::table('exercise_attempts', function (Blueprint $table) {
            $table->string('error_category', 20)->nullable()->after('mistake_tag');
            $table->string('error_source', 20)->nullable()->after('error_category');
            $table->text('self_explanation')->nullable()->after('error_source');
            $table->boolean('notes_used')->default(false)->after('answer_revealed');
            $table->string('item_mode', 20)->nullable()->after('mode');
            $table->index(['user_id', 'error_category']);
        });

        Schema::table('user_skill_states', function (Blueprint $table) {
            $table->string('state', 20)->default('no_evidence')->after('band');
            $table->unsignedTinyInteger('level')->default(1)->after('state');
            $table->timestamp('level_changed_at')->nullable()->after('level');
            $table->boolean('memorization_flag')->default(false)->after('level_changed_at');
            $table->json('indicators')->nullable()->after('memorization_flag');
            $table->timestamp('calibrated_at')->nullable()->after('indicators');
        });

        Schema::create('user_topic_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->string('state', 20)->default('no_evidence');
            $table->decimal('mastery', 5, 4)->default(0);
            $table->unsignedInteger('evidence_count')->default(0);
            $table->json('indicators')->nullable();
            $table->unsignedTinyInteger('verification_stage')->default(0);
            $table->date('verification_due_on')->nullable();
            $table->timestamp('mastered_at')->nullable();
            $table->timestamp('last_practiced_at')->nullable();
            $table->string('algorithm_version', 30);
            $table->timestamps();

            $table->unique(['user_id', 'topic_id']);
            $table->index(['user_id', 'verification_due_on']);
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('summary', 300);
            $table->text('body');
            $table->json('method');
            $table->json('worked_example');
            $table->json('key_ideas');
            $table->json('common_pitfalls')->nullable();
            $table->char('content_hash', 64);
            $table->timestamps();
        });

        Schema::create('lesson_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('views')->default(1);
            $table->timestamp('first_viewed_at');
            $table->timestamp('last_viewed_at');

            $table->unique(['user_id', 'lesson_id']);
        });

        Schema::table('session_items', function (Blueprint $table) {
            $table->foreignId('lesson_id')->nullable()->after('exercise_version_id')->constrained()->nullOnDelete();
            $table->string('item_mode', 20)->default('independent')->after('reason');
            $table->boolean('ask_explanation')->default(false)->after('item_mode');
        });

        Schema::table('user_settings', function (Blueprint $table) {
            $table->boolean('no_help_mode')->default(false)->after('guided_mode');
        });

        Schema::table('assessments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::create('notebook_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('exercise_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160)->nullable();
            $table->text('body');
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notebook_entries');
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('user_settings', fn (Blueprint $table) => $table->dropColumn('no_help_mode'));
        Schema::table('session_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lesson_id');
            $table->dropColumn(['item_mode', 'ask_explanation']);
        });
        Schema::dropIfExists('lesson_views');
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('user_topic_states');
        Schema::table('user_skill_states', fn (Blueprint $table) => $table->dropColumn(['state', 'level', 'level_changed_at', 'memorization_flag', 'indicators', 'calibrated_at']));
        Schema::table('exercise_attempts', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'error_category']);
            $table->dropColumn(['error_category', 'error_source', 'self_explanation', 'notes_used', 'item_mode']);
        });
        Schema::dropIfExists('error_taxonomy');
        Schema::table('exercise_options', fn (Blueprint $table) => $table->dropColumn('error_category'));
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropIndex(['family_code']);
            $table->dropColumn(['family_code', 'context']);
        });
    }
};
