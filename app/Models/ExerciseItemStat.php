<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Empirical quality indicators of an exercise, recomputed by `content:item-stats`. */
#[Guarded(['id'])]
class ExerciseItemStat extends Model
{
    protected function casts(): array
    {
        return ['flags' => 'array', 'p_correct' => 'float', 'p_first' => 'float', 'time_ratio' => 'float', 'computed_at' => 'datetime'];
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
