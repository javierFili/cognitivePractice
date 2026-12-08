<?php

namespace App\Domain\Exercise;

use App\Models\Exercise;
use App\Models\ExerciseVersion;
use App\Support\SeededRandom;

/**
 * Builds what the client may see. BEFORE answering: never answer_key, is_correct, mistake tags, feedback,
 * explanations or solutions. AFTER answering: the full feedback package.
 */
class ExercisePresenter
{
    public function __construct(private readonly EvaluatorRegistry $registry) {}

    public function publicPayload(Exercise $exercise, ExerciseVersion $version, string $shuffleSeed): array
    {
        $type = ExerciseType::from($exercise->type);
        $payload = $version->payload ?? [];
        $random = new SeededRandom($shuffleSeed.'|'.$version->id);

        // Order-sensitive types are shuffled deterministically so the stored order never leaks the answer.
        if (in_array($type, [ExerciseType::Ordering, ExerciseType::AlgorithmDesign], true) && isset($payload['items'])) {
            $payload['items'] = $random->shuffle($payload['items']);
        }
        if ($type === ExerciseType::Matching && isset($payload['right'])) {
            $payload['right'] = $random->shuffle($payload['right']);
        }

        $options = $version->relationLoaded('options') ? $version->options : $version->options()->get();
        $hintCount = $version->relationLoaded('hints') ? $version->hints->count() : $version->hints()->count();

        return [
            'exercise_uuid' => $exercise->uuid,
            'version' => $version->version,
            'type' => $type->value,
            'type_label' => $type->label(),
            'difficulty' => $exercise->difficulty,
            'estimated_seconds' => $exercise->estimated_seconds,
            'instructions' => $version->instructions,
            'prompt' => $version->prompt,
            'learning_objective' => $version->learning_objective,
            'payload' => $payload,
            'options' => $options->map(fn ($o) => ['key' => $o->option_key, 'label' => $o->label])->values()->all(),
            'hint_count' => $hintCount,
            'topic' => $exercise->topic?->name,
            'skill' => $exercise->skill?->name,
        ];
    }

    public function feedback(Exercise $exercise, ExerciseVersion $version, array $response, array $evaluation): array
    {
        $definition = ExerciseDefinition::fromVersion($version, $exercise->type);
        $evaluator = $this->registry->for($definition);
        $selectedFeedback = null;
        if (isset($response['choice'])) {
            $selectedFeedback = $definition->option((string) $response['choice'])['feedback'] ?? null;
        }

        return [
            'is_correct' => $evaluation['is_correct'],
            'score' => $evaluation['score'],
            'status' => $evaluation['status'],
            'details' => $evaluation['details'] ?? [],
            'mistake_tag' => $evaluation['mistake_tag'] ?? null,
            'option_feedback' => $selectedFeedback,
            'correct_response' => $evaluator->correctResponse($definition),
            'correct_options' => $definition->correctOptionKeys(),
            'explanation' => $version->explanation,
            'solution_steps' => $version->solution_steps ?? [],
            'common_mistakes' => $version->common_mistakes ?? [],
            'options_feedback' => collect($definition->options)->map(fn ($o) => [
                'key' => $o['key'], 'correct' => $o['correct'], 'feedback' => $o['feedback'],
            ])->values()->all(),
        ];
    }
}
