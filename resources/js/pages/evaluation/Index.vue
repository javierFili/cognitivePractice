<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ComparisonTable from '@/components/evaluation/ComparisonTable.vue';
import ValidityNotice from '@/components/evaluation/ValidityNotice.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    abandon,
    compare,
    importMethod,
    index as evaluationIndex,
    run as runRoute,
    show as showRoute,
    store,
} from '@/routes/evaluation';
import type {
    EvaluationComparison,
    EvaluationPolicy,
    EvaluationSummary,
} from '@/types/evaluation';
import { SCORING_LABELS, SOURCE_LABELS } from '@/types/evaluation';

const props = defineProps<{
    policy: EvaluationPolicy;
    active:
        | (EvaluationSummary & {
              saved_at: string | null;
              progress: { closed: number; total: number };
          })
        | null;
    history: EvaluationSummary[];
    series: {
        date: string | null;
        form: string | null;
        global: number | null;
        modules: Record<string, number | null>;
    }[];
    comparison: EvaluationComparison | null;
    modules: { id: string; label: string }[];
    engineVersion: string;
    verifierAvailable: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Evaluación Cognitiva', href: evaluationIndex() },
        ],
    },
});

const form = useForm({
    modules: props.modules.map((m) => m.id),
    acknowledge: false,
    acknowledge_early: false,
});
const importForm = useForm<{ file: File | null }>({ file: null });
const page = usePage();
const importErrors = computed(
    () =>
        (page.flash as { importErrors?: string[] } | undefined)?.importErrors ??
        [],
);
const fileInput = ref<HTMLInputElement | null>(null);

function start(): void {
    form.post(store().url);
}

function discard(): void {
    if (
        props.active &&
        window.confirm(
            '¿Descartar la evaluación en curso? Se perderán sus respuestas.',
        )
    ) {
        router.post(abandon(props.active.uuid).url);
    }
}

function upload(): void {
    importForm.post(importMethod().url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            importForm.reset();

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}

const fmt = (v: number | null | undefined) =>
    v === null || v === undefined
        ? '—'
        : String(Math.round(v * 10) / 10).replace('.', ',');
const seriesModules = computed(() =>
    props.modules.filter((m) =>
        props.series.some((s) => s.modules[m.id] != null),
    ),
);
</script>

<template>
    <Head title="Evaluación Cognitiva" />
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-semibold">Evaluación Cognitiva</h1>
            <div class="mt-1"><ValidityNotice /></div>
        </div>

        <Card v-if="active" data-test="evaluation-active">
            <CardHeader>
                <CardTitle class="text-base"
                    >Evaluación en curso · Forma {{ active.form }}</CardTitle
                >
                <CardDescription>
                    {{ active.progress.closed }} de
                    {{ active.progress.total }} módulos cerrados. El progreso se
                    guarda en este dispositivo y en el servidor.
                </CardDescription>
            </CardHeader>
            <CardContent class="flex flex-wrap gap-2">
                <Button as-child
                    ><Link
                        :href="runRoute(active.uuid)"
                        data-test="evaluation-continue"
                        >Continuar</Link
                    ></Button
                >
                <Button variant="outline" @click="discard">Descartar</Button>
            </CardContent>
        </Card>

        <Card v-else>
            <CardHeader>
                <CardTitle class="text-base"
                    >Nueva evaluación · Forma {{ policy.next_form }}</CardTitle
                >
                <CardDescription>
                    90–120 minutos en total; puedes pausar entre módulos.
                    <template v-if="policy.exposure">
                        Ya has hecho la Forma {{ policy.next_form }}
                        {{ policy.exposure }}
                        {{ policy.exposure === 1 ? 'vez' : 'veces' }}: los ítems
                        de banco se repetirán y la familiaridad eleva el
                        resultado.</template
                    >
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form class="space-y-4" @submit.prevent="start">
                    <div
                        v-if="policy.early"
                        class="rounded-md border border-amber-500/40 bg-amber-500/5 p-3 text-sm"
                        role="note"
                    >
                        {{ policy.early_reason }}
                        <label class="mt-2 flex items-start gap-2">
                            <input
                                v-model="form.acknowledge_early"
                                type="checkbox"
                                class="mt-1 size-4 accent-primary"
                                name="acknowledge_early"
                            />
                            <span
                                >Entiendo el aviso y quiero hacerla ahora.</span
                            >
                        </label>
                        <InputError :message="form.errors.acknowledge_early" />
                    </div>

                    <fieldset>
                        <legend class="text-sm font-medium">Módulos</legend>
                        <p class="text-xs text-muted-foreground">
                            Para un índice global completo hacen falta al menos
                            10 módulos. Recomendado: todos.
                        </p>
                        <div class="mt-2 grid gap-1 sm:grid-cols-2">
                            <label
                                v-for="m in modules"
                                :key="m.id"
                                class="flex min-h-9 items-center gap-2 text-sm"
                            >
                                <input
                                    v-model="form.modules"
                                    type="checkbox"
                                    class="size-4 accent-primary"
                                    :value="m.id"
                                />
                                {{ m.label }}
                                <small
                                    v-if="m.id === 'creativity'"
                                    class="text-muted-foreground"
                                    >(fuera del índice)</small
                                >
                            </label>
                        </div>
                        <InputError :message="form.errors.modules" />
                    </fieldset>

                    <details class="text-sm">
                        <summary class="cursor-pointer font-medium">
                            Instrucciones
                        </summary>
                        <ul
                            class="mt-2 list-disc space-y-1 pl-5 text-muted-foreground"
                        >
                            <li>
                                Si sales de un ejercicio que ya has visto
                                (pausa, recarga, cambio de pantalla, pestaña
                                oculta más de 1 minuto), ese ejercicio no puntúa
                                y se sustituye por otro equivalente.
                            </li>
                            <li>
                                Sin calculadora. Papel permitido salvo en
                                memoria de trabajo y memoria visual.
                            </li>
                            <li>
                                Lugar tranquilo y, si puedes, el mismo
                                dispositivo en futuras evaluaciones (preferible
                                ordenador con teclado).
                            </li>
                            <li>
                                Sin ayuda externa: ni buscadores, ni IA, ni
                                otras personas.
                            </li>
                            <li>
                                Cada ejercicio tiene un tiempo recomendado y un
                                límite (el doble). Salvo en velocidad de
                                procesamiento, ir rápido no da puntos.
                            </li>
                            <li>
                                No se muestran soluciones durante la prueba y
                                una respuesta confirmada no puede cambiarse.
                            </li>
                            <li>
                                Si pierdes la conexión, puedes terminar: las
                                respuestas se envían al recuperarla.
                            </li>
                        </ul>
                    </details>

                    <label class="flex items-start gap-2 text-sm font-medium">
                        <input
                            v-model="form.acknowledge"
                            type="checkbox"
                            class="mt-1 size-4 accent-primary"
                            name="acknowledge"
                            data-test="evaluation-ack"
                        />
                        <span
                            >He leído las instrucciones y la haré sin ayuda
                            externa. Entiendo que el resultado es orientativo y
                            no es un CI ni un diagnóstico.</span
                        >
                    </label>
                    <InputError :message="form.errors.acknowledge" />

                    <Button
                        type="submit"
                        :disabled="
                            form.processing ||
                            !form.acknowledge ||
                            !form.modules.length
                        "
                        data-test="evaluation-start"
                        >Empezar · Forma {{ policy.next_form }}</Button
                    >
                </form>
            </CardContent>
        </Card>

        <Card v-if="comparison">
            <CardHeader>
                <CardTitle class="text-base">Última comparación</CardTitle>
            </CardHeader>
            <CardContent class="space-y-3"
                ><ComparisonTable :comparison="comparison" />
                <Button
                    v-if="history.length > 2"
                    variant="outline"
                    size="sm"
                    as-child
                    ><Link
                        :href="
                            compare({
                                query: {
                                    a: comparison.before.uuid,
                                    b: comparison.after.uuid,
                                },
                            })
                        "
                        >Comparar otras evaluaciones</Link
                    ></Button
                ></CardContent
            >
        </Card>

        <Card v-if="series.length >= 2 && seriesModules.length">
            <CardHeader>
                <CardTitle class="text-base">Evolución por módulo</CardTitle>
                <CardDescription
                    >Puntuación 0–100 en cada evaluación. Es una serie aparte de
                    los indicadores del entrenamiento.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <div
                    class="overflow-x-auto"
                    tabindex="0"
                    role="region"
                    aria-label="Historial de evaluaciones (desplazable)"
                >
                    <table class="w-full min-w-[22rem] text-sm">
                        <thead>
                            <tr
                                class="border-b text-left text-xs text-muted-foreground"
                            >
                                <th class="py-2 pr-2 font-medium">Módulo</th>
                                <th
                                    v-for="(s, i) in series"
                                    :key="i"
                                    class="px-2 py-2 text-right font-medium whitespace-nowrap"
                                >
                                    {{ s.date }} · {{ s.form ?? '?' }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="m in seriesModules"
                                :key="m.id"
                                class="border-b"
                            >
                                <td class="py-2 pr-2">{{ m.label }}</td>
                                <td
                                    v-for="(s, i) in series"
                                    :key="i"
                                    class="px-2 py-2 text-right tabular-nums"
                                >
                                    {{ fmt(s.modules[m.id]) }}
                                </td>
                            </tr>
                            <tr class="font-medium">
                                <td class="py-2 pr-2">Índice global</td>
                                <td
                                    v-for="(s, i) in series"
                                    :key="i"
                                    class="px-2 py-2 text-right tabular-nums"
                                >
                                    {{ fmt(s.global) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Historial</CardTitle>
            </CardHeader>
            <CardContent>
                <p v-if="!history.length" class="text-sm text-muted-foreground">
                    Aún no hay evaluaciones.
                </p>
                <ul v-else class="divide-y">
                    <li
                        v-for="h in history"
                        :key="h.uuid"
                        class="flex flex-wrap items-center gap-x-3 gap-y-1 py-3"
                    >
                        <Link
                            v-if="h.status !== 'in_progress'"
                            :href="showRoute(h.uuid)"
                            class="font-medium underline-offset-4 hover:underline"
                            >{{ h.date }} · Forma {{ h.form ?? '?' }}</Link
                        >
                        <span v-else class="font-medium"
                            >{{ h.date }} · Forma {{ h.form ?? '?' }}</span
                        >
                        <span class="text-sm text-muted-foreground">{{
                            SOURCE_LABELS[h.source] ?? h.source
                        }}</span>
                        <Badge
                            v-if="h.scoring_status"
                            :variant="
                                h.scoring_status === 'mismatch'
                                    ? 'destructive'
                                    : 'secondary'
                            "
                            >{{
                                SCORING_LABELS[h.scoring_status] ??
                                h.scoring_status
                            }}</Badge
                        >
                        <span class="ml-auto text-sm tabular-nums"
                            >Índice {{ fmt(h.global_index) }}</span
                        >
                    </li>
                </ul>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle class="text-base"
                    >Importar evaluaciones del test original</CardTitle
                >
                <CardDescription>
                    En el test original: Dashboard → «Exportar JSON». Sube aquí
                    ese archivo: cada evaluación se vuelve a puntuar con el
                    mismo motor y las repetidas se ignoran.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form
                    class="flex flex-col gap-3 sm:flex-row sm:items-center"
                    @submit.prevent="upload"
                >
                    <input
                        ref="fileInput"
                        type="file"
                        accept="application/json,.json"
                        class="max-w-full text-sm"
                        aria-label="Archivo JSON exportado del test"
                        data-test="evaluation-import-file"
                        @change="
                            importForm.file =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                    <Button
                        type="submit"
                        variant="outline"
                        :disabled="!importForm.file || importForm.processing"
                        >Importar</Button
                    >
                </form>
                <InputError class="mt-2" :message="importForm.errors.file" />
                <ul
                    v-if="importErrors.length"
                    class="mt-2 list-disc pl-5 text-xs text-destructive"
                >
                    <li v-for="e in importErrors" :key="e">{{ e }}</li>
                </ul>
            </CardContent>
        </Card>

        <p class="text-xs text-muted-foreground">
            Motor de la evaluación {{ engineVersion }}.
            <template v-if="verifierAvailable"
                >Las puntuaciones se verifican en el servidor con el mismo
                motor.</template
            ><template v-else
                >La verificación en el servidor no está disponible: las
                puntuaciones se calculan en el dispositivo.</template
            >
        </p>
    </div>
</template>
