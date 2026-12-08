<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { ASSESSMENT_KIND_LABELS, formatDateTime } from '@/lib/labels';
import { index as assessmentsIndex, start } from '@/routes/assessments';
import { index as evaluationIndex } from '@/routes/evaluation';
import { show as attemptShow } from '@/routes/assessments/attempts';

type Available = {
    code: string;
    title: string;
    kind: string;
    description: string | null;
    minutes: number | null;
    sections: number | null;
    completed: number;
    due: boolean;
    last: { uuid: string; status: string; date: string } | null;
};
type HistoryRow = {
    uuid: string;
    title: string;
    kind: string;
    status: string;
    started_at: string;
    completed_at: string | null;
    overall: number | null;
    conditions: Record<string, unknown> | null;
};

defineProps<{
    available: Available[];
    history: HistoryRow[];
    trainingDay: number;
}>();
defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Revisiones', href: assessmentsIndex() }],
    },
});

const chosen = ref<Available | null>(null);
const form = useForm({
    sleep_hours: '' as string | number,
    energy: '' as string | number,
    stress: '' as string | number,
    distractions: '',
    device: '',
    notes: '',
});
function open(a: Available) {
    if (a.last?.status === 'in_progress' || !a.due) return;
    chosen.value = a;
}
function begin() {
    if (!chosen.value) return;
    form.transform((d) =>
        Object.fromEntries(Object.entries(d).filter(([, v]) => v !== '')),
    ).submit(start(chosen.value.code));
}
const input =
    'h-9 w-full rounded-md border bg-transparent px-2 text-sm dark:bg-input/30';
</script>

<template>
    <Head title="Revisiones del entrenamiento" />
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-semibold">Revisiones del entrenamiento</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Puntuaciones internas (0–100) de las habilidades entrenadas
                aquí. No son CI, percentiles ni diagnósticos. Durante la
                evaluación no verás si aciertas; la corrección aparece al
                terminar.
            </p>
            <p v-if="trainingDay" class="mt-1 text-xs text-muted-foreground">
                Día {{ trainingDay }} de entrenamiento. Las evaluaciones de los
                días 30, 60 y 90 usan formas paralelas (mismas familias, datos
                distintos).
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <Card v-for="a in available" :key="a.code">
                <CardHeader>
                    <CardTitle class="text-base">{{ a.title }}</CardTitle>
                    <CardDescription>
                        {{ ASSESSMENT_KIND_LABELS[a.kind] }} ·
                        <template v-if="a.sections"
                            >{{ a.sections }} secciones</template
                        ><template v-else>se prepara al empezar</template> · ~{{
                            a.minutes
                        }}
                        min<template v-if="a.completed"> · hecha</template>
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-3">
                    <p class="text-sm text-muted-foreground">
                        {{ a.description }}
                    </p>
                    <Button v-if="a.last?.status === 'in_progress'" as-child
                        ><Link :href="attemptShow(a.last.uuid)"
                            >Continuar</Link
                        ></Button
                    >
                    <Button
                        v-else-if="a.completed && a.kind === 'weekly'"
                        variant="outline"
                        disabled
                        >Hecha esta semana</Button
                    >
                    <Button
                        v-else
                        variant="outline"
                        :disabled="!a.due"
                        :data-test="`start-${a.code}`"
                        @click="open(a)"
                        >{{ a.due ? 'Empezar' : 'Aún no toca' }}</Button
                    >
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Evaluación Cognitiva</CardTitle>
                <CardDescription
                    >El test de 12 módulos (formas A y B) es un módulo aparte:
                    observa tu rendimiento en tareas fijas y nunca se mezcla con
                    estas revisiones del entrenamiento.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <Button variant="outline" size="sm" as-child
                    ><Link :href="evaluationIndex()"
                        >Ir a la Evaluación Cognitiva</Link
                    ></Button
                >
            </CardContent>
        </Card>

        <Card>
            <CardHeader
                ><CardTitle class="text-base">Historial</CardTitle></CardHeader
            >
            <CardContent>
                <p v-if="!history.length" class="text-sm text-muted-foreground">
                    Aún no has hecho ninguna evaluación.
                </p>
                <ul v-else class="divide-y text-sm">
                    <li
                        v-for="h in history"
                        :key="h.uuid"
                        class="flex flex-wrap justify-between gap-2 py-2"
                    >
                        <Link
                            :href="attemptShow(h.uuid)"
                            class="hover:underline"
                            >{{ h.title }}</Link
                        >
                        <span class="text-muted-foreground"
                            >{{
                                formatDateTime(h.completed_at ?? h.started_at)
                            }}
                            ·
                            {{
                                h.status === 'completed'
                                    ? `${h.overall ?? '—'}/100`
                                    : 'En curso'
                            }}</span
                        >
                    </li>
                </ul>
            </CardContent>
        </Card>

        <Dialog
            :open="!!chosen"
            @update:open="(v: boolean) => !v && (chosen = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ chosen?.title }}</DialogTitle>
                    <DialogDescription
                        >Registrar las condiciones ayuda a interpretar el
                        resultado (sueño, energía, distracciones). Todo es
                        opcional.</DialogDescription
                    >
                </DialogHeader>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="grid gap-1 text-sm"
                        >Horas de sueño<input
                            v-model="form.sleep_hours"
                            type="number"
                            min="0"
                            max="16"
                            step="0.5"
                            :class="input"
                    /></label>
                    <label class="grid gap-1 text-sm"
                        >Energía (1–5)<select
                            v-model="form.energy"
                            :class="input"
                        >
                            <option value="">—</option>
                            <option v-for="n in 5" :key="n" :value="n">
                                {{ n }}
                            </option>
                        </select></label
                    >
                    <label class="grid gap-1 text-sm"
                        >Estrés (1–5)<select
                            v-model="form.stress"
                            :class="input"
                        >
                            <option value="">—</option>
                            <option v-for="n in 5" :key="n" :value="n">
                                {{ n }}
                            </option>
                        </select></label
                    >
                    <label class="grid gap-1 text-sm"
                        >Distracciones<select
                            v-model="form.distractions"
                            :class="input"
                        >
                            <option value="">—</option>
                            <option value="none">Ninguna</option>
                            <option value="some">Algunas</option>
                            <option value="many">Muchas</option>
                        </select></label
                    >
                    <label class="grid gap-1 text-sm"
                        >Dispositivo<select
                            v-model="form.device"
                            :class="input"
                        >
                            <option value="">—</option>
                            <option value="desktop">Ordenador de mesa</option>
                            <option value="laptop">Portátil</option>
                            <option value="tablet">Tableta</option>
                            <option value="mobile">Móvil</option>
                        </select></label
                    >
                    <label class="grid gap-1 text-sm sm:col-span-2"
                        >Notas<textarea
                            v-model="form.notes"
                            rows="2"
                            maxlength="500"
                            class="rounded-md border bg-transparent px-2 py-1 text-sm"
                        />
                    </label>
                </div>
                <DialogFooter>
                    <Button variant="ghost" @click="chosen = null"
                        >Cancelar</Button
                    >
                    <Button
                        :disabled="form.processing"
                        data-test="confirm-start"
                        @click="begin"
                        >Empezar evaluación</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
