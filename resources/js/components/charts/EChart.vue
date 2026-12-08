<script setup lang="ts">
import { BarChart, LineChart } from 'echarts/charts';
import {
    GridComponent,
    LegendComponent,
    MarkLineComponent,
    TooltipComponent,
} from 'echarts/components';
import { use } from 'echarts/core';
import { SVGRenderer } from 'echarts/renderers';
import VChart from 'vue-echarts';

// Modular registration keeps the bundle small (only what the app uses).
use([
    BarChart,
    LineChart,
    GridComponent,
    TooltipComponent,
    LegendComponent,
    MarkLineComponent,
    SVGRenderer,
]);

defineProps<{
    option: Record<string, unknown>;
    height?: string;
    label: string;
}>();
</script>

<template>
    <figure :aria-label="label" class="w-full">
        <VChart
            :option="option"
            autoresize
            :style="{ height: height ?? '240px' }"
            role="img"
            :aria-label="label"
        />
        <figcaption class="sr-only">{{ label }}</figcaption>
    </figure>
</template>
