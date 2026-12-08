<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id', 'user_id'])]
class UserSetting extends Model
{
    public const DEFAULT_WEEKDAYS = [1, 2, 3, 4, 5, 6];

    protected function casts(): array
    {
        return [
            'training_weekdays' => 'array',
            'ai_enabled' => 'boolean',
            'guided_mode' => 'boolean',
            'no_help_mode' => 'boolean',
            'show_timer' => 'boolean',
            'reduced_motion' => 'boolean',
            'default_session_minutes' => 'integer',
            'daily_goal_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
