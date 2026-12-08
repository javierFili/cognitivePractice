<?php

namespace App\Console\Commands;

use App\Domain\Content\ContaminationChecker;
use App\Domain\Content\ProceduralContentGenerator;
use Illuminate\Console\Command;

/** Compares the training bank with the Cognitive Evaluation items (GENERAL_COGNITIVE_TRANSFER.md §5). */
class ContaminationCheckCommand extends Command
{
    protected $signature = 'content:contamination-check {--path= : Content directory (default database/content)} {--min=0.35 : Minimum similarity to report} {--strict : Exit 1 when any exercise reaches the blocking threshold}';

    protected $description = 'Detecta ejercicios del banco demasiado parecidos a los ítems de la Evaluación Cognitiva';

    public function handle(ProceduralContentGenerator $procedural): int
    {
        $checker = new ContaminationChecker;
        if ($checker->count() === 0) {
            $this->warn('No hay huellas del test (database/content/_meta/cognitive_test_fingerprints.json). Ejecuta npm run cognitive-test:sync.');

            return self::SUCCESS;
        }
        $min = (float) $this->option('min');
        $rows = $checker->scanDirectory((string) ($this->option('path') ?: database_path('content')), $min);
        foreach ($procedural->generate() as $topic => $items) {
            foreach ($items as $ex) {
                $r = $checker->check(ContaminationChecker::exerciseText($ex));
                if ($r['similarity'] >= $min) {
                    $rows[] = ['code' => $ex['code'], 'file' => "procedural:{$topic}"] + $r + ['level' => $r['similarity'] >= ContaminationChecker::BLOCK ? 'block' : 'warn'];
                }
            }
        }
        $blocking = array_filter($rows, fn ($r) => $r['level'] === 'block');
        $this->info(sprintf('Huellas del test: %d · ejercicios por encima de %.2f: %d · bloqueantes (≥ %.2f): %d',
            $checker->count(), $min, count($rows), ContaminationChecker::BLOCK, count($blocking)));
        if ($rows) {
            $this->table(['Nivel', 'Similitud', 'Ejercicio', 'Archivo', 'Ítem del test'], array_map(fn ($r) => [
                $r['level'] === 'block' ? 'REESCRIBIR' : 'revisar', number_format($r['similarity'], 2), $r['code'], $r['file'], "{$r['match']} ({$r['source']})",
            ], array_slice($rows, 0, 60)));
        }

        return $this->option('strict') && $blocking ? self::FAILURE : self::SUCCESS;
    }
}
