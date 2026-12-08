<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded(['id'])]
class Exercise extends Model
{
    use HasUuid, SoftDeletes;

    public const STATUS_PUBLISHED = 'published';

    protected function casts(): array
    {
        return ['tags' => 'array', 'quality' => 'array', 'difficulty' => 'integer', 'estimated_seconds' => 'integer'];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ExerciseVersion::class)->orderBy('version');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(ExerciseVersion::class, 'current_version_id');
    }

    /** Secondary skills (Level 4 and integrated items), each with the share of evidence it receives. */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }

    public function secondarySkills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'exercise_skills')->withPivot('weight')->withTimestamps();
    }

    public function itemStat(): HasOne
    {
        return $this->hasOne(ExerciseItemStat::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)->whereNotNull('current_version_id');
    }
}
