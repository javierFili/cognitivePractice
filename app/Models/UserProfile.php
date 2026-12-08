<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id', 'user_id'])]
class UserProfile extends Model
{
    protected function casts(): array
    {
        return [
            'current_technologies' => 'array',
            'future_interests' => 'array',
            'learning_preferences' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
