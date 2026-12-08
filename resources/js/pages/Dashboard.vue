<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarCheck,
    CalendarRange,
    ClipboardCheck,
    Hand,
    Play,
    Timer,
} from '@lucide/vue';
import ActivityCharts from '@/components/charts/ActivityCharts.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import SkillBars from '@/components/training/SkillBars.vue';
import type { SkillRow } from '@/components/training/SkillBars.vue';
import {
    DAY_TYPE_LABELS,
    formatMinutes,
    percent,
    RULE_LABELS,
} from '@/lib/labels';
import { dashboard } from '@/routes';
import { index as assessments } from '@/routes/assessments';
import { edit as preferencesEdit } from '@/routes/preferences';
import { show as programShow } from '@/routes/program';
import {
    decisions as decisionsRoute,
    index as progressIndex,
} from '@/routes/progress';
import { index as training } from '@/routes/training';
import {
    show as sessionShow,
    store as sessionStore,
} from '@/routes/training/sessions';

defineProps<{
    program: {
        day_number: number;
        length_days: number;
        phase_name: string;
        adherence: number | null;
        finished: boolean;
        today: {
            day_type: string;
            status: string;
            planned_minutes: number;
            focus: { assessment?: string };
        } | null;
    } | null;
    overview: {
        consistency: {
            trained: number;
            planned: number;
            weeks: { week_start: string; trained: number; planned: number }[];
        };
        week_minutes: number;
        week_sessions: number;
        accuracy_30d: number | null;
        attempts_30d: number;
        total_attempts: number;
        reviews_due: number;
    };
    openSession: { uuid: string; planned_minutes: number } | null;
    weakest: SkillRow[];
    strongest: SkillRow[];
    activity: {
        date: string;
        attempts: number;
        accuracy: number | null;
        minutes: number;
    }[];
    errors: { tag: string; label: string; count: number; skills: string[] }[];
    weeklyCheck: { due: boolean; done: boolean };
    helpIndex: {
        index: number | null;
        answered: number;
        helped: number;
        suggest_no_help: boolean;
    };
    calibrating: boolean;
    recentDecisions: {
        skill: string | null;
        rule: string;
        reasons: string[];
        difficulty: number | null;
        level: number | null;
        created_at: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Inicio', href: dashboard() }] },
});
</script>

<template>
    <Head title="Inicio" />
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <!-- Today -->
        <Card>
            <CardContent
                class="flex flex-wrap items-center justify-between gap-4 pt-6"
            >
                <div>
                    <p v-if="program" class="text-sm text-muted-foreground">
                        Día {{ program.day_number }} de
                        {{ program.length_days }} · fase
                        {{ program.phase_name }}
                    </p>
                    <h1 class="text-2xl font-semibold">
                        <template v-if="openSession"
                            >Tienes una sesión a medias</template
                        >
                        <template
                            v-else-if="
                                program?.today?.day_type === 'assessment'
                            "
                            >Hoy toca evaluación</template
                        >
                        <template
                            v-else-if="program?.today?.status === 'completed'"
                            >Hoy ya has entrenado</template
                        >
                        <template
                            v-else-if="program?.today?.day_type === 'rest'"
                            >Hoy es día de descanso</template
                        >
                        <template v-else>Tu sesión de hoy</template>
                    </h1>
                    <p
                        v-if="program?.today && !openSession"
                        class="text-sm text-muted-foreground"
                    >
                        {{ DAY_TYPE_LABELS[program.today.day_type]
                        }}<template v-if="program.today.planned_minutes">
                            · {{ program.today.planned_minutes }} min</template
                        >
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button v-if="openSession" as-child
                        ><Link :href="sessionShow(openSession.uuid)"
                            ><Play class="size-4" /> Continuar</Link
                        ></Button
                    >
                    <Button
                        v-else-if="program?.today?.day_type === 'assessment'"
                        as-child
                        ><Link :href="assessments()"
                            ><ClipboardCheck class="size-4" /> Ir a
                            evaluaciones</Link
                        ></Button
                    >
                    <Button
                        v-else
                        variant="outline"
                        as-child
                        data-test="dashboard-train"
                        ><Link :href="training()"
                            ><Play class="size-4" /> Ver opciones</Link
                        ></Button
                    >
                    <Button v-if="!program" variant="outline" as-child
                        ><Link :href="programShow()"
                            ><CalendarRange class="size-4" /> Crear programa de
                            90 días</Link
                        ></Button
                    >
                </div>
            </CardContent>
        </Card>

        <!-- One tap to start (mobile-first): the length decides the session plan. -->
        <section
            v-if="!openSession && program?.today?.day_type !== 'assessment'"
            aria-labelledby="quick-start"
            class="space-y-2"
        >
            <h2 id="quick-start" class="text-sm font-medium">Empezar ahora</h2>
            <div class="grid grid-cols-4 gap-2">
                <Link
                    v-for="m in [5, 10, 15, 30]"
                    :key="m"
                    :href="sessionStore()"
                    :data="{ minutes: m }"
                    as="button"
                    class="flex min-h-16 flex-col items-center justify-center rounded-lg border bg-card text-sm font-semibold transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :class="
                        m === (program?.today?.planned_minutes || 30)
                            ? 'border-primary text-primary'
                            : ''
                    "
                    :data-test="`quick-start-${m}`"
                >
                    <span class="sr-only">Empezar sesión de</span>
                    <span class="text-lg tabular-nums">{{ m }}</span>
                    <span class="text-xs font-normal text-muted-foreground"
                        >min</span
                    >
                </Link>
            </div>
        </section>

        <Card
            v-if="weeklyCheck.due && !weeklyCheck.done"
            class="border-primary/40"
            data-test="weekly-check"
        >
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base"
                    ><CalendarCheck class="size-4" /> Revisión semanal (10
                    min)</CardTitle
                >
                <CardDescription
                    >Variantes nuevas de lo trabajado, retención y
                    transferencia. Es un indicador de tendencia, no una medida
                    precisa.</CardDescription
                >
            </CardHeader>
            <CardContent
                ><Button variant="outline" as-child
                    ><Link :href="assessments()"
                        >Hacer la revisión</Link
                    ></Button
                ></CardContent
            >
        </Card>

        <p
            v-if="calibrating"
            class="rounded-lg border border-dashed px-4 py-3 text-sm text-muted-foreground"
            data-test="calibrating-notice"
        >
            Semanas 1–2: calibración integrada. El motor ajusta tu punto de
            partida en cada habilidad con tus respuestas independientes; tu
            evaluación del PDF (Forma A) solo es una orientación inicial.
        </p>

        <Card v-if="helpIndex.suggest_no_help" class="border-warning/40">
            <CardContent
                class="flex flex-wrap items-center justify-between gap-3 pt-6 text-sm"
            >
                <p class="flex items-center gap-2">
                    <Hand class="size-4" /> Esta semana usaste ayudas en el
                    {{ percent(helpIndex.index) }} de los ejercicios ({{
                        helpIndex.helped
                    }}
                    de {{ helpIndex.answered }}). Prueba el modo sin ayuda unos
                    días: las pistas aparecerán solo después de responder.
                </p>
                <Button variant="outline" size="sm" as-child
                    ><Link :href="preferencesEdit()">Preferencias</Link></Button
                >
            </CardContent>
        </Card>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <Card>
                <CardContent class="pt-6">
                    <p
                        class="flex items-center gap-1 text-xs text-muted-foreground"
                    >
                        <CalendarCheck class="size-3.5" /> Constancia semanal
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ overview.consistency.trained }}/{{
                            overview.consistency.planned
                        }}
                        días
                    </p>
                    <p
                        class="text-xs text-muted-foreground"
                        :title="
                            'Últimas semanas: ' +
                            overview.consistency.weeks
                                .map((w) => `${w.trained}/${w.planned}`)
                                .join(' · ')
                        "
                    >
                        Antes:
                        {{
                            overview.consistency.weeks
                                .slice(0, -1)
                                .map((w) => `${w.trained}/${w.planned}`)
                                .join(' · ') || '—'
                        }}
                    </p>
                </CardContent>
            </Card>
            <Card
                ><CardContent class="pt-6"
                    ><p
                        class="flex items-center gap-1 text-xs text-muted-foreground"
                    >
                        <Timer class="size-3.5" /> Esta semana
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ formatMinutes(overview.week_minutes * 60) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ overview.week_sessions }} sesiones
                    </p></CardContent
                ></Card
            >
            <Card
                ><CardContent class="pt-6"
                    ><p class="text-xs text-muted-foreground">
                        Precisión (30 días)
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ percent(overview.accuracy_30d) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ overview.attempts_30d }} ejercicios
                    </p></CardContent
                ></Card
            >
            <Card
                ><CardContent class="pt-6"
                    ><p class="text-xs text-muted-foreground">
                        Adherencia al programa
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ program ? percent(program.adherence) : '—' }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ overview.reviews_due }} repasos pendientes
                    </p></CardContent
                ></Card
            >
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Habilidades a reforzar</CardTitle
                    ><CardDescription
                        >Las de menor dominio estimado. La marca vertical es tu
                        punto de partida.</CardDescription
                    ></CardHeader
                >
                <CardContent><SkillBars :skills="weakest" /></CardContent>
            </Card>
            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Errores recurrentes (30 días)</CardTitle
                    ></CardHeader
                >
                <CardContent>
                    <p
                        v-if="!errors.length"
                        class="text-sm text-muted-foreground"
                    >
                        Aún no hay errores repetidos que analizar.
                    </p>
                    <ul v-else class="space-y-2 text-sm">
                        <li
                            v-for="e in errors"
                            :key="e.tag"
                            class="flex justify-between gap-2"
                        >
                            <span
                                >{{ e.label }}
                                <span class="text-xs text-muted-foreground"
                                    >· {{ e.skills.join(', ') }}</span
                                ></span
                            ><span class="tabular-nums">{{ e.count }}×</span>
                        </li>
                    </ul>
                    <div
                        v-if="recentDecisions.length"
                        class="mt-6 border-t pt-4"
                    >
                        <p class="mb-2 text-sm font-medium">
                            Últimos cambios de nivel
                        </p>
                        <ul class="space-y-2 text-sm">
                            <li v-for="(d, i) in recentDecisions" :key="i">
                                <span class="font-medium">{{ d.skill }}</span>:
                                {{ RULE_LABELS[d.rule] ?? d.rule
                                }}<template
                                    v-if="
                                        d.rule === 'A6_advance_level' && d.level
                                    "
                                >
                                    (nivel de temas {{ d.level }})</template
                                ><template v-else-if="d.difficulty">
                                    (dificultad {{ d.difficulty }})</template
                                >
                                <p class="text-xs text-muted-foreground">
                                    {{ d.reasons[0] }}
                                </p>
                            </li>
                        </ul>
                        <Link
                            :href="decisionsRoute()"
                            class="mt-2 inline-block text-xs underline"
                            >Ver todas las decisiones del motor</Link
                        >
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader class="flex-row items-center justify-between"
                ><CardTitle class="text-base">Últimos 14 días</CardTitle
                ><Link :href="progressIndex()" class="text-sm underline"
                    >Mi progreso</Link
                ></CardHeader
            >
            <CardContent><ActivityCharts :series="activity" /></CardContent>
        </Card>
    </div>
</template>
