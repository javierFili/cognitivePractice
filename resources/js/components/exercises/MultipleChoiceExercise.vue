<script setup lang="ts">
import OptionList from './OptionList.vue';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

function toggle(key: string) {
    const current: string[] = props.modelValue.choices ?? [];
    const next = current.includes(key)
        ? current.filter((k) => k !== key)
        : [...current, key];
    emit('update:modelValue', { choices: next });
}
</script>

<template>
    <div class="space-y-2">
        <p class="text-xs text-muted-foreground">
            Puede haber varias respuestas correctas. Las incorrectas restan.
        </p>
        <OptionList
            :name="`multi-${exercise.exercise_uuid}`"
            multiple
            :options="exercise.options"
            :selected="props.modelValue.choices ?? []"
            :disabled="disabled"
            @toggle="toggle"
        />
    </div>
</template>
