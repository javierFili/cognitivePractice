<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Support\Facades\DB;

function seedSession(User $user, string $id): void
{
    DB::table('sessions')->insert([
        'id' => $id, 'user_id' => $user->id, 'ip_address' => '10.0.0.1',
        'user_agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/130', 'payload' => '', 'last_activity' => now()->timestamp,
    ]);
}

beforeEach(fn () => config(['session.driver' => 'database']));

it('lists only the user sessions without exposing raw ids', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    seedSession($user, 'session-of-user-aaaaaaaaaaaaaaaaaaaaaaaaaaaa');
    seedSession($other, 'session-of-other-bbbbbbbbbbbbbbbbbbbbbbbbbbb');

    $response = $this->actingAs($user)->get(route('sessions.index'))->assertOk();

    $sessions = $response->viewData('page')['props']['sessions'];
    expect(collect($sessions)->pluck('agent.platform')->all())->toContain('Android');
    expect(json_encode($sessions))->not->toContain('session-of-user')->not->toContain('session-of-other');
});

it('revokes a single session of the user but not of others', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    seedSession($user, 'mine-1111111111111111111111111111111111111');
    seedSession($other, 'theirs-22222222222222222222222222222222222');
    $mineKey = hash_hmac('sha256', 'mine-1111111111111111111111111111111111111', config('app.key'));
    $theirKey = hash_hmac('sha256', 'theirs-22222222222222222222222222222222222', config('app.key'));

    $this->actingAs($user)->delete(route('sessions.destroy', $theirKey));
    expect(DB::table('sessions')->where('id', 'theirs-22222222222222222222222222222222222')->exists())->toBeTrue();

    $this->actingAs($user)->delete(route('sessions.destroy', $mineKey));
    expect(DB::table('sessions')->where('id', 'mine-1111111111111111111111111111111111111')->exists())->toBeFalse();
});

it('requires the current password to close other sessions', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->delete(route('sessions.destroy-others'), ['password' => 'wrong'])
        ->assertSessionHasErrors('password');

    $this->actingAs($user)->delete(route('sessions.destroy-others'), ['password' => 'password'])
        ->assertRedirect(route('sessions.index'));

    expect(AuditLog::where('action', 'session.revoked_others')->exists())->toBeTrue();
});

it('cannot revoke a device of another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $device = UserDevice::create(['user_id' => $other->id, 'device_key_hash' => str_repeat('a', 64), 'label' => 'Móvil']);

    $this->actingAs($user)->delete(route('devices.revoke', $device->uuid))->assertNotFound();
    expect($device->fresh()->revoked_at)->toBeNull();
});
