<?php

use App\Domain\Adaptive\ErrorClassifier;
use App\Domain\Adaptive\SkillStateService;
use App\Domain\Assessment\BaselineService;
use App\Domain\Content\ErrorCategory;
use App\Domain\Content\ExerciseDefinitionValidator;
use App\Domain\Content\MethodDrillGenerator;
use App\Domain\Training\SessionService;
use App\Models\AttemptFeedback;
use App\Models\Exercise;
use App\Models\NotebookEntry;
use App\Models\Skill;
use Illuminate\Support\Str;

beforeEach(fn () => seedContent());

it('gives code reading its corrected prior instead of the Form A score (D3)', function () {
    $states = app(SkillStateService::class);
    expect($states->defaultPrior(Skill::where('code', 'code_reading')->firstOrFail()))->toBe(0.5)
        ->and($states->defaultPrior(Skill::where('code', 'logical_reasoning')->firstOrFail()))->toBe(0.3);
});

it('classifies errors from content first and from behaviour as a fallback', function () {
    $user = learner();
    $classifier = app(ErrorClassifier::class);
    $exercise = Exercise::published()->where('estimated_seconds', '>=', 30)->firstOrFail();
    $version = $exercise->currentVersion;

    $content = $classifier->classify($user, $exercise, $version, false, 'numeric_wrong', $exercise->estimated_seconds * 1000);
    expect($content)->toMatchArray(['category' => 'procedural', 'source' => 'content', 'behavior' => null]);

    $haste = $classifier->classify($user, $exercise, $version, false, null, 1000);
    expect($haste)->toMatchArray(['category' => 'haste', 'source' => 'behavior']);

    $both = $classifier->classify($user, $exercise, $version, false, 'numeric_wrong', 1000);
    expect($both)->toMatchArray(['category' => 'procedural', 'source' => 'content', 'behavior' => 'haste']);

    expect($classifier->classify($user, $exercise, $version, true, null, 1000)['category'])->toBeNull()
        ->and(array_diff(array_values(ErrorClassifier::GENERIC), ErrorCategory::values()))->toBe([]);
});

it('unlocks help only after a written plan, and never in no-help mode (D12)', function () {
    $user = learner();
    $session = app(SessionService::class)->start($user, 30);
    $item = $session->items()->where('item_mode', '!=', 'guided')->whereHas('exerciseVersion.hints')->firstOrFail();
    $this->actingAs($user);

    $this->getJson(route('training.sessions.help', [$session->uuid, $item->id]))->assertOk()->assertJsonPath('unlocked', false);
    $this->postJson(route('training.sessions.hint', [$session->uuid, $item->id]))->assertStatus(422);
    $this->postJson(route('training.sessions.plan', [$session->uuid, $item->id]), ['text' => 'corto'])->assertStatus(422);
    $this->postJson(route('training.sessions.plan', [$session->uuid, $item->id]), ['text' => 'Separo los datos y aplico la regla paso a paso.'])
        ->assertOk()->assertJsonPath('unlocked', true);
    $this->postJson(route('training.sessions.hint', [$session->uuid, $item->id]))->assertOk();

    $user->settings->update(['no_help_mode' => true]);
    $other = $session->items()->where('id', '!=', $item->id)->where('item_mode', '!=', 'guided')->whereHas('exerciseVersion.hints')->first();
    if ($other) {
        app(SessionService::class)->plan($user, $session, $other, 'Separo los datos y aplico la regla paso a paso.');
        $this->postJson(route('training.sessions.hint', [$session->uuid, $other->id]))->assertStatus(422);
    }
});

it('unlocks help after 60 seconds on the item without a plan', function () {
    $user = learner();
    $session = app(SessionService::class)->start($user, 30);
    $item = app(SessionService::class)->currentItem($session);
    app(SessionService::class)->present($session, $item);
    expect(app(SessionService::class)->helpState($session, $item)['unlocked'])->toBe($item->item_mode === 'guided');

    $this->travel(61)->seconds();
    expect(app(SessionService::class)->helpState($session, $item->fresh())['unlocked'])->toBeTrue();
});

it('stores the self-classification of failed attempts without touching the attempt (D9)', function () {
    $user = learner();
    $service = app(SessionService::class);
    $session = $service->start($user, 30);
    $item = $session->items()->whereHas('exercise', fn ($q) => $q->where('type', 'single_choice'))->firstOrFail();
    $service->present($session, $item);
    $correct = correctResponseFor($item->exercise);
    $wrongKey = $item->exerciseVersion->options()->where('option_key', '!=', $correct['choice'])->value('option_key');
    $wrong = ['choice' => $wrongKey];
    $attempt = $service->answer($user, $session, $item, (string) Str::uuid(), $wrong)['attempt'];
    expect($attempt->is_correct)->toBeFalse()->and($attempt->error_category)->not->toBeNull();

    $this->actingAs($user)->post(route('training.sessions.complete', $session->uuid), [
        'reflection' => 'Me costó el planteamiento.',
        'self_classification' => [$attempt->uuid => 'interpretation'],
    ])->assertRedirect();

    $feedback = AttemptFeedback::where('exercise_attempt_id', $attempt->id)->where('kind', 'self_classification')->first();
    expect($feedback?->content['category'])->toBe('interpretation')
        ->and($attempt->fresh()->error_category)->toBe($attempt->error_category);
});

it('keeps notebook entries private to their owner', function () {
    $owner = learner();
    $this->actingAs($owner)->post(route('notebook.store'), ['title' => 'Regla', 'body' => 'a² − b² = (a − b)(a + b)', 'topic' => 'math.arithmetic'])
        ->assertRedirect();
    $entry = NotebookEntry::where('user_id', $owner->id)->firstOrFail();
    $this->get(route('notebook.index'))->assertOk();

    $intruder = learner();
    $this->actingAs($intruder)->put(route('notebook.update', $entry->uuid), ['body' => 'x'])->assertNotFound();
    $this->delete(route('notebook.destroy', $entry->uuid))->assertNotFound();
    expect($entry->fresh()->body)->toContain('(a − b)');
});

it('generates the method drills deterministically and every item validates', function () {
    $a = app(MethodDrillGenerator::class)->generate();
    $b = app(MethodDrillGenerator::class)->generate();
    expect(json_encode($a))->toBe(json_encode($b))->and($a)->not->toBeEmpty();

    $validator = app(ExerciseDefinitionValidator::class);
    foreach ($a as $topic => $items) {
        expect($items)->toHaveCount(12);
        foreach ($items as $item) {
            $report = $validator->validate($item);
            expect($report['valid'])->toBeTrue($item['code'].': '.implode(' ', $report['errors']))
                ->and($item['family'] ?? null)->not->toBeNull();
            expect(json_encode($item, JSON_UNESCAPED_UNICODE))->not->toContain('es mentiroso')->not->toContain('es veraz');
        }
    }
});

it('records Form B apart and compares it with Form A using the report thresholds (D16)', function () {
    $user = learner();
    app(BaselineService::class)->recordExternalBaseline($user, ['logical_reasoning' => 40, 'mathematics' => 50], ['global_index' => 45]);
    $before = $user->skillStates()->pluck('prior', 'skill_id');

    app(BaselineService::class)->recordFormB($user, ['logical_reasoning' => 70, 'mathematics' => 55], 58);
    $comparison = app(BaselineService::class)->formComparison($user);
    $rows = collect($comparison['rows'])->keyBy('key');

    expect($rows['logical_reasoning']['delta'])->toBe(30.0)->and($rows['logical_reasoning']['meaningful'])->toBeTrue()
        ->and($rows['mathematics']['meaningful'])->toBeFalse()
        ->and($comparison['global']['meaningful'])->toBeTrue()
        // Form B never feeds the engine.
        ->and($user->skillStates()->pluck('prior', 'skill_id')->all())->toBe($before->all());
});

it('replays the engine read-only', function () {
    $user = learner();
    $service = app(SessionService::class);
    $session = $service->start($user, 15);
    $item = $service->currentItem($session);
    $service->answer($user, $session, $item, (string) Str::uuid(), correctResponseFor($item->exercise));
    $states = $user->skillStates()->get()->toJson();

    $this->artisan('adaptive:replay', ['email' => $user->email])->assertSuccessful();
    expect($user->skillStates()->get()->toJson())->toBe($states);
});
