<?php

namespace App\Http\Controllers\Sync;

use App\Domain\Sync\SyncService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function store(Request $request, SyncService $sync): JsonResponse
    {
        $data = $request->validate([
            'device_key' => ['nullable', 'string', 'min:32', 'max:128'],
            'items' => ['required', 'array', 'max:'.SyncService::MAX_ITEMS],
            'items.*.client_uuid' => ['required', 'uuid'],
            'items.*.type' => ['required', 'string', 'in:attempt,evaluation_state,evaluation_finish'],
            'items.*.payload' => ['required', 'array'],
        ]);
        $user = $request->user();
        $device = null;
        if ($data['device_key'] ?? null) {
            // The device key is a random secret kept by the client; only its hash is stored.
            $device = $user->devices()->firstOrCreate(['device_key_hash' => hash('sha256', $data['device_key'])], [
                'label' => self::label((string) $request->userAgent()),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 512),
            ]);
            if ($device->revoked_at) {
                return response()->json(['message' => 'Este dispositivo fue desvinculado. Inicia sesión de nuevo.'], 403);
            }
            $device->update(['last_seen_at' => now(), 'last_ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'))]);
        }

        return response()->json(['results' => $sync->apply($user, $data['items'], $device)]);
    }

    private static function label(string $ua): string
    {
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Dispositivo',
        };
        $browser = match (true) {
            str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => 'navegador',
        };

        return "{$browser} en {$os}";
    }
}
