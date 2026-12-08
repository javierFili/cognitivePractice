<?php

namespace App\Domain\Content;

use App\Domain\Exercise\ExerciseFormat;
use App\Domain\Exercise\ExerciseType;
use App\Models\Domain;
use App\Models\ErrorTaxonomyEntry;
use App\Models\Exercise;
use App\Models\ExerciseVersion;
use App\Models\Lesson;
use App\Models\Skill;
use App\Models\Topic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Imports the catalog and exercise bank. Re-importing is idempotent: unchanged exercises are skipped,
 * changed ones get a NEW version (previous versions and the attempts that reference them are untouched).
 */
class ContentImporter
{
    public function __construct(
        private readonly ExerciseDefinitionValidator $validator,
        private readonly LessonValidator $lessonValidator,
    ) {}

    /** Imports the mistake_tag → category map. @return array{imported: int, errors: list<string>} */
    public function importTaxonomy(string $path): array
    {
        if (! File::exists($path)) {
            return ['imported' => 0, 'errors' => []];
        }
        $map = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR)['categories'] ?? [];
        $errors = [];
        $count = 0;
        DB::transaction(function () use ($map, &$errors, &$count) {
            foreach ($map as $tag => $category) {
                if (! in_array($category, ErrorCategory::values(), true)) {
                    $errors[] = "Categoría no válida para {$tag}: {$category}";

                    continue;
                }
                ErrorTaxonomyEntry::updateOrCreate(['mistake_tag' => (string) $tag], ['category' => $category]);
                $count++;
            }
        });

        return ['imported' => $count, 'errors' => $errors];
    }

    /** Imports every lessons file under the directory (one lesson per topic). */
    public function importLessons(string $directory): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'errors' => []];
        if (! File::isDirectory($directory)) {
            return $summary;
        }
        foreach (File::files($directory) as $file) {
            if ($file->getExtension() !== 'json') {
                continue;
            }
            $lessons = json_decode($file->getContents(), true)['lessons'] ?? null;
            if (! is_array($lessons)) {
                $summary['errors'][$file->getFilename()] = ['Archivo sin «lessons».'];

                continue;
            }
            foreach ($lessons as $l) {
                $where = $file->getFilename().' · '.($l['topic'] ?? '?');
                if ($errors = $this->lessonValidator->validate($l)) {
                    $summary['errors'][$where] = $errors;

                    continue;
                }
                $topic = Topic::where('code', $l['topic'])->first();
                if (! $topic) {
                    $summary['errors'][$where] = ['Tema desconocido.'];

                    continue;
                }
                $hash = hash('sha256', json_encode(self::ksortRecursive($l), JSON_UNESCAPED_UNICODE));
                $lesson = Lesson::where('topic_id', $topic->id)->first();
                if ($lesson && $lesson->content_hash === $hash) {
                    $summary['unchanged']++;

                    continue;
                }
                $attrs = [
                    'title' => $l['title'], 'summary' => $l['summary'], 'body' => $l['body'], 'method' => $l['method'],
                    'worked_example' => $l['worked_example'], 'key_ideas' => $l['key_ideas'],
                    'common_pitfalls' => $l['common_pitfalls'] ?? [], 'content_hash' => $hash,
                ];
                $lesson ? $lesson->update($attrs) : Lesson::create($attrs + ['topic_id' => $topic->id]);
                $summary[$lesson ? 'updated' : 'created']++;
            }
        }

        return $summary;
    }

    public function importCatalog(string $path): array
    {
        $catalog = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        $counts = ['domains' => 0, 'skills' => 0, 'topics' => 0];

        DB::transaction(function () use ($catalog, &$counts) {
            foreach ($catalog['domains'] as $d) {
                $domain = Domain::updateOrCreate(['code' => $d['code']], ['name' => $d['name'], 'description' => $d['description'] ?? null, 'sort' => $d['sort'] ?? 0]);
                $counts['domains']++;
                foreach ($d['skills'] as $s) {
                    $skill = Skill::updateOrCreate(['code' => $s['code']], [
                        'domain_id' => $domain->id, 'name' => $s['name'], 'description' => $s['description'] ?? null,
                        'baseline_key' => $s['baseline_key'] ?? null, 'sort' => $s['sort'] ?? 0,
                    ]);
                    $counts['skills']++;
                    foreach ($s['topics'] as $t) {
                        Topic::updateOrCreate(['code' => $t['code']], [
                            'skill_id' => $skill->id, 'name' => $t['name'], 'description' => $t['description'] ?? null,
                            'phase' => $t['phase'], 'sort' => $t['sort'] ?? 0,
                        ]);
                        $counts['topics']++;
                    }
                }
            }
        });

        return $counts;
    }

    /**
     * @return array{created: int, versioned: int, unchanged: int, errors: array<string, list<string>>}
     */
    public function importDirectory(string $directory, string $source = 'seed'): array
    {
        $summary = ['created' => 0, 'versioned' => 0, 'unchanged' => 0, 'errors' => []];
        foreach (File::allFiles($directory) as $file) {
            // `_meta/` holds lessons and the error taxonomy (imported separately).
            if ($file->getExtension() !== 'json' || $file->getFilename() === 'catalog.json' || str_starts_with($file->getRelativePathname(), '_meta')) {
                continue;
            }
            $data = json_decode($file->getContents(), true);
            if (! is_array($data) || ! isset($data['topic'], $data['exercises'])) {
                $summary['errors'][$file->getRelativePathname()] = ['Archivo JSON inválido o sin topic/exercises.'];

                continue;
            }
            $result = $this->importTopicExercises($data['topic'], $data['exercises'], $source);
            foreach (['created', 'versioned', 'unchanged'] as $k) {
                $summary[$k] += $result[$k];
            }
            foreach ($result['errors'] as $code => $errors) {
                $summary['errors'][$file->getRelativePathname().' · '.$code] = $errors;
            }
        }

        return $summary;
    }

    public function importTopicExercises(string $topicCode, array $exercises, string $source = 'seed'): array
    {
        $topic = Topic::where('code', $topicCode)->first();
        if (! $topic) {
            return ['created' => 0, 'versioned' => 0, 'unchanged' => 0, 'errors' => [$topicCode => ["Tema desconocido: {$topicCode}"]]];
        }

        $summary = ['created' => 0, 'versioned' => 0, 'unchanged' => 0, 'errors' => []];
        foreach ($exercises as $data) {
            $report = $this->validator->validate($data);
            $extra = $report['valid'] ? $this->topicRules($topic, $data) : [];
            if (! $report['valid'] || $extra !== []) {
                $summary['errors'][$data['code'] ?? '?'] = array_merge($report['errors'], $extra);

                continue;
            }
            $outcome = $this->upsertExercise($topic, $data, $source);
            $summary[$outcome]++;
        }

        return $summary;
    }

    /** @return 'created'|'versioned'|'unchanged' */
    public function upsertExercise(Topic $topic, array $data, string $source, string $validationStatus = 'auto_validated', ?int $createdBy = null): string
    {
        $hash = self::contentHash($data);

        return DB::transaction(function () use ($topic, $data, $source, $hash, $validationStatus, $createdBy) {
            $exercise = Exercise::withTrashed()->where('code', $data['code'])->lockForUpdate()->first();

            if ($exercise && $exercise->topic_id !== $topic->id) {
                throw new RuntimeException("El código {$data['code']} ya pertenece a otro tema.");
            }

            $meta = [
                'type' => ExerciseType::from($data['type'])->value,
                'difficulty' => $data['difficulty'],
                'estimated_seconds' => $data['estimated_seconds'] ?? 60,
                'tags' => $data['tags'] ?? [],
                'family_code' => $data['family'] ?? null,
                'context' => $data['context'] ?? null,
                'format' => ($data['format'] ?? null) ?: ExerciseFormat::infer($data['type'], $topic->code, $data['payload'] ?? [])->value,
                'quality' => $data['quality'] ?? null,
            ];

            if ($exercise && $exercise->currentVersion?->content_hash === $hash) {
                $exercise->fill($meta)->save();
                $this->syncSecondarySkills($exercise, $data);

                return 'unchanged';
            }

            if (! $exercise) {
                $exercise = Exercise::create($meta + [
                    'code' => $data['code'], 'topic_id' => $topic->id, 'skill_id' => $topic->skill_id,
                    'status' => 'published', 'validation_status' => $validationStatus, 'source' => $source, 'created_by' => $createdBy,
                ]);
                $outcome = 'created';
                $next = 1;
            } else {
                $exercise->fill($meta)->save();
                $outcome = 'versioned';
                $next = (int) $exercise->versions()->max('version') + 1;
            }

            $version = ExerciseVersion::create([
                'exercise_id' => $exercise->id,
                'version' => $next,
                'learning_objective' => $data['learning_objective'],
                'instructions' => $data['instructions'] ?? null,
                'prompt' => $data['prompt'],
                'payload' => $data['payload'] ?? [],
                'answer_key' => $data['answer_key'] ?? [],
                'explanation' => $data['explanation'],
                'solution_steps' => $data['solution_steps'],
                'rationale' => $data['rationale'] ?? null,
                'common_mistakes' => $data['common_mistakes'] ?? [],
                'content_hash' => $hash,
                'change_note' => $outcome === 'created' ? 'Versión inicial' : 'Actualización de contenido',
            ]);

            foreach ($data['options'] ?? [] as $i => $option) {
                $version->options()->create([
                    'option_key' => (string) $option['key'], 'label' => (string) $option['label'], 'is_correct' => (bool) ($option['correct'] ?? false),
                    'mistake_tag' => $option['mistake_tag'] ?? null,
                    'error_category' => $option['error_category'] ?? null, 'feedback' => $option['feedback'] ?? null, 'position' => $i,
                ]);
            }
            foreach (array_values($data['hints'] ?? []) as $i => $hint) {
                $version->hints()->create(['level' => $i + 1, 'content' => (string) $hint]);
            }

            $exercise->forceFill(['current_version_id' => $version->id])->save();
            $this->syncSecondarySkills($exercise, $data);

            return $outcome;
        });
    }

    /**
     * Rules that depend on the topic: Level 4 (phase 4) exercises integrate skills, so they must declare their
     * format, at least one secondary skill and the rationale of the design (LEVEL_4_COGNITIVE_INTEGRATION.md).
     *
     * @return list<string>
     */
    private function topicRules(Topic $topic, array $data): array
    {
        return self::phaseRules($data, (int) $topic->phase, $topic->skill?->code, fn (string $code) => Skill::where('code', $code)->exists());
    }

    /**
     * Pure form of the topic rules, shared with `content:validate` (which works from the catalog, without the database).
     *
     * @param  callable(string): bool  $skillExists
     * @return list<string>
     */
    public static function phaseRules(array $data, int $phase, ?string $primarySkill, callable $skillExists): array
    {
        $errors = [];
        foreach ($data['secondary_skills'] ?? [] as $secondary) {
            if (! $skillExists((string) ($secondary['skill'] ?? ''))) {
                $errors[] = 'Habilidad secundaria desconocida: '.($secondary['skill'] ?? '?').'.';
            } elseif ($secondary['skill'] === $primarySkill) {
                $errors[] = 'La habilidad secundaria no puede ser la principal del tema.';
            }
        }
        if ($phase >= 4) {
            if (empty($data['format'])) {
                $errors[] = 'Nivel 4: el ejercicio debe declarar «format».';
            }
            if (empty($data['secondary_skills'])) {
                $errors[] = 'Nivel 4: el ejercicio debe integrar al menos una habilidad secundaria.';
            }
            if (empty($data['rationale'])) {
                $errors[] = 'Nivel 4: falta «rationale» (qué integra y por qué).';
            }
        }

        return $errors;
    }

    /** Secondary skills of the exercise (weight 0.4 by default): their evidence counts with that weight. */
    private function syncSecondarySkills(Exercise $exercise, array $data): void
    {
        $wanted = collect($data['secondary_skills'] ?? [])->mapWithKeys(fn ($s) => [
            Skill::where('code', $s['skill'])->value('id') => ['weight' => (float) ($s['weight'] ?? 0.4)],
        ])->filter(fn ($v, $id) => $id)->all();
        $exercise->secondarySkills()->sync($wanted);
    }

    public static function contentHash(array $data): string
    {
        $relevant = array_intersect_key($data, array_flip([
            'type', 'learning_objective', 'instructions', 'prompt', 'payload', 'answer_key', 'options', 'hints', 'explanation', 'solution_steps', 'common_mistakes',
            'rationale',
        ]));

        return hash('sha256', json_encode(self::ksortRecursive($relevant), JSON_UNESCAPED_UNICODE));
    }

    private static function ksortRecursive(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn ($v) => is_array($v) ? self::ksortRecursive($v) : $v, $value);
    }

    public static function slug(string $value): string
    {
        return Str::slug($value);
    }
}
