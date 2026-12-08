<?php

use App\Domain\Adaptive\SkillStateService;
use App\Domain\Assessment\AssessmentBuilder;
use App\Domain\Assessment\AssessmentService;
use App\Domain\Assessment\BaselineService;
use App\Domain\Exercise\Exceptions\AttemptConflictException;
use App\Domain\LearningPlan\ProgramBuilder;
use App\Domain\Training\SessionService;
use App\Models\AssessmentItem;
use App\Models\Skill;
use App\Models\UserSkillState;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

beforeEach(fn () => seedContent());

it('creates a 90-day program with weekly rest days, phases, milestones and goals', function () {
    $user = learner(['training_weekdays' => [1, 2, 3, 4, 5, 6]]);
    $monday = CarbonImmutable::parse('2026-12-07');
    $program = app(ProgramBuilder::class)->create($user, $monday);
    $days = $program->currentVersion->days()->get();

    expect($days)->toHaveCount(90)
        ->and($days->firstWhere('day_number', 7)->day_type)->toBe('rest') // Sunday
        ->and($days->firstWhere('day_number', 30)->day_type)->toBe('assessment')
        ->and($days->firstWhere('day_number', 31)->phase)->toBe(2)
        ->and($days->firstWhere('day_number', 61)->phase)->toBe(3)
        ->and($days->where('day_type', 'rest')->count())->toBeGreaterThanOrEqual(12)
        ->and($program->goals()->where('scope', 'weekly')->count())->toBeGreaterThan(20)
        ->and($program->goals()->where('scope', 'program')->count())->toBe(3);

    $monday1 = $days->firstWhere('day_number', 1);
    expect(collect($monday1->focus['blocks'])->sum('minutes'))->toBe(30);
});

it('reschedules a missed day onto a free rest day and rejects invalid targets', function () {
    $user = learner();
    $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00', 'Europe/Rome'));
    $program = app(ProgramBuilder::class)->create($user, CarbonImmutable::parse('2026-12-07'));
    $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00', 'Europe/Rome'));

    $missed = $program->currentVersion->days()->where('day_number', 2)->first();
    $sunday = CarbonImmutable::parse('2026-12-13');
    $moved = app(ProgramBuilder::class)->reschedule($program->fresh(), $missed, $sunday);
    expect($moved->status)->toBe('rescheduled')->and($moved->rescheduled_to->toDateString())->toBe('2026-12-13');

    $other = $program->currentVersion->days()->where('day_number', 3)->first();
    expect(fn () => app(ProgramBuilder::class)->reschedule($program->fresh(), $other, $sunday))->toThrow(DomainException::class)
        ->and(fn () => app(ProgramBuilder::class)->reschedule($program->fresh(), $other, CarbonImmutable::parse('2026-12-11')))->toThrow(DomainException::class);
});

it('creates a new program version when the strategy changes, keeping past days', function () {
    $user = learner();
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:00', 'Europe/Rome'));
    $program = app(ProgramBuilder::class)->create($user, CarbonImmutable::parse('2026-12-07'));
    $program->currentVersion->days()->where('day_number', 1)->update(['status' => 'completed']);

    $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00', 'Europe/Rome'));
    $user->settings->update(['training_weekdays' => [1, 3, 5]]);
    $v2 = app(ProgramBuilder::class)->rebuild($program->fresh(), 'Cambio de días');

    expect($v2->version)->toBe(2)
        ->and($v2->days()->count())->toBe(90)
        ->and($v2->days()->where('day_number', 1)->value('status'))->toBe('completed')
        ->and($v2->days()->where('day_number', 4)->value('day_type'))->toBe('rest') // Thursday 10: no longer a training day
        ->and($v2->days()->where('day_number', 5)->value('day_type'))->toBe('training') // Friday 11
        ->and($v2->days()->where('day_number', 2)->value('day_type'))->toBe('training') // Tuesday 8: past day kept from v1
        ->and($program->versions()->count())->toBe(2);
});

it('records an external baseline as a clamped orientative prior that an explicit prior overrides', function () {
    $user = learner();
    app(BaselineService::class)->recordExternalBaseline($user, ['logical_reasoning' => 80, 'mathematics' => 50], ['source' => 'test']);

    $logic = Skill::where('code', 'logical_reasoning')->first();
    $state = UserSkillState::where('user_id', $user->id)->where('skill_id', $logic->id)->first();
    // D3: priors from Form A are clamped to [0.15, 0.6] — the bank still has to confirm them.
    expect((float) $state->prior)->toBe(0.6)->and($state->prior_source)->toBe('external_baseline');
    expect(UserSkillState::where('user_id', $user->id)->where('prior_source', 'external_baseline')->count())->toBeGreaterThanOrEqual(1);
    // Skills with an explicit prior (the maths skills) keep it.
    $arith = Skill::where('code', 'arithmetic')->first();
    expect(UserSkillState::where('user_id', $user->id)->where('skill_id', $arith->id)->value('prior_source'))->not->toBe('external_baseline');

    app(SkillStateService::class)->setPrior($user, $logic, 0.45, 'calibration');
    app(BaselineService::class)->recordExternalBaseline($user, ['logical_reasoning' => 90]);
    expect((float) $state->fresh()->prior)->toBe(0.45);
});

it('runs a personal weekly review without feedback until finished and computes section scores with theta', function () {
    $user = learner();
    $service = app(AssessmentService::class);

    $attempt = $service->startPersonal($user, 'weekly', ['sleep_hours' => 7, 'energy' => 4, 'hack' => 'x']);
    expect($attempt->conditions)->toHaveKey('sleep_hours')->not->toHaveKey('hack')
        ->and($attempt->assessment->user_id)->toBe($user->id);
    // Building twice returns the same form for the week.
    expect($service->startPersonal($user, 'weekly', [])->id)->toBe($attempt->id);

    $items = $service->items($attempt);
    expect($items)->not->toBeEmpty()
        ->and(json_encode($items))->not->toContain('answer_key')->not->toContain('"explanation"');

    $first = AssessmentItem::find($items[0]['item_id']);
    $service->answer($user, $attempt, $first, (string) Str::uuid(), correctResponseFor($first->exerciseVersion->exercise));
    expect(fn () => $service->answer($user, $attempt, $first, (string) Str::uuid(), correctResponseFor($first->exerciseVersion->exercise)))
        ->toThrow(AttemptConflictException::class);

    $done = $service->finish($user, $attempt, ['tab_switches' => 2, 'hidden_seconds' => 15]);
    $report = $service->report($user, $done);
    expect($done->status)->toBe('completed')
        ->and($done->conditions['tab_switches'])->toBe(2)
        ->and($done->conditions['hidden_seconds'])->toBe(15)
        ->and($report['results'])->toHaveCount(count(collect($items)->pluck('section')->unique()))
        ->and($report['results'][0]['details'])->toHaveKeys(['theta', 'theta_se'])
        ->and($report['disclaimer'])->toContain('No es CI')
        // Assessments never write priors any more (no diagnostic blending).
        ->and(UserSkillState::where('user_id', $user->id)->where('prior_source', 'diagnostic')->count())->toBe(0);
});

it('keeps monthly form exercises out of regular practice', function () {
    $user = learner();
    expect(app(AssessmentBuilder::class)->monthly($user, 'day30'))->not->toBeNull();
    $reserved = AssessmentBuilder::reservedExerciseIds();
    expect($reserved)->not->toBeEmpty();
    $session = app(SessionService::class)->start($user, 30);
    expect($session->items()->whereIn('exercise_id', $reserved)->count())->toBe(0);
});
