<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Optional personal notebook (decision D13). Private to its owner. */
#[Guarded(['id', 'user_id'])]
class NotebookEntry extends Model
{
    use HasUuid;

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class)->withTrashed();
    }
}
