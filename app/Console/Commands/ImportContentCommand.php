<?php

namespace App\Console\Commands;

use App\Domain\Content\ContentImporter;
use App\Domain\Content\ProceduralContentGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:import {--path= : Content directory (default database/content)} {--strict : Fail if any exercise is rejected}')]
#[Description('Validate and import the catalog, the hand-written bank and procedural drills (idempotent, versioned).')]
class ImportContentCommand extends Command
{
    public function handle(ContentImporter $importer, ProceduralContentGenerator $generator): int
    {
        $path = $this->option('path') ?: database_path('content');

        $catalog = $importer->importCatalog($path.'/catalog.json');
        $this->info("Catálogo: {$catalog['domains']} dominios, {$catalog['skills']} habilidades, {$catalog['topics']} temas.");

        $bank = $importer->importDirectory($path, 'seed');
        $this->line("Banco: {$bank['created']} creados, {$bank['versioned']} con nueva versión, {$bank['unchanged']} sin cambios.");

        $proc = ['created' => 0, 'versioned' => 0, 'unchanged' => 0, 'errors' => []];
        foreach ($generator->generate() as $topic => $items) {
            $r = $importer->importTopicExercises($topic, $items, 'procedural');
            foreach (['created', 'versioned', 'unchanged'] as $k) {
                $proc[$k] += $r[$k];
            }
            $proc['errors'] += $r['errors'];
        }
        $this->line("Procedurales: {$proc['created']} creados, {$proc['versioned']} con nueva versión, {$proc['unchanged']} sin cambios.");

        $taxonomy = $importer->importTaxonomy($path.'/_meta/error_taxonomy.json');
        $this->line("Taxonomía de errores: {$taxonomy['imported']} etiquetas.");
        $lessons = $importer->importLessons($path.'/_meta/lessons');
        $this->line("Lecciones: {$lessons['created']} creadas, {$lessons['updated']} actualizadas, {$lessons['unchanged']} sin cambios.");

        $errors = $bank['errors'] + $proc['errors'] + $lessons['errors'];
        foreach ($taxonomy['errors'] as $i => $message) {
            $errors['taxonomía #'.$i] = [$message];
        }
        foreach ($errors as $where => $messages) {
            $this->warn("Rechazado {$where}: ".implode(' | ', $messages));
        }

        return $errors && $this->option('strict') ? self::FAILURE : self::SUCCESS;
    }
}
