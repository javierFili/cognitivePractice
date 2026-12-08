<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class ProgramDay extends Model
{
    protected function casts(): array
    {
        return [
            'focus' => 'array',
            'scheduled_on' => 'date',
            'rescheduled_to' => 'date',
            'day_number' => 'integer',
            'phase' => 'integer',
            'planned_minutes' => 'integer',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProgramVersion::class, 'program_version_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(DailySession::class);
    }
}
