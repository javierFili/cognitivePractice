<script setup lang="ts">
import OptionList from './OptionList.vue';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();
</script>

<template>
    <div class="space-y-4">
        <div
            v-if="exercise.payload.pattern"
            class="flex flex-wrap gap-2 font-mono text-2xl"
            aria-label="Patrón"
        >
            <span
                v-for="(cell, i) in exercise.payload.pattern"
                :key="i"
                class="grid min-w-12 place-items-center rounded-md border px-3 py-2"
                >{{ cell }}</span
            >
        </div>
        <pre
            v-if="exercise.payload.grid"
            class="rounded-lg border bg-muted/40 p-3 font-mono text-lg leading-tight"
            >{{ exercise.payload.grid }}</pre>
        <OptionList
            :name="`choice-${exercise.exercise_uuid}`"
            :options="exercise.options"
            :selected="props.modelValue.choice ? [props.modelValue.choice] : []"
            :disabled="disabled"
            @toggle="(key) => emit('update:modelValue', { choice: key })"
        />
    </div>
</template>
