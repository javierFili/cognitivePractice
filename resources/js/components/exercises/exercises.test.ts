import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';
import CaseStudyExercise from './CaseStudyExercise.vue';
import ChoiceExercise from './ChoiceExercise.vue';
import DiagramExercise from './DiagramExercise.vue';
import OrderingExercise from './OrderingExercise.vue';
import SchedulePlanExercise from './SchedulePlanExercise.vue';
import SequenceExercise from './SequenceExercise.vue';
import SimulationExercise from './SimulationExercise.vue';
import { exerciseRegistry } from './registry';
import { emptyResponse, isAnswerable } from '@/lib/exerciseResponse';
import type { PublicExercise } from '@/types/exercise';

const base = {
    exercise_uuid: 'u1',
    version: 1,
    type_label: 't',
    difficulty: 1,
    estimated_seconds: 30,
    instructions: null,
    prompt: 'p',
    learning_objective: null,
    hint_count: 0,
    topic: null,
    skill: null,
};

describe('exercise components', () => {
    it('covers all 25 exercise types in the registry', () => {
        expect(Object.keys(exerciseRegistry)).toHaveLength(25);
    });

    it('choice emits the selected key', async () => {
        const exercise = {
            ...base,
            type: 'single_choice',
            payload: {},
            options: [
                { key: 'A', label: 'Uno' },
                { key: 'B', label: 'Dos' },
            ],
        } as PublicExercise;
        const w = mount(ChoiceExercise, {
            props: { exercise, modelValue: { choice: null } },
        });
        await w.findAll('input[type="radio"]')[1].trigger('change');
        expect(w.emitted('update:modelValue')?.[0]).toEqual([{ choice: 'B' }]);
    });

    it('sequence fills the right blank', async () => {
        const exercise = {
            ...base,
            type: 'sequence_completion',
            payload: { sequence: ['1', null, '3', null] },
            options: [],
        } as PublicExercise;
        const w = mount(SequenceExercise, {
            props: { exercise, modelValue: { values: ['', ''] } },
        });
        const inputs = w.findAll('input');
        await inputs[1].setValue('4');
        expect(w.emitted('update:modelValue')?.at(-1)).toEqual([
            { values: ['', '4'] },
        ]);
    });

    it('ordering moves an item down with an accessible button', async () => {
        const exercise = {
            ...base,
            type: 'ordering',
            payload: {
                items: [
                    { id: 'a', label: 'A' },
                    { id: 'b', label: 'B' },
                ],
            },
            options: [],
        } as PublicExercise;
        const w = mount(OrderingExercise, {
            props: { exercise, modelValue: { order: ['a', 'b'] } },
        });
        await w.find('button[aria-label="Bajar «A»"]').trigger('click');
        expect(w.emitted('update:modelValue')?.[0]).toEqual([
            { order: ['b', 'a'] },
        ]);
    });

    it('case study opens the next step only after answering and shows the reveal', async () => {
        const exercise = {
            ...base,
            type: 'case_study',
            options: [],
            payload: {
                context: 'Contexto',
                steps: [
                    {
                        id: 's1',
                        kind: 'choice',
                        prompt: 'Uno',
                        options: [
                            { key: 'a', label: 'A' },
                            { key: 'b', label: 'B' },
                        ],
                        reveal: 'Dato nuevo',
                    },
                    { id: 's2', kind: 'numeric', prompt: 'Dos' },
                ],
            },
        } as PublicExercise;
        const w = mount(CaseStudyExercise, {
            props: { exercise, modelValue: { answers: { s1: 'a' } } },
        });
        expect(w.find('[data-test="case-step-s2"]').exists()).toBe(false);
        await w.find('button').trigger('click');
        expect(w.find('[data-test="case-step-s2"]').exists()).toBe(true);
        expect(w.text()).toContain('Dato nuevo');
        expect(isAnswerable(exercise, { answers: { s1: 'a' } })).toBe(false);
        expect(isAnswerable(exercise, { answers: { s1: 'a', s2: '3' } })).toBe(
            true,
        );
    });

    it('simulation counts previews and stops at the limit', async () => {
        const exercise = {
            ...base,
            type: 'simulation',
            options: [],
            payload: {
                model: 'queue',
                params: { initial: 0, arrivals: [5], service_rate: 2 },
                steps: 4,
                max_runs: 1,
                controls: [
                    { id: 'servers', label: 'Ventanillas', min: 1, max: 4 },
                ],
                goal: {
                    metric: 'max_queue',
                    op: '<=',
                    value: 2,
                    description: 'Cola ≤ 2',
                },
            },
        } as PublicExercise;
        const start = emptyResponse(exercise);
        expect(start).toEqual({ controls: { servers: 1 }, runs: 0 });
        const w = mount(SimulationExercise, {
            props: { exercise, modelValue: start },
        });
        await w.find('[data-test="simulation-run"]').trigger('click');
        expect(w.emitted('update:modelValue')?.[0]).toEqual([
            { controls: { servers: 1 }, runs: 1 },
        ]);
        expect(w.text()).toContain('Cola máxima');
        await w.setProps({ modelValue: { controls: { servers: 1 }, runs: 1 } });
        expect(
            w.find('[data-test="simulation-run"]').attributes('disabled'),
        ).toBeDefined();
    });

    it('schedule plan shows the live makespan and dependency errors', async () => {
        const exercise = {
            ...base,
            type: 'schedule_plan',
            options: [],
            payload: {
                workers: 1,
                target: 5,
                tasks: [
                    { id: 'a', label: 'A', duration: 2 },
                    { id: 'b', label: 'B', duration: 3, deps: ['a'] },
                ],
            },
        } as PublicExercise;
        const w = mount(SchedulePlanExercise, {
            props: { exercise, modelValue: { order: ['a', 'b'] } },
        });
        expect(w.text()).toContain('Duración del plan: 5');
        await w.setProps({ modelValue: { order: ['b', 'a'] } });
        expect(w.text()).toContain('va antes de su dependencia');
    });

    it('diagram grid path only accepts adjacent cells', async () => {
        const exercise = {
            ...base,
            type: 'diagram',
            options: [],
            payload: {
                task: 'grid_path',
                rows: 2,
                cols: 2,
                start: [0, 0],
                goal: [1, 1],
            },
        } as PublicExercise;
        const w = mount(DiagramExercise, {
            props: { exercise, modelValue: emptyResponse(exercise) },
        });
        await w.find('button[aria-label="Fila 2, columna 2"]').trigger('click');
        expect(w.emitted('update:modelValue')).toBeUndefined();
        await w.find('button[aria-label="Fila 1, columna 2"]').trigger('click');
        expect(w.emitted('update:modelValue')?.[0]).toEqual([
            {
                path: [
                    [0, 0],
                    [0, 1],
                ],
            },
        ]);
    });
});
