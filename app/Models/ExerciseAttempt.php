<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Immutable attempt record. Only created through AttemptRecorder; updates are refused.
 */
#[Guarded(['id'])]
class ExerciseAttempt extends Model
{
    use HasUuid;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Exercise attempts are immutable.');
        });
    }

    protected function casts(): array
    {
        return [
            'response' => 'array',
            'is_correct' => 'boolean',
            'score' => 'float',
            'answer_revealed' => 'boolean',
            'notes_used' => 'boolean',
            'hints_used' => 'integer',
            'difficulty' => 'integer',
            'response_ms' => 'integer',
            'active_ms' => 'integer',
            'shown_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class)->withTrashed();
    }

    public function exerciseVersion(): BelongsTo
    {
        return $this->belongsTo(ExerciseVersion::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(DailySession::class, 'daily_session_id');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(AttemptFeedback::class);
    }
}
