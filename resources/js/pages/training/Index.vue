<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { History, Play } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { DAY_TYPE_LABELS, formatMinutes } from '@/lib/labels';
import { show as programShow } from '@/routes/program';
import { history, index as trainingIndex } from '@/routes/training';
import { show as sessionShow, store } from '@/routes/training/sessions';

type PlanBlock = { block: string; label: string; minutes: number };

const props = defineProps<{
    openSession: {
        uuid: string;
        kind: string;
        planned_minutes: number;
        started_at: string;
        answered: number;
        total: number;
    } | null;
    lengths: number[];
    defaultMinutes: number;
    plans: Record<number, PlanBlock[]>;
    program: {
        day_number: number;
        phase_name: string;
        today: { day_type: string; status: string } | null;
    } | null;
    overview: { reviews_due: number; streak: number };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Entrenar', href: trainingIndex() }] },
});

const minutes = ref(
    props.lengths.includes(props.defaultMinutes) ? props.defaultMinutes : 30,
);
const form = useForm({ minutes: minutes.value });
const plan = computed(() => props.plans[minutes.value] ?? []);
const descriptions: Record<number, string> = {
    5: 'Solo repasos pendientes o tus habilidades más débiles.',
    10: 'Repaso + práctica de la habilidad que más necesita trabajo.',
    15: 'Lógica, matemáticas y memoria en versión corta.',
    30: 'La sesión completa del programa, con la rotación del día.',
};

function start() {
    form.minutes = minutes.value;
    form.submit(store());
}
</script>

<template>
    <Head title="Entrenar" />
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold">Entrenar</h1>
            <Button variant="ghost" size="sm" as-child
                ><Link :href="history()"
                    ><History class="size-4" /> Historial</Link
                ></Button
            >
        </div>

        <Card v-if="openSession" class="border-primary/50">
            <CardHeader>
                <CardTitle>Tienes una sesión en curso</CardTitle>
                <CardDescription
                    >{{ openSession.answered }} de
                    {{ openSession.total }} ejercicios respondidos ·
                    {{ openSession.planned_minutes }} min</CardDescription
                >
            </CardHeader>
            <CardContent>
                <Button as-child
                    ><Link :href="sessionShow(openSession.uuid)"
                        ><Play class="size-4" /> Continuar sesión</Link
                    ></Button
                >
            </CardContent>
        </Card>

        <template v-else>
            <p v-if="program?.today" class="text-sm text-muted-foreground">
                Día {{ program.day_number }} del programa · fase
                {{ program.phase_name }} · hoy:
                {{ DAY_TYPE_LABELS[program.today.day_type] }}
                <template v-if="program.today.day_type === 'rest'">
                    (puedes entrenar igualmente si quieres)</template
                >
            </p>
            <p v-else-if="!program" class="text-sm text-muted-foreground">
                Aún no tienes programa de 90 días. Puedes entrenar igualmente o
                <Link :href="programShow()" class="underline"
                    >crear tu programa</Link
                >.
            </p>

            <fieldset class="grid gap-3 sm:grid-cols-4">
                <legend class="mb-2 text-sm font-medium">
                    ¿Cuánto tiempo tienes?
                </legend>
                <label
                    v-for="m in lengths"
                    :key="m"
                    class="cursor-pointer rounded-xl border p-4 transition-colors has-[:checked]:border-primary has-[:checked]:bg-primary/5 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring"
                >
                    <input
                        v-model="minutes"
                        type="radio"
                        name="minutes"
                        :value="m"
                        class="sr-only"
                    />
                    <span class="block text-2xl font-semibold"
                        >{{ m }} min</span
                    >
                    <span class="mt-1 block text-xs text-muted-foreground">{{
                        descriptions[m]
                    }}</span>
                </label>
            </fieldset>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Plan de esta sesión</CardTitle>
                    <CardDescription
                        >El motor adaptativo elige los ejercicios según tu
                        dominio actual de cada habilidad<span
                            v-if="overview.reviews_due"
                        >
                            e incluye {{ overview.reviews_due }} repaso(s)
                            pendiente(s)</span
                        >.</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <ul class="divide-y text-sm">
                        <li
                            v-for="b in plan"
                            :key="b.block"
                            class="flex justify-between py-2"
                        >
                            <span>{{ b.label }}</span
                            ><span class="text-muted-foreground">{{
                                formatMinutes(b.minutes * 60)
                            }}</span>
                        </li>
                    </ul>
                    <Button
                        class="mt-4"
                        :disabled="form.processing"
                        data-test="start-session"
                        @click="start"
                        ><Play class="size-4" /> Empezar</Button
                    >
                </CardContent>
            </Card>
        </template>
    </div>
</template>
