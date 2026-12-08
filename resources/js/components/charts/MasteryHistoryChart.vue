<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import { baseOption, useChartMode } from './chartTheme';
import EmptyState from '@/components/common/EmptyState.vue';

// ECharts is loaded on demand so pages render before the chart library arrives.
const EChart = defineAsyncComponent(() => import('./EChart.vue'));

type History = {
    skill: string;
    code: string;
    points: { date: string; mastery: number }[];
};
const props = defineProps<{ history: History[] }>();
const dark = useChartMode();

// At most 4 skills at once (validated palette size); color is bound to the skill, not to its rank.
const selected = ref<string[]>(props.history.slice(0, 3).map((h) => h.code));
watch(
    () => props.history,
    (h) =>
        (selected.value = selected.value.filter((c) =>
            h.some((x) => x.code === c),
        )),
);

function toggle(code: string) {
    if (selected.value.includes(code)) {
        selected.value = selected.value.filter((c) => c !== code);
    } else if (selected.value.length < 4) {
        selected.value = [...selected.value, code];
    }
}

const option = computed(() => {
    const b = baseOption(dark.value);
    const shown = props.history.filter((h) => selected.value.includes(h.code));
    const dates = [
        ...new Set(shown.flatMap((h) => h.points.map((p) => p.date))),
    ].sort();
    const palette = b.colors;
    const slots = new Map<string, string>();
    selected.value.forEach((code, i) =>
        slots.set(code, palette[i % palette.length]),
    );

    return {
        ...b,
        tooltip: {
            ...b.tooltip,
            valueFormatter: (v: number | null) =>
                v === null || v === undefined ? '—' : `${v}/100`,
        },
        legend: {
            top: 0,
            textStyle: { color: b.textStyle.color, fontSize: 11 },
            icon: 'roundRect',
        },
        grid: { ...b.grid, top: 36 },
        xAxis: {
            ...b.xAxis,
            type: 'category',
            data: dates.map((d) => d.slice(5).split('-').reverse().join('/')),
            boundaryGap: false,
        },
        yAxis: { ...b.yAxis, type: 'value', min: 0, max: 100 },
        series: shown.map((h) => {
            const byDate = Object.fromEntries(
                h.points.map((p) => [p.date, p.mastery]),
            );

            return {
                type: 'line',
                name: h.skill,
                connectNulls: true,
                symbolSize: 8,
                lineStyle: { width: 2 },
                color: slots.get(h.code),
                data: dates.map((d) => byDate[d] ?? null),
            };
        }),
    };
});
</script>

<template>
    <EmptyState
        v-if="!history.length"
        title="Aún no hay historial de dominio"
        description="El dominio por habilidad se registra con cada respuesta corregida."
    />
    <div v-else class="space-y-3">
        <div
            class="flex flex-wrap gap-2"
            role="group"
            aria-label="Habilidades mostradas (máximo 4)"
        >
            <button
                v-for="h in history"
                :key="h.code"
                type="button"
                class="rounded-full border px-3 py-1 text-xs"
                :class="
                    selected.includes(h.code)
                        ? 'border-primary bg-primary/10'
                        : 'text-muted-foreground'
                "
                :aria-pressed="selected.includes(h.code)"
                :disabled="!selected.includes(h.code) && selected.length >= 4"
                @click="toggle(h.code)"
            >
                {{ h.skill }}
            </button>
        </div>
        <EChart
            :option="option"
            height="280px"
            label="Evolución del dominio por habilidad (0–100)"
        />
        <details class="text-sm">
            <summary class="cursor-pointer text-muted-foreground">
                Ver datos en tabla
            </summary>
            <table class="mt-2 w-full text-left text-xs">
                <thead>
                    <tr>
                        <th class="p-1">Habilidad</th>
                        <th class="p-1">Fecha</th>
                        <th class="p-1">Dominio</th>
                    </tr>
                </thead>
                <tbody>
                    <template
                        v-for="h in history.filter((x) =>
                            selected.includes(x.code),
                        )"
                        :key="h.code"
                    >
                        <tr
                            v-for="p in h.points"
                            :key="h.code + p.date"
                            class="border-t"
                        >
                            <td class="p-1">{{ h.skill }}</td>
                            <td class="p-1">{{ p.date }}</td>
                            <td class="p-1">{{ p.mastery }}</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </details>
    </div>
</template>
