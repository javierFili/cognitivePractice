<script setup lang="ts">
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();
</script>

<template>
    <div
        class="grid grid-cols-2 gap-3"
        role="radiogroup"
        aria-label="Verdadero o falso"
    >
        <button
            v-for="choice in [
                { v: true, l: 'Verdadero' },
                { v: false, l: 'Falso' },
            ]"
            :key="String(choice.v)"
            type="button"
            role="radio"
            :aria-checked="modelValue.value === choice.v"
            :disabled="disabled"
            class="rounded-lg border p-4 text-center font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="
                modelValue.value === choice.v
                    ? 'border-primary bg-primary/10'
                    : 'hover:bg-accent/50'
            "
            @click="emit('update:modelValue', { value: choice.v })"
        >
            {{ choice.l }}
        </button>
    </div>
</template>
