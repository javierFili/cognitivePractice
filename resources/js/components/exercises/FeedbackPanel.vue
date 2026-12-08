<script setup lang="ts">
import { CheckCircle2, CircleAlert, XCircle } from '@lucide/vue';
import { computed, ref } from 'vue';
import { describeResponse } from '@/lib/exerciseResponse';
import type { Feedback, PublicExercise } from '@/types/exercise';

const props = defineProps<{
    exercise: PublicExercise;
    feedback: Feedback;
    stepwise?: boolean;
}>();

// D11: after a failure, show first where it went wrong; the full solution is one click away.
const failed = computed(
    () =>
        props.feedback.status === 'graded' &&
        props.feedback.is_correct === false,
);
const solutionOpen = ref(!props.stepwise || !failed.value);

const tone = computed(() => {
    if (props.feedback.status === 'needs_review') {
        return 'review';
    }

    return props.feedback.is_correct
        ? 'correct'
        : props.feedback.score > 0
          ? 'partial'
          : 'wrong';
});
const title = computed(
    () =>
        ({
            correct: 'Correcto',
            partial: `Parcialmente correcto (${Math.round(props.feedback.score * 100)} %)`,
            wrong: 'Incorrecto',
            review: 'Respuesta registrada para revisión',
        })[tone.value],
);
const correctLines = computed(() =>
    describeResponse(props.exercise, props.feedback.correct_response),
);
const rubric = computed(
    () =>
        props.feedback.details?.criteria as
            | { criterion: string; met: boolean }[]
            | undefined,
);
</script>

<template>
    <section
        class="space-y-4 rounded-xl border p-4"
        :class="{
            'border-success/50 bg-success/5': tone === 'correct',
            'border-warning/50 bg-warning/5':
                tone === 'partial' || tone === 'review',
            'border-destructive/40 bg-destructive/5': tone === 'wrong',
        }"
        aria-live="polite"
        data-test="feedback"
    >
        <div class="flex items-center gap-2 font-semibold">
            <CheckCircle2
                v-if="tone === 'correct'"
                class="size-5 text-success"
            />
            <XCircle
                v-else-if="tone === 'wrong'"
                class="size-5 text-destructive"
            />
            <CircleAlert v-else class="size-5 text-warning" />
            {{ title }}
            <span
                v-if="feedback.hints_used"
                class="text-xs font-normal text-muted-foreground"
                >· {{ feedback.hints_used }} pista(s)</span
            >
            <span
                v-if="feedback.answer_revealed"
                class="text-xs font-normal text-muted-foreground"
                >· solución vista</span
            >
        </div>

        <div v-if="failed" class="space-y-1 text-sm" data-test="where-failed">
            <p class="font-medium">Dónde falló</p>
            <p v-if="feedback.option_feedback">
                {{ feedback.option_feedback }}
            </p>
            <p v-else class="text-muted-foreground">
                Compara tu respuesta con el enunciado: revisa datos, unidades y
                el paso en que cambió el resultado.
            </p>
            <p
                v-if="feedback.error_category_label"
                class="text-xs text-muted-foreground"
            >
                Tipo de error probable:
                <span class="font-medium text-foreground">{{
                    feedback.error_category_label
                }}</span>
            </p>
            <p
                v-if="feedback.self_explanation"
                class="text-xs text-muted-foreground"
            >
                Tu explicación: «{{ feedback.self_explanation }}»
            </p>
        </div>
        <p
            v-else-if="feedback.option_feedback && !feedback.is_correct"
            class="text-sm"
        >
            {{ feedback.option_feedback }}
        </p>

        <button
            v-if="!solutionOpen"
            type="button"
            class="text-sm font-medium text-primary underline-offset-4 hover:underline"
            data-test="show-full-solution"
            @click="solutionOpen = true"
        >
            Ver solución completa
        </button>

        <div
            v-if="solutionOpen && !feedback.is_correct && correctLines.length"
            class="text-sm"
        >
            <p class="font-medium">Respuesta correcta</p>
            <ul
                class="mt-1 space-y-0.5 font-mono text-[0.95em] whitespace-pre-line"
            >
                <li v-for="(line, i) in correctLines" :key="i">{{ line }}</li>
            </ul>
        </div>

        <div v-if="rubric?.length" class="text-sm">
            <p class="font-medium">Criterios de la rúbrica</p>
            <ul class="mt-1 space-y-0.5">
                <li
                    v-for="(c, i) in rubric"
                    :key="i"
                    :class="c.met ? 'text-success' : 'text-muted-foreground'"
                >
                    {{ c.met ? '✓' : '○' }} {{ c.criterion }}
                </li>
            </ul>
        </div>

        <div v-if="solutionOpen && feedback.explanation" class="text-sm">
            <p class="font-medium">Explicación</p>
            <p class="mt-1 leading-relaxed whitespace-pre-line">
                {{ feedback.explanation }}
            </p>
        </div>

        <div
            v-if="solutionOpen && feedback.solution_steps.length"
            class="text-sm"
        >
            <p class="font-medium">Solución paso a paso</p>
            <ol class="mt-1 list-decimal space-y-1 pl-5">
                <li
                    v-for="(step, i) in feedback.solution_steps"
                    :key="i"
                    class="whitespace-pre-line"
                >
                    {{ step }}
                </li>
            </ol>
        </div>

        <details
            v-if="solutionOpen && feedback.common_mistakes.length"
            class="text-sm"
        >
            <summary class="cursor-pointer font-medium">
                Errores frecuentes
            </summary>
            <ul class="mt-1 list-disc space-y-1 pl-5 text-muted-foreground">
                <li v-for="(m, i) in feedback.common_mistakes" :key="i">
                    {{ m }}
                </li>
            </ul>
        </details>
    </section>
</template>
