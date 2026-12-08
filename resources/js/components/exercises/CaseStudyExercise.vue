<script setup lang="ts">
import { computed, ref } from 'vue';
import OptionList from './OptionList.vue';
import { Button } from '@/components/ui/button';
import type {
    ExerciseResponse,
    Option,
    PublicExercise,
} from '@/types/exercise';

/**
 * Multi-step case (Level 4): steps open one after another; a step may change a constraint (shown before it) or
 * reveal new information (shown once it is answered). Everything is graded together at the end.
 */
type Step = {
    id: string;
    kind: 'choice' | 'numeric' | 'text';
    prompt: string;
    options?: Option[];
    unit?: string;
    reveal?: string;
    constraint_change?: string;
};

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const steps = computed<Step[]>(() => props.exercise.payload.steps ?? []);
const answers = computed<Record<string, string>>(
    () => props.modelValue.answers ?? {},
);
const opened = ref(1);
const visible = computed(() =>
    props.disabled ? steps.value.length : opened.value,
);
const answered = (s: Step) => String(answers.value[s.id] ?? '').trim() !== '';

function set(id: string, value: string) {
    emit('update:modelValue', { answers: { ...answers.value, [id]: value } });
}
</script>

<template>
    <div class="space-y-4">
        <article
            class="rounded-lg border bg-muted/30 p-4 text-sm leading-relaxed whitespace-pre-line"
        >
            {{ exercise.payload.context }}
        </article>
        <ol class="space-y-4">
            <li
                v-for="(step, i) in steps.slice(0, visible)"
                :key="step.id"
                class="space-y-2 rounded-lg border p-3"
                :data-test="`case-step-${step.id}`"
            >
                <p
                    v-if="step.constraint_change"
                    class="rounded-md border border-amber-500/40 bg-amber-500/5 p-2 text-sm"
                    role="note"
                >
                    <b>Cambio:</b> {{ step.constraint_change }}
                </p>
                <p class="text-sm font-medium">
                    Paso {{ i + 1 }} de {{ steps.length }}. {{ step.prompt }}
                </p>
                <OptionList
                    v-if="step.kind === 'choice'"
                    :name="`case-${exercise.exercise_uuid}-${step.id}`"
                    :options="step.options ?? []"
                    :selected="answers[step.id] ? [answers[step.id]] : []"
                    :disabled="disabled"
                    @toggle="(k) => set(step.id, k)"
                />
                <label
                    v-else-if="step.kind === 'numeric'"
                    class="flex items-center gap-2"
                >
                    <span class="sr-only">Respuesta del paso {{ i + 1 }}</span>
                    <input
                        :value="answers[step.id] ?? ''"
                        inputmode="decimal"
                        autocomplete="off"
                        class="h-11 w-40 rounded-md border bg-background px-3 text-base"
                        :disabled="disabled"
                        @input="
                            set(
                                step.id,
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                    />
                    <span
                        v-if="step.unit"
                        class="text-sm text-muted-foreground"
                        >{{ step.unit }}</span
                    >
                </label>
                <label v-else class="block">
                    <span class="sr-only">Respuesta del paso {{ i + 1 }}</span>
                    <textarea
                        :value="answers[step.id] ?? ''"
                        rows="3"
                        maxlength="2000"
                        class="w-full rounded-md border bg-background p-2 text-base"
                        :disabled="disabled"
                        @input="
                            set(
                                step.id,
                                ($event.target as HTMLTextAreaElement).value,
                            )
                        "
                    />
                </label>
                <p
                    v-if="step.reveal && (visible > i + 1 || disabled)"
                    class="rounded-md bg-primary/5 p-2 text-sm"
                    role="status"
                >
                    <b>Nueva información:</b> {{ step.reveal }}
                </p>
                <Button
                    v-if="
                        !disabled && i === visible - 1 && i < steps.length - 1
                    "
                    type="button"
                    size="sm"
                    variant="outline"
                    :disabled="!answered(step)"
                    @click="opened++"
                    >Siguiente paso</Button
                >
            </li>
        </ol>
    </div>
</template>
