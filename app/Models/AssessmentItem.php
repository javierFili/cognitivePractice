<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id'])]
class AssessmentItem extends Model
{
    protected function casts(): array
    {
        return ['weight' => 'float'];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(AssessmentSection::class, 'assessment_section_id');
    }

    public function exerciseVersion(): BelongsTo
    {
        return $this->belongsTo(ExerciseVersion::class);
    }
}
