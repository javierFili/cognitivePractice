<?php

namespace App\Console\Commands;

use App\Domain\Evaluation\EvaluationImportService;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** Imports evaluations exported from the standalone test («Exportar JSON»), decision D19. */
class ImportCognitiveTestCommand extends Command
{
    protected $signature = 'cognitive-test:import {email} {file : Ruta del JSON exportado desde el test original}';

    protected $description = 'Importa evaluaciones del test cognitivo original (formato cognitivex-export)';

    public function handle(EvaluationImportService $importer): int
    {
        $user = User::where('email', strtolower((string) $this->argument('email')))->first();
        if (! $user) {
            $this->error('Usuario no encontrado.');

            return self::FAILURE;
        }
        $path = (string) $this->argument('file');
        if (! File::exists($path)) {
            $this->error("No existe el archivo {$path}.");

            return self::FAILURE;
        }
        $data = json_decode(File::get($path), true);
        $result = is_array($data) ? $importer->import($user, $data) : ['added' => 0, 'skipped' => 0, 'errors' => ['JSON no válido.'], 'attempts' => []];
        $this->info("Importadas: {$result['added']} · ya existentes: {$result['skipped']}");
        foreach ($result['errors'] as $error) {
            $this->warn($error);
        }

        return $result['errors'] && ! $result['added'] ? self::FAILURE : self::SUCCESS;
    }
}
