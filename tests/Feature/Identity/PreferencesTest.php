<?php

use App\Models\User;

it('shows preferences with defaults created on demand', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('preferences.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('settings/Preferences')
            ->where('settings.timezone', config('cognitive.default_timezone'))
            ->where('settings.training_weekdays', [1, 2, 3, 4, 5, 6]));
});

it('updates preferences with validation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('preferences.update'), [
        'timezone' => 'America/Mexico_City', 'locale' => 'es', 'default_session_minutes' => 15, 'daily_goal_minutes' => 30,
        'training_weekdays' => [5, 1, 3], 'ai_enabled' => false, 'ai_language' => 'en', 'guided_mode' => true,
        'show_timer' => false, 'reduced_motion' => true,
    ])->assertRedirect(route('preferences.edit'));

    $settings = $user->fresh()->settings;
    expect($settings->timezone)->toBe('America/Mexico_City')
        ->and($settings->training_weekdays)->toBe([1, 3, 5])
        ->and($settings->ai_enabled)->toBeFalse()
        ->and($settings->default_session_minutes)->toBe(15);
});

it('rejects invalid preferences', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('preferences.update'), [
        'timezone' => 'Mars/Olympus', 'locale' => 'fr', 'default_session_minutes' => 7, 'daily_goal_minutes' => 0,
        'training_weekdays' => [0, 8], 'ai_enabled' => 'x', 'ai_language' => 'de', 'guided_mode' => true,
        'show_timer' => true, 'reduced_motion' => false,
    ])->assertSessionHasErrors(['timezone', 'locale', 'default_session_minutes', 'daily_goal_minutes', 'training_weekdays.0', 'ai_language']);
});

it('updates the learning profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('learning-profile.update'), [
        'primary_language' => 'es', 'english_level' => 'A2', 'professional_interest' => 'Backend',
        'current_technologies' => ['PHP', 'Laravel'], 'technical_goal' => 'Java', 'future_interests' => ['Cloud'],
        'learning_preferences' => ['Ejemplos'], 'notes' => null,
    ])->assertRedirect(route('learning-profile.edit'));

    expect($user->fresh()->profile->current_technologies)->toBe(['PHP', 'Laravel']);
});

it('requires authentication for settings pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['preferences.edit', 'learning-profile.edit', 'sessions.index', 'admin.invitations.index']);
