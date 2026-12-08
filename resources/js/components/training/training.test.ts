import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';
import FeedbackPanel from '@/components/exercises/FeedbackPanel.vue';
import LessonCard from './LessonCard.vue';
import type { Feedback, Lesson, PublicExercise } from '@/types/exercise';

const exercise = {
    exercise_uuid: 'u1',
    version: 1,
    type: 'single_choice',
    type_label: 'Elección',
    difficulty: 2,
    estimated_seconds: 60,
    instructions: null,
    prompt: '¿2 + 2?',
    learning_objective: null,
    payload: {},
    options: [
        { key: 'A', label: '4' },
        { key: 'B', label: '5' },
    ],
    hint_count: 0,
    topic: null,
    skill: null,
} as PublicExercise;

const wrong: Feedback = {
    is_correct: false,
    score: 0,
    status: 'graded',
    details: {},
    mistake_tag: 'off_by_one',
    option_feedback: 'Sumaste una unidad de más.',
    correct_response: { choice: 'A' },
    correct_options: ['A'],
    explanation: 'Dos más dos son cuatro.',
    solution_steps: ['Toma 2.', 'Suma 2.'],
    common_mistakes: [],
    options_feedback: [],
    error_category: 'procedural',
    error_category_label: 'Procedimental',
};

describe('FeedbackPanel (D11)', () => {
    it('shows where it failed first and the full solution only on demand', async () => {
        const w = mount(FeedbackPanel, {
            props: { exercise, feedback: wrong, stepwise: true },
        });
        expect(w.find('[data-test="where-failed"]').text()).toContain(
            'Sumaste una unidad de más.',
        );
        expect(w.text()).toContain('Procedimental');
        expect(w.text()).not.toContain('Dos más dos son cuatro.');

        await w.find('[data-test="show-full-solution"]').trigger('click');
        expect(w.text()).toContain('Dos más dos son cuatro.');
        expect(w.text()).toContain('Suma 2.');
    });

    it('shows the explanation directly after a correct answer', () => {
        const w = mount(FeedbackPanel, {
            props: {
                exercise,
                feedback: { ...wrong, is_correct: true, score: 1 },
                stepwise: true,
            },
        });
        expect(w.find('[data-test="show-full-solution"]').exists()).toBe(false);
        expect(w.text()).toContain('Dos más dos son cuatro.');
    });
});

describe('LessonCard', () => {
    const lesson: Lesson = {
        id: 1,
        topic: 'Aritmética',
        title: 'Datos primero',
        summary: 'Anota datos y unidades.',
        body: 'Cuerpo de la lección.',
        method: { name: 'Método', steps: ['Paso 1'] },
        worked_example: { problem: 'Problema', steps: ['a'], answer: '42' },
        key_ideas: ['Idea'],
        common_pitfalls: [],
    };

    it('reports the view once, when it is first opened', async () => {
        const w = mount(LessonCard, { props: { lesson } });
        expect(w.text()).not.toContain('Cuerpo de la lección.');
        await w.find('button').trigger('click');
        expect(w.text()).toContain('Cuerpo de la lección.');
        await w.find('button').trigger('click');
        await w.find('button').trigger('click');
        expect(w.emitted('viewed')).toHaveLength(1);
    });
});
