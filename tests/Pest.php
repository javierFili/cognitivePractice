<?php

use App\Domain\Content\ContentImporter;
use App\Domain\Content\ProceduralContentGenerator;
use App\Domain\Exercise\EvaluatorRegistry;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Identity\UserProvisioner;
use App\Models\Exercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/**
 * Imports the real catalog plus a small, real subset of the bank (and the procedural drills), so engine tests run
 * against genuine content without the cost of importing everything in every test.
 */
function seedContent(array $topicFiles = ['mathematics/math.arithmetic.json', 'mathematics/math.fractions.json', 'cognitive/logic.propositions.json', 'cognitive/ct.fallacies.json', 'english/en.vocab_basic.json'], bool $procedural = true): void
{
    $importer = app(ContentImporter::class);
    $importer->importCatalog(database_path('content/catalog.json'));
    foreach ($topicFiles as $file) {
        $data = json_decode(file_get_contents(database_path("content/{$file}")), true);
        $importer->importTopicExercises($data['topic'], $data['exercises']);
    }
    if ($procedural) {
        foreach (app(ProceduralContentGenerator::class)->generate() as $topic => $items) {
            $importer->importTopicExercises($topic, $items, 'procedural');
        }
    }
}

function learner(array $settings = []): User
{
    $user = User::factory()->create();
    app(UserProvisioner::class)->ensureDefaults($user);
    if ($settings) {
        $user->settings->update($settings);
    }

    return $user->fresh();
}

/** The correct response for a stored exercise version, computed by its own evaluator. */
function correctResponseFor(Exercise $exercise): array
{
    $version = $exercise->currentVersion()->with('options')->first();
    $definition = ExerciseDefinition::fromVersion($version, $exercise->type);

    return app(EvaluatorRegistry::class)->for($definition)->correctResponse($definition);
}
