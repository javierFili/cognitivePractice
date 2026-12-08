<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import ExerciseRenderer from '@/components/exercises/ExerciseRenderer.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { emptyResponse, isAnswerable } from '@/lib/exerciseResponse';
import { HttpError, NetworkError, postJson, uuid } from '@/lib/http';
import { formatDate } from '@/lib/labels';
import { index as assessmentsIndex } from '@/routes/assessments';
import { answer, finish } from '@/routes/assessments/attempts';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

type Item = {
    item_id: number;
    index: number;
    section: string;
    answered: boolean;
    exercise: PublicExercise;
};
type Report = {
    title: string;
    disclaimer: string;
    overall: number | null;
    conditions: Record<string, unknown> | null;
    completed_at: string | null;
    results: {
        section: string;
        normalized: number;
        theta: number | null;
        theta_se: number | null;
        details: { answered: number; items: number };
    }[];
    items: {
        section: string;
        prompt: string;
        answered: boolean;
        score: number;
        is_correct: boolean | null;
        explanation: string | null;
    }[];
    comparison: {
        label: string;
        date: string;
        note: string;
        rows: {
            skill: string;
            before: number | null;
            after: number;
            delta_theta: number | null;
            interval: [number, number] | null;
            clear: boolean;
        }[];
    } | null;
};

const props = defineProps<{
    attempt: {
        uuid: string;
        status: string;
        title: string;
        kind: string;
        minutes: number | null;
        started_at: string;
    };
    items: Item[];
    report: Report | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Revisiones', href: assessmentsIndex() },
            { title: 'Evaluación', href: '#' },
        ],
    },
});

const answered = ref(
    new Set(props.items.filter((i) => i.answered).map((i) => i.item_id)),
);
const index = ref(
    Math.max(
        0,
        props.items.findIndex((i) => !i.answered),
    ),
);
const current = computed(() => props.items[index.value]);
const response = ref<ExerciseResponse>(
    current.value ? emptyResponse(current.value.exercise) : {},
);
const saving = ref(false);
let shownAt = performance.now();

// D10: tab switches and hidden time are recorded as conditions of the attempt (context, not a penalty).
const tabSwitches = ref(0);
let hiddenMs = 0;
let hiddenSince: number | null = null;
function onVisibility() {
    if (document.visibilityState === 'hidden') {
        tabSwitches.value += 1;
        hiddenSince = performance.now();
    } else if (hiddenSince !== null) {
        hiddenMs += performance.now() - hiddenSince;
        hiddenSince = null;
    }
}
onMounted(
    () =>
        props.attempt.status === 'in_progress' &&
        document.addEventListener('visibilitychange', onVisibility),
);
onBeforeUnmount(() =>
    document.removeEventListener('visibilitychange', onVisibility),
);

function goTo(i: number) {
    index.value = i;
    response.value = emptyResponse(props.items[i].exercise);
    shownAt = performance.now();
}

async function save() {
    if (!current.value) return;
    saving.value = true;
    try {
        await postJson(
            answer({ attempt: props.attempt.uuid, item: current.value.item_id })
                .url,
            {
                attempt_uuid: uuid(),
                response: response.value,
                client_ms: Math.round(performance.now() - shownAt),
            },
        );
        answered.value.add(current.value.item_id);
        const next = props.items.findIndex(
            (i) => !answered.value.has(i.item_id),
        );
        if (next >= 0) goTo(next);
    } catch (e) {
        if (e instanceof NetworkError)
            toast.error(
                'Sin conexión. Las evaluaciones necesitan conexión para guardar cada respuesta.',
            );
        else if (e instanceof HttpError) {
            toast.error(e.message);
            if (e.status === 409) answered.value.add(current.value.item_id);
        }
    } finally {
        saving.value = false;
    }
}

function finishNow() {
    const missing = props.items.length - answered.value.size;
    if (
        missing > 0 &&
        !confirm(
            `Quedan ${missing} preguntas sin responder; contarán como 0. ¿Terminar?`,
        )
    )
        return;
    router.post(finish(props.attempt.uuid).url, {
        tab_switches: tabSwitches.value,
        hidden_seconds: Math.round(hiddenMs / 1000),
    });
}
const allDone = computed(() => answered.value.size === props.items.length);
</script>

<template>
    <Head :title="attempt.title" />
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-5 p-4">
        <h1 class="text-2xl font-semibold">{{ attempt.title }}</h1>

        <template v-if="attempt.status === 'in_progress'">
            <div class="flex flex-wrap gap-1" aria-label="Preguntas">
                <button
                    v-for="(it, i) in items"
                    :key="it.item_id"
                    type="button"
                    class="size-8 rounded-md border text-xs"
                    :class="[
                        answered.has(it.item_id)
                            ? 'bg-muted text-muted-foreground'
                            : '',
                        i === index ? 'ring-2 ring-primary' : '',
                    ]"
                    :disabled="answered.has(it.item_id)"
                    :aria-label="`Pregunta ${i + 1}${answered.has(it.item_id) ? ' (respondida)' : ''}`"
                    @click="goTo(i)"
                >
                    {{ i + 1 }}
                </button>
            </div>

            <div
                v-if="current && !answered.has(current.item_id)"
                class="space-y-4"
            >
                <p class="text-xs text-muted-foreground">
                    Sección: {{ current.section }} · Pregunta {{ index + 1 }} de
                    {{ items.length }}
                </p>
                <ExerciseRenderer
                    v-model="response"
                    :exercise="current.exercise"
                />
                <Button
                    :disabled="
                        saving || !isAnswerable(current.exercise, response)
                    "
                    data-test="save-answer"
                    @click="save"
                    >Guardar y seguir</Button
                >
            </div>
            <Card v-if="allDone">
                <CardHeader
                    ><CardTitle class="text-base"
                        >Has respondido todas las preguntas</CardTitle
                    ></CardHeader
                >
                <CardContent
                    ><Button data-test="finish-assessment" @click="finishNow"
                        >Terminar y ver resultados</Button
                    ></CardContent
                >
            </Card>
            <Button v-else variant="ghost" class="self-start" @click="finishNow"
                >Terminar ahora</Button
            >
        </template>

        <template v-else-if="report">
            <Card>
                <CardHeader>
                    <CardTitle
                        >Resultado: {{ report.overall ?? '—' }}/100</CardTitle
                    >
                    <CardDescription
                        >{{ report.disclaimer }} ·
                        {{ formatDate(report.completed_at) }}</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <ul class="space-y-2 text-sm">
                        <li
                            v-for="r in report.results"
                            :key="r.section"
                            class="space-y-1"
                        >
                            <div class="flex justify-between">
                                <span>{{ r.section }}</span>
                                <span class="tabular-nums">
                                    {{ Math.round(r.normalized) }}/100 ·
                                    {{ r.details.answered }}/{{
                                        r.details.items
                                    }}
                                    <span
                                        v-if="r.theta !== null"
                                        class="text-xs text-muted-foreground"
                                        title="Estimación ajustada por dificultad (θ ± error típico)"
                                        >· θ {{ r.theta.toFixed(2) }} ±
                                        {{ r.theta_se?.toFixed(2) }}</span
                                    >
                                </span>
                            </div>
                            <div class="h-1.5 rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full bg-primary"
                                    :style="{ width: `${r.normalized}%` }"
                                />
                            </div>
                        </li>
                    </ul>
                    <p
                        v-if="
                            report.conditions &&
                            Object.keys(report.conditions).length > 1
                        "
                        class="mt-4 text-xs text-muted-foreground"
                    >
                        Condiciones:
                        <template v-for="(v, k) in report.conditions" :key="k"
                            ><template v-if="k !== 'timezone'"
                                >{{ k }}: {{ v }} ·
                            </template></template
                        >
                    </p>
                </CardContent>
            </Card>

            <Card v-if="report.comparison">
                <CardHeader
                    ><CardTitle class="text-base"
                        >Comparación con {{ report.comparison.label }} ({{
                            formatDate(report.comparison.date)
                        }})</CardTitle
                    ><CardDescription>{{
                        report.comparison.note
                    }}</CardDescription></CardHeader
                >
                <CardContent>
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs text-muted-foreground">
                            <tr>
                                <th class="py-1">Sección</th>
                                <th>Antes</th>
                                <th>Ahora</th>
                                <th>Δθ (80 %)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="r in report.comparison.rows"
                                :key="r.skill"
                                class="border-t"
                            >
                                <td class="py-1">{{ r.skill }}</td>
                                <td>{{ r.before ?? '—' }}</td>
                                <td>{{ r.after }}</td>
                                <td class="tabular-nums">
                                    <template v-if="r.delta_theta !== null">
                                        <span
                                            :class="
                                                r.clear
                                                    ? 'font-medium'
                                                    : 'text-muted-foreground'
                                            "
                                            >{{ r.delta_theta > 0 ? '+' : ''
                                            }}{{
                                                r.delta_theta.toFixed(2)
                                            }}</span
                                        >
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            [{{ r.interval?.[0] }},
                                            {{ r.interval?.[1] }}]</span
                                        >
                                        <span class="text-xs">
                                            {{
                                                r.clear
                                                    ? '· claro'
                                                    : '· no concluyente'
                                            }}</span
                                        >
                                    </template>
                                    <template v-else>—</template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            <div class="space-y-2">
                <h2 class="font-semibold">Revisión</h2>
                <details
                    v-for="(it, i) in report.items"
                    :key="i"
                    class="rounded-lg border p-3 text-sm"
                >
                    <summary class="cursor-pointer">
                        <span
                            :class="
                                it.is_correct
                                    ? 'text-success'
                                    : 'text-destructive'
                            "
                            >{{
                                it.is_correct ? '✓' : it.answered ? '✗' : '○'
                            }}</span
                        >
                        {{ it.section }} —
                        {{
                            it.prompt.length > 100
                                ? it.prompt.slice(0, 100) + '…'
                                : it.prompt
                        }}
                    </summary>
                    <p class="mt-2 whitespace-pre-line text-muted-foreground">
                        {{ it.explanation }}
                    </p>
                </details>
            </div>
            <Button variant="outline" as-child class="self-start"
                ><Link :href="assessmentsIndex()">Volver</Link></Button
            >
        </template>
    </div>
</template>
