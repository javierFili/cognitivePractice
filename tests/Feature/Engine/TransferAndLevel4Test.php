<?php

use App\Domain\Adaptive\ExerciseRecommendationService;
use App\Domain\Adaptive\LearningProgressService;
use App\Domain\Adaptive\Level4Access;
use App\Domain\Adaptive\SkillStateService;
use App\Domain\Adaptive\TransferProbeService;
use App\Domain\Content\ContentImporter;
use App\Domain\Exercise\AttemptRecorder;
use App\Domain\Exercise\Data\RecordAttemptData;
use App\Domain\Training\SessionComposer;
use App\Models\AdaptiveDecision;
use App\Models\Exercise;
use App\Models\Skill;
use App\Models\SkillEvent;
use App\Models\Topic;
use App\Models\TransferProbe;
use App\Models\User;
use App\Models\UserSkillState;
use Illuminate\Support\Str;

beforeEach(fn () => seedContent());

/** A small Level 4 exercise (single choice) integrating secondary skills. */
function level4Exercise(string $code = 'l4-test-hypotheses-01', array $overrides = []): array
{
    return array_merge([
        'code' => $code, 'type' => 'single_choice', 'difficulty' => 1, 'format' => 'scenario', 'estimated_seconds' => 180,
        'learning_objective' => 'Combinar varias restricciones para descartar hipótesis.',
        'prompt' => 'Ana, Beto y Caro tienen un gato, un perro y un pez (uno cada uno). Ana no tiene el perro; Beto tiene el pez. ¿Quién tiene el perro?',
        'options' => [
            ['key' => 'a', 'label' => 'Ana', 'correct' => false], ['key' => 'b', 'label' => 'Beto', 'correct' => false],
            ['key' => 'c', 'label' => 'Caro', 'correct' => true],
        ],
        'explanation' => 'Beto tiene el pez y Ana no tiene el perro, así que el perro solo puede ser de Caro.',
        'solution_steps' => ['Beto tiene el pez: queda descartado.', 'Ana no tiene el perro: solo queda Caro.'],
        'secondary_skills' => [['skill' => 'working_memory', 'weight' => 0.4]],
        'rationale' => 'Integra deducción con dos restricciones (principal) y mantener datos en memoria (secundaria).',
    ], $overrides);
}

function setSkill(User $user, string $code, int $level, float $l80 = 0.6): void
{
    $state = app(SkillStateService::class)->stateFor($user, Skill::where('code', $code)->firstOrFail());
    $state->update(['level' => $level, 'indicators' => array_merge($state->indicators ?? [], ['i1' => ['mean' => $l80 + 0.1, 'l80' => $l80, 'n' => 20, 'valid' => true]])]);
}

it('stores the inferred format of existing content and the declared format of new content', function () {
    $topic = Exercise::published()->whereHas('topic', fn ($q) => $q->where('code', 'logic.propositions'))->firstOrFail();
    expect($topic->format)->not->toBeNull();

    app(ContentImporter::class)->importTopicExercises('l4.complex_reasoning', [level4Exercise()]);
    $exercise = Exercise::where('code', 'l4-test-hypotheses-01')->firstOrFail();

    expect($exercise->format)->toBe('scenario')
        ->and($exercise->secondarySkills()->pluck('code')->all())->toBe(['working_memory'])
        ->and((float) $exercise->secondarySkills()->first()->pivot->weight)->toBe(0.4)
        ->and($exercise->currentVersion->rationale)->toContain('Integra');
});

it('rejects Level 4 exercises without format, secondary skills or rationale, and unknown secondary skills', function () {
    $result = app(ContentImporter::class)->importTopicExercises('l4.complex_reasoning', [
        level4Exercise('l4-test-bad-01', ['format' => null, 'secondary_skills' => [], 'rationale' => null]),
        level4Exercise('l4-test-bad-02', ['secondary_skills' => [['skill' => 'nope', 'weight' => 0.4]]]),
        level4Exercise('l4-test-bad-03', ['secondary_skills' => [['skill' => 'working_memory', 'weight' => 0.9]]]),
    ]);

    expect($result['created'])->toBe(0)
        ->and(implode(' ', $result['errors']['l4-test-bad-01']))->toContain('format')->toContain('secundaria')->toContain('rationale')
        ->and(implode(' ', $result['errors']['l4-test-bad-02']))->toContain('desconocida')
        ->and(implode(' ', $result['errors']['l4-test-bad-03']))->toContain('weight');
});

it('adds weighted evidence to the secondary skills of an integrated exercise', function () {
    app(ContentImporter::class)->importTopicExercises('l4.complex_reasoning', [level4Exercise()]);
    $user = learner();
    $exercise = Exercise::where('code', 'l4-test-hypotheses-01')->firstOrFail();
    app(AttemptRecorder::class)->record($user, new RecordAttemptData((string) Str::uuid(), $exercise, $exercise->currentVersion, ['choice' => 'c']));

    $wm = Skill::where('code', 'working_memory')->firstOrFail();
    expect(SkillEvent::where('user_id', $user->id)->where('skill_id', $wm->id)->value('type'))->toBe('secondary_attempt')
        ->and(AdaptiveDecision::where('user_id', $user->id)->where('skill_id', $wm->id)->first()->evidence['as_secondary'])->toBeTrue()
        ->and(UserSkillState::where('user_id', $user->id)->where('skill_id', $wm->id)->first()->indicators['secondary'])->toBe(1)
        ->and(UserSkillState::where('user_id', $user->id)->where('skill_id', $exercise->skill_id)->first()->indicators['i1']['n'])->toBe(1);
});

it('keeps Level 4 areas closed until the primary skill is at level 3 (L80 ≥ 0.55) and secondaries at level 2', function () {
    app(ContentImporter::class)->importTopicExercises('l4.complex_reasoning', [level4Exercise()]);
    $user = learner();
    $area = fn () => collect(app(Level4Access::class)->areas($user))->firstWhere('topic', 'l4.complex_reasoning');

    expect($area()['open'])->toBeFalse()->and($area()['missing'])->not->toBeEmpty()
        ->and(app(SessionComposer::class)->blocks(30, 1, $user))->not->toContain(fn ($b) => $b['block'] === 'integration');

    setSkill($user, 'logical_reasoning', 3, 0.5);
    setSkill($user, 'abstract_reasoning', 2);
    setSkill($user, 'working_memory', 2);
    expect($area()['open'])->toBeFalse()->and($area()['missing'][0])->toContain('L80');

    setSkill($user, 'logical_reasoning', 3, 0.6);
    expect($area()['open'])->toBeTrue()->and($area()['missing'])->toBe([]);

    $blocks = app(SessionComposer::class)->blocks(30, 1, $user->fresh());
    $integration = collect($blocks)->firstWhere('block', 'integration');
    expect($integration)->not->toBeNull()
        ->and($integration['minutes'])->toBe(8)
        ->and(array_sum(array_column($blocks, 'minutes')))->toBe(30)
        ->and(collect(app(SessionComposer::class)->blocks(15, 1, $user->fresh()))->pluck('block'))->not->toContain('integration');

    $queue = app(ExerciseRecommendationService::class)->buildQueue($user->fresh(), array_values(array_filter($blocks, fn ($b) => $b['block'] !== 'reflection')), 'seed-l4');
    expect(collect($queue)->where('block', 'integration')->pluck('reason')->unique()->all())->toBe(['level4']);
});

it('schedules a transfer probe of another format after good practice and serves it once in M3', function () {
    $user = learner();
    $exercise = Exercise::published()->whereHas('topic', fn ($q) => $q->where('code', 'logic.propositions'))->whereNotNull('format')->firstOrFail();
    $state = app(SkillStateService::class)->stateFor($user, $exercise->skill);
    $state->update(['indicators' => array_merge($state->indicators ?? [], ['transfer' => ['by_format' => [
        $exercise->format => ['n' => 8, 'independent' => 7, 'accuracy' => 0.86],
    ]]])]);

    $attempt = app(AttemptRecorder::class)->record($user, new RecordAttemptData((string) Str::uuid(), $exercise, $exercise->currentVersion, correctResponseFor($exercise)))['attempt'];
    // The listener recomputed the indicators; apply the probe rule with the prepared ones.
    $state->refresh()->update(['indicators' => array_merge($state->indicators, ['transfer' => ['by_format' => [
        $exercise->format => ['n' => 9, 'independent' => 8, 'accuracy' => 0.88],
    ]]])]);
    app(TransferProbeService::class)->afterAttempt($attempt);

    $probe = TransferProbe::where('user_id', $user->id)->first();
    expect($probe)->not->toBeNull()
        ->and($probe->source_format)->toBe($exercise->format)
        ->and($probe->target_format)->not->toBe($exercise->format)
        ->and($probe->due_on->diffInDays(now()->startOfDay(), true))->toBeGreaterThanOrEqual(1);

    $this->travel(6)->days();
    $blocks = [['block' => 'complement', 'label' => 'M3', 'minutes' => 7, 'skills' => [$exercise->skill->code], 'review' => false]];
    $queue = app(ExerciseRecommendationService::class)->buildQueue($user->fresh(), $blocks, 'seed-probe');
    $probes = collect($queue)->where('item_mode', 'probe');
    expect($probes)->toHaveCount(1)->and($probes->first()['exercise']->format)->toBe($probe->target_format);

    // Never in 5-minute sessions.
    $short = app(ExerciseRecommendationService::class)->buildQueue($user->fresh(), [['block' => 'complement', 'label' => 'M3', 'minutes' => 5, 'skills' => [$exercise->skill->code], 'review' => false]], 'seed-probe');
    expect(collect($short)->where('item_mode', 'probe'))->toHaveCount(0);
});

it('shows Level 4 topics in the level map with what is missing', function () {
    $user = learner();
    $map = app(LearningProgressService::class)->levelMap($user);
    $logic = collect($map)->firstWhere('code', 'logical_reasoning');
    $l4 = collect($logic['levels'])->firstWhere('level', 4);

    expect($l4['open'])->toBeFalse()->and($l4['topics'][0]['missing'])->not->toBeEmpty()
        ->and(Topic::where('code', 'l4.complex_reasoning')->value('phase'))->toBe(4);
});

it('shows the transfer profile and the Level 4 areas on the progress page', function () {
    $user = User::factory()->create();
    app(SkillStateService::class)->allStates($user);

    $this->actingAs($user)->get('/progress')->assertOk()->assertInertia(fn ($page) => $page
        ->component('progress/Index')
        ->has('level4', 8)
        ->where('level4.0.open', false)
        ->has('level4.0.missing')
        ->has('skills.0.transfer_profile'));
});

it('records open responses with half weight and feeds the explanation score (T4)', function () {
    $user = User::factory()->create();
    app(ContentImporter::class)->importTopicExercises('l4.critical_analysis', [[
        'code' => 'l4-test-open-01', 'type' => 'open_response', 'difficulty' => 2, 'format' => 'explanation', 'estimated_seconds' => 300,
        'learning_objective' => 'Explicar por qué una correlación no prueba causa.',
        'prompt' => 'Las ventas de helados y los golpes de calor suben a la vez. ¿Los helados causan golpes de calor? Explícalo.',
        'payload' => ['criteria' => [['id' => 'c1', 'description' => 'Distingue correlación de causa'], ['id' => 'c2', 'description' => 'Propone cómo comprobarlo']]],
        'answer_key' => ['rubric' => [['id' => 'c1', 'points' => 1, 'check' => ['any_of' => ['causa', 'correlacion']]], ['id' => 'c2', 'points' => 1]],
            'exemplars' => ['good' => 'Es una correlación sin causa: el calor explica ambas cosas; lo comprobaría con días de igual temperatura.']],
        'explanation' => 'Una tercera variable (el calor) explica las dos series: correlación no es causa.',
        'solution_steps' => ['Busca una variable común.', 'Propón una comparación que la controle.'],
        'secondary_skills' => [['skill' => 'information_interpretation', 'weight' => 0.4]],
        'rationale' => 'Integra interpretación de datos y pensamiento crítico al explicar una relación.',
    ]]);
    $exercise = Exercise::where('code', 'l4-test-open-01')->firstOrFail();

    $attempt = app(AttemptRecorder::class)->record($user, new RecordAttemptData((string) Str::uuid(), $exercise, $exercise->currentVersion,
        ['text' => 'Solo hay correlación, no causa.', 'self' => ['c2' => false]]))['attempt'];

    expect((float) $attempt->score)->toBe(0.5)->and($attempt->explanation_score)->toBe(1);
});
