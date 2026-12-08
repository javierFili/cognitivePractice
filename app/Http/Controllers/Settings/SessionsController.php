<?php

namespace App\Http\Controllers\Settings;

use App\Domain\Identity\ActiveSessionService;
use App\Domain\Platform\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\UserDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SessionsController extends Controller
{
    public function __construct(
        private readonly ActiveSessionService $sessions,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Sessions', [
            'sessions' => $this->sessions->list($user, $request->session()->getId()),
            'devices' => $user->devices()->latest('last_seen_at')->get()
                ->map(fn (UserDevice $d) => [
                    'uuid' => $d->uuid,
                    'label' => $d->label,
                    'user_agent' => $d->user_agent,
                    'last_seen_at' => $d->last_seen_at?->toIso8601String(),
                    'revoked' => $d->revoked_at !== null,
                ]),
        ]);
    }

    public function destroy(Request $request, string $key): RedirectResponse
    {
        if ($this->sessions->revoke($request->user(), $key, $request->session()->getId())) {
            $this->audit->log($request->user(), 'session.revoked');
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Sesión cerrada.']);
        }

        return to_route('sessions.index');
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        Auth::logoutOtherDevices($request->input('password'));
        $count = $this->sessions->revokeOthers($request->user(), $request->session()->getId());
        $this->audit->log($request->user(), 'session.revoked_others', null, ['count' => $count]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se cerraron las demás sesiones.']);

        return to_route('sessions.index');
    }

    public function revokeDevice(Request $request, string $uuid): RedirectResponse
    {
        $device = $request->user()->devices()->where('uuid', $uuid)->firstOrFail();
        $device->update(['revoked_at' => now()]);
        $this->audit->log($request->user(), 'device.revoked', $device);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dispositivo desvinculado.']);

        return to_route('sessions.index');
    }
}
