<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;

#[Guarded(['id'])]
class UserStreak extends Model
{
    protected function casts(): array
    {
        return ['last_active_on' => 'date'];
    }
}
