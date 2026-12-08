<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id'])]
class UserTopicState extends Model
{
    protected function casts(): array
    {
        return [
            'mastery' => 'float',
            'evidence_count' => 'integer',
            'indicators' => 'array',
            'verification_stage' => 'integer',
            'verification_due_on' => 'date',
            'mastered_at' => 'datetime',
            'last_practiced_at' => 'datetime',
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
