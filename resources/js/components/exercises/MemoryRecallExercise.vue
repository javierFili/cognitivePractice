<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

/**
 * Shows the items for `display_seconds`, then hides them and asks for recall. Self-training exercise:
 * the items are in the public payload by design (CONTENT_GUIDELINES §5).
 */
const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const phase = ref<'ready' | 'showing' | 'recall'>(
    props.disabled ? 'recall' : 'ready',
);
const remaining = ref(0);
let timer: ReturnType<typeof setInterval> | null = null;
const items: string[] = props.exercise.payload.items ?? [];
const isGrid = items.every((i) => /^[A-Za-z]\d+$/.test(String(i)));

function start() {
    phase.value = 'showing';
    remaining.value = Number(props.exercise.payload.display_seconds ?? 6);
    timer = setInterval(() => {
        remaining.value -= 1;
        if (remaining.value <= 0) {
            stop();
        }
    }, 1000);
}

function stop() {
    if (timer) {
        clearInterval(timer);
    }
    timer = null;
    phase.value = 'recall';
}

function update(index: number, value: string) {
    const next = [...(props.modelValue.items ?? [])];
    next[index] = value;
    emit('update:modelValue', { items: next });
}

onBeforeUnmount(() => timer && clearInterval(timer));
</script>

<template>
    <div class="space-y-4">
        <div
            v-if="phase === 'ready'"
            class="rounded-lg border border-dashed p-6 text-center"
        >
            <p class="mb-3 text-sm text-muted-foreground">
                Verás {{ items.length }} elementos durante
                {{ exercise.payload.display_seconds ?? 6 }} segundos.
                {{
                    exercise.type === 'reverse_sequence'
                        ? 'Después escríbelos en orden inverso.'
                        : exercise.payload.ordered === false
                          ? 'Después escríbelos en cualquier orden.'
                          : 'Después escríbelos en el mismo orden.'
                }}
            </p>
            <Button type="button" @click="start">Mostrar elementos</Button>
        </div>
        <div
            v-else-if="phase === 'showing'"
            class="space-y-3 text-center"
            aria-live="polite"
        >
            <div class="flex flex-wrap justify-center gap-3">
                <span
                    v-for="(item, i) in items"
                    :key="i"
                    class="grid min-w-14 place-items-center rounded-lg border-2 border-primary/50 px-4 py-3 font-mono text-2xl font-semibold"
                    >{{ item }}</span
                >
            </div>
            <p class="text-sm text-muted-foreground">
                Se ocultan en {{ remaining }} s
            </p>
            <Button variant="ghost" size="sm" type="button" @click="stop"
                >Ya los tengo</Button
            >
        </div>
        <div v-else class="space-y-2">
            <p class="text-sm text-muted-foreground">
                {{
                    exercise.type === 'reverse_sequence'
                        ? 'Escribe los elementos en orden inverso.'
                        : exercise.payload.ordered === false
                          ? 'Escribe los elementos que recuerdes (cualquier orden).'
                          : 'Escribe los elementos en orden.'
                }}
                <span v-if="isGrid"
                    >Formato de casilla: letra + número (p. ej., B2).</span
                >
            </p>
            <div class="flex flex-wrap gap-2">
                <input
                    v-for="(_, i) in items"
                    :key="i"
                    :aria-label="`Elemento ${i + 1}`"
                    :disabled="disabled"
                    :value="modelValue.items?.[i] ?? ''"
                    autocomplete="off"
                    class="w-16 rounded-md border px-2 py-2 text-center font-mono text-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    @input="
                        update(i, ($event.target as HTMLInputElement).value)
                    "
                />
            </div>
        </div>
    </div>
</template>
