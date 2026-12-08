<?php

namespace App\Domain\Identity;

use App\Domain\Platform\AuditLogger;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

class InvitationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Creates an invitation and returns the plain token (only shown once; we store its hash).
     *
     * @return array{invitation: Invitation, token: string}
     */
    public function create(User $inviter, string $email, string $role = User::ROLE_LEARNER): array
    {
        if (! in_array($role, [User::ROLE_ADMIN, User::ROLE_LEARNER], true)) {
            throw new InvalidArgumentException('Invalid role for invitation.');
        }

        $token = Str::random(48);
        $invitation = Invitation::create([
            'email' => Str::lower($email),
            'token_hash' => self::hash($token),
            'role' => $role,
            'invited_by' => $inviter->id,
            'expires_at' => now()->addDays(config('cognitive.invitation_ttl_days')),
        ]);

        $this->audit->log($inviter, 'invitation.created', $invitation, ['email' => $invitation->email, 'role' => $role]);

        return ['invitation' => $invitation, 'token' => $token];
    }

    public function findUsable(?string $token, ?string $email = null): ?Invitation
    {
        if (! $token) {
            return null;
        }

        $invitation = Invitation::where('token_hash', self::hash($token))->first();

        if (! $invitation || ! $invitation->isUsable()) {
            return null;
        }

        if ($email !== null && Str::lower($email) !== $invitation->email) {
            return null;
        }

        return $invitation;
    }

    public function revoke(User $actor, Invitation $invitation): void
    {
        $invitation->update(['expires_at' => now()]);
        $this->audit->log($actor, 'invitation.revoked', $invitation);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
