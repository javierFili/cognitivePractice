<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * `role` is intentionally not fillable: it is only assigned by invitations or the owner command.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['id', 'password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuid, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public const ROLE_OWNER = 'owner';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_LEARNER = 'learner';

    public const ROLES = [self::ROLE_OWNER, self::ROLE_ADMIN, self::ROLE_LEARNER];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** Users are addressed by numeric id internally; uuid is only used where explicitly needed. */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_ADMIN], true);
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function programs(): HasMany
    {
        return $this->hasMany(LearningProgram::class);
    }

    public function dailySessions(): HasMany
    {
        return $this->hasMany(DailySession::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }

    public function skillStates(): HasMany
    {
        return $this->hasMany(UserSkillState::class);
    }

    public function topicStates(): HasMany
    {
        return $this->hasMany(UserTopicState::class);
    }

    public function notebookEntries(): HasMany
    {
        return $this->hasMany(NotebookEntry::class);
    }

    public function reviewSchedules(): HasMany
    {
        return $this->hasMany(ReviewSchedule::class);
    }

    public function adaptiveDecisions(): HasMany
    {
        return $this->hasMany(AdaptiveDecision::class);
    }

    public function assessmentAttempts(): HasMany
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    public function evaluationResponses(): HasMany
    {
        return $this->hasMany(EvaluationResponse::class);
    }

    public function transferProbes(): HasMany
    {
        return $this->hasMany(TransferProbe::class);
    }

    public function aiInteractions(): HasMany
    {
        return $this->hasMany(AiInteraction::class);
    }

    public function progressReports(): HasMany
    {
        return $this->hasMany(ProgressReport::class);
    }

    public function streak(): HasOne
    {
        return $this->hasOne(UserStreak::class);
    }

    public function activeProgram(): ?LearningProgram
    {
        return $this->programs()->where('status', 'active')->latest('id')->first();
    }

    /** Settings row, created with defaults on first access. */
    public function settingsOrDefault(): UserSetting
    {
        return $this->settings ?? $this->settings()->create([
            'timezone' => config('cognitive.default_timezone'),
            'training_weekdays' => UserSetting::DEFAULT_WEEKDAYS,
        ]);
    }

    public function timezone(): string
    {
        return $this->settings?->timezone ?? config('cognitive.default_timezone');
    }
}
