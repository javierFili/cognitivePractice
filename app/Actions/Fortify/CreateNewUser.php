<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Domain\Identity\InvitationService;
use App\Domain\Identity\UserProvisioner;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(
        private readonly InvitationService $invitations,
        private readonly UserProvisioner $provisioner,
    ) {}

    /**
     * Registration is controlled by REGISTRATION_MODE: "invite" requires a valid token bound to the
     * same e-mail, "closed" rejects every attempt and "open" must be enabled explicitly.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $mode = config('cognitive.registration_mode');

        if ($mode === 'closed') {
            throw ValidationException::withMessages(['email' => __('El registro está cerrado.')]);
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'invitation' => [$mode === 'invite' ? 'required' : 'nullable', 'string', 'max:100'],
            'timezone' => ['nullable', 'string', 'timezone:all'],
        ], [
            'invitation.required' => __('El registro requiere una invitación válida.'),
        ])->validate();

        $invitation = null;
        if ($mode === 'invite') {
            $invitation = $this->invitations->findUsable($input['invitation'] ?? null, $input['email']);
            if (! $invitation) {
                throw ValidationException::withMessages([
                    'invitation' => __('La invitación no es válida, ha caducado o pertenece a otro correo.'),
                ]);
            }
        }

        return $this->provisioner->create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ], User::ROLE_LEARNER, $invitation, $input['timezone'] ?? null);
    }
}
