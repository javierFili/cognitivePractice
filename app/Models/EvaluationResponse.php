<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One answered item of the Cognitive Evaluation (docs/COGNITIVE_TEST_INTEGRATION.md §3). Immutable: there is no
 * update route. Kept apart from exercise_attempts so the training engine can never select test items.
 */
#[Guarded(['id'])]
class EvaluationResponse extends Model
{
    use HasUuid;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['item_ref' => 'array', 'response' => 'array', 'correct' => 'boolean', 'partial' => 'float',
            'omitted' => 'boolean', 'timed_out' => 'boolean', 'level' => 'integer', 'step' => 'integer', 'rt_ms' => 'integer'];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AssessmentAttempt::class, 'assessment_attempt_id');
    }
}
