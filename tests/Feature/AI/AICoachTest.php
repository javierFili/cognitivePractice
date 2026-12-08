<?php

use App\Domain\AI\AICoachService;
use App\Domain\AI\AIUsageGuard;
use App\Domain\AI\AnswerLeakFilter;
use App\Domain\AI\ContentGenerationService;
use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Exceptions\AIException;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Identity\UserProvisioner;
use App\Domain\Training\SessionService;
use App\Models\AiGeneratedContent;
use App\Models\AiInteraction;
use App\Models\AiUsageLog;
use App\Models\AttemptEvent;
use App\Models\Exercise;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\Support\FakeAIProvider;

beforeEach(function () {
    seedContent(['mathematics/math.arithmetic.json', 'cognitive/logic.propositions.json'], procedural: false);
    config(['ai.enabled' => true]);
});

function fakeAi(array $replies = ['Respuesta de prueba.']): FakeAIProvider
{
    $fake = new FakeAIProvider($replies);
    app()->instance(AIProviderInterface::class, $fake);

    return $fake;
}

it('refuses to call the provider when AI is disabled for the user or not configured', function () {
    $fake = fakeAi();
    $user = learner(['ai_enabled' => false]);
    expect(fn () => app(AICoachService::class)->chat($user, null, 'hola'))->toThrow(AIException::class);
    expect($fake->requests)->toBe([])
        ->and(AiInteraction::where('user_id', $user->id)->value('status'))->toBe('limited');

    config(['ai.enabled' => false]);
    $user2 = learner(['ai_enabled' => true]);
    expect(fn () => app(AICoachService::class)->chat($user2, null, 'hola'))->toThrow(AIException::class);
});

it('logs usage with estimated cost and keeps the chat thread history', function () {
    $fake = fakeAi(['Primera respuesta', 'Segunda respuesta']);
    $user = learner(['ai_enabled' => true]);
    $coach = app(AICoachService::class);

    $first = $coach->chat($user, null, '¿Qué es una implicación?');
    $second = $coach->chat($user, $first->thread_uuid, '¿Y su contrarrecíproco?');

    expect($first->status)->toBe('ok')->and($second->thread_uuid)->toBe($first->thread_uuid)
        ->and($fake->requests[1]->messages)->toHaveCount(3)
        ->and($fake->requests[1]->messages[0]['content'])->toContain('implicación')
        ->and(AiUsageLog::where('user_id', $user->id)->count())->toBe(2)
        // claude-haiku-5-5: 1000 in × 0.10 + 200 out × 0.50 per MTok
        ->and((float) AiUsageLog::first()->cost_usd)->toBe(0.0002);
    // Minimal context: no personal data in the prompt.
    expect(json_encode($fake->requests))->not->toContain($user->email)->not->toContain($user->name);
});

it('enforces the daily request limit', function () {
    fakeAi(array_fill(0, 5, 'ok'));
    config(['ai.limits.requests_per_day' => 2]);
    $user = learner(['ai_enabled' => true]);
    $coach = app(AICoachService::class);
    $coach->chat($user, null, 'uno');
    $coach->chat($user, null, 'dos');
    expect(fn () => $coach->chat($user, null, 'tres'))->toThrow(AIException::class);
});

it('enforces the monthly budget', function () {
    fakeAi();
    config(['ai.limits.user_monthly_usd' => 0.01]);
    $user = learner(['ai_enabled' => true]);
    AiUsageLog::create(['user_id' => $user->id, 'provider' => 'fake', 'model' => 'm', 'kind' => 'chat', 'cost_usd' => 0.02, 'status' => 'ok', 'created_at' => now()]);
    expect(fn () => app(AICoachService::class)->chat($user, null, 'hola'))->toThrow(AIException::class);
});

it('discards an AI hint that reveals the answer and records nothing as a hint', function () {
    $user = learner(['ai_enabled' => true]);
    $session = app(SessionService::class)->start($user, 30);
    $item = $session->items()->whereHas('exercise', fn ($q) => $q->where('type', 'numeric'))->first()
        ?? $session->items()->first();
    $answer = json_encode(correctResponseFor($item->exercise));
    $leaky = 'La respuesta es '.(correctResponseFor($item->exercise)['value'] ?? collect(correctResponseFor($item->exercise))->flatten()->first());
    fakeAi([$leaky]);
    app(SessionService::class)->plan($user, $session, $item, 'Voy a plantear la operación con los datos.');

    $interaction = app(AICoachService::class)->hint($user, $session, $item);

    expect($interaction->status)->toBe('blocked')->and($interaction->response_text)->toBeNull()
        ->and(AttemptEvent::where('session_item_id', $item->id)->where('type', 'hint')->count())->toBe(0);
});

it('records a safe AI hint as a hint event so mastery accounting stays honest', function () {
    $user = learner(['ai_enabled' => true]);
    $session = app(SessionService::class)->start($user, 30);
    $item = $session->items()->first();
    fakeAi(['¿Qué operación relaciona las cantidades del enunciado?']);
    app(SessionService::class)->plan($user, $session, $item, 'Busco qué relación une las cantidades.');

    $interaction = app(AICoachService::class)->hint($user, $session, $item);
    expect($interaction->status)->toBe('ok');

    $attempt = app(SessionService::class)->answer($user, $session, $item->fresh(), (string) Str::uuid(), correctResponseFor($item->exercise))['attempt'];
    expect($attempt->hints_used)->toBe(1);
});

it('detects leaks of numeric answers and correct option labels', function () {
    $filter = app(AnswerLeakFilter::class);
    $numeric = ExerciseDefinition::fromArray(['type' => 'numeric', 'payload' => [], 'answer_key' => ['value' => 168, 'tolerance' => 0.001]]);
    expect($filter->leaks('Prueba con 168 revisiones', $numeric, ['value' => 168]))->toBeTrue()
        ->and($filter->leaks('Multiplica por semanas: ¿cuántas hay?', $numeric, ['value' => 168]))->toBeFalse()
        ->and($filter->leaks('Son 1680 en total', $numeric, ['value' => 168]))->toBeFalse();

    $choice = ExerciseDefinition::fromArray(['type' => 'single_choice', 'payload' => [], 'answer_key' => [], 'options' => [
        ['key' => 'A', 'label' => 'Modus ponens', 'correct' => true], ['key' => 'B', 'label' => 'Falacia', 'correct' => false],
    ]]);
    expect($filter->leaks('Piensa en el modus ponens', $choice, ['choice' => 'A']))->toBeTrue()
        ->and($filter->leaks('La opción correcta es la primera', $choice, ['choice' => 'A']))->toBeTrue()
        ->and($filter->leaks('¿Qué regla permite pasar de "si P entonces Q" y "P" a "Q"?', $choice, ['choice' => 'A']))->toBeFalse();
});

it('explains only the user\'s own attempts', function () {
    $owner = learner(['ai_enabled' => true]);
    $session = app(SessionService::class)->start($owner, 30);
    $item = $session->items()->first();
    $attempt = app(SessionService::class)->answer($owner, $session, $item, (string) Str::uuid(), correctResponseFor($item->exercise))['attempt'];
    fakeAi(['Explicación']);

    $this->actingAs(learner(['ai_enabled' => true]))->postJson(route('ai.explain', $attempt->uuid))->assertNotFound();
    $this->actingAs($owner)->postJson(route('ai.explain', $attempt->uuid))->assertOk()->assertJsonPath('text', 'Explicación');
});

it('validates generated exercises and only publishes after human approval', function () {
    $staff = User::factory()->owner()->create();
    app(UserProvisioner::class)->ensureDefaults($staff);
    $staff->settings->update(['ai_enabled' => true]);
    $good = ['type' => 'numeric', 'difficulty' => 2, 'estimated_seconds' => 60, 'learning_objective' => 'Multiplicar en contexto.',
        'instructions' => 'Escribe el número.', 'prompt' => 'Un servidor procesa 125 peticiones por segundo durante 8 segundos. ¿Cuántas procesa?',
        'payload' => ['unit' => 'peticiones'], 'answer_key' => ['value' => 1000, 'tolerance' => 0.001, 'expression' => '125*8'], 'options' => [],
        'hints' => ['Piensa en peticiones por segundo por segundos.'], 'explanation' => '125 peticiones cada segundo durante 8 segundos son 1000.',
        'solution_steps' => ['Identificar la tasa: 125/s.', 'Multiplicar: 125 × 8 = 1000.'], 'common_mistakes' => ['Sumar en vez de multiplicar.']];
    $wrongMath = array_merge($good, ['prompt' => 'Un proceso tarda 7 segundos por tarea y hay 6 tareas en cola. ¿Cuántos segundos tarda en total?', 'answer_key' => ['value' => 40, 'tolerance' => 0.001, 'expression' => '7*6']]);
    fakeAi(['```json'."\n".json_encode(['exercises' => [$good, $wrongMath]])."\n```"]);

    $items = app(ContentGenerationService::class)->generate($staff, Topic::where('code', 'math.arithmetic')->first(), 'numeric', 2, 2);

    expect($items)->toHaveCount(2)
        ->and($items[0]->validation_status)->toBe('needs_review')
        ->and($items[1]->validation_status)->toBe('rejected')
        ->and(Exercise::where('source', 'ai')->count())->toBe(0);

    $exercise = app(ContentGenerationService::class)->approve($staff, $items[0]->fresh());
    expect($exercise->source)->toBe('ai')->and($exercise->validation_status)->toBe('human_reviewed')
        ->and(AiGeneratedContent::find($items[0]->id)->validation_status)->toBe('approved');
    expect(fn () => app(ContentGenerationService::class)->approve($staff, $items[1]->fresh()))->toThrow(DomainException::class);
});

it('forbids learners from the AI content review queue', function () {
    $this->actingAs(learner())->get(route('admin.ai-content.index'))->assertForbidden();
    $this->post(route('admin.ai-content.generate'), ['topic' => 'math.arithmetic', 'type' => 'numeric', 'difficulty' => 1, 'count' => 1])->assertForbidden();
});

it('computes costs from the price table and flags unknown models', function () {
    expect(AIUsageGuard::cost('claude-opus-5-5', 1_000_000, 100_000))->toBe(['cost' => 6.0, 'price_known' => true])
        ->and(AIUsageGuard::cost('unknown-model', 10, 10))->toBe(['cost' => 0.0, 'price_known' => false]);
});

it('renders the tutor page with a clear not-configured state', function () {
    config(['ai.enabled' => false]);
    $this->actingAs(learner())->get(route('tutor.index'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('ai/Tutor')->where('status.configured', false));
    $this->get(route('ai-usage.show'))->assertOk();
});
