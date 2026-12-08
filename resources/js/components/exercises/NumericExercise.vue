<script setup lang="ts">
import { Input } from '@/components/ui/input';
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
    <div class="grid max-w-sm gap-2">
        <Label :for="`num-${exercise.exercise_uuid}`">Tu respuesta</Label>
        <div class="flex items-center gap-2">
            <Input
                :id="`num-${exercise.exercise_uuid}`"
                inputmode="decimal"
                autocomplete="off"
                :disabled="disabled"
                :model-value="modelValue.value"
                placeholder="Ej.: 12, 0,75 o 3/4"
                @update:model-value="
                    (v) => emit('update:modelValue', { value: String(v) })
                "
            />
            <span
                v-if="exercise.payload.unit"
                class="text-sm text-muted-foreground"
                >{{ exercise.payload.unit }}</span
            >
        </div>
        <p class="text-xs text-muted-foreground">
            Se aceptan decimales con coma o punto y fracciones.
        </p>
    </div>
</template>
