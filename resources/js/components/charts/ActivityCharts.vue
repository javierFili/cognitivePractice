<script setup lang="ts">
import { computed, defineAsyncComponent } from 'vue';
import { baseOption, useChartMode } from './chartTheme';
import EmptyState from '@/components/common/EmptyState.vue';

// ECharts is loaded on demand so pages render before the chart library arrives.
const EChart = defineAsyncComponent(() => import('./EChart.vue'));

type Point = {
    date: string;
    attempts: number;
    accuracy: number | null;
    minutes: number;
};
const props = defineProps<{ series: Point[] }>();
const dark = useChartMode();
const hasData = computed(() =>
    props.series.some((p) => p.attempts > 0 || p.minutes > 0),
);
const labels = computed(() =>
    props.series.map((p) => p.date.slice(5).split('-').reverse().join('/')),
);

// Two separate charts (one measure each) instead of a dual-axis chart.
const minutesOption = computed(() => {
    const b = baseOption(dark.value);

    return {
        ...b,
        color: [b.colors[0]],
        tooltip: {
            ...b.tooltip,
            trigger: 'axis',
            axisPointer: { type: 'shadow' },
            valueFormatter: (v: number) => `${v} min`,
        },
        xAxis: { ...b.xAxis, type: 'category', data: labels.value },
        yAxis: {
            ...b.yAxis,
            type: 'value',
            name: 'min',
            nameTextStyle: { fontSize: 11 },
        },
        series: [
            {
                type: 'bar',
                name: 'Minutos activos',
                data: props.series.map((p) => p.minutes),
                barMaxWidth: 18,
                itemStyle: { borderRadius: [4, 4, 0, 0] },
            },
        ],
    };
});
const accuracyOption = computed(() => {
    const b = baseOption(dark.value);

    return {
        ...b,
        color: [b.colors[0]],
        tooltip: {
            ...b.tooltip,
            valueFormatter: (v: number | null) =>
                v === null || v === undefined ? 'sin intentos' : `${v} %`,
        },
        xAxis: {
            ...b.xAxis,
            type: 'category',
            data: labels.value,
            boundaryGap: false,
        },
        yAxis: {
            ...b.yAxis,
            type: 'value',
            min: 0,
            max: 100,
            name: '%',
            nameTextStyle: { fontSize: 11 },
        },
        series: [
            {
                type: 'line',
                name: 'Precisión',
                connectNulls: false,
                symbolSize: 8,
                lineStyle: { width: 2 },
                data: props.series.map((p) =>
                    p.accuracy === null ? null : Math.round(p.accuracy * 100),
                ),
            },
        ],
    };
});
</script>

<template>
    <EmptyState
        v-if="!hasData"
        title="Sin actividad en este periodo"
        description="Las gráficas aparecen cuando completas ejercicios."
    />
    <div v-else class="grid gap-6 lg:grid-cols-2">
        <div>
            <p class="mb-1 text-sm font-medium">
                Minutos de práctica activa por día
            </p>
            <EChart
                :option="minutesOption"
                label="Minutos de práctica activa por día"
            />
        </div>
        <div>
            <p class="mb-1 text-sm font-medium">Precisión diaria</p>
            <EChart
                :option="accuracyOption"
                label="Porcentaje de aciertos por día"
            />
        </div>
        <details class="text-sm lg:col-span-2">
            <summary class="cursor-pointer text-muted-foreground">
                Ver datos en tabla
            </summary>
            <table class="mt-2 w-full text-left text-xs">
                <thead>
                    <tr>
                        <th class="p-1">Fecha</th>
                        <th class="p-1">Intentos</th>
                        <th class="p-1">Precisión</th>
                        <th class="p-1">Minutos</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="p in series.filter(
                            (x) => x.attempts || x.minutes,
                        )"
                        :key="p.date"
                        class="border-t"
                    >
                        <td class="p-1">{{ p.date }}</td>
                        <td class="p-1">{{ p.attempts }}</td>
                        <td class="p-1">
                            {{
                                p.accuracy === null
                                    ? '—'
                                    : Math.round(p.accuracy * 100) + ' %'
                            }}
                        </td>
                        <td class="p-1">{{ p.minutes }}</td>
                    </tr>
                </tbody>
            </table>
        </details>
    </div>
</template>
