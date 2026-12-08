<script setup lang="ts">
import { computed } from 'vue';
import { componentFor } from './registry';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();
const component = computed(() => componentFor(props.exercise));
</script>

<template>
    <section
        class="space-y-4"
        data-test="exercise"
        :aria-label="`Ejercicio: ${exercise.type_label}`"
    >
        <div
            class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
        >
            <span class="rounded-full border px-2 py-0.5">{{
                exercise.type_label
            }}</span>
            <span
                v-if="exercise.skill"
                class="rounded-full border px-2 py-0.5"
                >{{ exercise.skill }}</span
            >
            <span
                class="rounded-full border px-2 py-0.5"
                :aria-label="`Dificultad ${exercise.difficulty} de 5`"
                >Nivel {{ exercise.difficulty }}/5</span
            >
        </div>
        <p v-if="exercise.instructions" class="text-sm text-muted-foreground">
            {{ exercise.instructions }}
        </p>
        <h2 class="text-lg leading-relaxed font-medium whitespace-pre-line">
            {{ exercise.prompt }}
        </h2>
        <component
            :is="component"
            :key="exercise.exercise_uuid"
            :exercise="exercise"
            :model-value="modelValue"
            :disabled="disabled"
            @update:model-value="
                (v: ExerciseResponse) => emit('update:modelValue', v)
            "
        />
    </section>
</template>
