<?php

use App\Domain\Content\ContaminationChecker;
use App\Domain\Content\ProceduralContentGenerator;
use App\Domain\Exercise\AttemptRecorder;
use App\Domain\Exercise\Data\RecordAttemptData;
use App\Models\Exercise;
use App\Models\ExerciseItemStat;
use Illuminate\Support\Str;

it('keeps the training bank apart from the Cognitive Evaluation items (no blocking similarity)', function () {
    $checker = new ContaminationChecker;
    expect($checker->count())->toBeGreaterThan(150);

    $blocking = array_filter($checker->scanDirectory(database_path('content')), fn ($r) => $r['level'] === 'block');
    foreach (app(ProceduralContentGenerator::class)->generate() as $items) {
        foreach ($items as $ex) {
            if ($checker->check(ContaminationChecker::exerciseText($ex))['similarity'] >= ContaminationChecker::BLOCK) {
                $blocking[] = $ex['code'];
            }
        }
    }

    expect($blocking)->toBe([]);
});

it('detects a test item copied into an exercise', function () {
    $fingerprint = json_decode(file_get_contents(database_path('content/_meta/cognitive_test_fingerprints.json')), true)['items'][0]['text'];
    $result = (new ContaminationChecker)->check('Ejercicio: '.$fingerprint);

    expect($result['similarity'])->toBeGreaterThanOrEqual(ContaminationChecker::BLOCK)->and($result['match'])->not->toBeNull();
});

it('computes empirical item statistics', function () {
    seedContent();
    $exercise = Exercise::published()->firstOrFail();
    foreach (range(1, 3) as $i) {
        app(AttemptRecorder::class)->record(learner(), new RecordAttemptData((string) Str::uuid(), $exercise, $exercise->currentVersion, correctResponseFor($exercise), clientResponseMs: 20_000));
    }
    $this->artisan('content:item-stats', ['--min' => 3])->assertSuccessful();
    $stat = ExerciseItemStat::where('exercise_id', $exercise->id)->firstOrFail();

    expect($stat->attempts)->toBe(3)->and($stat->first_attempts)->toBe(3)->and((float) $stat->p_first)->toBe(1.0)
        ->and($stat->flags)->toContain('too_easy');
});
