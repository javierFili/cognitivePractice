<?php

namespace App\Console\Commands;

use App\Domain\Content\ContentImporter;
use App\Domain\Content\ErrorCategory;
use App\Domain\Content\ExerciseDefinitionValidator;
use App\Domain\Content\LessonValidator;
use App\Domain\Content\ProceduralContentGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** Validates the whole content tree without touching the database (safe to run anytime, in parallel). */
#[Signature('content:validate {--path= : Content directory (default database/content)} {--require-categories : Fail if a mistake_tag has no error category}')]
#[Description('Valida catálogo, ejercicios, lecciones y taxonomía de errores sin escribir en la base de datos.')]
class ValidateContentCommand extends Command
{
    public function handle(ExerciseDefinitionValidator $validator, LessonValidator $lessons, ProceduralContentGenerator $generator): int
    {
        $path = $this->option('path') ?: database_path('content');
        $errors = [];
        $catalog = json_decode(File::get("{$path}/catalog.json"), true, flags: JSON_THROW_ON_ERROR);
        $topics = [];
        $topicMeta = []; // code => [phase, primary skill] for the phase-4 rules
        $skills = [];
        foreach ($catalog['domains'] as $d) {
            foreach ($d['skills'] as $s) {
                $skills[$s['code']] = true;
                foreach ($s['topics'] as $t) {
                    $topics[$t['code']] = 0;
                    $topicMeta[$t['code']] = [(int) ($t['phase'] ?? 1), $s['code']];
                }
            }
        }
        $taxonomy = File::exists("{$path}/_meta/error_taxonomy.json")
            ? (json_decode(File::get("{$path}/_meta/error_taxonomy.json"), true)['categories'] ?? []) : [];
        foreach ($taxonomy as $tag => $category) {
            if (! in_array($category, ErrorCategory::values(), true)) {
                $errors[] = "error_taxonomy.json: categoría no válida para {$tag}: {$category}";
            }
        }

        $codes = [];
        $unresolved = [];
        $check = function (string $where, string $topic, array $exercises) use (&$errors, &$codes, &$unresolved, &$topics, $validator, $taxonomy, $topicMeta, $skills) {
            if (! array_key_exists($topic, $topics)) {
                $errors[] = "{$where}: tema desconocido {$topic}";

                return;
            }
            foreach ($exercises as $ex) {
                $code = $ex['code'] ?? '?';
                if (isset($codes[$code])) {
                    $errors[] = "{$where}: código duplicado {$code} (también en {$codes[$code]})";
                }
                $codes[$code] = $where;
                $report = $validator->validate($ex);
                if ($report['valid']) {
                    $report['errors'] = ContentImporter::phaseRules($ex, $topicMeta[$topic][0], $topicMeta[$topic][1], fn (string $c) => isset($skills[$c]));
                }
                foreach ($report['errors'] as $msg) {
                    $errors[] = "{$where} · {$code}: {$msg}";
                }
                foreach ($ex['options'] ?? [] as $o) {
                    if (! empty($o['mistake_tag']) && empty($o['error_category']) && ! isset($taxonomy[$o['mistake_tag']])) {
                        $unresolved[$o['mistake_tag']] = true;
                    }
                }
                $topics[$topic]++;
            }
        };

        foreach (File::allFiles($path) as $file) {
            $rel = $file->getRelativePathname();
            if ($file->getExtension() !== 'json' || $rel === 'catalog.json' || str_starts_with($rel, '_meta')) {
                continue;
            }
            $data = json_decode($file->getContents(), true);
            if (! is_array($data) || ! isset($data['topic'], $data['exercises'])) {
                $errors[] = "{$rel}: JSON inválido o sin topic/exercises";

                continue;
            }
            $check($rel, $data['topic'], $data['exercises']);
        }
        foreach ($generator->generate() as $topic => $items) {
            $check("procedural:{$topic}", $topic, $items);
        }

        $lessonTopics = [];
        foreach (File::exists("{$path}/_meta/lessons") ? File::files("{$path}/_meta/lessons") : [] as $file) {
            $data = json_decode($file->getContents(), true);
            if (! is_array($data) || ! isset($data['lessons'])) {
                $errors[] = "lessons/{$file->getFilename()}: JSON inválido o sin lessons";

                continue;
            }
            foreach ($data['lessons'] as $i => $lesson) {
                $where = "lessons/{$file->getFilename()}#{$i} ({$lesson['topic']})";
                if (! array_key_exists($lesson['topic'] ?? '', $topics)) {
                    $errors[] = "{$where}: tema desconocido";
                }
                if (isset($lessonTopics[$lesson['topic'] ?? ''])) {
                    $errors[] = "{$where}: lección duplicada para el tema";
                }
                $lessonTopics[$lesson['topic'] ?? ''] = true;
                foreach ($lessons->validate($lesson) as $msg) {
                    $errors[] = "{$where}: {$msg}";
                }
            }
        }

        foreach ($errors as $e) {
            $this->error($e);
        }
        $empty = array_keys(array_filter($topics, fn ($n) => $n === 0));
        $this->info(sprintf('Ejercicios: %d · temas sin ejercicios: %d · lecciones: %d/%d · etiquetas sin categoría: %d',
            count($codes), count($empty), count($lessonTopics), count($topics), count($unresolved)));
        if ($empty) {
            $this->line('Temas sin ejercicios: '.implode(', ', $empty));
        }
        if ($unresolved && $this->option('require-categories')) {
            $this->error('Etiquetas sin categoría: '.implode(', ', array_slice(array_keys($unresolved), 0, 30)).(count($unresolved) > 30 ? '…' : ''));

            return self::FAILURE;
        }

        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
