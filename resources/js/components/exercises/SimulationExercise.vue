<script setup lang="ts">
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    METRIC_LABELS,
    meetsGoal,
    runSimulation,
    type SimulationGoal,
    type SimulationResult,
} from '@/lib/level4/simulation';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

/**
 * Deterministic simulation (Level 4): set the controls, run a limited number of previews, then submit. The preview
 * uses the same integer model as the server.
 */
type Control = {
    id: string;
    label: string;
    min: number;
    max: number;
    step?: number;
    initial?: number;
    unit?: string;
};

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const p = computed(() => props.exercise.payload);
const controlsDef = computed<Control[]>(() => p.value.controls ?? []);
const goal = computed<SimulationGoal>(() => p.value.goal);
const maxRuns = computed<number>(() => p.value.max_runs ?? 3);
const controls = computed<Record<string, number>>(() => ({
    ...Object.fromEntries(
        controlsDef.value.map((c) => [c.id, c.initial ?? c.min]),
    ),
    ...props.modelValue.controls,
}));
const runs = computed<number>(() => props.modelValue.runs ?? 0);
const result = ref<SimulationResult | null>(null);

function setControl(id: string, value: number) {
    emit('update:modelValue', {
        controls: { ...controls.value, [id]: value },
        runs: runs.value,
    });
}

function preview() {
    if (runs.value >= maxRuns.value) {
        return;
    }
    result.value = runSimulation(
        p.value.model,
        p.value.params ?? {},
        controls.value,
        p.value.steps,
    );
    emit('update:modelValue', {
        controls: controls.value,
        runs: runs.value + 1,
    });
}

const points = computed(() => {
    const s = result.value?.series ?? [];
    if (!s.length) {
        return '';
    }
    const max = Math.max(1, ...s);

    return s
        .map(
            (v, i) =>
                `${((i / Math.max(1, s.length - 1)) * 100).toFixed(1)},${(38 - (v / max) * 36).toFixed(1)}`,
        )
        .join(' ');
});
</script>

<template>
    <div class="space-y-4">
        <p class="rounded-md border bg-muted/30 p-3 text-sm" role="note">
            <b>Objetivo:</b> {{ goal.description }}
        </p>
        <div class="space-y-3">
            <label v-for="c in controlsDef" :key="c.id" class="block space-y-1">
                <span class="flex justify-between text-sm"
                    ><span>{{ c.label }}</span
                    ><b class="tabular-nums"
                        >{{ controls[c.id] }}{{ c.unit ? ` ${c.unit}` : '' }}</b
                    ></span
                >
                <input
                    type="range"
                    class="h-8 w-full accent-primary"
                    :min="c.min"
                    :max="c.max"
                    :step="c.step ?? 1"
                    :value="controls[c.id]"
                    :disabled="disabled"
                    :aria-valuetext="`${controls[c.id]}${c.unit ? ` ${c.unit}` : ''}`"
                    @input="
                        setControl(
                            c.id,
                            Number(($event.target as HTMLInputElement).value),
                        )
                    "
                />
            </label>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <Button
                type="button"
                variant="outline"
                :disabled="disabled || runs >= maxRuns"
                data-test="simulation-run"
                @click="preview"
                >Probar simulación</Button
            >
            <span class="text-xs text-muted-foreground"
                >Pruebas: {{ runs }} de {{ maxRuns }}. Piensa antes de
                probar.</span
            >
        </div>
        <div
            v-if="result"
            class="space-y-2 rounded-lg border p-3"
            aria-live="polite"
        >
            <svg
                viewBox="0 0 100 40"
                class="h-20 w-full text-primary"
                role="img"
                :aria-label="`Evolución en ${result.series.length} pasos`"
                preserveAspectRatio="none"
            >
                <polyline
                    :points="points"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    vector-effect="non-scaling-stroke"
                />
            </svg>
            <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm sm:grid-cols-3">
                <template v-for="(v, k) in result.metrics" :key="k">
                    <dt class="text-muted-foreground">
                        {{ METRIC_LABELS[k] ?? k }}
                    </dt>
                    <dd class="tabular-nums">{{ v }}</dd>
                </template>
            </dl>
            <p class="text-sm">
                {{
                    meetsGoal(goal, result.metrics)
                        ? 'Con estos valores se cumple la condición.'
                        : 'Con estos valores no se cumple la condición.'
                }}
            </p>
        </div>
    </div>
</template>
