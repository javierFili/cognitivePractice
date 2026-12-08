<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id'])]
class ReviewSchedule extends Model
{
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'ease' => 'float',
            'last_quality' => 'float',
            'interval_days' => 'integer',
            'repetitions' => 'integer',
            'completed_reviews' => 'integer',
            'last_reviewed_at' => 'datetime',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
