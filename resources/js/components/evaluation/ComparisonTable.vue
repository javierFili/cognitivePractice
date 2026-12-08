<script setup lang="ts">
import { ArrowDown, ArrowUp, Minus } from '@lucide/vue';
import type { EvaluationComparison } from '@/types/evaluation';
import { TREND_LABELS } from '@/types/evaluation';

defineProps<{ comparison: EvaluationComparison }>();

const fmt = (v: number | null) =>
    v === null ? '—' : String(Math.round(v * 10) / 10).replace('.', ',');
const signed = (v: number | null) =>
    v === null ? '—' : `${v > 0 ? '+' : ''}${fmt(v)}`;
</script>

<template>
    <div class="space-y-3">
        <p class="text-sm text-muted-foreground">
            {{ comparison.before.date }} (Forma
            {{ comparison.before.form ?? '?' }}) →
            {{ comparison.after.date }} (Forma
            {{ comparison.after.form ?? '?' }})
        </p>
        <div
            class="overflow-x-auto"
            tabindex="0"
            role="region"
            aria-label="Comparación entre evaluaciones (desplazable)"
        >
            <table class="w-full min-w-[20rem] text-sm">
                <thead>
                    <tr
                        class="border-b text-left text-xs text-muted-foreground"
                    >
                        <th class="py-2 pr-2 font-medium">Módulo</th>
                        <th class="px-2 py-2 text-right font-medium">Antes</th>
                        <th class="px-2 py-2 text-right font-medium">
                            Después
                        </th>
                        <th class="px-2 py-2 text-right font-medium">Cambio</th>
                        <th class="py-2 pl-2 font-medium">
                            <span class="sr-only">Tendencia</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="r in comparison.rows"
                        :key="r.module"
                        class="border-b last:border-0"
                    >
                        <td class="py-2 pr-2">{{ r.label }}</td>
                        <td class="px-2 py-2 text-right tabular-nums">
                            {{ fmt(r.before) }}
                        </td>
                        <td class="px-2 py-2 text-right tabular-nums">
                            {{ fmt(r.after) }}
                        </td>
                        <td class="px-2 py-2 text-right tabular-nums">
                            {{ signed(r.delta) }}
                        </td>
                        <td class="py-2 pl-2">
                            <span
                                v-if="r.trend"
                                class="inline-flex items-center"
                                :title="`${TREND_LABELS[r.trend]} · umbral ${fmt(r.threshold)}`"
                            >
                                <ArrowUp
                                    v-if="r.trend === 'up'"
                                    class="size-4"
                                />
                                <ArrowDown
                                    v-else-if="r.trend === 'down'"
                                    class="size-4"
                                />
                                <Minus
                                    v-else
                                    class="size-4 text-muted-foreground"
                                />
                                <span class="sr-only">{{
                                    TREND_LABELS[r.trend]
                                }}</span>
                            </span>
                        </td>
                    </tr>
                    <tr class="font-medium">
                        <td class="py-2 pr-2">Índice global experimental</td>
                        <td class="px-2 py-2 text-right tabular-nums">
                            {{ fmt(comparison.global.before) }}
                        </td>
                        <td class="px-2 py-2 text-right tabular-nums">
                            {{ fmt(comparison.global.after) }}
                        </td>
                        <td class="px-2 py-2 text-right tabular-nums">
                            {{ signed(comparison.global.delta) }}
                        </td>
                        <td class="py-2 pl-2 text-xs text-muted-foreground">
                            {{
                                comparison.global.trend
                                    ? TREND_LABELS[comparison.global.trend]
                                    : ''
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <ul class="list-disc space-y-1 pl-5 text-xs text-muted-foreground">
            <li v-for="c in comparison.caveats" :key="c">{{ c }}</li>
        </ul>
    </div>
</template>
