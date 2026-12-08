<?php

namespace App\Domain\Identity;

use App\Domain\Platform\AuditLogger;
use App\Models\Invitation;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Support\Facades\DB;

/**
 * Creates a user together with the rows every account needs (profile, settings, streak).
 */
class UserProvisioner
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $attributes, string $role = User::ROLE_LEARNER, ?Invitation $invitation = null, ?string $timezone = null): User
    {
        return DB::transaction(function () use ($attributes, $role, $invitation, $timezone) {
            $user = new User($attributes);
            $user->role = $invitation?->role ?? $role;
            $user->save();

            $this->ensureDefaults($user, $timezone);

            if ($invitation) {
                $invitation->update(['accepted_at' => now(), 'accepted_user_id' => $user->id]);
            }

            $this->audit->log($user, 'user.registered', $user, ['role' => $user->role, 'via_invitation' => (bool) $invitation]);

            return $user;
        });
    }

    public function ensureDefaults(User $user, ?string $timezone = null): void
    {
        $user->profile()->firstOrCreate([], ['primary_language' => 'es']);
        $user->settings()->firstOrCreate([], [
            'timezone' => $timezone && in_array($timezone, timezone_identifiers_list(), true) ? $timezone : config('cognitive.default_timezone'),
            'training_weekdays' => UserSetting::DEFAULT_WEEKDAYS,
        ]);
        $user->streak()->firstOrCreate([]);
    }
}
