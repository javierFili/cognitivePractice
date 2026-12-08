<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Immutable snapshot of an exercise. Attempts always reference the exact version they answered.
 * answer_key is hidden from serialization: the client only ever receives ExercisePresenter output.
 */
#[Guarded(['id'])]
#[Hidden(['answer_key'])]
class ExerciseVersion extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'answer_key' => 'array',
            'solution_steps' => 'array',
            'common_mistakes' => 'array',
            'version' => 'integer',
        ];
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class)->withTrashed();
    }

    public function options(): HasMany
    {
        return $this->hasMany(ExerciseOption::class)->orderBy('position');
    }

    public function hints(): HasMany
    {
        return $this->hasMany(ExerciseHint::class)->orderBy('level');
    }
}
