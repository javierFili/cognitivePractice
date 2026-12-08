import { describe, expect, it } from 'vite-plus/test';
import {
    describeResponse,
    emptyResponse,
    isAnswerable,
    templateBlanks,
} from './exerciseResponse';
import type { PublicExercise } from '@/types/exercise';

function ex(
    type: PublicExercise['type'],
    payload: Record<string, any> = {},
    options: { key: string; label: string }[] = [],
): PublicExercise {
    return {
        exercise_uuid: 'u',
        version: 1,
        type,
        type_label: type,
        difficulty: 1,
        estimated_seconds: 30,
        instructions: null,
        prompt: 'p',
        learning_objective: null,
        payload,
        options,
        hint_count: 0,
        topic: null,
        skill: null,
    };
}

describe('emptyResponse', () => {
    it('creates one empty slot per sequence blank', () => {
        expect(
            emptyResponse(
                ex('sequence_completion', { sequence: ['2', null, '8', null] }),
            ),
        ).toEqual({ values: ['', ''] });
    });

    it('keeps the shuffled order for ordering exercises', () => {
        expect(
            emptyResponse(
                ex('ordering', {
                    items: [
                        { id: 'b', label: 'B' },
                        { id: 'a', label: 'A' },
                    ],
                }),
            ),
        ).toEqual({ order: ['b', 'a'] });
    });

    it('builds a grid for logic puzzles and blanks for cloze templates', () => {
        const grid = emptyResponse(
            ex('logic_grid', {
                entities: ['Ana'],
                attributes: [
                    { key: 'color', label: 'Color', values: ['rojo'] },
                ],
            }),
        );
        expect(grid).toEqual({ solution: { Ana: { color: '' } } });
        expect(
            emptyResponse(
                ex('short_programming', { template: 'for (___1___; ___2___)' }),
            ),
        ).toEqual({ blanks: { 1: '', 2: '' } });
    });

    it('uses text for vocabulary without options', () => {
        expect(emptyResponse(ex('vocabulary'))).toEqual({ text: '' });
        expect(
            emptyResponse(ex('vocabulary', {}, [{ key: 'A', label: 'x' }])),
        ).toEqual({ choice: null });
    });
});

describe('isAnswerable', () => {
    it('requires a selection or non-blank text', () => {
        expect(isAnswerable(ex('single_choice'), { choice: null })).toBe(false);
        expect(isAnswerable(ex('single_choice'), { choice: 'A' })).toBe(true);
        expect(isAnswerable(ex('numeric'), { value: '   ' })).toBe(false);
        expect(isAnswerable(ex('true_false'), { value: false })).toBe(true);
    });

    it('debugging needs both the line and the fix', () => {
        expect(isAnswerable(ex('debugging'), { line: 3, choice: null })).toBe(
            false,
        );
        expect(isAnswerable(ex('debugging'), { line: 3, choice: 'B' })).toBe(
            true,
        );
    });
});

describe('describeResponse', () => {
    it('renders labels, not keys', () => {
        const e = ex('matching', {
            left: [{ id: 'l1', label: 'Gato' }],
            right: [{ id: 'r1', label: 'Cat' }],
        });
        expect(describeResponse(e, { pairs: { l1: 'r1' } })).toEqual([
            'Gato → Cat',
        ]);
        expect(
            describeResponse(
                ex('multiple_choice', {}, [
                    { key: 'A', label: 'Uno' },
                    { key: 'B', label: 'Dos' },
                ]),
                { choices: ['B'] },
            ),
        ).toEqual(['Dos']);
        expect(describeResponse(ex('true_false'), { value: true })).toEqual([
            'Verdadero',
        ]);
    });
});

describe('templateBlanks', () => {
    it('finds blank ids in order', () => {
        expect(templateBlanks('a ___1___ b ___x___')).toEqual(['1', 'x']);
    });
});
