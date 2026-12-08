<script setup lang="ts">
import CodeBlock from './CodeBlock.vue';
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
        <div class="space-y-1">
            <p class="text-sm font-medium">
                1. Pulsa la línea que contiene el error
            </p>
            <CodeBlock
                :code="exercise.payload.code ?? ''"
                :language="exercise.payload.language"
                selectable
                :disabled="disabled"
                :selected-line="props.modelValue.line"
                @select="
                    (line) =>
                        emit('update:modelValue', { ...props.modelValue, line })
                "
            />
        </div>
        <div class="space-y-1">
            <p class="text-sm font-medium">2. Elige la corrección</p>
            <OptionList
                :name="`fix-${exercise.exercise_uuid}`"
                :options="exercise.options"
                :selected="
                    props.modelValue.choice ? [props.modelValue.choice] : []
                "
                :disabled="disabled"
                @toggle="
                    (key) =>
                        emit('update:modelValue', {
                            ...props.modelValue,
                            choice: key,
                        })
                "
            />
        </div>
    </div>
</template>
