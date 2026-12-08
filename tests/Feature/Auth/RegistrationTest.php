<?php

use App\Domain\Identity\InvitationService;
use App\Models\User;

function invite(string $email = 'nuevo@example.com', string $role = 'learner'): string
{
    $owner = User::factory()->owner()->create();

    return app(InvitationService::class)->create($owner, $email, $role)['token'];
}

it('renders the registration screen explaining that an invitation is needed', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/Register')->where('invitation', null)->where('registrationMode', 'invite'));
});

it('renders the registration form for a valid invitation', function () {
    $token = invite();

    $this->get(route('register', ['invitation' => $token]))
        ->assertInertia(fn ($page) => $page->where('invitation.email', 'nuevo@example.com'));
});

it('rejects registration without an invitation in invite mode', function () {
    $this->post(route('register.store'), [
        'name' => 'Test', 'email' => 'test@example.com', 'password' => 'password', 'password_confirmation' => 'password',
    ])->assertSessionHasErrors('invitation');

    $this->assertGuest();
    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

it('registers a user with a valid invitation and provisions defaults', function () {
    $token = invite('nuevo@example.com', 'admin');

    $response = $this->post(route('register.store'), [
        'name' => 'Nuevo', 'email' => 'nuevo@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        'invitation' => $token, 'timezone' => 'America/Bogota',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'nuevo@example.com')->first();
    expect($user->role)->toBe('admin')
        ->and($user->uuid)->not->toBeEmpty()
        ->and($user->settings->timezone)->toBe('America/Bogota')
        ->and($user->profile)->not->toBeNull()
        ->and($user->streak)->not->toBeNull();
});

it('does not allow an invitation to be used with a different email or twice', function () {
    $token = invite('nuevo@example.com');

    $this->post(route('register.store'), [
        'name' => 'X', 'email' => 'otro@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'invitation' => $token,
    ])->assertSessionHasErrors('invitation');

    $this->post(route('register.store'), [
        'name' => 'X', 'email' => 'nuevo@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'invitation' => $token,
    ]);
    auth()->logout();

    $this->post(route('register.store'), [
        'name' => 'Y', 'email' => 'nuevo@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'invitation' => $token,
    ])->assertSessionHasErrors();

    expect(User::where('email', 'nuevo@example.com')->count())->toBe(1);
});

it('rejects expired invitations', function () {
    $token = invite();
    $this->travel(8)->days();

    $this->post(route('register.store'), [
        'name' => 'X', 'email' => 'nuevo@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'invitation' => $token,
    ])->assertSessionHasErrors('invitation');
});

it('rejects every registration in closed mode', function () {
    config(['cognitive.registration_mode' => 'closed']);
    $token = invite();

    $this->post(route('register.store'), [
        'name' => 'X', 'email' => 'nuevo@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'invitation' => $token,
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('allows public registration only when explicitly opened', function () {
    config(['cognitive.registration_mode' => 'open']);

    $this->post(route('register.store'), [
        'name' => 'Libre', 'email' => 'libre@example.com', 'password' => 'password', 'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    expect(User::where('email', 'libre@example.com')->value('role'))->toBe('learner');
});

it('never lets the client choose its role', function () {
    config(['cognitive.registration_mode' => 'open']);

    $this->post(route('register.store'), [
        'name' => 'Hacker', 'email' => 'h@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'role' => 'owner',
    ]);

    expect(User::where('email', 'h@example.com')->value('role'))->toBe('learner');
});
