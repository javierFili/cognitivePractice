<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class LearningProgram extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'length_days' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ProgramVersion::class)->orderBy('version');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(ProgramVersion::class, 'current_version_id');
    }

    public function goals(): HasMany
    {
        return $this->hasMany(LearningGoal::class);
    }
}
