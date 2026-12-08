import { describe, expect, it } from 'vitest';
import fixture from '../../../../tests/Fixtures/level4-cases.json';
import { listSchedule } from './schedule';
import type { PlanTask } from './schedule';
import { meetsGoal, runSimulation } from './simulation';
import type { SimulationModel } from './simulation';

type SimCase = {
    model: SimulationModel;
    params: Record<string, unknown>;
    controls: Record<string, number>;
    steps: number;
    expected: unknown;
};
type PlanCase = {
    tasks: PlanTask[];
    workers: number;
    order: string[];
    expected: unknown;
};
const cases = fixture as unknown as {
    simulation: SimCase[];
    schedule: PlanCase[];
};

describe('Level 4 engines (parity with PHP)', () => {
    cases.simulation.forEach((c, i) => {
        it(`simulation case ${i} (${c.model}) matches the server`, () => {
            expect(
                runSimulation(c.model, c.params, c.controls, c.steps),
            ).toEqual(c.expected);
        });
    });

    cases.schedule.forEach((c, i) => {
        it(`schedule case ${i} matches the server`, () => {
            expect(listSchedule(c.tasks, c.workers, c.order)).toEqual(
                c.expected,
            );
        });
    });

    it('checks goals', () => {
        const goal = {
            metric: 'max_queue',
            op: 'between' as const,
            value: 2,
            value2: 5,
            description: '',
        };
        expect(meetsGoal(goal, { max_queue: 4 })).toBe(true);
        expect(meetsGoal(goal, { max_queue: 6 })).toBe(false);
    });
});
