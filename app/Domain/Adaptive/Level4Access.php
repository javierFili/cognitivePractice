<?php

namespace App\Domain\Adaptive;

use App\Models\Skill;
use App\Models\Topic;
use App\Models\User;
use App\Models\UserSkillState;
use Illuminate\Support\Collection;

/**
 * Level 4 — Integración Cognitiva Avanzada (LEVEL_4_COGNITIVE_INTEGRATION.md §3, decision D23). An area opens when
 * one of its primary skills is at level 3 with L80 ≥ 0.55 and every secondary skill is at least at level 2. No
 * calendar condition (D2): only mastery. Areas still closed list what is missing.
 */
class Level4Access
{
    public function __construct(private readonly SkillStateService $skillStates) {}

    /**
     * @return list<array{topic: string, topic_id: ?int, label: string, open: bool, missing: list<string>, primary: list<string>, secondary: list<string>}>
     */
    public function areas(User $user): array
    {
        $cfg = config('adaptive.level4');
        $states = $this->skillStates->allStates($user)->keyBy(fn (UserSkillState $s) => $s->skill->code);
        $names = Skill::pluck('name', 'code');
        $topics = Topic::where('phase', 4)->pluck('id', 'code');
        $out = [];
        foreach ($cfg['areas'] as $topic => $area) {
            $missing = [];
            $primaryOk = false;
            $closest = null;
            foreach ($area['primary'] as $code) {
                $s = $states->get($code);
                $level = (int) ($s?->level ?? 1);
                $l80 = (float) ($s?->indicators['i1']['l80'] ?? 0);
                $valid = (bool) ($s?->indicators['i1']['valid'] ?? false);
                if ($level >= $cfg['primary_level'] && $valid && $l80 >= $cfg['primary_l80']) {
                    $primaryOk = true;
                    break;
                }
                $closest ??= $level < $cfg['primary_level']
                    ? sprintf('%s en nivel %d (ahora %d)', $names[$code] ?? $code, $cfg['primary_level'], $level)
                    : sprintf('%s con L80 ≥ %s', $names[$code] ?? $code, str_replace('.', ',', (string) $cfg['primary_l80']));
            }
            if (! $primaryOk && $closest) {
                $missing[] = $closest;
            }
            foreach ($area['secondary'] as $code) {
                $level = (int) ($states->get($code)?->level ?? 1);
                if ($level < $cfg['secondary_level']) {
                    $missing[] = sprintf('%s en nivel %d (ahora %d)', $names[$code] ?? $code, $cfg['secondary_level'], $level);
                }
            }
            $out[] = ['topic' => $topic, 'topic_id' => $topics[$topic] ?? null, 'label' => $area['label'], 'open' => $missing === [],
                'missing' => $missing, 'primary' => $area['primary'], 'secondary' => $area['secondary']];
        }

        return $out;
    }

    /** Topic ids of the open areas that have published exercises. */
    public function openTopicIds(User $user): Collection
    {
        $open = collect($this->areas($user))->filter(fn ($a) => $a['open'] && $a['topic_id'])->pluck('topic_id');

        return $open->isEmpty() ? $open : Topic::whereIn('id', $open)->whereHas('exercises', fn ($q) => $q->where('status', 'published'))
            ->orderBy('sort')->orderBy('id')->pluck('id');
    }
}
