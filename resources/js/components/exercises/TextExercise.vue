<script setup lang="ts">
import { Label } from '@/components/ui/label';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();
const isLong =
    props.exercise.type === 'pseudocode' ||
    props.exercise.payload.open === true;
</script>

<template>
    <div class="grid gap-2">
        <div
            v-if="exercise.payload.task"
            class="rounded-lg border bg-muted/30 p-3 text-sm whitespace-pre-line"
        >
            {{ exercise.payload.task }}
        </div>
        <pre
            v-if="exercise.payload.grid"
            class="rounded-lg border bg-muted/40 p-3 font-mono text-lg leading-tight"
            >{{ exercise.payload.grid }}</pre>
        <Label :for="`text-${exercise.exercise_uuid}`">{{
            exercise.type === 'pseudocode' ? 'Tu pseudocódigo' : 'Tu respuesta'
        }}</Label>
        <textarea
            :id="`text-${exercise.exercise_uuid}`"
            :rows="isLong ? 8 : 2"
            :disabled="disabled"
            :value="modelValue.text"
            maxlength="4000"
            class="w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="exercise.type === 'pseudocode' ? 'font-mono' : ''"
            @input="
                emit('update:modelValue', {
                    text: ($event.target as HTMLTextAreaElement).value,
                })
            "
        />
        <p v-if="isLong" class="text-xs text-muted-foreground">
            Se valora con una rúbrica de criterios explícitos; verás cuáles
            cumpliste.
        </p>
    </div>
</template>
