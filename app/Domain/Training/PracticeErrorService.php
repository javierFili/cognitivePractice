<?php

namespace App\Domain\Training;

use App\Domain\AI\ContentGenerationService;
use App\Models\DailySession;
use App\Models\ErrorTaxonomyEntry;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * «Practicar este error» (AI_TUTOR_PERSONALIZATION.md §4): a short practice session built from a failed attempt.
 * 1. Deterministic first: unseen bank variants of the same family, then of the same topic that target the same
 *    mistake tag or error category (procedural items are part of the bank).
 * 2. Only when the bank has nothing left, and the user asks for it, AI drafts — practice with weight 0.
 */
class PracticeErrorService
{
    public const MAX_ITEMS = 3;

    public function __construct(
        private readonly SessionService $sessions,
        private readonly ContentGenerationService $generator,
    ) {}

    /** @return list<Exercise> */
    public function bankVariants(User $user, ExerciseAttempt $attempt): array
    {
        $exercise = $attempt->exercise;
        $seen = ExerciseAttempt::where('user_id', $user->id)->pluck('exercise_id')->unique()->all();
        $base = fn () => Exercise::published()->where('topic_id', $exercise->topic_id)->whereKeyNot($exercise->id)->whereNotIn('id', $seen);

        $picked = collect();
        if ($exercise->family_code) {
            $picked = $base()->where('family_code', $exercise->family_code)->orderBy('id')->limit(self::MAX_ITEMS)->get();
        }
        if ($picked->count() < self::MAX_ITEMS && ($attempt->mistake_tag || $attempt->error_category)) {
            $tags = $attempt->error_category ? ErrorTaxonomyEntry::where('category', $attempt->error_category)->pluck('mistake_tag')->all() : [];
            $more = $base()->whereNotIn('id', $picked->pluck('id'))
                ->whereHas('currentVersion.options', fn ($q) => $q->where('is_correct', false)->where(fn ($q) => $q
                    ->where('mistake_tag', $attempt->mistake_tag)
                    ->when($attempt->error_category, fn ($q) => $q->orWhere('error_category', $attempt->error_category)->orWhereIn('mistake_tag', $tags))))
                ->orderBy('difficulty')->orderBy('id')->limit(self::MAX_ITEMS - $picked->count())->get();
            $picked = $picked->merge($more);
        }
        if ($picked->count() < self::MAX_ITEMS) {
            $picked = $picked->merge($base()->whereNotIn('id', $picked->pluck('id'))->where('difficulty', '<=', $exercise->difficulty)
                ->orderByDesc('difficulty')->orderBy('id')->limit(self::MAX_ITEMS - $picked->count())->get());
        }

        return $picked->values()->all();
    }

    public function start(User $user, ExerciseAttempt $attempt, bool $allowAi = false): array
    {
        abort_unless($attempt->user_id === $user->id, 404);
        if ($attempt->is_correct !== false) {
            throw new \DomainException('Solo se puede practicar a partir de una respuesta incorrecta.');
        }
        $attempt->loadMissing('exercise');
        $exercises = $this->bankVariants($user, $attempt);
        $source = 'bank';
        if ($exercises === [] && $allowAi) {
            $exercises = $this->generator->generateFromError($user, $attempt, self::MAX_ITEMS);
            $source = 'ai_practice';
        }
        if ($exercises === []) {
            throw new \DomainException($allowAi
                ? 'No se pudieron preparar variantes válidas para este error.'
                : 'No quedan variantes nuevas en el banco para este error. Puedes pedir variantes generadas por IA (práctica sin efecto en tu dominio).');
        }

        return ['session' => $this->open($user, $exercises, $source), 'source' => $source];
    }

    /** @param list<Exercise> $exercises */
    private function open(User $user, array $exercises, string $source): DailySession
    {
        if ($open = $this->sessions->openSession($user)) {
            if ($open->kind !== 'free') {
                throw new \DomainException('Termina o abandona tu sesión abierta antes de practicar un error.');
            }
            $open->attempts()->exists() ? $this->sessions->complete($user, $open) : $this->sessions->abandon($user, $open);
        }
        $uuid = (string) Str::uuid();
        $label = config('cognitive.module_labels.practice_error');

        return DB::transaction(function () use ($user, $exercises, $uuid, $source, $label) {
            $session = DailySession::create([
                'uuid' => $uuid, 'user_id' => $user->id, 'kind' => 'free', 'planned_minutes' => 5,
                'status' => DailySession::STATUS_IN_PROGRESS,
                'plan' => ['blocks' => [['block' => 'practice_error', 'label' => $label, 'minutes' => 5, 'skills' => [], 'review' => false]], 'source' => $source],
                'seed' => $uuid, 'started_at' => now(), 'algorithm_version' => config('adaptive.version'),
            ]);
            foreach (array_values($exercises) as $i => $exercise) {
                $session->items()->create([
                    'position' => $i + 1, 'block' => 'practice_error', 'exercise_id' => $exercise->id,
                    'exercise_version_id' => $exercise->current_version_id, 'reason' => $source === 'bank' ? 'error_variant' : 'ai_practice',
                    'item_mode' => 'independent',
                ]);
            }

            return $session;
        });
    }
}
