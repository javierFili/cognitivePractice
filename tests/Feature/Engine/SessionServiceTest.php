<?php

use App\Domain\Adaptive\ExerciseRecommendationService;
use App\Domain\Exercise\Exceptions\AttemptConflictException;
use App\Domain\Training\SessionComposer;
use App\Domain\Training\SessionService;
use App\Models\AdaptiveDecision;
use App\Models\ExerciseAttempt;
use App\Models\ReviewSchedule;
use App\Models\UserSkillState;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(fn () => seedContent());

function sessions(): SessionService
{
    return app(SessionService::class);
}

it('starts a session with items and never exposes answer keys in the public payload', function () {
    $user = learner();
    $session = sessions()->start($user, 30);

    expect($session->items()->count())->toBeGreaterThan(3)
        ->and($session->plan['blocks'])->not->toBeEmpty();

    $item = sessions()->currentItem($session);
    $json = json_encode(sessions()->present($session, $item));
    expect($json)->not->toContain('answer_key')
        ->not->toContain('"correct"')
        ->not->toContain('mistake_tag')
        ->not->toContain('"explanation"');
});

it('returns the open session instead of creating a second one', function () {
    $user = learner();
    $a = sessions()->start($user, 15);
    $b = sessions()->start($user, 30);
    expect($b->id)->toBe($a->id);
});

it('grades an answer, updates the skill state and logs an explained decision', function () {
    $user = learner();
    $session = sessions()->start($user, 30);
    $item = sessions()->currentItem($session);
    sessions()->present($session, $item);

    $result = sessions()->answer($user, $session, $item, (string) Str::uuid(), correctResponseFor($item->exercise));

    expect($result['attempt']->is_correct)->toBeTrue()
        ->and($result['feedback']['explanation'])->not->toBeEmpty()
        ->and($item->fresh()->status)->toBe('answered')
        ->and(UserSkillState::where('user_id', $user->id)->where('skill_id', $item->exercise->skill_id)->value('evidence_count'))->toBe(1)
        ->and(AdaptiveDecision::where('user_id', $user->id)->exists())->toBeTrue();
});

it('is idempotent for the same attempt uuid and rejects conflicting resubmissions', function () {
    $user = learner();
    $session = sessions()->start($user, 30);
    $item = sessions()->currentItem($session);
    $uuid = (string) Str::uuid();
    $response = correctResponseFor($item->exercise);

    sessions()->answer($user, $session, $item, $uuid, $response);
    $replay = sessions()->answer($user, $session, $item->fresh(), $uuid, $response);
    expect($replay['duplicate'])->toBeTrue()
        ->and(ExerciseAttempt::where('user_id', $user->id)->count())->toBe(1);

    // Same item, new uuid → the graded attempt cannot be replaced.
    expect(fn () => sessions()->answer($user, $session, $item->fresh(), (string) Str::uuid(), $response))
        ->toThrow(AttemptConflictException::class);
    // Same uuid, different response → conflict.
    expect(fn () => sessions()->answer($user, $session, $item->fresh(), $uuid, ['value' => 'otra']))
        ->toThrow(AttemptConflictException::class);
    expect(ExerciseAttempt::where('user_id', $user->id)->count())->toBe(1);
});

it('counts hints from server events and blocks reveal outside guided mode', function () {
    $user = learner();
    $session = sessions()->start($user, 30);
    $item = $session->items()->whereHas('exerciseVersion.hints')->first();
    expect($item)->not->toBeNull();

    // Help ladder (D12): no help before a written plan or 60 s.
    expect(fn () => sessions()->hint($user, $session, $item))->toThrow(DomainException::class);
    sessions()->plan($user, $session, $item, 'Primero identifico los datos y luego aplico la regla.');
    sessions()->hint($user, $session, $item);
    expect(fn () => sessions()->reveal($user, $session, $item))->toThrow(DomainException::class);

    $attempt = sessions()->answer($user, $session, $item, (string) Str::uuid(), correctResponseFor($item->exercise))['attempt'];
    expect($attempt->hints_used)->toBe(1)->and($attempt->answer_revealed)->toBeFalse();
});

it('allows reveal in guided mode and flags the attempt', function () {
    $user = learner(['guided_mode' => true]);
    $session = sessions()->start($user, 30);
    $item = sessions()->currentItem($session);
    sessions()->reveal($user, $session, $item);
    $attempt = sessions()->answer($user, $session, $item, (string) Str::uuid(), correctResponseFor($item->exercise))['attempt'];
    expect($attempt->answer_revealed)->toBeTrue()->and($attempt->mode)->toBe('guided');
});

it('pauses, resumes and completes with time metrics, reviews and streak', function () {
    $user = learner();
    $session = sessions()->start($user, 30);
    $item = sessions()->currentItem($session);
    sessions()->answer($user, $session, $item, (string) Str::uuid(), correctResponseFor($item->exercise));

    sessions()->pause($user, $session);
    $this->travel(2)->minutes();
    expect(fn () => sessions()->skip($user, $session->fresh(), sessions()->currentItem($session)))->toThrow(DomainException::class);
    sessions()->resume($user, $session->fresh());
    $done = sessions()->complete($user, $session->fresh(), 'Me costó la parte de fracciones.');

    expect($done->status)->toBe('completed')
        ->and($done->pause_seconds)->toBeGreaterThanOrEqual(119)
        ->and($done->reflection)->toContain('fracciones')
        ->and($done->items()->where('status', 'pending')->count())->toBe(0)
        ->and(ReviewSchedule::where('user_id', $user->id)->count())->toBe(1)
        ->and($user->fresh()->streak->current_days)->toBe(1);

    expect(fn () => sessions()->answer($user, $done, $done->items()->where('status', 'skipped')->first(), (string) Str::uuid(), []))
        ->toThrow(DomainException::class);
});

it('builds the same queue for the same seed and state', function () {
    $user = learner();
    $blocks = app(SessionComposer::class)->blocks(30, 1, $user);
    $blocks = array_values(array_filter($blocks, fn ($b) => $b['block'] !== 'reflection'));
    $rec = app(ExerciseRecommendationService::class);
    $a = collect($rec->buildQueue($user, $blocks, 1, 'seed-1'))->map(fn ($q) => $q['exercise']->id)->all();
    $b = collect($rec->buildQueue($user, $blocks, 1, 'seed-1'))->map(fn ($q) => $q['exercise']->id)->all();
    expect($a)->toBe($b)->and(count($a))->toBe(count(array_unique($a)));
});

it('keeps users isolated: attempts and states belong only to their owner', function () {
    $alice = learner();
    $bob = learner();
    $session = sessions()->start($alice, 30);
    $item = sessions()->currentItem($session);
    sessions()->answer($alice, $session, $item, $uuid = (string) Str::uuid(), correctResponseFor($item->exercise));

    expect(ExerciseAttempt::where('user_id', $bob->id)->count())->toBe(0)
        ->and(UserSkillState::where('user_id', $bob->id)->where('evidence_count', '>', 0)->count())->toBe(0);

    // Bob cannot reuse Alice's attempt uuid.
    $bobSession = sessions()->start($bob, 30);
    $bobItem = sessions()->currentItem($bobSession);
    expect(fn () => sessions()->answer($bob, $bobSession, $bobItem, $uuid, correctResponseFor($bobItem->exercise)))
        ->toThrow(AttemptConflictException::class);
});

it('rejects an item that belongs to another session', function () {
    $user = learner();
    $other = learner();
    $session = sessions()->start($user, 30);
    $foreign = sessions()->currentItem(sessions()->start($other, 30));
    expect(fn () => sessions()->present($session, $foreign))->toThrow(HttpException::class);
});
