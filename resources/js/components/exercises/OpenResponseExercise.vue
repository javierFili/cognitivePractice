<script setup lang="ts">
import { computed } from 'vue';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

/**
 * Open response with a structured rubric (decision D25). Some criteria are checked automatically; for the others,
 * the learner says honestly whether the answer meets them (guided self-assessment). The AI never grades it.
 */
type Criterion = { id: string; description: string };

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const criteria = computed<Criterion[]>(
    () => props.exercise.payload.criteria ?? [],
);
const self = computed<Record<string, boolean>>(
    () => props.modelValue.self ?? {},
);

function update(patch: ExerciseResponse) {
    emit('update:modelValue', {
        text: props.modelValue.text ?? '',
        self: self.value,
        ...patch,
    });
}
</script>

<template>
    <div class="space-y-4">
        <label class="block space-y-1">
            <span class="text-sm font-medium">Tu respuesta</span>
            <textarea
                :value="modelValue.text ?? ''"
                rows="6"
                maxlength="5000"
                class="w-full rounded-md border bg-background p-3 text-base"
                :disabled="disabled"
                @input="
                    update({
                        text: ($event.target as HTMLTextAreaElement).value,
                    })
                "
            />
        </label>
        <fieldset class="space-y-2 rounded-lg border p-3" :disabled="disabled">
            <legend class="px-1 text-sm font-medium">
                Antes de enviar: ¿qué criterios cumple tu respuesta?
            </legend>
            <p class="text-xs text-muted-foreground">
                Sé honesto: algunos criterios se comprueban automáticamente y
                esta autoevaluación solo te sirve si es realista.
            </p>
            <label
                v-for="c in criteria"
                :key="c.id"
                class="flex min-h-9 items-start gap-2 text-sm"
            >
                <input
                    type="checkbox"
                    class="mt-1 size-4 accent-primary"
                    :checked="!!self[c.id]"
                    @change="
                        update({
                            self: {
                                ...self,
                                [c.id]: ($event.target as HTMLInputElement)
                                    .checked,
                            },
                        })
                    "
                />
                <span>{{ c.description }}</span>
            </label>
        </fieldset>
    </div>
</template>
