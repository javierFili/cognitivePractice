<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id'])]
class AdaptiveDecision extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'state_before' => 'array',
            'evidence' => 'array',
            'recommendation' => 'array',
            'state_after' => 'array',
        ];
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
