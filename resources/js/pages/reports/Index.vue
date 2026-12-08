<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import EmptyState from '@/components/common/EmptyState.vue';
import { Button } from '@/components/ui/button';
import { formatDay, percent } from '@/lib/labels';
import { index as reportsIndex, show, store } from '@/routes/reports';

type ReportRow = {
    uuid: string;
    period_start: string;
    period_end: string;
    attempts: number;
    accuracy: number | null;
    active_minutes: number;
    has_narrative: boolean;
};

const props = defineProps<{
    reports: ReportRow[];
    lastWeek: string;
    currentWeek: string;
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Informes', href: reportsIndex() }] },
});

const form = useForm({ week: props.lastWeek });
const generate = (week: string) => {
    form.week = week;
    form.post(store().url, { preserveScroll: true });
};
</script>

<template>
    <Head title="Informes semanales" />
    <div class="mx-auto w-full max-w-4xl space-y-4 p-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">Informes semanales</h1>
                <p class="text-sm text-muted-foreground">
                    Se generan automáticamente cada lunes con lo que hiciste la
                    semana anterior. Solo incluyen datos reales de tus sesiones.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    variant="outline"
                    :disabled="form.processing"
                    data-test="generate-current"
                    @click="generate(currentWeek)"
                    >Semana en curso</Button
                >
                <Button
                    :disabled="form.processing"
                    data-test="generate-last"
                    @click="generate(lastWeek)"
                    >Generar semana pasada</Button
                >
            </div>
        </div>

        <EmptyState
            v-if="!reports.length"
            title="Todavía no hay informes"
            description="Cuando completes ejercicios durante una semana, aquí aparecerá su informe."
        />
        <ul v-else class="divide-y rounded-xl border">
            <li v-for="r in reports" :key="r.uuid">
                <Link
                    :href="show(r.uuid)"
                    class="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-muted/50"
                >
                    <span class="font-medium"
                        >{{ formatDay(r.period_start) }} –
                        {{ formatDay(r.period_end) }}</span
                    >
                    <span class="text-sm text-muted-foreground">
                        {{ r.attempts }} ejercicios · precisión
                        {{ percent(r.accuracy) }} · {{ r.active_minutes }} min
                        <template v-if="r.has_narrative">
                            · con resumen del tutor</template
                        >
                    </span>
                </Link>
            </li>
        </ul>
    </div>
</template>
