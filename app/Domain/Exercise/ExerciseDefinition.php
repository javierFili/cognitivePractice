<?php

namespace App\Domain\Exercise;

use App\Models\ExerciseVersion;

/**
 * Provider-neutral, persistence-neutral view of an exercise used by evaluators, validators and importers.
 * options: list of ['key' => string, 'label' => string, 'correct' => bool, 'mistake_tag' => ?string, 'feedback' => ?string]
 */
final readonly class ExerciseDefinition
{
    public function __construct(
        public ExerciseType $type,
        public array $payload,
        public array $answerKey,
        public array $options = [],
    ) {}

    public static function fromVersion(ExerciseVersion $version, string $type): self
    {
        $options = $version->relationLoaded('options') ? $version->options : $version->options()->get();

        return new self(
            ExerciseType::from($type),
            $version->payload ?? [],
            $version->answer_key ?? [],
            $options->map(fn ($o) => [
                'key' => $o->option_key,
                'label' => $o->label,
                'correct' => (bool) $o->is_correct,
                'mistake_tag' => $o->mistake_tag,
                'feedback' => $o->feedback,
            ])->values()->all(),
        );
    }

    public static function fromArray(array $data): self
    {
        return new self(
            ExerciseType::from($data['type']),
            $data['payload'] ?? [],
            $data['answer_key'] ?? [],
            array_map(fn ($o) => [
                'key' => (string) ($o['key'] ?? ''),
                'label' => (string) ($o['label'] ?? ''),
                'correct' => (bool) ($o['correct'] ?? false),
                'mistake_tag' => $o['mistake_tag'] ?? null,
                'feedback' => $o['feedback'] ?? null,
            ], $data['options'] ?? []),
        );
    }

    public function option(string $key): ?array
    {
        foreach ($this->options as $option) {
            if ($option['key'] === $key) {
                return $option;
            }
        }

        return null;
    }

    /** @return list<string> */
    public function correctOptionKeys(): array
    {
        return array_values(array_map(fn ($o) => $o['key'], array_filter($this->options, fn ($o) => $o['correct'])));
    }
}
