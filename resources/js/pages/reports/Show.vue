<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Bot, Printer } from '@lucide/vue';
import { computed, ref } from 'vue';
import AiMessage from '@/components/ai/AiMessage.vue';
import { Button } from '@/components/ui/button';
import { formatDay, percent } from '@/lib/labels';
import {
    index as reportsIndex,
    narrative as narrativeRoute,
} from '@/routes/reports';

type SkillChange = {
    skill: string;
    domain: string | null;
    before: number;
    after: number;
    delta: number;
    events: number;
};
type ReportData = {
    attempts: number;
    graded: number;
    correct: number;
    accuracy: number | null;
    avg_score: number | null;
    hints_used: number;
    offline_attempts: number;
    sessions_completed: number;
    sessions_abandoned: number;
    active_minutes: number;
    active_days: number;
    by_domain: { domain: string; attempts: number; accuracy: number }[];
    mistakes: Record<string, number>;
    previous: {
        attempts: number;
        accuracy: number | null;
        active_minutes: number;
        sessions_completed: number;
    };
    skill_changes: SkillChange[];
    top_gains: SkillChange[];
    top_drops: SkillChange[];
    weakest_skills: { skill: string; mastery: number }[];
    streak: number;
    reviews_due: number;
    recommendations: string[];
    period: { start: string; end: string; timezone: string };
};

const props = defineProps<{
    report: {
        uuid: string;
        period_start: string;
        period_end: string;
        data: ReportData;
        narrative: string | null;
    };
    narrativeAvailable: boolean;
}>();
defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Informes', href: reportsIndex() },
            { title: 'Informe', href: '#' },
        ],
    },
});

const d = computed(() => props.report.data);
const pts = (v: number) => `${v > 0 ? '+' : ''}${Math.round(v * 100)} pts`;
const accuracyDelta = computed(() =>
    d.value.accuracy !== null && d.value.previous.accuracy !== null
        ? d.value.accuracy - d.value.previous.accuracy
        : null,
);
const tiles = computed(() => [
    {
        label: 'Ejercicios',
        value: String(d.value.attempts),
        prev: `semana anterior: ${d.value.previous.attempts}`,
    },
    {
        label: 'Precisión',
        value: percent(d.value.accuracy),
        prev:
            accuracyDelta.value === null
                ? `semana anterior: ${percent(d.value.previous.accuracy)}`
                : `${pts(accuracyDelta.value)} frente a la anterior`,
    },
    {
        label: 'Minutos activos',
        value: String(d.value.active_minutes),
        prev: `semana anterior: ${d.value.previous.active_minutes}`,
    },
    {
        label: 'Sesiones completadas',
        value: String(d.value.sessions_completed),
        prev: `semana anterior: ${d.value.previous.sessions_completed}`,
    },
    {
        label: 'Días activos',
        value: `${d.value.active_days} / 7`,
        prev: `racha actual: ${d.value.streak} días`,
    },
    {
        label: 'Pistas usadas',
        value: String(d.value.hints_used),
        prev: d.value.offline_attempts
            ? `${d.value.offline_attempts} respuestas sin conexión`
            : '',
    },
]);
const mistakes = computed(() => Object.entries(d.value.mistakes ?? {}));

const busy = ref(false);
const askNarrative = () => {
    busy.value = true;
    router.post(
        narrativeRoute(props.report.uuid).url,
        {},
        { preserveScroll: true, onFinish: () => (busy.value = false) },
    );
};
const print = () => window.print();
</script>

<template>
    <Head :title="`Informe ${formatDay(report.period_start)}`" />
    <article class="report mx-auto w-full max-w-4xl space-y-6 p-4">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm text-muted-foreground">
                    Informe semanal · COGNITIVE X
                </p>
                <h1 class="text-2xl font-semibold">
                    {{ formatDay(report.period_start) }} –
                    {{ formatDay(report.period_end) }}
                </h1>
            </div>
            <div class="flex gap-2 print:hidden">
                <Button
                    v-if="narrativeAvailable && !report.narrative"
                    variant="outline"
                    :disabled="busy"
                    @click="askNarrative"
                >
                    <Bot class="size-4" /> Resumen del tutor
                </Button>
                <Button
                    variant="outline"
                    data-test="print-report"
                    @click="print"
                    ><Printer class="size-4" /> Imprimir / PDF</Button
                >
            </div>
        </header>

        <section
            v-if="report.narrative"
            class="flex gap-2 rounded-xl border border-primary/30 bg-primary/5 p-4"
        >
            <Bot class="mt-0.5 size-4 shrink-0" />
            <div>
                <AiMessage :text="report.narrative" :notice="null" />
                <p class="mt-2 text-xs text-muted-foreground">
                    Redactado por IA a partir de las cifras de este informe.
                </p>
            </div>
        </section>

        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div
                v-for="t in tiles"
                :key="t.label"
                class="rounded-xl border p-4"
            >
                <p class="text-xs text-muted-foreground">{{ t.label }}</p>
                <p class="text-2xl font-semibold tabular-nums">{{ t.value }}</p>
                <p class="text-xs text-muted-foreground">{{ t.prev }}</p>
            </div>
        </section>

        <section v-if="d.by_domain.length" class="space-y-2">
            <h2 class="text-lg font-semibold">Por área</h2>
            <table class="w-full text-sm">
                <thead class="text-left text-muted-foreground">
                    <tr>
                        <th class="py-1">Área</th>
                        <th class="text-right">Ejercicios</th>
                        <th class="text-right">Precisión</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in d.by_domain"
                        :key="row.domain"
                        class="border-t"
                    >
                        <td class="py-1.5">{{ row.domain }}</td>
                        <td class="text-right tabular-nums">
                            {{ row.attempts }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ percent(row.accuracy) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section v-if="d.skill_changes.length" class="space-y-2">
            <h2 class="text-lg font-semibold">
                Cambios de dominio por habilidad
            </h2>
            <table class="w-full text-sm">
                <thead class="text-left text-muted-foreground">
                    <tr>
                        <th class="py-1">Habilidad</th>
                        <th class="text-right">Inicio</th>
                        <th class="text-right">Final</th>
                        <th class="text-right">Cambio</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="s in d.skill_changes"
                        :key="s.skill"
                        class="border-t"
                    >
                        <td class="py-1.5">
                            {{ s.skill }}
                            <span class="text-xs text-muted-foreground"
                                >· {{ s.domain }}</span
                            >
                        </td>
                        <td class="text-right tabular-nums">
                            {{ percent(s.before) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ percent(s.after) }}
                        </td>
                        <td class="text-right font-medium tabular-nums">
                            {{ pts(s.delta) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section v-if="mistakes.length" class="space-y-2">
            <h2 class="text-lg font-semibold">Errores más frecuentes</h2>
            <ul class="list-inside list-disc text-sm">
                <li v-for="[tag, count] in mistakes" :key="tag">
                    {{ tag.replaceAll('_', ' ') }} — {{ count }} vez/veces
                </li>
            </ul>
        </section>

        <section v-if="d.recommendations.length" class="space-y-2">
            <h2 class="text-lg font-semibold">Para la próxima semana</h2>
            <ul class="list-inside list-disc text-sm">
                <li v-for="r in d.recommendations" :key="r">{{ r }}</li>
            </ul>
        </section>

        <footer class="text-xs text-muted-foreground">
            Zona horaria: {{ d.period.timezone }} · {{ d.graded }} respuestas
            corregidas, {{ d.sessions_abandoned }} sesión(es) abandonada(s).
        </footer>
    </article>
</template>

<style scoped>
@media print {
    .report {
        max-width: none;
        padding: 0;
    }
}
</style>
