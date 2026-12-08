<?php

use App\Domain\Evaluation\EvaluationService;
use App\Models\AdaptiveDecision;
use App\Models\AssessmentAttempt;
use App\Models\EvaluationResponse;
use App\Models\SkillEvent;
use App\Models\UserSkillState;
use Database\Seeders\OwnerProfileSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;

/** Finished session produced by the real engine (scripts/cognitive-test/simulate.cjs), re-keyed to an attempt. */
function evaluationFixture(?AssessmentAttempt $attempt = null): array
{
    $session = json_decode(file_get_contents(base_path('tests/Fixtures/cognitive-test/session-form-a.json')), true);
    if ($attempt) {
        // The fixture was built with seed 12345 / form A: align the attempt instead of the session (items depend on them).
        $attempt->forceFill(['seed' => (int) $session['seed'], 'form' => $session['form']])->save();
    }

    return $session;
}

beforeEach(fn () => seedContent([], false));

it('starts one evaluation at a time with a server-chosen form and seed', function () {
    $user = learner();
    $this->actingAs($user)->post(route('evaluation.store'), ['acknowledge' => true])->assertRedirect();
    $attempt = $user->assessmentAttempts()->firstOrFail();

    expect($attempt->status)->toBe('in_progress')
        ->and($attempt->form)->toBe('A')
        ->and($attempt->seed)->toBeGreaterThan(0)
        ->and($attempt->engine_version)->toBe('1.1.0')
        ->and($attempt->assessment->kind)->toBe(EvaluationService::KIND);

    $this->actingAs($user)->post(route('evaluation.store'), ['acknowledge' => true])->assertRedirect(route('evaluation.run', $attempt->uuid));
    expect($user->assessmentAttempts()->count())->toBe(1);
    $this->actingAs($user)->get(route('evaluation.run', $attempt->uuid))->assertOk()
        ->assertInertia(fn ($page) => $page->component('evaluation/Run')->where('attempt.form', 'A')->where('snapshot', null));
});

it('requires the acknowledgement of the validity notice', function () {
    $this->actingAs(learner())->post(route('evaluation.store'), [])->assertSessionHasErrors('acknowledge');
});

it('saves the engine snapshot idempotently by sequence and rejects a session with another seed', function () {
    $user = learner();
    $attempt = app(EvaluationService::class)->start($user, null);
    $session = evaluationFixture($attempt);
    $session['status'] = 'active';

    $this->actingAs($user)->postJson(route('evaluation.state', $attempt->uuid), ['seq' => 3, 'session' => $session, 'conditions' => ['tab_leaves' => 2]])
        ->assertOk()->assertJson(['saved' => true, 'seq' => 3]);
    $this->actingAs($user)->postJson(route('evaluation.state', $attempt->uuid), ['seq' => 2, 'session' => $session])
        ->assertOk()->assertJson(['saved' => false, 'seq' => 3]);
    expect(EvaluationService::snapshot($attempt)['seq'])->toBe(3)
        ->and($attempt->fresh()->conditions['tab_leaves'])->toBe(2);

    $session['seed'] = 1;
    $this->actingAs($user)->postJson(route('evaluation.state', $attempt->uuid), ['seq' => 9, 'session' => $session])->assertStatus(409);
});

it('verifies a finished session on the server with the same engine and stores item-level responses', function () {
    $user = learner();
    $attempt = app(EvaluationService::class)->start($user, null);
    $session = evaluationFixture($attempt);

    $this->actingAs($user)->postJson(route('evaluation.finish', $attempt->uuid), ['session' => $session])
        ->assertOk()->assertJson(['status' => 'completed', 'scoring_status' => 'server_verified']);

    $attempt->refresh();
    expect($attempt->status)->toBe('completed')
        ->and((float) $attempt->global_index)->toBe((float) $session['results']['global']['value'])
        ->and($attempt->results()->count())->toBe(13)
        ->and(EvaluationResponse::where('assessment_attempt_id', $attempt->id)->count())->toBe(89)
        ->and($attempt->results()->get()->firstWhere('details.module_id', 'creativity')->normalized)->toBeNull();

    // Finishing twice is harmless.
    $this->actingAs($user)->postJson(route('evaluation.finish', $attempt->uuid), ['session' => $session])->assertOk();
    expect(EvaluationResponse::where('assessment_attempt_id', $attempt->id)->count())->toBe(89);

    $this->actingAs($user)->get(route('evaluation.show', $attempt->uuid))->assertOk()
        ->assertInertia(fn ($page) => $page->component('evaluation/Show')->where('attempt.scoring_status', 'server_verified')->has('results', 13));
    $this->actingAs($user)->get(route('evaluation.review', $attempt->uuid))->assertOk()
        ->assertInertia(fn ($page) => $page->component('evaluation/Review')->has('session.modules'));
});

it('detects a manipulated answer and stores the server scoring', function () {
    $user = learner();
    $attempt = app(EvaluationService::class)->start($user, null);
    $session = evaluationFixture($attempt);
    $wrong = collect($session['modules']['logical']['records'])->search(fn ($r) => ! $r['correct']);
    $session['modules']['logical']['records'][$wrong]['correct'] = true;

    $this->actingAs($user)->postJson(route('evaluation.finish', $attempt->uuid), ['session' => $session])
        ->assertOk()->assertJson(['scoring_status' => 'mismatch']);
    expect(EvaluationResponse::where('assessment_attempt_id', $attempt->id)->where('module_id', 'logical')->where('step', $wrong)->value('correct'))->toBeFalse();
});

it('falls back to the client scoring when Node is not available', function () {
    config(['cognitive.evaluation.node_binary' => '/nonexistent/node']);
    $user = learner();
    $attempt = app(EvaluationService::class)->start($user, null);

    $this->actingAs($user)->postJson(route('evaluation.finish', $attempt->uuid), ['session' => evaluationFixture($attempt)])
        ->assertOk()->assertJson(['scoring_status' => 'client_scored']);
    expect(EvaluationResponse::where('assessment_attempt_id', $attempt->id)->count())->toBe(89);
});

it('never changes skill states: it only records a focus suggestion', function () {
    $user = learner();
    app(OwnerProfileSeeder::class)->applyTo($user);
    $states = UserSkillState::where('user_id', $user->id)->orderBy('id')->get(['mastery', 'prior', 'recommended_difficulty', 'level', 'state'])->toArray();
    $events = SkillEvent::where('user_id', $user->id)->count();
    $attempt = app(EvaluationService::class)->start($user, null);

    $this->actingAs($user)->postJson(route('evaluation.finish', $attempt->uuid), ['session' => evaluationFixture($attempt)])->assertOk();

    expect(UserSkillState::where('user_id', $user->id)->orderBy('id')->get(['mastery', 'prior', 'recommended_difficulty', 'level', 'state'])->toArray())->toBe($states)
        ->and(SkillEvent::where('user_id', $user->id)->count())->toBe($events);
    $focus = AdaptiveDecision::where('user_id', $user->id)->where('decision_type', 'evaluation_focus')->sole();
    expect($focus->recommendation['skills'])->not->toBeEmpty()
        ->and($focus->recommendation['boost'])->toBe(0.15);
});

it('alternates forms and warns before the recommended date (Form B at day 90)', function () {
    $user = learner();
    app(OwnerProfileSeeder::class)->applyTo($user); // PDF record of Form A
    $policy = app(EvaluationService::class)->policy($user);

    expect($policy['next_form'])->toBe('B')->and($policy['early'])->toBeTrue();
    $this->actingAs($user)->post(route('evaluation.store'), ['acknowledge' => true])->assertSessionHasErrors('acknowledge_early');
    $this->actingAs($user)->post(route('evaluation.store'), ['acknowledge' => true, 'acknowledge_early' => true])->assertRedirect();
    expect($user->assessmentAttempts()->where('status', 'in_progress')->value('form'))->toBe('B');
});

it('imports sessions exported from the standalone test once, and supersedes the PDF record of that day', function () {
    $user = learner();
    app(OwnerProfileSeeder::class)->applyTo($user);
    $session = evaluationFixture();
    $session['createdAt'] = strtotime('2026-12-04 10:00:00') * 1000;
    $session['finishedAt'] = strtotime('2026-12-04 12:00:00') * 1000;
    $file = UploadedFile::fake()->createWithContent('cognitivex-2026-12-04.json', json_encode(['format' => 'cognitivex-export', 'version' => 1, 'history' => [$session]]));

    $this->actingAs($user)->post(route('evaluation.import'), ['file' => $file])->assertRedirect();
    $imported = $user->assessmentAttempts()->where('source', 'imported_json')->sole();
    expect($imported->scoring_status)->toBe('server_verified')
        ->and($imported->form)->toBe('A')
        ->and(EvaluationResponse::where('assessment_attempt_id', $imported->id)->count())->toBe(89);

    $history = app(EvaluationService::class)->history($user);
    expect($history)->toHaveCount(1)->and($history->first()->id)->toBe($imported->id);

    $file2 = UploadedFile::fake()->createWithContent('again.json', json_encode(['format' => 'cognitivex-export', 'history' => [$session]]));
    $this->actingAs($user)->post(route('evaluation.import'), ['file' => $file2]);
    expect($user->assessmentAttempts()->where('source', 'imported_json')->count())->toBe(1);
});

it('rejects files that are not an export of the test', function () {
    $user = learner();
    $file = UploadedFile::fake()->createWithContent('x.json', json_encode(['foo' => 'bar']));
    $this->actingAs($user)->post(route('evaluation.import'), ['file' => $file])
        ->assertSessionHas(SessionKey::FLASH_DATA, fn (array $f) => count($f['importErrors'] ?? []) > 0);
    expect($user->assessmentAttempts()->count())->toBe(0);
});

it('compares two evaluations with thresholds and caveats', function () {
    $user = learner();
    app(OwnerProfileSeeder::class)->applyTo($user);
    $attempt = app(EvaluationService::class)->start($user, null);
    $this->actingAs($user)->postJson(route('evaluation.finish', $attempt->uuid), ['session' => evaluationFixture($attempt)])->assertOk();
    $pdf = $user->assessmentAttempts()->whereHas('assessment', fn ($q) => $q->where('kind', 'external_baseline'))->sole();

    $this->actingAs($user)->get(route('evaluation.compare', ['a' => $pdf->uuid, 'b' => $attempt->uuid]))->assertOk()
        ->assertInertia(fn ($page) => $page->component('evaluation/Compare')
            ->where('comparison.rows.0.module', 'logical')
            ->where('comparison.rows.0.before', 12)
            ->has('comparison.caveats', 4));
    $this->actingAs($user)->get(route('evaluation.index'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('evaluation/Index')->has('history', 2)->has('series', 2));
});

it('keeps each user evaluations private', function () {
    $owner = learner();
    $attempt = app(EvaluationService::class)->start($owner, null);
    $this->actingAs(learner())->get(route('evaluation.run', $attempt->uuid))->assertNotFound();
    $this->actingAs(learner())->postJson(route('evaluation.state', $attempt->uuid), ['seq' => 1, 'session' => ['seed' => 1]])->assertNotFound();
});

it('applies offline evaluation snapshots and the finished session through /sync exactly once', function () {
    $user = learner();
    $attempt = app(EvaluationService::class)->start($user, null);
    $session = evaluationFixture($attempt);
    $items = [
        ['client_uuid' => (string) Str::uuid(), 'type' => 'evaluation_state', 'payload' => ['attempt_uuid' => $attempt->uuid, 'seq' => 5, 'session' => ['status' => 'active'] + $session]],
        ['client_uuid' => $finish = (string) Str::uuid(), 'type' => 'evaluation_finish', 'payload' => ['attempt_uuid' => $attempt->uuid, 'session' => $session]],
    ];
    $res = $this->actingAs($user)->postJson(route('sync.store'), ['items' => $items])->assertOk()->json('results');
    expect(collect($res)->pluck('status')->all())->toBe(['applied', 'applied'])
        ->and($attempt->fresh()->status)->toBe('completed');

    $again = $this->actingAs($user)->postJson(route('sync.store'), ['items' => [$items[1]]])->json('results.0.status');
    expect($again)->toBe('applied')->and(EvaluationResponse::where('assessment_attempt_id', $attempt->id)->count())->toBe(89);
    expect($finish)->toBeString();
});
