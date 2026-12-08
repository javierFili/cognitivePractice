<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CalendarRange, RefreshCw } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    BLOCK_LABELS,
    DAY_STATUS_LABELS,
    DAY_TYPE_LABELS,
    formatDate,
    percent,
} from '@/lib/labels';
import { edit as learningProfile } from '@/routes/learning-profile';
import { rebuild, show as programShow, store } from '@/routes/program';
import { reschedule } from '@/routes/program/days';

type Day = {
    id: number;
    day_number: number;
    date: string;
    phase: number;
    day_type: string;
    status: string;
    planned_minutes: number;
    rescheduled_to: string | null;
    focus: {
        blocks?: { block: string; minutes: number }[];
        assessment?: string;
    } | null;
    has_session: boolean;
};
type Goal = {
    id: number;
    scope: string;
    week_number: number | null;
    title: string;
    metric: string;
    target: number;
    current: number;
    status: string;
    due_on: string | null;
    skill: string | null;
};

const props = defineProps<{
    program: {
        name: string;
        day_number: number;
        length_days: number;
        phase: number;
        phase_name: string;
        adherence: number | null;
        completed_days: number;
        elapsed_training_days: number;
        missed_days: number;
        version: number;
        starts_on: string;
        finished: boolean;
    } | null;
    days: Day[];
    phases: Record<
        string,
        { name: string; from: number; to: number; goal: string }
    >;
    goals: Goal[];
    versions: {
        version: number;
        reason: string;
        from_day: number;
        created_at: string;
    }[];
    today: string;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Mi programa', href: programShow() }] },
});

const createForm = useForm({ starts_on: props.today });
const selected = ref<Day | null>(
    props.days.find((d) => d.date === props.today) ?? null,
);
const freeRestDays = computed(() =>
    props.days.filter(
        (d) =>
            d.day_type === 'rest' &&
            d.date >= props.today &&
            !props.days.some((o) => o.rescheduled_to === d.date),
    ),
);
const target = ref('');
const weeks = computed(() => {
    const out: Day[][] = [];
    props.days.forEach((d, i) => (out[Math.floor(i / 7)] ??= []).push(d));

    return out;
});
const currentWeek = computed(() =>
    Math.max(1, Math.ceil((props.program?.day_number ?? 1) / 7)),
);
const weekGoals = computed(() =>
    props.goals.filter(
        (g) => g.scope === 'weekly' && g.week_number === currentWeek.value,
    ),
);
const programGoals = computed(() =>
    props.goals.filter((g) => g.scope === 'program'),
);
const canReschedule = computed(
    () =>
        selected.value &&
        selected.value.day_type === 'training' &&
        selected.value.status === 'planned' &&
        selected.value.date < props.today,
);

function cellClass(d: Day) {
    if (d.date === props.today) return 'ring-2 ring-primary';
    return '';
}
function statusClass(d: Day) {
    if (d.status === 'completed') return 'bg-success/20 border-success/40';
    if (d.day_type === 'rest') return 'bg-muted/50 text-muted-foreground';
    if (d.day_type === 'assessment') return 'border-primary/50 bg-primary/10';
    if (d.status === 'rescheduled') return 'border-dashed';
    if (d.date < props.today) return 'border-destructive/40';
    return '';
}
function doRebuild() {
    if (
        confirm(
            'Se regenerará el calendario desde hoy con tus días de entrenamiento actuales. Los días pasados no cambian.',
        )
    ) {
        router.post(rebuild().url);
    }
}
function doReschedule() {
    if (!selected.value || !target.value) return;
    router.post(
        reschedule(selected.value.id).url,
        { date: target.value },
        { preserveScroll: true, onSuccess: () => (target.value = '') },
    );
}
</script>

<template>
    <Head title="Mi programa" />
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <h1 class="text-2xl font-semibold">Mi programa de 90 días</h1>

        <Card v-if="!program">
            <CardHeader>
                <CardTitle>Crea tu programa</CardTitle>
                <CardDescription>
                    90 días en tres fases (Fundamentos, Razonamiento,
                    Aplicación) con tus días de entrenamiento, un descanso
                    semanal y evaluaciones en los días 30, 60 y 90. Los días de
                    entrenamiento se toman de tu
                    <Link :href="learningProfile()" class="underline"
                        >perfil de aprendizaje</Link
                    >.
                </CardDescription>
            </CardHeader>
            <CardContent class="flex flex-wrap items-end gap-3">
                <div class="grid gap-1">
                    <label for="starts_on" class="text-sm font-medium"
                        >Fecha de inicio</label
                    >
                    <input
                        id="starts_on"
                        v-model="createForm.starts_on"
                        type="date"
                        :min="today"
                        class="h-9 rounded-md border bg-transparent px-3 text-sm"
                    />
                    <p
                        v-if="createForm.errors.starts_on"
                        class="text-sm text-destructive"
                    >
                        {{ createForm.errors.starts_on }}
                    </p>
                </div>
                <Button
                    :disabled="createForm.processing"
                    data-test="create-program"
                    @click="createForm.submit(store())"
                    ><CalendarRange class="size-4" /> Crear programa</Button
                >
            </CardContent>
        </Card>

        <template v-else>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <Card
                    ><CardContent class="pt-6"
                        ><p class="text-xs text-muted-foreground">Día</p>
                        <p class="text-2xl font-semibold">
                            {{ program.day_number }} / {{ program.length_days }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Desde {{ formatDate(program.starts_on) }}
                        </p></CardContent
                    ></Card
                >
                <Card
                    ><CardContent class="pt-6"
                        ><p class="text-xs text-muted-foreground">
                            Fase actual
                        </p>
                        <p class="text-2xl font-semibold">
                            {{ program.phase_name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ phases[program.phase]?.goal }}
                        </p></CardContent
                    ></Card
                >
                <Card
                    ><CardContent class="pt-6"
                        ><p class="text-xs text-muted-foreground">Adherencia</p>
                        <p class="text-2xl font-semibold">
                            {{ percent(program.adherence) }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ program.completed_days }} de
                            {{ program.elapsed_training_days }} días
                        </p></CardContent
                    ></Card
                >
                <Card
                    ><CardContent class="pt-6"
                        ><p class="text-xs text-muted-foreground">
                            Días sin hacer
                        </p>
                        <p class="text-2xl font-semibold">
                            {{ program.missed_days }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Puedes reprogramarlos a un descanso
                        </p></CardContent
                    ></Card
                >
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader class="flex-row items-center justify-between">
                        <CardTitle class="text-base">Calendario</CardTitle>
                        <Button variant="ghost" size="sm" @click="doRebuild">
                            <RefreshCw class="size-4" /> Aplicar cambios de
                            perfil
                        </Button>
                    </CardHeader>
                    <CardContent class="space-y-1">
                        <div
                            v-for="(week, w) in weeks"
                            :key="w"
                            class="grid grid-cols-7 gap-1"
                        >
                            <button
                                v-for="d in week"
                                :key="d.id"
                                type="button"
                                class="flex aspect-square flex-col items-center justify-center rounded-md border text-xs transition-colors hover:bg-accent"
                                :class="[
                                    statusClass(d),
                                    cellClass(d),
                                    selected?.id === d.id
                                        ? 'outline-2 outline-foreground'
                                        : '',
                                ]"
                                :aria-label="`Día ${d.day_number}, ${formatDate(d.date)}: ${DAY_TYPE_LABELS[d.day_type]}, ${DAY_STATUS_LABELS[d.status]}`"
                                @click="selected = d"
                            >
                                <span class="font-semibold">{{
                                    d.day_number
                                }}</span>
                                <span class="hidden text-[10px] sm:block"
                                    >{{ d.date.slice(8) }}/{{
                                        d.date.slice(5, 7)
                                    }}</span
                                >
                            </button>
                        </div>
                        <p class="pt-2 text-xs text-muted-foreground">
                            Verde: completado · gris: descanso · azul:
                            evaluación · borde rojo: día pasado sin hacer ·
                            discontinuo: reprogramado.
                        </p>
                    </CardContent>
                </Card>

                <div class="space-y-6">
                    <Card v-if="selected">
                        <CardHeader>
                            <CardTitle class="text-base"
                                >Día {{ selected.day_number }} ·
                                {{ formatDate(selected.date) }}</CardTitle
                            >
                            <CardDescription
                                >{{ DAY_TYPE_LABELS[selected.day_type] }} ·
                                {{ DAY_STATUS_LABELS[selected.status] }} · fase
                                {{
                                    phases[selected.phase]?.name
                                }}</CardDescription
                            >
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <ul
                                v-if="selected.focus?.blocks?.length"
                                class="space-y-1"
                            >
                                <li
                                    v-for="b in selected.focus.blocks"
                                    :key="b.block"
                                    class="flex justify-between"
                                >
                                    <span>{{
                                        BLOCK_LABELS[b.block] ?? b.block
                                    }}</span
                                    ><span class="text-muted-foreground"
                                        >{{ b.minutes }} min</span
                                    >
                                </li>
                            </ul>
                            <p v-if="selected.rescheduled_to">
                                Movido al
                                {{ formatDate(selected.rescheduled_to) }}.
                            </p>
                            <div
                                v-if="canReschedule"
                                class="space-y-2 border-t pt-3"
                            >
                                <label for="target" class="font-medium"
                                    >Reprogramar a un día de descanso</label
                                >
                                <select
                                    id="target"
                                    v-model="target"
                                    class="h-9 w-full rounded-md border bg-transparent px-2"
                                >
                                    <option value="">Elige un día…</option>
                                    <option
                                        v-for="r in freeRestDays"
                                        :key="r.id"
                                        :value="r.date"
                                    >
                                        {{ formatDate(r.date) }} (día
                                        {{ r.day_number }})
                                    </option>
                                </select>
                                <Button
                                    size="sm"
                                    :disabled="!target"
                                    @click="doReschedule"
                                    >Reprogramar</Button
                                >
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader
                            ><CardTitle class="text-base"
                                >Objetivos de la semana
                                {{ currentWeek }}</CardTitle
                            ></CardHeader
                        >
                        <CardContent class="space-y-3 text-sm">
                            <p
                                v-if="!weekGoals.length"
                                class="text-muted-foreground"
                            >
                                Sin objetivos para esta semana.
                            </p>
                            <div v-for="g in weekGoals" :key="g.id">
                                <div class="flex justify-between">
                                    <span>{{ g.title }}</span
                                    ><span class="tabular-nums"
                                        >{{ Math.round(g.current) }}/{{
                                            Math.round(g.target)
                                        }}</span
                                    >
                                </div>
                                <div class="mt-1 h-1.5 rounded-full bg-muted">
                                    <div
                                        class="h-full rounded-full bg-primary"
                                        :style="{
                                            width: `${Math.min(100, (g.current / g.target) * 100)}%`,
                                        }"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader
                            ><CardTitle class="text-base"
                                >Objetivos del programa</CardTitle
                            ></CardHeader
                        >
                        <CardContent class="space-y-3 text-sm">
                            <div v-for="g in programGoals" :key="g.id">
                                <div class="flex justify-between">
                                    <span>{{ g.title }}</span
                                    ><span class="tabular-nums"
                                        >{{ Math.round(g.current) }}/{{
                                            Math.round(g.target)
                                        }}</span
                                    >
                                </div>
                                <div class="mt-1 h-1.5 rounded-full bg-muted">
                                    <div
                                        class="h-full rounded-full bg-primary"
                                        :style="{
                                            width: `${Math.min(100, (g.current / g.target) * 100)}%`,
                                        }"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card v-if="versions.length > 1">
                        <CardHeader
                            ><CardTitle class="text-base"
                                >Versiones del programa</CardTitle
                            ></CardHeader
                        >
                        <CardContent>
                            <ul class="space-y-1 text-xs text-muted-foreground">
                                <li v-for="v in versions" :key="v.version">
                                    v{{ v.version }} · desde el día
                                    {{ v.from_day }} · {{ v.reason }}
                                </li>
                            </ul>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </template>
    </div>
</template>
