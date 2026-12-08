<script setup lang="ts">
import { ArrowDown, ArrowUp } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type {
    ExerciseResponse,
    LabeledItem,
    PublicExercise,
} from '@/types/exercise';

/** Reorder with buttons (keyboard and screen-reader friendly; no drag-and-drop dependency). */
const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const byId = computed(() =>
    Object.fromEntries(
        ((props.exercise.payload.items ?? []) as LabeledItem[]).map((i) => [
            i.id,
            i.label,
        ]),
    ),
);
const order = computed<string[]>(() => props.modelValue.order ?? []);

function move(index: number, delta: number) {
    const next = [...order.value];
    const target = index + delta;
    if (target < 0 || target >= next.length) {
        return;
    }
    [next[index], next[target]] = [next[target], next[index]];
    emit('update:modelValue', { order: next });
}
</script>

<template>
    <ol class="grid gap-2" aria-label="Elementos a ordenar">
        <li
            v-for="(id, i) in order"
            :key="id"
            class="flex items-center gap-2 rounded-lg border p-2 pl-3"
        >
            <span class="w-6 text-sm font-semibold text-muted-foreground"
                >{{ i + 1 }}.</span
            >
            <span class="flex-1 text-sm">{{ byId[id] }}</span>
            <Button
                variant="ghost"
                size="icon"
                type="button"
                :disabled="disabled || i === 0"
                :aria-label="`Subir «${byId[id]}»`"
                @click="move(i, -1)"
            >
                <ArrowUp class="size-4" />
            </Button>
            <Button
                variant="ghost"
                size="icon"
                type="button"
                :disabled="disabled || i === order.length - 1"
                :aria-label="`Bajar «${byId[id]}»`"
                @click="move(i, 1)"
            >
                <ArrowDown class="size-4" />
            </Button>
        </li>
    </ol>
</template>
