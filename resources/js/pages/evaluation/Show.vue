<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ComparisonTable from '@/components/evaluation/ComparisonTable.vue';
import ValidityNotice from '@/components/evaluation/ValidityNotice.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { index as evaluationIndex, review } from '@/routes/evaluation';
import type {
    EvaluationComparison,
    EvaluationSummary,
} from '@/types/evaluation';
import { SCORING_LABELS, SOURCE_LABELS } from '@/types/evaluation';

type Details = {
    module_id?: string;
    band?: { key: string; label: string } | null;
    scoreLow?: number;
    scoreHigh?: number;
    n?: number;
    correct?: number;
    accuracy?: number;
    fluency?: number;
    flexibility?: number;
    originality?: number;
    [k: string]: unknown;
};

const props = defineProps<{
    attempt: EvaluationSummary & {
        conditions: Record<string, unknown>;
        mismatches: unknown[];
        analysis: {
            strengths?: string[];
            weaknesses?: string[];
            caveats?: string[];
            observations?: Record<string, string[]>;
        } | null;
        reviewable: boolean;
    };
    results: {
        module: string | null;
        label: string;
        score: number | null;
        details: Details;
    }[];
    comparison: EvaluationComparison | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Evaluación Cognitiva', href: evaluationIndex() },
            { title: 'Resultado', href: '#' },
        ],
    },
});

const fmt = (v: number | null | undefined) =>
    v === null || v === undefined
        ? '—'
        : String(Math.round(v * 10) / 10).replace('.', ',');
const labelOf = (id: string) =>
    props.results.find((r) => r.module === id)?.label ?? id;
const scored = computed(() => props.results.filter((r) => r.score !== null));
const descriptive = computed(() =>
    props.results.filter((r) => r.score === null),
);
const clamp = (v: number) => Math.max(0, Math.min(100, v));
</script>

<template>
    <Head title="Resultado de la Evaluación Cognitiva" />
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
        <div class="space-y-2">
            <h1 class="text-2xl font-semibold">
                Evaluación Cognitiva · {{ attempt.date }} · Forma
                {{ attempt.form ?? '?' }}
            </h1>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="text-muted-foreground">{{
                    SOURCE_LABELS[attempt.source] ?? attempt.source
                }}</span>
                <Badge
                    v-if="attempt.scoring_status"
                    :variant="
                        attempt.scoring_status === 'mismatch'
                            ? 'destructive'
                            : 'secondary'
                    "
                    data-test="scoring-status"
                    >{{
                        SCORING_LABELS[attempt.scoring_status] ??
                        attempt.scoring_status
                    }}</Badge
                >
                <span
                    v-if="attempt.engine_version"
                    class="text-muted-foreground"
                    >motor {{ attempt.engine_version }}</span
                >
            </div>
            <ValidityNotice />
        </div>

        <div
            v-if="attempt.scoring_status === 'mismatch'"
            class="rounded-md border border-destructive/40 p-3 text-sm"
            role="note"
        >
            Al volver a puntuar las respuestas en el servidor, algunos
            resultados no coincidían con los del dispositivo ({{
                attempt.mismatches.length
            }}
            diferencias). Se guardan los del servidor.
        </div>
        <div
            v-else-if="attempt.scoring_status === 'client_scored'"
            class="rounded-md border p-3 text-sm text-muted-foreground"
            role="note"
        >
            Esta evaluación no se pudo verificar en el servidor: las
            puntuaciones son las calculadas en el dispositivo.
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="text-base"
                    >Índice global experimental</CardTitle
                >
                <CardDescription
                    >Media de los módulos completados (sin creatividad). Escala
                    0–100 propia de esta prueba.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <p
                    class="text-3xl font-semibold tabular-nums"
                    data-test="global-index"
                >
                    {{ fmt(attempt.global_index) }}
                    <span
                        v-if="attempt.global_index_se"
                        class="text-base font-normal text-muted-foreground"
                        >± {{ fmt(attempt.global_index_se) }}</span
                    >
                </p>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Por módulo</CardTitle>
                <CardDescription
                    >La barra fina indica el intervalo probable de la
                    puntuación: diferencias dentro de él no son
                    interpretables.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <ul class="space-y-3">
                    <li v-for="r in scored" :key="r.module ?? r.label">
                        <div
                            class="flex flex-wrap items-baseline justify-between gap-x-2 text-sm"
                        >
                            <span class="font-medium">{{ r.label }}</span>
                            <span class="tabular-nums">
                                {{ fmt(r.score) }}
                                <span
                                    v-if="r.details.band"
                                    class="text-xs text-muted-foreground"
                                    >· {{ r.details.band.label }}</span
                                >
                            </span>
                        </div>
                        <div
                            class="relative mt-1 h-2 rounded-full bg-muted"
                            role="img"
                            :aria-label="`${r.label}: ${fmt(r.score)} de 100`"
                        >
                            <div
                                class="absolute inset-y-0 left-0 rounded-full bg-primary/80"
                                :style="{ width: `${clamp(r.score ?? 0)}%` }"
                            />
                            <div
                                v-if="
                                    r.details.scoreLow != null &&
                                    r.details.scoreHigh != null
                                "
                                class="absolute -bottom-1 h-0.5 bg-foreground/50"
                                :style="{
                                    left: `${clamp(r.details.scoreLow)}%`,
                                    width: `${clamp(r.details.scoreHigh) - clamp(r.details.scoreLow)}%`,
                                }"
                            />
                        </div>
                        <ul
                            v-if="
                                r.module &&
                                attempt.analysis?.observations?.[r.module]
                                    ?.length
                            "
                            class="mt-2 list-disc space-y-0.5 pl-5 text-xs text-muted-foreground"
                        >
                            <li
                                v-for="o in attempt.analysis.observations[
                                    r.module
                                ]"
                                :key="o"
                            >
                                {{ o }}
                            </li>
                        </ul>
                    </li>
                </ul>
                <div v-if="descriptive.length" class="mt-6 space-y-2">
                    <h3 class="text-sm font-medium">
                        Resultados descriptivos (fuera del índice)
                    </h3>
                    <div
                        v-for="r in descriptive"
                        :key="r.label"
                        class="text-sm"
                    >
                        <p class="font-medium">{{ r.label }}</p>
                        <p class="text-muted-foreground">
                            Fluidez {{ r.details.fluency ?? '—' }} ·
                            flexibilidad {{ r.details.flexibility ?? '—' }} ·
                            ideas poco frecuentes
                            {{ r.details.originality ?? '—' }}. La puntuación
                            automática de la creatividad es aproximada.
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card
            v-if="
                attempt.analysis &&
                (attempt.analysis.strengths?.length ||
                    attempt.analysis.weaknesses?.length)
            "
        >
            <CardHeader>
                <CardTitle class="text-base">Puntos relativos</CardTitle>
                <CardDescription
                    >Comparados con tu propia media en esta evaluación. Los
                    módulos más bajos se proponen como foco suave en el
                    entrenamiento durante unas semanas; tu nivel en el
                    entrenamiento no cambia.</CardDescription
                >
            </CardHeader>
            <CardContent class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <p class="font-medium">Más altos</p>
                    <p class="text-muted-foreground">
                        {{
                            attempt.analysis.strengths
                                ?.map(labelOf)
                                .join(', ') || '—'
                        }}
                    </p>
                </div>
                <div>
                    <p class="font-medium">Más bajos</p>
                    <p class="text-muted-foreground">
                        {{
                            attempt.analysis.weaknesses
                                ?.map(labelOf)
                                .join(', ') || '—'
                        }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <Card v-if="comparison">
            <CardHeader>
                <CardTitle class="text-base"
                    >Comparación con la evaluación anterior</CardTitle
                >
            </CardHeader>
            <CardContent
                ><ComparisonTable :comparison="comparison"
            /></CardContent>
        </Card>

        <Card v-if="attempt.analysis?.caveats?.length">
            <CardHeader>
                <CardTitle class="text-base"
                    >Cómo leer este resultado</CardTitle
                >
            </CardHeader>
            <CardContent>
                <ul
                    class="list-disc space-y-1 pl-5 text-sm text-muted-foreground"
                >
                    <li v-for="c in attempt.analysis.caveats" :key="c">
                        {{ c }}
                    </li>
                </ul>
            </CardContent>
        </Card>

        <div class="flex flex-wrap gap-2">
            <Button v-if="attempt.reviewable" as-child
                ><Link
                    :href="review(attempt.uuid)"
                    data-test="evaluation-review"
                    >Revisar respuestas</Link
                ></Button
            >
            <Button variant="outline" as-child
                ><Link :href="evaluationIndex()">Volver</Link></Button
            >
        </div>
    </div>
</template>
