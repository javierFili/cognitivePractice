<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

#[Guarded(['id'])]
#[WithoutTimestamps]
class SyncEvent extends Model
{
    protected function casts(): array
    {
        return ['result' => 'array', 'received_at' => 'datetime'];
    }
}
