<?php

namespace App\Domain\Identity;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lists and revokes the user's browser sessions (database session driver). Session ids are never
 * exposed: the client only sees an HMAC of the id, which is matched server-side within the user's rows.
 */
class ActiveSessionService
{
    public function list(User $user, string $currentSessionId): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($row) => [
                'key' => $this->key($row->id),
                'ip_address' => $row->ip_address,
                'agent' => $this->describeAgent((string) $row->user_agent),
                'last_active' => Carbon::createFromTimestamp($row->last_activity)->toIso8601String(),
                'is_current' => hash_equals($row->id, $currentSessionId),
            ]);
    }

    public function revoke(User $user, string $key, string $currentSessionId): bool
    {
        $ids = DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->pluck('id');

        foreach ($ids as $id) {
            if (hash_equals($this->key($id), $key) && ! hash_equals($id, $currentSessionId)) {
                return DB::table(config('session.table', 'sessions'))->where('id', $id)->where('user_id', $user->id)->delete() > 0;
            }
        }

        return false;
    }

    public function revokeOthers(User $user, string $currentSessionId): int
    {
        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }

    private function key(string $id): string
    {
        return hash_hmac('sha256', $id, (string) config('app.key'));
    }

    private function describeAgent(string $agent): array
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Navegador',
        };
        $platform = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Desconocido',
        };
        $mobile = in_array($platform, ['Android', 'iOS'], true);

        return compact('browser', 'platform', 'mobile');
    }
}
