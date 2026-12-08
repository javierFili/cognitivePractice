<script setup lang="ts">
import { computed } from 'vue';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const cells = computed(() => {
    let blank = 0;

    return (props.exercise.payload.sequence ?? []).map((v: string | null) =>
        v === null ? { blank: blank++ } : { value: v },
    );
});

function update(index: number, value: string) {
    const values = [...(props.modelValue.values ?? [])];
    values[index] = value;
    emit('update:modelValue', { values });
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-2" aria-label="Secuencia">
        <template v-for="(cell, i) in cells" :key="i">
            <span
                v-if="cell.value !== undefined"
                class="grid min-w-12 place-items-center rounded-md border bg-muted/40 px-3 py-2 font-mono text-lg"
                >{{ cell.value }}</span
            >
            <input
                v-else
                :aria-label="`Hueco ${cell.blank + 1}`"
                :disabled="disabled"
                :value="modelValue.values?.[cell.blank] ?? ''"
                autocomplete="off"
                class="w-24 rounded-md border-2 border-dashed border-primary/60 bg-transparent px-2 py-2 text-center font-mono text-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @input="
                    update(
                        cell.blank,
                        ($event.target as HTMLInputElement).value,
                    )
                "
            />
        </template>
    </div>
</template>
