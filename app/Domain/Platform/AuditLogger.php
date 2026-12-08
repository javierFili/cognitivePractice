<?php

namespace App\Domain\Platform;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Records security-relevant operations. Never pass secrets: metadata keys that look sensitive are dropped.
 */
class AuditLogger
{
    private const SENSITIVE = ['password', 'token', 'secret', 'api_key', 'key', 'answer_key'];

    public function log(?User $user, string $action, ?Model $subject = null, array $metadata = []): AuditLog
    {
        $ip = request()?->ip();

        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => Arr::except($metadata, self::SENSITIVE) ?: null,
            'ip_hash' => $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
        ]);
    }
}
