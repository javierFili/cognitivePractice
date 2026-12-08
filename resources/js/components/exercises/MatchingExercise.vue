<script setup lang="ts">
import { computed } from 'vue';
import NativeSelect from '@/components/common/NativeSelect.vue';
import type {
    ExerciseResponse,
    LabeledItem,
    PublicExercise,
} from '@/types/exercise';

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const rightOptions = computed(() => [
    { value: '', label: '— Elige —' },
    ...((props.exercise.payload.right ?? []) as LabeledItem[]).map((r) => ({
        value: r.id,
        label: r.label,
    })),
]);

function update(left: string, right: string | number | null | undefined) {
    emit('update:modelValue', {
        pairs: { ...props.modelValue.pairs, [left]: String(right ?? '') },
    });
}
</script>

<template>
    <div class="grid gap-3">
        <div
            v-for="left in exercise.payload.left as LabeledItem[]"
            :key="left.id"
            class="grid items-center gap-2 rounded-lg border p-3 sm:grid-cols-2"
        >
            <span class="text-sm font-medium">{{ left.label }}</span>
            <NativeSelect
                :aria-label="`Pareja para ${left.label}`"
                :disabled="disabled"
                :options="rightOptions"
                :model-value="modelValue.pairs?.[left.id] ?? ''"
                @update:model-value="(v) => update(left.id, v)"
            />
        </div>
    </div>
</template>
