<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A scheduled first attempt in a different task format of a skill (docs/GENERAL_COGNITIVE_TRANSFER.md §3.1). */
#[Guarded(['id'])]
class TransferProbe extends Model
{
    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
