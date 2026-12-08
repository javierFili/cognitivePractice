<script setup lang="ts">
import { ArrowDown, ArrowUp } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { listSchedule, type PlanTask } from '@/lib/level4/schedule';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

/** Order the tasks; each one starts on the first free worker once its dependencies end. Live timeline. */
const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const tasks = computed<(PlanTask & { label: string })[]>(
    () => props.exercise.payload.tasks ?? [],
);
const byId = computed(() => new Map(tasks.value.map((t) => [t.id, t])));
const order = computed<string[]>(
    () => props.modelValue.order ?? tasks.value.map((t) => t.id),
);
const workers = computed<number>(() => props.exercise.payload.workers ?? 1);
const target = computed<number>(() => props.exercise.payload.target);
const plan = computed(() =>
    listSchedule(tasks.value, workers.value, order.value),
);
const span = computed(() =>
    Math.max(target.value, plan.value.makespan ?? 0, 1),
);

function move(index: number, delta: number) {
    const next = [...order.value];
    const to = index + delta;
    if (to < 0 || to >= next.length) {
        return;
    }
    [next[index], next[to]] = [next[to], next[index]];
    emit('update:modelValue', { order: next });
}
</script>

<template>
    <div class="space-y-4">
        <p class="text-sm text-muted-foreground">
            {{ workers }} {{ workers === 1 ? 'persona' : 'personas' }} ·
            objetivo: terminar en {{ target }} unidades de tiempo o menos.
        </p>
        <ol class="grid gap-2" aria-label="Orden de las tareas">
            <li
                v-for="(id, i) in order"
                :key="id"
                class="flex items-center gap-2 rounded-lg border p-2 pl-3"
            >
                <span class="w-6 text-sm font-semibold text-muted-foreground"
                    >{{ i + 1 }}.</span
                >
                <span class="flex-1 text-sm">
                    {{ byId.get(id)?.label }}
                    <span class="block text-xs text-muted-foreground"
                        >{{ byId.get(id)?.duration }} u.<template
                            v-if="byId.get(id)?.deps?.length"
                        >
                            · después de
                            {{
                                byId
                                    .get(id)
                                    ?.deps?.map((d) => byId.get(d)?.label ?? d)
                                    .join(', ')
                            }}</template
                        ></span
                    >
                </span>
                <Button
                    variant="ghost"
                    size="icon"
                    type="button"
                    :disabled="disabled || i === 0"
                    :aria-label="`Subir «${byId.get(id)?.label}»`"
                    @click="move(i, -1)"
                    ><ArrowUp class="size-4"
                /></Button>
                <Button
                    variant="ghost"
                    size="icon"
                    type="button"
                    :disabled="disabled || i === order.length - 1"
                    :aria-label="`Bajar «${byId.get(id)?.label}»`"
                    @click="move(i, 1)"
                    ><ArrowDown class="size-4"
                /></Button>
            </li>
        </ol>
        <div class="space-y-2 rounded-lg border p-3" aria-live="polite">
            <p v-if="!plan.valid" class="text-sm text-destructive">
                {{ plan.error }}
            </p>
            <template v-else>
                <p class="text-sm">
                    Duración del plan: <b>{{ plan.makespan }}</b> (objetivo
                    {{ target }})
                </p>
                <div
                    v-for="w in workers"
                    :key="w"
                    class="relative h-7 rounded bg-muted"
                    :aria-label="`Persona ${w}`"
                >
                    <div
                        v-for="s in plan.slots.filter(
                            (x) => x.worker === w - 1,
                        )"
                        :key="s.task"
                        class="absolute inset-y-0.5 overflow-hidden rounded bg-primary/80 px-1 text-[11px] leading-6 whitespace-nowrap text-primary-foreground"
                        :style="{
                            left: `${(s.start / span) * 100}%`,
                            width: `${((s.end - s.start) / span) * 100}%`,
                        }"
                        :title="`${byId.get(s.task)?.label}: ${s.start}–${s.end}`"
                    >
                        {{ byId.get(s.task)?.label }}
                    </div>
                    <div
                        class="absolute inset-y-0 w-0.5 bg-foreground/60"
                        :style="{ left: `${(target / span) * 100}%` }"
                        aria-hidden="true"
                    />
                </div>
            </template>
        </div>
    </div>
</template>
