<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Identity\InvitationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InvitationStoreRequest;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function __construct(private readonly InvitationService $invitations) {}

    public function index(Request $request): Response
    {
        Gate::authorize('manage-invitations');

        return Inertia::render('admin/Invitations', [
            'invitations' => Invitation::latest()->paginate(20)->through(fn (Invitation $i) => [
                'id' => $i->id,
                'email' => $i->email,
                'role' => $i->role,
                'expires_at' => $i->expires_at->toIso8601String(),
                'accepted_at' => $i->accepted_at?->toIso8601String(),
                'usable' => $i->isUsable(),
            ]),
            'registrationMode' => config('cognitive.registration_mode'),
            'createdLink' => $request->session()->get('invitation_link'),
        ]);
    }

    public function store(InvitationStoreRequest $request): RedirectResponse
    {
        $result = $this->invitations->create($request->user(), $request->validated('email'), $request->validated('role'));

        // The plain token is shown once (flashed), never stored.
        return to_route('admin.invitations.index')
            ->with('invitation_link', route('register', ['invitation' => $result['token']]));
    }

    public function destroy(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('manage-invitations');
        $this->invitations->revoke($request->user(), $invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Invitación revocada.']);

        return to_route('admin.invitations.index');
    }
}
