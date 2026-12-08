<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id'])]
class UserSkillState extends Model
{
    protected function casts(): array
    {
        return [
            'mastery' => 'float',
            'prior' => 'float',
            'accuracy_recent' => 'float',
            'hint_rate' => 'float',
            'evidence_count' => 'integer',
            'sessions_count' => 'integer',
            'recommended_difficulty' => 'integer',
            'difficulty_changed_at' => 'datetime',
            'last_practiced_at' => 'datetime',
            'level' => 'integer',
            'level_changed_at' => 'datetime',
            'memorization_flag' => 'boolean',
            'indicators' => 'array',
            'calibrated_at' => 'datetime',
        ];
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
