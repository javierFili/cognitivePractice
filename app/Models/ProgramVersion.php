<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class ProgramVersion extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['strategy' => 'array', 'version' => 'integer', 'effective_from_day' => 'integer'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(LearningProgram::class, 'learning_program_id');
    }

    public function days(): HasMany
    {
        return $this->hasMany(ProgramDay::class)->orderBy('day_number');
    }
}
