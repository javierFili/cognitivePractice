<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;

#[Guarded(['id'])]
class AiUsageLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['cost_usd' => 'float', 'input_tokens' => 'integer', 'output_tokens' => 'integer', 'latency_ms' => 'integer'];
    }
}
