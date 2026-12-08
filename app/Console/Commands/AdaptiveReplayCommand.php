<?php

namespace App\Console\Commands;

use App\Domain\Adaptive\AdaptiveRules;
use App\Domain\Adaptive\Data\EvidenceItem;
use App\Domain\Adaptive\DifficultySelector;
use App\Domain\Adaptive\MasteryIndicatorCalculator;
use App\Domain\Adaptive\SkillMasteryCalculator;
use App\Domain\Adaptive\SkillStateService;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillState;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Recomputes, WITHOUT writing anything, what the engine would conclude from a user's stored attempts
 * (ADAPTIVE_ENGINE.md §10). Useful to compare engine versions and to audit decisions.
 */
#[Signature('adaptive:replay {email : User to replay} {--skill= : Only this skill code} {--engine=v2 : v1 or v2}')]
#[Description('Recalcula el estado adaptativo a partir de los intentos guardados, sin escribir en la base de datos.')]
class AdaptiveReplayCommand extends Command
{
    public function handle(SkillStateService $states): int
    {
        $user = User::where('email', strtolower((string) $this->argument('email')))->first();
        if (! $user) {
            $this->error('Usuario no encontrado.');

            return self::FAILURE;
        }
        $engine = (string) $this->option('engine');
        if (! in_array($engine, ['v1', 'v2'], true)) {
            $this->error('Motor desconocido: usa v1 o v2.');

            return self::FAILURE;
        }
        $skills = Skill::query()->when($this->option('skill'), fn ($q, $code) => $q->where('code', $code))->orderBy('id')->get();
        $rows = [];
        foreach ($skills as $skill) {
            $stored = UserSkillState::where('user_id', $user->id)->where('skill_id', $skill->id)->first();
            // A fresh, unsaved state with the stored prior: replays from the start, as the engine saw it.
            $state = new UserSkillState([
                'prior' => $stored->prior ?? $states->defaultPrior($skill),
                'recommended_difficulty' => $stored->recommended_difficulty ?? $states->initialDifficulty($skill, $states->defaultPrior($skill)),
                'level' => $stored->level ?? 1, 'state' => 'no_evidence',
            ]);
            $evidence = $states->evidence($user, $skill, $state);
            if ($evidence === []) {
                continue;
            }
            if ($engine === 'v2') {
                $ind = app(MasteryIndicatorCalculator::class)->calculate($evidence, (float) $state->prior, (int) $state->recommended_difficulty, $stored->state ?? 'no_evidence');
                $decision = app(AdaptiveRules::class)->decide((int) $state->recommended_difficulty, (int) $state->level, $ind, $stored->state ?? 'no_evidence');
                $rows[] = [$skill->code, count($evidence), $ind['i1']['mean'], $ind['i1']['l80'], $ind['state'], $decision['rule'], $decision['difficulty'],
                    $stored ? "{$stored->state} / d{$stored->recommended_difficulty}" : '—'];
            } else {
                $v1 = config('adaptive.v1');
                $legacy = array_map(fn ($e) => new EvidenceItem($e->score, $e->difficulty, $e->hintsUsed, $e->revealed, $e->firstTime, $e->sessionId, $e->atCurrentLevel, $e->timeRatio), $evidence);
                $estimate = (new SkillMasteryCalculator($v1))->calculate($legacy, (float) $state->prior, (int) $state->recommended_difficulty);
                $decision = (new DifficultySelector($v1))->decide((int) $state->recommended_difficulty, $estimate);
                $rows[] = [$skill->code, count($evidence), $estimate->mastery, '—', (new SkillMasteryCalculator($v1))->band($estimate->mastery), $decision['rule'], $decision['difficulty'],
                    $stored ? "{$stored->state} / d{$stored->recommended_difficulty}" : '—'];
            }
        }
        $this->table(['Habilidad', 'Intentos', 'Media', 'L80', 'Estado', 'Regla', 'Dificultad', 'Guardado'], $rows);
        $this->line('Motor: adaptive-'.$engine.' · '.CarbonImmutable::now()->toDateTimeString().' · nada se ha escrito en la base de datos.');

        return self::SUCCESS;
    }
}
