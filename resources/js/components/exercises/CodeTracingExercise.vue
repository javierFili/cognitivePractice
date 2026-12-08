<script setup lang="ts">
import CodeBlock from './CodeBlock.vue';
import { Label } from '@/components/ui/label';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();
</script>

<template>
    <div class="space-y-3">
        <CodeBlock
            :code="exercise.payload.code ?? ''"
            :language="exercise.payload.language"
        />
        <div class="grid gap-2">
            <Label :for="`out-${exercise.exercise_uuid}`"
                >Salida que se imprime</Label
            >
            <textarea
                :id="`out-${exercise.exercise_uuid}`"
                rows="3"
                :disabled="disabled"
                :value="modelValue.output"
                spellcheck="false"
                class="w-full rounded-md border bg-transparent px-3 py-2 font-mono text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @input="
                    emit('update:modelValue', {
                        output: ($event.target as HTMLTextAreaElement).value,
                    })
                "
            />
            <p class="text-xs text-muted-foreground">
                Una línea por cada línea impresa.
            </p>
        </div>
    </div>
</template>
