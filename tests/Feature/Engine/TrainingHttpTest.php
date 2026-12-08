<?php

use App\Domain\Assessment\AssessmentService;
use App\Domain\Training\SessionService;
use App\Models\AttemptEvent;
use App\Models\DailySession;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\SyncEvent;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => seedContent());

it('renders every main page for an authenticated learner', function (string $route, string $component) {
    $this->actingAs(learner())->get(route($route))->assertOk()->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['dashboard', 'Dashboard'],
    ['program.show', 'program/Show'],
    ['training.index', 'training/Index'],
    ['training.history', 'training/History'],
    ['library.index', 'library/Index'],
    ['progress.index', 'progress/Index'],
    ['progress.decisions', 'progress/Decisions'],
    ['assessments.index', 'assessments/Index'],
]);

it('redirects guests to login', function () {
    $this->get(route('training.index'))->assertRedirect(route('login'));
});

it('starts a session over HTTP and answers through the JSON endpoint without leaking keys', function () {
    $user = learner();
    $this->actingAs($user)->post(route('training.sessions.store'), ['minutes' => 15])->assertRedirect();
    $session = DailySession::where('user_id', $user->id)->firstOrFail();

    $page = $this->get(route('training.sessions.show', $session->uuid))->assertOk();
    $current = $page->viewData('page')['props']['current'];
    expect(json_encode($current))->not->toContain('answer_key')->not->toContain('"correct"');

    $item = $session->items()->findOrFail($current['item_id']);
    $uuid = (string) Str::uuid();
    $body = ['attempt_uuid' => $uuid, 'response' => correctResponseFor($item->exercise)];

    $this->postJson(route('training.sessions.answer', [$session->uuid, $item->id]), $body)
        ->assertCreated()->assertJsonPath('feedback.is_correct', true)->assertJsonPath('duplicate', false);
    $this->postJson(route('training.sessions.answer', [$session->uuid, $item->id]), $body)
        ->assertOk()->assertJsonPath('duplicate', true);
    $this->postJson(route('training.sessions.answer', [$session->uuid, $item->id]), ['attempt_uuid' => (string) Str::uuid(), 'response' => $body['response']])
        ->assertStatus(409);

    expect(ExerciseAttempt::where('user_id', $user->id)->count())->toBe(1);
});

it('returns 404 for another user\'s session, items and assessment attempts', function () {
    $owner = learner();
    $session = app(SessionService::class)->start($owner, 30);
    $item = $session->items()->first();
    $intruder = learner();

    $this->actingAs($intruder)->get(route('training.sessions.show', $session->uuid))->assertNotFound();
    $this->postJson(route('training.sessions.answer', [$session->uuid, $item->id]), ['attempt_uuid' => (string) Str::uuid(), 'response' => ['choice' => 'A']])->assertNotFound();
    $this->postJson(route('training.sessions.hint', [$session->uuid, $item->id]))->assertNotFound();
    $this->post(route('training.sessions.complete', $session->uuid))->assertNotFound();

    $attempt = app(AssessmentService::class)->startPersonal($owner, 'weekly', []);
    $this->get(route('assessments.attempts.show', $attempt->uuid))->assertNotFound();
    $this->post(route('assessments.attempts.finish', $attempt->uuid))->assertNotFound();
});

it('rejects invalid session lengths and malformed answers', function () {
    $user = learner();
    $this->actingAs($user)->post(route('training.sessions.store'), ['minutes' => 7])->assertSessionHasErrors('minutes');
    $session = app(SessionService::class)->start($user, 30);
    $item = $session->items()->first();
    $this->postJson(route('training.sessions.answer', [$session->uuid, $item->id]), ['attempt_uuid' => 'not-a-uuid', 'response' => []])->assertUnprocessable();
});

it('denies reveal outside guided mode with a 422 JSON error', function () {
    $user = learner();
    $session = app(SessionService::class)->start($user, 30);
    $this->actingAs($user)->postJson(route('training.sessions.reveal', [$session->uuid, $session->items()->first()->id]))
        ->assertStatus(422)->assertJsonPath('code', 'domain_rule');
});

it('syncs offline answers exactly once and reports conflicts', function () {
    $user = learner();
    $session = app(SessionService::class)->start($user, 30);
    $item = $session->items()->first();
    $attemptUuid = (string) Str::uuid();
    $payload = ['session_uuid' => $session->uuid, 'item_id' => $item->id, 'attempt_uuid' => $attemptUuid,
        'response' => correctResponseFor($item->exercise), 'client_ms' => 5000, 'submitted_at' => now()->subMinute()->toIso8601String()];
    $body = ['device_key' => str_repeat('a', 40), 'items' => [['client_uuid' => $attemptUuid, 'type' => 'attempt', 'payload' => $payload]]];

    $this->actingAs($user)->postJson(route('sync.store'), $body)->assertOk()->assertJsonPath('results.0.status', 'applied');
    $this->postJson(route('sync.store'), $body)->assertOk()->assertJsonPath('results.0.status', 'applied');
    expect(ExerciseAttempt::where('user_id', $user->id)->count())->toBe(1)
        ->and(ExerciseAttempt::first()->source)->toBe('offline')
        ->and(SyncEvent::count())->toBe(1)
        ->and($user->devices()->count())->toBe(1);

    $tampered = $body;
    $tampered['items'][0]['payload']['response'] = ['value' => 'otra'];
    $this->postJson(route('sync.store'), $tampered)->assertJsonPath('results.0.status', 'conflict');
});

it('refuses sync from a revoked device', function () {
    $user = learner();
    $key = str_repeat('b', 40);
    $user->devices()->create(['device_key_hash' => hash('sha256', $key), 'label' => 'x', 'revoked_at' => now()]);
    $this->actingAs($user)->postJson(route('sync.store'), ['device_key' => $key, 'items' => [['client_uuid' => (string) Str::uuid(), 'type' => 'attempt', 'payload' => ['x' => 1]]]])
        ->assertForbidden();
});

it('creates a program and practises a library exercise through a free session', function () {
    $user = learner();
    $this->actingAs($user)->post(route('program.store'))->assertRedirect(route('program.show'));
    expect($user->activeProgram())->not->toBeNull();

    $exercise = Exercise::published()->first();
    $this->post(route('training.practice', $exercise->uuid))->assertRedirect();
    $session = DailySession::where('user_id', $user->id)->where('kind', 'free')->firstOrFail();
    expect($session->items()->first()->exercise_id)->toBe($exercise->id);
});

it('ships upcoming items for offline continuation without marking them as shown or leaking keys', function () {
    $user = learner();
    $session = app(SessionService::class)->start($user, 15);

    $props = $this->actingAs($user)->get(route('training.sessions.show', $session->uuid))->assertOk()->viewData('page')['props'];
    $pendingCount = $session->items()->where('status', 'pending')->count();

    expect($props['upcoming'])->toHaveCount($pendingCount - 1)
        ->and(collect($props['upcoming'])->pluck('item_id'))->not->toContain($props['current']['item_id'])
        ->and(json_encode($props['upcoming']))->not->toContain('answer_key')->not->toContain('"correct"')
        ->and(AttemptEvent::where('daily_session_id', $session->id)->where('type', 'shown')->count())->toBe(1);

    // An upcoming item answered later through /sync is accepted even though it was never "shown" by the server.
    $next = $session->items()->findOrFail($props['upcoming'][0]['item_id']);
    $this->postJson(route('sync.store'), ['device_key' => str_repeat('d', 40), 'items' => [[
        'client_uuid' => (string) Str::uuid(), 'type' => 'attempt',
        'payload' => ['session_uuid' => $session->uuid, 'item_id' => $next->id, 'attempt_uuid' => (string) Str::uuid(), 'response' => correctResponseFor($next->exercise)],
    ]]])->assertOk()->assertJsonPath('results.0.status', 'applied');
});
