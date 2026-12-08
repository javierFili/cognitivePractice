<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class AssessmentAttempt extends Model
{
    use HasUuid;

    /** The engine snapshot can reach ~100 kB: loaded only where it is needed. */
    protected $hidden = ['engine_state'];

    protected function casts(): array
    {
        return ['conditions' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'state_saved_at' => 'datetime',
            'seed' => 'integer', 'global_index' => 'float', 'global_index_se' => 'float'];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }

    public function evaluationResponses(): HasMany
    {
        return $this->hasMany(EvaluationResponse::class)->orderBy('id');
    }

    public function exerciseAttempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }
}
