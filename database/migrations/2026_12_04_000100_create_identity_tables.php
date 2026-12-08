<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('primary_language', 10)->default('es');
            $table->string('english_level', 20)->nullable();
            $table->string('professional_interest')->nullable();
            $table->json('current_technologies')->nullable();
            $table->string('technical_goal')->nullable();
            $table->json('future_interests')->nullable();
            $table->json('learning_preferences')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('timezone', 64)->default('UTC');
            $table->string('locale', 10)->default('es');
            $table->unsignedTinyInteger('default_session_minutes')->default(30);
            $table->unsignedSmallInteger('daily_goal_minutes')->default(30);
            $table->json('training_weekdays');
            $table->boolean('ai_enabled')->default(true);
            $table->string('ai_language', 5)->default('es');
            $table->boolean('guided_mode')->default(false);
            $table->boolean('show_timer')->default(true);
            $table->boolean('reduced_motion')->default(false);
            $table->timestamps();
        });

        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('device_key_hash', 64);
            $table->string('label', 120)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->char('last_ip_hash', 64)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'device_key_hash']);
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->char('token_hash', 64)->unique();
            $table->string('role', 20)->default('learner');
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('accepted_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('user_devices');
        Schema::dropIfExists('user_settings');
        Schema::dropIfExists('user_profiles');
    }
};
