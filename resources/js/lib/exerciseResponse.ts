import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

/** Blank labels in templates: ___1___ */
export const BLANK_PATTERN = /___(\w+)___/g;

export function templateBlanks(template: string): string[] {
    return [...template.matchAll(BLANK_PATTERN)].map((m) => m[1]);
}

/** Initial (empty) response for each exercise type. */
export function emptyResponse(exercise: PublicExercise): ExerciseResponse {
    const p = exercise.payload ?? {};

    switch (exercise.type) {
        case 'single_choice':
        case 'pattern_recognition':
            return { choice: null };
        case 'vocabulary':
            return exercise.options.length ? { choice: null } : { text: '' };
        case 'multiple_choice':
            return { choices: [] };
        case 'true_false':
            return { value: null };
        case 'numeric':
            return { value: '' };
        case 'text_answer':
        case 'pseudocode':
            return { text: '' };
        case 'sequence_completion':
            return {
                values: (p.sequence ?? [])
                    .filter((v: unknown) => v === null)
                    .map(() => ''),
            };
        case 'matching':
            return {
                pairs: Object.fromEntries(
                    (p.left ?? []).map((l: { id: string }) => [l.id, '']),
                ),
            };
        case 'ordering':
        case 'algorithm_design':
            return { order: (p.items ?? []).map((i: { id: string }) => i.id) };
        case 'logic_grid':
            return {
                solution: Object.fromEntries(
                    (p.entities ?? []).map((e: string) => [
                        e,
                        Object.fromEntries(
                            (p.attributes ?? []).map((a: { key: string }) => [
                                a.key,
                                '',
                            ]),
                        ),
                    ]),
                ),
            };
        case 'memory_recall':
        case 'reverse_sequence':
            return { items: (p.items ?? []).map(() => '') };
        case 'code_tracing':
            return { output: '' };
        case 'debugging':
            return { line: null, choice: null };
        case 'short_programming':
            return {
                blanks: Object.fromEntries(
                    templateBlanks(p.template ?? '').map((b) => [b, '']),
                ),
            };
        case 'grammar':
            return {
                blanks: Object.fromEntries(
                    (p.blanks ?? []).map((b: { id: string }) => [b.id, '']),
                ),
            };
        case 'reading_comprehension':
            return {
                answers: Object.fromEntries(
                    (p.questions ?? []).map((q: { id: string }) => [q.id, '']),
                ),
            };
        case 'case_study':
            return { answers: {} };
        case 'simulation':
            return {
                controls: Object.fromEntries(
                    (p.controls ?? []).map(
                        (c: { id: string; min: number; initial?: number }) => [
                            c.id,
                            c.initial ?? c.min,
                        ],
                    ),
                ),
                runs: 0,
            };
        case 'diagram':
            return p.task === 'rotate_fit'
                ? { rotation: 0 }
                : p.task === 'graph_cut'
                  ? { nodes: [] }
                  : { path: [p.task === 'grid_path' ? p.start : p.from] };
        case 'schedule_plan':
            return { order: (p.tasks ?? []).map((t: { id: string }) => t.id) };
        case 'open_response':
            return { text: '', self: {} };
        default:
            return {};
    }
}

const filled = (v: unknown): boolean =>
    typeof v === 'string' ? v.trim() !== '' : v !== null && v !== undefined;

/** True when the learner has given a complete enough answer to submit. */
export function isAnswerable(
    exercise: PublicExercise,
    r: ExerciseResponse,
): boolean {
    switch (exercise.type) {
        case 'single_choice':
        case 'pattern_recognition':
            return filled(r.choice);
        case 'vocabulary':
            return exercise.options.length ? filled(r.choice) : filled(r.text);
        case 'multiple_choice':
            return Array.isArray(r.choices) && r.choices.length > 0;
        case 'true_false':
            return typeof r.value === 'boolean';
        case 'numeric':
            return filled(r.value);
        case 'text_answer':
        case 'pseudocode':
            return filled(r.text);
        case 'code_tracing':
            return filled(r.output);
        case 'sequence_completion':
        case 'memory_recall':
        case 'reverse_sequence':
            return (r.values ?? r.items ?? []).some(filled);
        case 'matching':
            return Object.values(r.pairs ?? {}).some(filled);
        case 'ordering':
        case 'algorithm_design':
            return Array.isArray(r.order) && r.order.length > 0;
        case 'logic_grid':
            return Object.values(r.solution ?? {}).some((row: any) =>
                Object.values(row).some(filled),
            );
        case 'debugging':
            return filled(r.line) && filled(r.choice);
        case 'short_programming':
        case 'grammar':
            return Object.values(r.blanks ?? {}).some(filled);
        case 'reading_comprehension':
            return Object.values(r.answers ?? {}).some(filled);
        case 'case_study':
            return (exercise.payload.steps ?? []).every((s: { id: string }) =>
                filled(r.answers?.[s.id]),
            );
        case 'simulation':
            return r.controls !== undefined;
        case 'diagram':
            return exercise.payload.task === 'rotate_fit'
                ? typeof r.row === 'number'
                : exercise.payload.task === 'graph_cut'
                  ? (r.nodes ?? []).length > 0
                  : (r.path ?? []).length > 1;
        case 'schedule_plan':
            return Array.isArray(r.order) && r.order.length > 0;
        case 'open_response':
            return String(r.text ?? '').trim().length >= 10;
        default:
            return false;
    }
}

/** Human-readable rendering of a response (used to show the correct answer after grading). */
export function describeResponse(
    exercise: PublicExercise,
    r: ExerciseResponse | null | undefined,
): string[] {
    if (!r) {
        return [];
    }
    const p = exercise.payload ?? {};
    const optionLabel = (key: string) =>
        exercise.options.find((o) => o.key === key)?.label ?? key;
    const itemLabel = (
        list: { id: string; label: string }[] | undefined,
        id: string,
    ) => list?.find((i) => i.id === id)?.label ?? id;

    switch (exercise.type) {
        case 'single_choice':
        case 'pattern_recognition':
            return r.choice ? [optionLabel(r.choice)] : [];
        case 'vocabulary':
            return r.choice
                ? [optionLabel(r.choice)]
                : r.text
                  ? [String(r.text)]
                  : [];
        case 'multiple_choice':
            return (r.choices ?? []).map(optionLabel);
        case 'true_false':
            return r.value === true
                ? ['Verdadero']
                : r.value === false
                  ? ['Falso']
                  : [];
        case 'numeric':
            return [String(r.value ?? '') + (p.unit ? ` ${p.unit}` : '')];
        case 'text_answer':
        case 'pseudocode':
            return r.text ? [String(r.text)] : [];
        case 'code_tracing':
            return r.output !== undefined ? [String(r.output)] : [];
        case 'sequence_completion':
            return [(r.values ?? []).join(', ')];
        case 'memory_recall':
        case 'reverse_sequence':
            return [(r.items ?? []).join(' · ')];
        case 'matching':
            return Object.entries(r.pairs ?? {}).map(
                ([l, rt]) =>
                    `${itemLabel(p.left, l)} → ${itemLabel(p.right, String(rt))}`,
            );
        case 'ordering':
        case 'algorithm_design':
            return (r.order ?? []).map(
                (id: string, i: number) =>
                    `${i + 1}. ${itemLabel(p.items, id)}`,
            );
        case 'logic_grid':
            return Object.entries(r.solution ?? {}).map(
                ([entity, attrs]) =>
                    `${entity}: ${Object.values(attrs as Record<string, string>).join(', ')}`,
            );
        case 'debugging':
            return [
                `Línea ${r.line}`,
                r.choice ? optionLabel(r.choice) : '',
            ].filter(Boolean);
        case 'short_programming':
        case 'grammar':
            return Object.entries(r.blanks ?? {}).map(
                ([k, v]) => `(${k}) ${Array.isArray(v) ? v[0] : v}`,
            );
        case 'reading_comprehension':
            return Object.entries(r.answers ?? {}).map(([qid, key]) => {
                const q = (p.questions ?? []).find((x: any) => x.id === qid);
                const label =
                    q?.options?.find((o: any) => o.key === key)?.label ?? key;

                return `${q?.prompt ?? qid} → ${label}`;
            });
        case 'case_study':
            return (p.steps ?? []).map((s: any, i: number) => {
                const v = r.answers?.[s.id] ?? '';
                const label =
                    s.options?.find((o: any) => o.key === v)?.label ?? v;

                return `Paso ${i + 1}: ${label}${s.unit ? ` ${s.unit}` : ''}`;
            });
        case 'simulation':
            return Object.entries(r.controls ?? {}).map(([id, v]) => {
                const c = (p.controls ?? []).find((x: any) => x.id === id);

                return `${c?.label ?? id}: ${v}${c?.unit ? ` ${c.unit}` : ''}`;
            });
        case 'diagram':
            if (p.task === 'rotate_fit') {
                return [
                    `Giro ${r.rotation}°, fila ${Number(r.row) + 1}, columna ${Number(r.col) + 1}`,
                ];
            }
            if (p.task === 'graph_cut') {
                return [`Quitar: ${(r.nodes ?? []).join(', ')}`];
            }

            return [
                (r.path ?? [])
                    .map((c: any) =>
                        Array.isArray(c) ? `(${c[0] + 1},${c[1] + 1})` : c,
                    )
                    .join(' → '),
            ];
        case 'schedule_plan':
            return (r.order ?? []).map(
                (id: string, i: number) =>
                    `${i + 1}. ${itemLabel(p.tasks, id)}`,
            );
        case 'open_response':
            return r.text ? [String(r.text)] : [];
        default:
            return [JSON.stringify(r)];
    }
}
