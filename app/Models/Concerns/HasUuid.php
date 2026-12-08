<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Assigns a UUID on creation (unless one is supplied, e.g. idempotent client-generated ids)
 * and uses it as the route key so internal ids never appear in URLs.
 */
trait HasUuid
{
    public static function bootHasUuid(): void
    {
        static::creating(function ($model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
