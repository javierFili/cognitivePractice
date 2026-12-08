<?php

use App\Domain\Content\ExerciseDefinitionValidator;
use App\Domain\Exercise\EvaluatorRegistry;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Level4\DiagramSolver;
use App\Domain\Exercise\Level4\ListScheduler;
use App\Domain\Exercise\Level4\SimulationEngine;

function l4(string $type, array $payload, array $answerKey = [], array $extra = []): array
{
    return array_merge([
        'code' => 'l4-unit-'.str_replace('_', '-', $type), 'type' => $type, 'difficulty' => 2,
        'learning_objective' => 'Integrar varias habilidades en una tarea nueva.',
        'prompt' => 'Resuelve la tarea.', 'payload' => $payload, 'answer_key' => $answerKey,
        'explanation' => 'La explicación detalla por qué la solución cumple todas las condiciones.',
        'solution_steps' => ['Analiza los datos.', 'Comprueba la solución.'],
    ], $extra);
}

function grade(array $data, array $response): array
{
    $d = ExerciseDefinition::fromArray($data);
    $e = app(EvaluatorRegistry::class)->for($d);
    expect($e->validateResponse($d, $response))->toBe([]);
    $r = $e->evaluate($d, $response);

    return ['score' => $r->score, 'correct' => $r->isCorrect, 'details' => $r->details];
}

dataset('level4', fn () => [
    'case_study' => [l4('case_study', [
        'context' => 'Una tienda vende 120 cajas al mes y quiere reducir el stock.',
        'steps' => [
            ['id' => 's1', 'kind' => 'numeric', 'prompt' => '¿Cuántas cajas vende en 3 meses?'],
            ['id' => 's2', 'kind' => 'choice', 'prompt' => '¿Qué dato falta para decidir?', 'options' => [['key' => 'a', 'label' => 'El coste de almacenaje'], ['key' => 'b', 'label' => 'El color de las cajas']],
                'reveal' => 'Almacenar cuesta 2 € por caja y mes.'],
            ['id' => 's3', 'kind' => 'text', 'prompt' => 'Explica qué harías.', 'constraint_change' => 'Ahora el proveedor exige pedidos de 200 cajas.'],
        ],
    ], ['steps' => ['s1' => ['value' => 360], 's2' => ['choice' => 'a'], 's3' => ['any_of' => ['pedido', 'pedir'], 'reference' => 'Haría un pedido de 200 cada dos meses.']]]),
        ['answers' => ['s1' => '360', 's2' => 'b', 's3' => 'pediría menos']]],
    'simulation' => [l4('simulation', [
        'model' => 'queue', 'params' => ['initial' => 4, 'arrivals' => [6, 9, 12, 7], 'service_rate' => 3], 'steps' => 12, 'max_runs' => 3,
        'controls' => [['id' => 'servers', 'label' => 'Ventanillas', 'min' => 1, 'max' => 6, 'initial' => 1]],
        'goal' => ['metric' => 'max_queue', 'op' => '<=', 'value' => 10, 'description' => 'Cola máxima ≤ 10 con el mínimo de ventanillas.', 'optimize' => ['control' => 'servers', 'direction' => 'min']],
    ]), ['controls' => ['servers' => 6], 'runs' => 1]],
    'diagram grid_path' => [l4('diagram', ['task' => 'grid_path', 'rows' => 4, 'cols' => 4, 'start' => [0, 0], 'goal' => [3, 3], 'walls' => [[1, 1], [2, 1]], 'must_visit' => [[0, 3]]]),
        ['path' => [[0, 0], [1, 0], [0, 0], [0, 1], [0, 2], [0, 3], [1, 3], [2, 3], [3, 3]]]],
    'diagram rotate_fit' => [l4('diagram', ['task' => 'rotate_fit', 'board' => ['rows' => 3, 'cols' => 3, 'filled' => [[0, 0], [0, 1], [0, 2], [1, 0], [2, 0], [2, 1]]],
        'piece' => [[0, 0], [1, 0], [1, 1]]]), ['rotation' => 0, 'row' => 0, 'col' => 0]],
    'diagram graph_path' => [l4('diagram', ['task' => 'graph_path', 'from' => 'A', 'to' => 'D',
        'nodes' => [['id' => 'A', 'label' => 'A'], ['id' => 'B', 'label' => 'B'], ['id' => 'C', 'label' => 'C'], ['id' => 'D', 'label' => 'D']],
        'edges' => [['from' => 'A', 'to' => 'B', 'weight' => 1], ['from' => 'B', 'to' => 'D', 'weight' => 5], ['from' => 'A', 'to' => 'C', 'weight' => 2], ['from' => 'C', 'to' => 'D', 'weight' => 2]]]),
        ['path' => ['A', 'B', 'D']]],
    'diagram graph_cut' => [l4('diagram', ['task' => 'graph_cut', 'from' => 'A', 'to' => 'E',
        'nodes' => array_map(fn ($n) => ['id' => $n, 'label' => $n], ['A', 'B', 'C', 'D', 'E']),
        'edges' => [['from' => 'A', 'to' => 'B'], ['from' => 'A', 'to' => 'C'], ['from' => 'B', 'to' => 'D'], ['from' => 'C', 'to' => 'D'], ['from' => 'D', 'to' => 'E']]]),
        ['nodes' => ['B', 'C']]],
    'schedule_plan' => [l4('schedule_plan', ['workers' => 2, 'target' => 7, 'tasks' => [
        ['id' => 'a', 'label' => 'Diseñar', 'duration' => 3], ['id' => 'b', 'label' => 'Comprar', 'duration' => 2],
        ['id' => 'c', 'label' => 'Montar', 'duration' => 2, 'deps' => ['a', 'b']], ['id' => 'd', 'label' => 'Pintar', 'duration' => 2, 'deps' => ['c']],
        ['id' => 'e', 'label' => 'Etiquetar', 'duration' => 1, 'deps' => ['b']],
    ]]), ['order' => ['b', 'e', 'a', 'c', 'd']]],
    'open_response' => [l4('open_response', ['criteria' => [
        ['id' => 'c1', 'description' => 'Distingue correlación de causalidad'], ['id' => 'c2', 'description' => 'Propone una variable alternativa'],
        ['id' => 'c3', 'description' => 'Sugiere cómo comprobarlo'],
    ]], ['rubric' => [['id' => 'c1', 'points' => 2, 'check' => ['any_of' => ['causa', 'correlacion']]], ['id' => 'c2', 'points' => 1, 'check' => ['any_of' => ['tercera variable', 'calor', 'verano']]],
        ['id' => 'c3', 'points' => 1]], 'exemplars' => ['good' => 'Es una correlación, no una causa demostrada: el calor del verano explica ambas; lo comprobaría comparando días con la misma temperatura.']]),
        ['text' => 'Solo hay correlacion, no causa demostrada.', 'self' => ['c3' => false]]],
]);

it('validates the definition and gives full score to the canonical answer', function (array $data, array $partial) {
    $report = app(ExerciseDefinitionValidator::class)->validate($data);
    expect($report['errors'])->toBe([])->and($report['valid'])->toBeTrue();
})->with('level4');

it('gives partial or no credit to imperfect answers', function (array $data, array $partial) {
    $r = grade($data, $partial);
    expect($r['score'])->toBeLessThan(1.0)->and($r['correct'])->toBeFalse();
})->with('level4');

it('scores case steps by weight', function () {
    $data = l4('case_study', ['context' => 'Contexto del caso con datos suficientes.', 'steps' => [
        ['id' => 's1', 'kind' => 'numeric', 'prompt' => 'Paso 1', 'weight' => 2],
        ['id' => 's2', 'kind' => 'choice', 'prompt' => 'Paso 2', 'options' => [['key' => 'a', 'label' => 'Sí'], ['key' => 'b', 'label' => 'No']]],
    ]], ['steps' => ['s1' => ['value' => 100, 'relative' => 0.1], 's2' => ['choice' => 'a']]]);

    expect(grade($data, ['answers' => ['s1' => '108', 's2' => 'b']])['score'])->toEqualWithDelta(0.6667, 0.001)
        ->and(grade($data, ['answers' => ['s1' => '112', 's2' => 'a']])['score'])->toEqualWithDelta(0.3333, 0.001)
        ->and(grade($data, ['answers' => ['s1' => '95', 's2' => 'a']])['correct'])->toBeTrue();
});

it('rejects unreachable or trivial Level 4 definitions', function () {
    $validator = app(ExerciseDefinitionValidator::class);
    $plan = l4('schedule_plan', ['workers' => 1, 'target' => 3, 'tasks' => [
        ['id' => 'a', 'label' => 'A', 'duration' => 2], ['id' => 'b', 'label' => 'B', 'duration' => 2], ['id' => 'c', 'label' => 'C', 'duration' => 2],
    ]]);
    $sim = l4('simulation', ['model' => 'stock_flow', 'params' => ['initial' => 100, 'inflow' => 10], 'steps' => 10,
        'controls' => [['id' => 'outflow_pct', 'label' => 'Salida %', 'min' => 5, 'max' => 20, 'step' => 5]],
        'goal' => ['metric' => 'final_stock', 'op' => '>=', 'value' => 100000, 'description' => 'Imposible']]);
    $open = l4('open_response', ['criteria' => [['id' => 'c1', 'description' => 'x'], ['id' => 'c2', 'description' => 'y']]],
        ['rubric' => [['id' => 'c1'], ['id' => 'c2']], 'exemplars' => ['good' => 'z']]);

    expect(implode(' ', $validator->validate($plan)['errors']))->toContain('inalcanzable')
        ->and(implode(' ', $validator->validate($sim)['errors']))->toContain('Ninguna combinación')
        ->and(implode(' ', $validator->validate($open)['errors']))->toContain('automáticamente');
});

it('runs the deterministic models with integer arithmetic', function () {
    $queue = SimulationEngine::run('queue', ['initial' => 4, 'arrivals' => [6, 9, 12, 7], 'service_rate' => 3], ['servers' => 3], 4);
    expect($queue['series'])->toBe([1, 1, 4, 2])->and($queue['metrics']['max_queue'])->toBe(4);

    $pop = SimulationEngine::run('population', ['initial' => 100, 'growth_pct' => 30, 'capacity' => 1000], ['harvest' => 10], 3);
    expect($pop['series'])->toBe([117, 137, 162]);

    $inv = SimulationEngine::run('inventory', ['initial' => 10, 'demand' => [4], 'lead_time' => 1], ['reorder_point' => 4, 'order_qty' => 8], 5);
    expect($inv['series'])->toBe([6, 2, 0, 4, 0])->and($inv['metrics']['stockouts'])->toBe(1);
});

it('schedules tasks by list scheduling and finds the best order', function () {
    $tasks = [['id' => 'a', 'duration' => 3], ['id' => 'b', 'duration' => 2], ['id' => 'c', 'duration' => 2, 'deps' => ['a', 'b']]];
    expect(ListScheduler::schedule($tasks, 2, ['a', 'b', 'c'])['makespan'])->toBe(5)
        ->and(ListScheduler::schedule($tasks, 2, ['c', 'a', 'b'])['valid'])->toBeFalse()
        ->and(ListScheduler::best($tasks, 1)['makespan'])->toBe(7);
});

it('rotates polyominoes clockwise and normalises them', function () {
    expect(DiagramSolver::rotate([[0, 0], [1, 0], [1, 1]], 90))->toBe([[0, 0], [0, 1], [1, 0]]);
});

it('keeps the PHP engines pinned to the shared fixture (the TypeScript twins use the same file)', function () {
    $cases = json_decode(file_get_contents(base_path('tests/Fixtures/level4-cases.json')), true);
    foreach ($cases['simulation'] as $c) {
        expect(SimulationEngine::run($c['model'], $c['params'], $c['controls'], $c['steps']))->toEqual($c['expected']);
    }
    foreach ($cases['schedule'] as $c) {
        expect(ListScheduler::schedule($c['tasks'], $c['workers'], $c['order']))->toEqual($c['expected']);
    }
});
