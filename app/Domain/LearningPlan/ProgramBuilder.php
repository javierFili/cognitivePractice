<?php

namespace App\Domain\LearningPlan;

use App\Domain\Adaptive\SkillStateService;
use App\Domain\Training\SessionComposer;
use App\Models\LearningProgram;
use App\Models\ProgramDay;
use App\Models\ProgramVersion;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Builds and versions the 90-day program. A program version is immutable once created; changing the
 * strategy (e.g. training weekdays) creates a new version effective from the current day, copying the
 * past days unchanged so history and adherence stay truthful.
 */
class ProgramBuilder
{
    public const VERSION = 'program-v2';

    public function __construct(
        private readonly SessionComposer $composer,
        private readonly SkillStateService $states,
    ) {}

    public function create(User $user, ?CarbonImmutable $startsOn = null): LearningProgram
    {
        $startsOn ??= CarbonImmutable::now($user->timezone())->startOfDay();
        $settings = $user->settingsOrDefault();

        return DB::transaction(function () use ($user, $startsOn, $settings) {
            $user->programs()->where('status', 'active')->update(['status' => 'archived']);

            $program = $user->programs()->create([
                'name' => 'Programa de 90 días',
                'status' => 'active',
                'starts_on' => $startsOn->toDateString(),
                'length_days' => (int) config('cognitive.program.length_days'),
            ]);

            $version = $this->newVersion($program, 1, 1, 'Creación del programa', $settings->training_weekdays ?? [], $settings->daily_goal_minutes ?? 30);
            $this->generateDays($program, $version, 1);
            $this->createGoals($user, $program, $version);

            return $program->refresh();
        });
    }

    /** Creates a new version from the current day with the user's current settings. */
    public function rebuild(LearningProgram $program, string $reason): ProgramVersion
    {
        $user = $program->user;
        $settings = $user->settingsOrDefault();
        $fromDay = max(1, $this->dayNumber($program, CarbonImmutable::now($user->timezone())));

        return DB::transaction(function () use ($program, $settings, $reason, $fromDay) {
            $previous = $program->currentVersion;
            $version = $this->newVersion($program, ($previous?->version ?? 0) + 1, $fromDay, $reason, $settings->training_weekdays ?? [], $settings->daily_goal_minutes ?? 30);

            if ($previous) {
                foreach ($previous->days()->where('day_number', '<', $fromDay)->get() as $day) {
                    $version->days()->create($day->only(['day_number', 'scheduled_on', 'phase', 'day_type', 'focus', 'planned_minutes', 'status', 'rescheduled_to']));
                }
            }
            $this->generateDays($program, $version, $fromDay);
            $this->repointSessions($previous, $version);

            return $version;
        });
    }

    /** Moves a missed training day to a free (rest) date in the future, within the program. */
    public function reschedule(LearningProgram $program, ProgramDay $day, CarbonImmutable $to): ProgramDay
    {
        $tz = $program->user->timezone();
        $today = CarbonImmutable::now($tz)->startOfDay();
        $end = CarbonImmutable::parse($program->starts_on, $tz)->addDays($program->length_days - 1);

        if ($day->program_version_id !== $program->current_version_id || $day->day_type !== 'training' || $day->status !== 'planned') {
            throw new \DomainException('Solo se pueden reprogramar días de entrenamiento pendientes.');
        }
        if ($to->lt($today) || $to->gt($end)) {
            throw new \DomainException('La nueva fecha debe estar entre hoy y el final del programa.');
        }
        $target = $program->currentVersion->days()->whereDate('scheduled_on', $to->toDateString())->first();
        $occupied = $program->currentVersion->days()->whereDate('rescheduled_to', $to->toDateString())->exists();
        if (! $target || $target->day_type !== 'rest' || $occupied) {
            throw new \DomainException('Elige un día de descanso libre.');
        }

        $day->update(['status' => 'rescheduled', 'rescheduled_to' => $to->toDateString()]);

        return $day;
    }

    public function dayNumber(LearningProgram $program, CarbonImmutable $date): int
    {
        $start = CarbonImmutable::parse($program->starts_on->toDateString(), $date->timezone)->startOfDay();

        return (int) $start->diffInDays($date->startOfDay(), false) + 1;
    }

    public static function phaseForDay(int $dayNumber): int
    {
        foreach (config('cognitive.program.phases') as $phase => $spec) {
            if ($dayNumber >= $spec['from'] && $dayNumber <= $spec['to']) {
                return (int) $phase;
            }
        }

        return $dayNumber < 1 ? 1 : 3;
    }

    /** Day the user should train today: a rescheduled day landing today wins over the calendar day. */
    public function today(LearningProgram $program): ?ProgramDay
    {
        $today = CarbonImmutable::now($program->user->timezone())->toDateString();
        $version = $program->currentVersion;
        if (! $version) {
            return null;
        }

        return $version->days()->whereDate('rescheduled_to', $today)->first()
            ?? $version->days()->whereDate('scheduled_on', $today)->first();
    }

    private function newVersion(LearningProgram $program, int $number, int $fromDay, string $reason, array $weekdays, int $minutes): ProgramVersion
    {
        $weekdays = array_values(array_unique(array_map('intval', $weekdays ?: UserSetting::DEFAULT_WEEKDAYS)));
        sort($weekdays);

        $version = $program->versions()->create([
            'version' => $number,
            'strategy' => [
                'training_weekdays' => $weekdays,
                'daily_minutes' => $minutes,
                'modules' => config('cognitive.modules'),
                'focus_rotation' => config('cognitive.focus_rotation'),
                'complement_rotation' => config('cognitive.complement_rotation'),
                'advancement' => 'mastery_only',
                'milestones' => config('cognitive.program.milestone_assessments'),
            ],
            'reason' => $reason,
            'effective_from_day' => $fromDay,
            'algorithm_version' => self::VERSION,
            'created_at' => now(),
        ]);
        $program->update(['current_version_id' => $version->id]);

        return $version;
    }

    private function generateDays(LearningProgram $program, ProgramVersion $version, int $fromDay): void
    {
        $start = CarbonImmutable::parse($program->starts_on->toDateString());
        $weekdays = $version->strategy['training_weekdays'];
        $minutes = (int) $version->strategy['daily_minutes'];
        $milestones = config('cognitive.program.milestone_assessments');
        $rows = [];

        for ($n = $fromDay; $n <= $program->length_days; $n++) {
            $date = $start->addDays($n - 1);
            $weekday = $date->dayOfWeekIso;
            $isTraining = in_array($weekday, $weekdays, true);
            $type = isset($milestones[$n]) ? 'assessment' : ($isTraining ? 'training' : 'rest');
            $focus = match ($type) {
                'assessment' => ['assessment' => $milestones[$n], 'blocks' => []],
                'training' => ['blocks' => collect($this->composer->blocks($minutes >= 30 ? 30 : $minutes, $weekday))
                    ->map(fn ($b) => ['block' => $b['block'], 'minutes' => $b['minutes']])->all()],
                default => ['blocks' => []],
            };
            $rows[] = [
                'program_version_id' => $version->id,
                'day_number' => $n,
                'scheduled_on' => $date->toDateString(),
                'phase' => self::phaseForDay($n),
                'day_type' => $type,
                'focus' => json_encode($focus),
                'planned_minutes' => $type === 'rest' ? 0 : $minutes,
                'status' => 'planned',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        foreach (array_chunk($rows, 50) as $chunk) {
            ProgramDay::insert($chunk);
        }
    }

    private function repointSessions(?ProgramVersion $previous, ProgramVersion $version): void
    {
        if (! $previous) {
            return;
        }
        $map = $version->days()->pluck('id', 'day_number');
        foreach ($previous->days()->whereHas('sessions')->with('sessions')->get() as $old) {
            if ($newId = $map[$old->day_number] ?? null) {
                $old->sessions()->update(['program_day_id' => $newId]);
            }
        }
    }

    /** Weekly goals (training days and minutes) and program skill goals for the three weakest skills. */
    private function createGoals(User $user, LearningProgram $program, ProgramVersion $version): void
    {
        $start = CarbonImmutable::parse($program->starts_on->toDateString());
        $weeks = (int) ceil($program->length_days / 7);
        $days = $version->days()->get();

        for ($w = 1; $w <= $weeks; $w++) {
            $weekDays = $days->filter(fn ($d) => $d->day_number > ($w - 1) * 7 && $d->day_number <= $w * 7);
            $trainingDays = $weekDays->whereIn('day_type', ['training', 'assessment'])->count();
            if ($trainingDays === 0) {
                continue;
            }
            $due = $start->addDays(min($w * 7, $program->length_days) - 1)->toDateString();
            $program->goals()->create(['user_id' => $user->id, 'scope' => 'weekly', 'week_number' => $w, 'title' => "Entrenar {$trainingDays} días",
                'metric' => 'sessions', 'target_value' => $trainingDays, 'due_on' => $due]);
            $program->goals()->create(['user_id' => $user->id, 'scope' => 'weekly', 'week_number' => $w, 'title' => 'Minutos de práctica activa',
                'metric' => 'minutes', 'target_value' => $weekDays->sum('planned_minutes'), 'due_on' => $due]);
        }

        $states = $this->states->allStates($user)->sortBy('mastery')->take(3);
        $end = $start->addDays($program->length_days - 1)->toDateString();
        foreach ($states as $state) {
            $target = round(min(0.85, (float) $state->mastery + 0.20), 2);
            $program->goals()->create(['user_id' => $user->id, 'skill_id' => $state->skill_id, 'scope' => 'program',
                'title' => "Llevar {$state->skill->name} a ".(int) round($target * 100).'/100', 'metric' => 'mastery',
                'target_value' => $target * 100, 'current_value' => round((float) $state->mastery * 100, 2), 'due_on' => $end]);
        }
    }
}
