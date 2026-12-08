<?php

use App\Domain\Content\ContentImporter;
use App\Domain\Content\ExerciseDefinitionValidator;
use App\Domain\Content\ProceduralContentGenerator;
use App\Models\Exercise;
use App\Models\ExerciseVersion;
use Illuminate\Support\Facades\File;

it('validates every exercise of the real bank: correct key scores 1 and no distractor is correct', function () {
    $validator = app(ExerciseDefinitionValidator::class);
    $codes = [];
    $failures = [];
    foreach (File::allFiles(database_path('content')) as $file) {
        if ($file->getFilename() === 'catalog.json' || str_contains($file->getRelativePath(), '_meta')) {
            continue;
        }
        $data = json_decode($file->getContents(), true, flags: JSON_THROW_ON_ERROR);
        foreach ($data['exercises'] as $exercise) {
            $codes[] = $exercise['code'];
            $report = $validator->validate($exercise);
            if (! $report['valid']) {
                $failures[] = $exercise['code'].': '.implode(' ', $report['errors']);
            }
        }
    }
    expect($failures)->toBe([])
        ->and(count($codes))->toBeGreaterThan(400)
        ->and(count($codes))->toBe(count(array_unique($codes)));
});

it('rejects invalid definitions with explicit errors', function () {
    $validator = app(ExerciseDefinitionValidator::class);
    $base = ['code' => 'test-001', 'type' => 'single_choice', 'difficulty' => 1, 'estimated_seconds' => 30,
        'learning_objective' => 'x', 'instructions' => 'Elige.', 'prompt' => '¿2+2?', 'payload' => [], 'answer_key' => [],
        'options' => [
            ['key' => 'a', 'label' => '4', 'correct' => true],
            ['key' => 'b', 'label' => '5', 'correct' => false, 'mistake_tag' => 'off_by_one', 'feedback' => 'No.'],
        ],
        'hints' => [], 'explanation' => 'Dos más dos son cuatro unidades.', 'solution_steps' => ['Tomar 2.', 'Sumar otros 2.'], 'common_mistakes' => []];

    expect($validator->validate($base)['valid'])->toBeTrue();

    $twoCorrect = $base;
    $twoCorrect['options'][1]['correct'] = true;
    expect($validator->validate($twoCorrect)['valid'])->toBeFalse();

    $script = $base;
    $script['prompt'] = '<script>alert(1)</script>';
    expect($validator->validate($script)['valid'])->toBeFalse();

    $noExplanation = $base;
    $noExplanation['explanation'] = '';
    expect($validator->validate($noExplanation)['valid'])->toBeFalse();

    // Code comparisons such as "i < n" or "onClick =" in prose are not markup.
    $code = $base;
    $code['prompt'] = 'Si i < n y config = 3, ¿cuánto vale x?';
    expect($validator->validate($code)['valid'])->toBeTrue();
});

it('imports idempotently and versions changed content without touching old versions', function () {
    $importer = app(ContentImporter::class);
    $importer->importCatalog(database_path('content/catalog.json'));
    $data = json_decode(file_get_contents(database_path('content/mathematics/math.arithmetic.json')), true);

    $first = $importer->importTopicExercises($data['topic'], $data['exercises']);
    $again = $importer->importTopicExercises($data['topic'], $data['exercises']);
    expect($first['created'])->toBe(count($data['exercises']))
        ->and($again['unchanged'])->toBe(count($data['exercises']))
        ->and($again['created'])->toBe(0);

    $exercise = Exercise::where('code', $data['exercises'][0]['code'])->first();
    $oldVersionId = $exercise->current_version_id;
    $data['exercises'][0]['explanation'] .= ' (revisado)';
    $third = $importer->importTopicExercises($data['topic'], $data['exercises']);

    expect($third['versioned'])->toBe(1)
        ->and($exercise->fresh()->current_version_id)->not->toBe($oldVersionId)
        ->and(ExerciseVersion::find($oldVersionId)->explanation)->not->toContain('(revisado)');
});

it('generates the same procedural items on every run', function () {
    $gen = app(ProceduralContentGenerator::class);
    expect(json_encode($gen->generate()))->toBe(json_encode($gen->generate()));
});
