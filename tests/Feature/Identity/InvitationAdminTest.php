<?php

use App\Models\Invitation;
use App\Models\User;

it('forbids learners from managing invitations', function () {
    $learner = User::factory()->create();

    $this->actingAs($learner)->get(route('admin.invitations.index'))->assertForbidden();
    $this->actingAs($learner)->post(route('admin.invitations.store'), ['email' => 'a@b.com', 'role' => 'learner'])->assertForbidden();
});

it('lets the owner create an invitation and shows the link only once', function () {
    $owner = User::factory()->owner()->create();

    $response = $this->actingAs($owner)->post(route('admin.invitations.store'), ['email' => 'Amigo@Example.com', 'role' => 'learner']);
    $response->assertRedirect(route('admin.invitations.index'));
    $link = session('invitation_link');

    expect($link)->toContain('invitation=');
    $invitation = Invitation::first();
    expect($invitation->email)->toBe('amigo@example.com')
        ->and($invitation->token_hash)->not->toContain(substr($link, -48));

    $this->actingAs($owner)->get(route('admin.invitations.index'))
        ->assertInertia(fn ($page) => $page->where('invitations.data.0.email', 'amigo@example.com')->missing('invitations.data.0.token_hash'));
});

it('cannot invite an existing user or grant owner role', function () {
    $owner = User::factory()->owner()->create();
    User::factory()->create(['email' => 'ya@example.com']);

    $this->actingAs($owner)->post(route('admin.invitations.store'), ['email' => 'ya@example.com', 'role' => 'learner'])->assertSessionHasErrors('email');
    $this->actingAs($owner)->post(route('admin.invitations.store'), ['email' => 'x@example.com', 'role' => 'owner'])->assertSessionHasErrors('role');
});

it('revokes invitations', function () {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner)->post(route('admin.invitations.store'), ['email' => 'x@example.com', 'role' => 'learner']);
    $invitation = Invitation::first();

    $this->actingAs($owner)->delete(route('admin.invitations.destroy', $invitation));

    expect($invitation->fresh()->isUsable())->toBeFalse();
});
