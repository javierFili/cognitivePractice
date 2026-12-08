<?php

namespace App\Domain\AI;

use App\Domain\Content\ContentImporter;
use App\Domain\Content\ExerciseDefinitionValidator;
use App\Domain\Exercise\ExerciseType;
use App\Domain\Exercise\Normalizer;
use App\Models\AiGeneratedContent;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Topic;
use App\Models\User;
use App\Support\ArithmeticExpression;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * AI exercise generation (AI_INTEGRATION.md §6): generate → structure/content/answer/explanation checks →
 * duplicate check → arithmetic re-check → human review → controlled publication. Never auto-publishes.
 */
class ContentGenerationService
{
    public const SIMILARITY_THRESHOLD = 0.85;

    public function __construct(
        private readonly AICoachService $coach,
        private readonly ExerciseDefinitionValidator $validator,
        private readonly ContentImporter $importer,
    ) {}

    /** @return list<AiGeneratedContent> */
    public function generate(User $staff, Topic $topic, string $type, int $difficulty, int $count): array
    {
        $type = ExerciseType::from($type)->value;
        $count = max(1, min(5, $count));
        $example = Exercise::published()->where('type', $type)->with('currentVersion.options')->inRandomOrder()->first();

        $interaction = $this->coach->run($staff, 'generate', 'content.generate', [
            'topic' => $topic->name, 'topic_code' => $topic->code, 'skill' => $topic->skill->name, 'phase' => $topic->phase,
            'type' => $type, 'difficulty' => $difficulty, 'count' => $count,
            'contract' => $this->contractFor($type),
            'example' => $example ? $this->exportExample($example) : 'sin ejemplo disponible',
            'topic_slug' => Str::slug(str_replace('.', '-', $topic->code)),
        ], language: 'es');

        if ($interaction->status !== 'ok') {
            throw new \DomainException($interaction->validation['reason'] ?? 'La IA no devolvió contenido utilizable.');
        }

        $decoded = $this->decodeJson((string) $interaction->response_text);
        $items = $decoded['exercises'] ?? (array_is_list($decoded ?? []) ? $decoded : null);
        if (! is_array($items) || $items === []) {
            throw new \DomainException('La respuesta de la IA no es un JSON con la lista de ejercicios esperada.');
        }

        $stored = [];
        foreach (array_slice($items, 0, $count) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $item['type'] ??= $type;
            $item['code'] = 'ai-'.Str::slug(str_replace('.', '-', $topic->code)).'-'.Str::lower(Str::random(6));
            $report = $this->check($item, $topic);
            $stored[] = AiGeneratedContent::create([
                'requested_by' => $staff->id, 'ai_interaction_id' => $interaction->id, 'content_type' => 'exercise',
                'topic_id' => $topic->id, 'payload' => $item,
                'validation_status' => $report['valid'] ? 'needs_review' : 'rejected', 'validation_report' => $report,
            ]);
        }

        return $stored;
    }

    /**
     * AI variants aimed at the learner's error (AI_TUTOR_PERSONALIZATION.md §4). Drafts that pass every automatic
     * check become PRACTICE items (status=practice, weight 0 in the engine) and are queued for human review;
     * they count for mastery only after approval.
     *
     * @return list<Exercise>
     */
    public function generateFromError(User $user, ExerciseAttempt $attempt, int $count = 3): array
    {
        $attempt->loadMissing(['exercise.topic.skill', 'exerciseVersion']);
        $exercise = $attempt->exercise;
        $topic = $exercise->topic;
        $version = $attempt->exerciseVersion;
        $slug = Str::slug(str_replace('.', '-', $topic->code));
        $family = $exercise->family_code ?: $slug.'-err';

        $interaction = $this->coach->run($user, 'from_error', 'content.from_error', [
            'mistake' => $attempt->mistake_tag ?? 'respuesta incorrecta', 'category' => $attempt->error_category ?? 'unknown',
            'type' => $exercise->type, 'difficulty' => $exercise->difficulty, 'prompt' => $version->prompt, 'payload' => $version->payload,
            'explanation' => $version->explanation, 'contract' => $this->contractFor($exercise->type), 'count' => $count,
            'topic_slug' => $slug, 'family' => $family,
        ], language: 'es', exerciseId: $exercise->id, attemptId: $attempt->id);

        if ($interaction->status !== 'ok') {
            throw new \DomainException($interaction->validation['reason'] ?? 'La IA no devolvió contenido utilizable.');
        }
        $decoded = $this->decodeJson((string) $interaction->response_text);
        $items = $decoded['exercises'] ?? null;
        if (! is_array($items) || $items === []) {
            throw new \DomainException('La respuesta de la IA no es un JSON con la lista de ejercicios esperada.');
        }

        $created = [];
        foreach (array_slice($items, 0, $count) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $item['type'] = $exercise->type;
            $item['difficulty'] = $exercise->difficulty;
            $item['family'] = $family;
            $item['code'] = 'ai-err-'.$slug.'-'.Str::lower(Str::random(6));
            $item['tags'] = array_values(array_unique(array_merge($item['tags'] ?? [], ['ai-practice'])));
            $report = $this->check($item, $topic);
            AiGeneratedContent::create([
                'requested_by' => $user->id, 'ai_interaction_id' => $interaction->id, 'content_type' => 'exercise',
                'topic_id' => $topic->id, 'payload' => $item,
                'validation_status' => $report['valid'] ? 'needs_review' : 'rejected', 'validation_report' => $report + ['origin' => 'from_error'],
            ]);
            if (! $report['valid']) {
                continue;
            }
            $created[] = DB::transaction(function () use ($topic, $item, $user) {
                $this->importer->upsertExercise($topic, $item, 'ai', 'auto_validated', $user->id);
                $practice = Exercise::where('code', $item['code'])->firstOrFail();
                $practice->update(['status' => 'practice']);

                return $practice;
            });
        }

        return $created;
    }

    /** Full automatic validation report for one generated exercise. */
    public function check(array $item, Topic $topic): array
    {
        $report = $this->validator->validate($item);
        $errors = $report['errors'];

        // Duplicate check against the topic's bank (normalized prompt similarity).
        $prompt = Normalizer::text((string) ($item['prompt'] ?? ''));
        $maxSimilarity = 0.0;
        foreach (Exercise::where('topic_id', $topic->id)->with('currentVersion:id,prompt')->get() as $existing) {
            similar_text($prompt, Normalizer::text((string) $existing->currentVersion?->prompt), $pct);
            $maxSimilarity = max($maxSimilarity, $pct / 100);
        }
        if ($maxSimilarity >= self::SIMILARITY_THRESHOLD) {
            $errors[] = sprintf('Demasiado parecido a un ejercicio existente (%.0f %%).', $maxSimilarity * 100);
        }

        // Arithmetic re-check for numeric items that declare an expression.
        $arithmetic = null;
        if (($item['type'] ?? null) === 'numeric' && isset($item['answer_key']['expression'], $item['answer_key']['value'])) {
            $computed = ArithmeticExpression::evaluate((string) $item['answer_key']['expression']);
            $tolerance = (float) ($item['answer_key']['tolerance'] ?? 0.001);
            $arithmetic = $computed === null ? 'not_evaluable' : (abs($computed - (float) $item['answer_key']['value']) <= max($tolerance, 1e-9) ? 'ok' : 'mismatch');
            if ($arithmetic === 'mismatch') {
                $errors[] = "La expresión declarada da {$computed}, no {$item['answer_key']['value']}.";
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => array_values($errors),
            'checks' => $report['checks'] + ['duplicate' => $maxSimilarity < self::SIMILARITY_THRESHOLD, 'arithmetic' => $arithmetic],
            'max_similarity' => round($maxSimilarity, 3),
            'needs_human_review' => true,
        ];
    }

    public function approve(User $staff, AiGeneratedContent $content, ?string $note = null): Exercise
    {
        if ($content->validation_status !== 'needs_review') {
            throw new \DomainException('Solo se puede aprobar contenido pendiente de revisión que pasó la validación automática.');
        }
        // Re-validate at publication time (the bank may have changed since generation).
        $report = $this->check($content->payload, $content->topic);
        if (! $report['valid']) {
            $content->update(['validation_status' => 'rejected', 'validation_report' => $report]);
            throw new \DomainException('La revalidación falló: '.implode(' ', $report['errors']));
        }

        return DB::transaction(function () use ($staff, $content, $note) {
            $this->importer->upsertExercise($content->topic, $content->payload, 'ai', 'human_reviewed', $staff->id);
            $exercise = Exercise::where('code', $content->payload['code'])->firstOrFail();
            // Practice drafts (weight 0) become regular bank items only now, after human review (decision D6).
            $exercise->update(['status' => Exercise::STATUS_PUBLISHED, 'validation_status' => 'human_reviewed']);
            $content->update(['validation_status' => 'approved', 'reviewed_by' => $staff->id, 'reviewed_at' => now(),
                'review_note' => $note, 'published_exercise_id' => $exercise->id]);

            return $exercise;
        });
    }

    public function reject(User $staff, AiGeneratedContent $content, ?string $note = null): void
    {
        if (in_array($content->validation_status, ['approved'], true)) {
            throw new \DomainException('El contenido ya fue publicado.');
        }
        $content->update(['validation_status' => 'rejected', 'reviewed_by' => $staff->id, 'reviewed_at' => now(), 'review_note' => $note]);
    }

    private function decodeJson(string $text): ?array
    {
        $text = trim($text);
        if (preg_match('/```(?:json)?\s*(.+?)```/s', $text, $m)) {
            $text = trim($m[1]);
        }
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false) {
            return null;
        }
        $decoded = json_decode(substr($text, $start, $end - $start + 1), true);

        return is_array($decoded) ? $decoded : null;
    }

    private function contractFor(string $type): string
    {
        $doc = (string) @file_get_contents(base_path('CONTENT_GUIDELINES.md'));
        foreach (explode("\n", $doc) as $line) {
            if (str_starts_with($line, "| {$type} |")) {
                return trim($line).' — Campos comunes: code, type, difficulty, estimated_seconds, learning_objective, instructions, prompt, payload, answer_key, options[{key,label,correct,mistake_tag,error_category,feedback}], hints (≤3), explanation, solution_steps (≥2), common_mistakes, tags, family, context (abstract|everyday|programming).';
            }
        }

        return $type;
    }

    private function exportExample(Exercise $e): string
    {
        $v = $e->currentVersion;

        return json_encode([
            'type' => $e->type, 'difficulty' => $e->difficulty, 'prompt' => $v->prompt, 'payload' => $v->payload, 'answer_key' => $v->answer_key,
            'options' => $v->options->map(fn ($o) => ['key' => $o->option_key, 'label' => $o->label, 'correct' => (bool) $o->is_correct, 'mistake_tag' => $o->mistake_tag, 'feedback' => $o->feedback])->all(),
            'explanation' => $v->explanation, 'solution_steps' => $v->solution_steps,
        ], JSON_UNESCAPED_UNICODE);
    }
}
