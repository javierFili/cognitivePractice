import { useMutationObserver } from '@vueuse/core';
import { ref } from 'vue';

/** Validated categorical palette (fixed order, light/dark steps) — see dataviz reference palette. */
export const SERIES = {
    light: ['#257de0', '#f47230', '#00b894', '#f2a600'],
    dark: ['#338ced', '#e76624', '#00a888', '#d28e05'],
};

export function useChartMode() {
    const dark = ref(
        typeof document !== 'undefined' &&
            document.documentElement.classList.contains('dark'),
    );
    if (typeof document !== 'undefined') {
        useMutationObserver(
            document.documentElement,
            () =>
                (dark.value =
                    document.documentElement.classList.contains('dark')),
            { attributes: true, attributeFilter: ['class'] },
        );
    }

    return dark;
}

export function baseOption(dark: boolean) {
    const text = dark ? '#9c9c9c' : '#666666';
    const grid = dark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.07)';

    return {
        textStyle: { fontFamily: 'inherit', color: text },
        grid: { left: 8, right: 16, top: 28, bottom: 8, containLabel: true },
        tooltip: {
            trigger: 'axis',
            backgroundColor: dark ? '#262626' : '#ffffff',
            borderColor: grid,
            textStyle: { color: dark ? '#efefef' : '#191919', fontSize: 12 },
            axisPointer: {
                type: 'line',
                lineStyle: { color: text, width: 1, type: 'dashed' },
            },
        },
        xAxis: {
            axisLine: { lineStyle: { color: grid } },
            axisTick: { show: false },
            axisLabel: { color: text, fontSize: 11 },
        },
        yAxis: {
            splitLine: { lineStyle: { color: grid } },
            axisLabel: { color: text, fontSize: 11 },
        },
        colors: dark ? SERIES.dark : SERIES.light,
    };
}
