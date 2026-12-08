<?php

namespace App\Domain\Training;

use App\Domain\Adaptive\Level4Access;
use App\Domain\Adaptive\SkillStateService;
use App\Models\User;

/**
 * Turns "minutes + weekday" into session modules (config/cognitive.php, decision D4):
 * M1 recall (reviews), M2 focus (one skill group, rotating by weekday), M3 complement and a closing reflection;
 * with an open Level 4 area, 30-minute sessions add an integration block (LEVEL_4_COGNITIVE_INTEGRATION.md §3.1).
 * Pure except for the "weakest_*" groups, which read the user's skill states.
 */
class SessionComposer
{
    public function __construct(private readonly SkillStateService $states, private readonly Level4Access $level4) {}

    /**
     * @return list<array{block: string, label: string, minutes: int, skills: list<string>, review: bool, group?: string, mixed?: bool, weekly_check?: bool}>
     */
    public function blocks(int $minutes, int $isoWeekday, ?User $user = null): array
    {
        $template = $minutes >= 30 ? config('cognitive.modules') : config('cognitive.short_sessions.'.$this->shortKey($minutes));
        // Level 4: 30-minute sessions get an integration block when an area is open (time taken from M2 and M3).
        $level4Topics = $minutes >= (int) config('adaptive.level4.session_minutes') && $user ? $this->level4->openTopicIds($user) : collect();
        if ($level4Topics->isNotEmpty()) {
            $template = config('cognitive.modules_with_level4');
        }

        $blocks = [];
        foreach ($template as $module => $moduleMinutes) {
            if ($moduleMinutes <= 0) {
                continue;
            }
            $block = ['block' => $module, 'label' => config("cognitive.module_labels.{$module}", $module), 'minutes' => (int) $moduleMinutes,
                'skills' => [], 'review' => $module === 'recall'];

            if ($module === 'integration') {
                $block['topics'] = $level4Topics->all();
            }
            if ($module === 'focus' || $module === 'complement') {
                $groupKey = config(($module === 'focus' ? 'cognitive.focus_rotation.' : 'cognitive.complement_rotation.').$isoWeekday);
                $group = config("cognitive.skill_groups.{$groupKey}");
                $skills = $group['skills'];
                if (str_starts_with($groupKey, 'weakest') && $user) {
                    $skills = array_slice($this->weakest($user, $skills), 0, 1);
                }
                $block += ['group' => $groupKey, 'mixed' => (bool) ($group['mixed'] ?? false)];
                $block['skills'] = $skills;
                $block['label'] .= ' · '.$group['label'];
                if ($module === 'complement' && $isoWeekday === (int) config('cognitive.weekly_check_weekday')) {
                    $block['weekly_check'] = true;
                }
            }
            $blocks[] = $block;
        }

        return $blocks;
    }

    private function shortKey(int $minutes): int
    {
        return match (true) {
            $minutes <= 5 => 5,
            $minutes <= 10 => 10,
            default => 15,
        };
    }

    /** Skill codes of the group, weakest first (lower bound L80, then mastery). */
    private function weakest(User $user, array $codes): array
    {
        return $this->states->allStates($user)
            ->filter(fn ($s) => in_array($s->skill->code, $codes, true))
            ->sortBy(fn ($s) => [(float) ($s->indicators['i1']['l80'] ?? $s->mastery), $s->skill->code])
            ->map(fn ($s) => $s->skill->code)->values()->all();
    }
}
