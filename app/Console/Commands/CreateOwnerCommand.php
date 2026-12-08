<?php

namespace App\Console\Commands;

use App\Domain\Identity\UserProvisioner;
use App\Models\User;
use Database\Seeders\OwnerProfileSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('cognitive:create-owner {--email=} {--name=} {--without-profile : Do not apply the owner learning profile and baseline}')]
#[Description('Create the owner account (password is prompted and never stored in plain text).')]
class CreateOwnerCommand extends Command
{
    public function handle(UserProvisioner $provisioner): int
    {
        if (User::where('role', User::ROLE_OWNER)->exists()) {
            $this->error('Ya existe un propietario. Usa la recuperación de contraseña si la perdiste.');

            return self::FAILURE;
        }

        $email = $this->option('email') ?: text('Correo del propietario', required: true);
        $name = $this->option('name') ?: text('Nombre', required: true);
        $pass = password('Contraseña (mín. 12 caracteres)', required: true);

        $validator = Validator::make(compact('email', 'name') + ['password' => $pass], [
            'email' => ['required', 'email', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', Password::min(12)->letters()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = $provisioner->create(['name' => $name, 'email' => strtolower($email), 'password' => $pass], User::ROLE_OWNER);
        $user->forceFill(['email_verified_at' => now()])->save();

        if (! $this->option('without-profile')) {
            app(OwnerProfileSeeder::class)->applyTo($user);
        }

        $this->info("Propietario creado: {$user->email}");

        return self::SUCCESS;
    }
}
