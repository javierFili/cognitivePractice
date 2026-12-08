<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import ActivityCharts from '@/components/charts/ActivityCharts.vue';
import MasteryHistoryChart from '@/components/charts/MasteryHistoryChart.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import SkillBars from '@/components/training/SkillBars.vue';
import type { SkillRow } from '@/components/training/SkillBars.vue';
import { Button } from '@/components/ui/button';
import {
    ASSESSMENT_KIND_LABELS,
    formatDate,
    percent,
    STATE_LABELS,
} from '@/lib/labels';
import { practiceError } from '@/routes/training';
import { show as attemptShow } from '@/routes/assessments/attempts';
import { decisions, index as progressIndex } from '@/routes/progress';
import TransferAndLevel4 from '@/components/progress/TransferAndLevel4.vue';
import type { TransferProfile } from '@/components/progress/TransferAndLevel4.vue';

const props = defineProps<{
    days: number;
    skills: (SkillRow & {
        domain_code: string;
        transfer_profile?: TransferProfile | null;
    })[];
    level4: {
        topic: string;
        label: string;
        open: boolean;
        missing: string[];
    }[];
    overview: {
        total_attempts: number;
        accuracy_30d: number | null;
        consistency: {
            trained: number;
            planned: number;
            weeks: { week_start: string; trained: number; planned: number }[];
        };
    };
    program: {
        adherence: number | null;
        completed_days: number;
        elapsed_training_days: number;
        missed_days: number;
    } | null;
    activity: {
        date: string;
        attempts: number;
        accuracy: number | null;
        minutes: number;
    }[];
    mastery: {
        skill: string;
        code: string;
        points: { date: string; mastery: number }[];
    }[];
    errors: {
        tag: string;
        label: string;
        count: number;
        share: number;
        skills: string[];
        topics: string[];
    }[];
    errorProfile: {
        groups: { group: string; label: string; count: number }[];
        total_failures: number;
        recurring: {
            tag: string;
            label: string;
            category: string | null;
            category_label: string | null;
            count: number;
            topics: string[];
            last_attempt_uuid: string;
            progress_to_close: number;
            closed: boolean;
        }[];
    };
    helpIndex: {
        index: number | null;
        answered: number;
        helped: number;
        suggest_no_help: boolean;
    };
    levelMap: {
        code: string;
        name: string;
        domain: string;
        level: number;
        state: string;
        levels: {
            level: number;
            open: boolean;
            topics: {
                code: string;
                name: string;
                state: string;
                mastery: number | null;
            }[];
        }[];
    }[];
    assessments: {
        uuid: string;
        title: string;
        kind: string;
        completed_at: string;
        overall: number | null;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Mi progreso', href: progressIndex() }] },
});

const byDomain = computed(() => {
    const groups: Record<string, { domain: string; skills: SkillRow[] }> = {};
    for (const s of props.skills) {
        (groups[s.domain_code] ??= {
            domain: s.domain,
            skills: [],
        }).skills.push(s);
    }

    return Object.values(groups);
});
const practice = (attempt: string) => router.post(practiceError(attempt).url);
const setDays = (d: number) =>
    router.get(
        progressIndex().url,
        { days: d },
        { preserveScroll: true, preserveState: true },
    );
</script>

<template>
    <Head title="Mi progreso" />
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Mi progreso</h1>
            <div
                class="flex gap-1 rounded-lg border p-1"
                role="group"
                aria-label="Periodo"
            >
                <button
                    v-for="d in [7, 30, 90]"
                    :key="d"
                    type="button"
                    class="rounded-md px-3 py-1 text-sm"
                    :class="
                        days === d ? 'bg-primary text-primary-foreground' : ''
                    "
                    :aria-pressed="days === d"
                    @click="setDays(d)"
                >
                    {{ d }} días
                </button>
            </div>
        </div>

        <p class="text-sm text-muted-foreground">
            Las puntuaciones son estimaciones internas (0–100) de habilidades
            entrenadas en esta aplicación. No son CI, percentiles ni
            diagnósticos.
        </p>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <Card
                ><CardContent class="pt-6"
                    ><p class="text-xs text-muted-foreground">
                        Ejercicios totales
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ overview.total_attempts }}
                    </p></CardContent
                ></Card
            >
            <Card
                ><CardContent class="pt-6"
                    ><p class="text-xs text-muted-foreground">
                        Precisión 30 días
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ percent(overview.accuracy_30d) }}
                    </p></CardContent
                ></Card
            >
            <Card
                ><CardContent class="pt-6"
                    ><p class="text-xs text-muted-foreground">Adherencia</p>
                    <p class="text-2xl font-semibold">
                        {{ program ? percent(program.adherence) : '—' }}
                    </p>
                    <p v-if="program" class="text-xs text-muted-foreground">
                        {{ program.completed_days }}/{{
                            program.elapsed_training_days
                        }}
                        días
                    </p></CardContent
                ></Card
            >
            <Card>
                <CardContent class="pt-6">
                    <p class="text-xs text-muted-foreground">
                        Constancia semanal
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ overview.consistency.trained }}/{{
                            overview.consistency.planned
                        }}
                        días
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Ayudas esta semana: {{ percent(helpIndex.index) }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader
                ><CardTitle class="text-base">Actividad</CardTitle></CardHeader
            >
            <CardContent><ActivityCharts :series="activity" /></CardContent>
        </Card>

        <Card>
            <CardHeader
                ><CardTitle class="text-base">Evolución del dominio</CardTitle
                ><CardDescription
                    >Elige hasta 4 habilidades.</CardDescription
                ></CardHeader
            >
            <CardContent
                ><MasteryHistoryChart :history="mastery"
            /></CardContent>
        </Card>

        <div class="grid gap-6 lg:grid-cols-2">
            <Card v-for="g in byDomain" :key="g.domain">
                <CardHeader
                    ><CardTitle class="text-base">{{
                        g.domain
                    }}</CardTitle></CardHeader
                >
                <CardContent><SkillBars :skills="g.skills" /></CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Mapa de niveles</CardTitle>
                <CardDescription
                    >Los temas de un nivel se abren al superar las puertas del
                    anterior (precisión, consistencia, autonomía, retención y
                    transferencia), sin límite de calendario.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <div class="grid gap-4 md:grid-cols-2">
                    <div
                        v-for="s in levelMap"
                        :key="s.code"
                        class="rounded-lg border p-3 text-sm"
                    >
                        <p class="flex justify-between gap-2">
                            <span class="font-medium">{{ s.name }}</span>
                            <span
                                class="text-xs"
                                :class="STATE_LABELS[s.state]?.tone"
                                >{{
                                    STATE_LABELS[s.state]?.label ?? s.state
                                }}</span
                            >
                        </p>
                        <div v-for="l in s.levels" :key="l.level" class="mt-2">
                            <p class="text-xs text-muted-foreground">
                                Nivel {{ l.level }}
                                {{ l.open ? '' : '· cerrado' }}
                            </p>
                            <ul class="mt-1 flex flex-wrap gap-1">
                                <li
                                    v-for="t in l.topics"
                                    :key="t.code"
                                    class="rounded border px-1.5 py-0.5 text-xs"
                                    :class="!l.open ? 'opacity-50' : ''"
                                    :title="`${t.name}: ${STATE_LABELS[t.state]?.label ?? t.state}${t.mastery !== null ? ` · ${t.mastery}/100` : ''}`"
                                >
                                    <span :class="STATE_LABELS[t.state]?.tone"
                                        >●</span
                                    >
                                    {{ t.name }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <TransferAndLevel4 :skills="skills" :level4="level4" />

        <div class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader
                    ><CardTitle class="text-base">Tipos de error</CardTitle
                    ><CardDescription
                        >{{ errorProfile.total_failures }} fallos en este
                        periodo, por categoría.</CardDescription
                    ></CardHeader
                >
                <CardContent>
                    <p
                        v-if="!errorProfile.groups.length"
                        class="text-sm text-muted-foreground"
                    >
                        Sin fallos registrados en este periodo.
                    </p>
                    <ul v-else class="space-y-1 text-sm">
                        <li
                            v-for="g in errorProfile.groups"
                            :key="g.group"
                            class="flex justify-between"
                        >
                            <span>{{ g.label }}</span
                            ><span class="tabular-nums">{{ g.count }}</span>
                        </li>
                    </ul>
                    <div class="mt-6 border-t pt-4">
                        <p class="mb-1 text-sm font-medium">
                            Errores recurrentes (14 días)
                        </p>
                        <p class="mb-2 text-xs text-muted-foreground">
                            El mismo error 3 veces o más en al menos 2 sesiones.
                            Se cierra con 3 aciertos independientes en ítems
                            nuevos del tema.
                        </p>
                        <p
                            v-if="!errorProfile.recurring.length"
                            class="text-sm text-muted-foreground"
                        >
                            Ningún error recurrente.
                        </p>
                        <ul
                            v-else
                            class="space-y-3 text-sm"
                            data-test="recurring-errors"
                        >
                            <li
                                v-for="r in errorProfile.recurring"
                                :key="r.tag"
                                class="space-y-1"
                            >
                                <div class="flex justify-between gap-2">
                                    <span class="font-medium">{{
                                        r.label
                                    }}</span>
                                    <span class="tabular-nums"
                                        >{{ r.count }}×</span
                                    >
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ r.category_label ?? 'Sin categoría' }} ·
                                    {{ r.topics.join(' · ') }} ·
                                    <span
                                        :class="r.closed ? 'text-success' : ''"
                                        >{{
                                            r.closed
                                                ? 'cerrado'
                                                : `${r.progress_to_close}/3 para cerrarlo`
                                        }}</span
                                    >
                                </p>
                                <Button
                                    v-if="!r.closed"
                                    size="sm"
                                    variant="outline"
                                    @click="practice(r.last_attempt_uuid)"
                                    >Practicar este error</Button
                                >
                            </li>
                        </ul>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader
                    ><CardTitle class="text-base">Patrones de error</CardTitle
                    ><CardDescription
                        >Según la opción elegida o el tipo de fallo
                        detectado.</CardDescription
                    ></CardHeader
                >
                <CardContent>
                    <p
                        v-if="!errors.length"
                        class="text-sm text-muted-foreground"
                    >
                        Sin errores registrados en este periodo.
                    </p>
                    <ul v-else class="space-y-3 text-sm">
                        <li v-for="e in errors" :key="e.tag">
                            <div class="flex justify-between">
                                <span class="font-medium">{{ e.label }}</span
                                ><span class="tabular-nums"
                                    >{{ e.count }} ·
                                    {{ percent(e.share) }}</span
                                >
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ e.topics.join(' · ') }}
                            </p>
                        </li>
                    </ul>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="flex-row items-center justify-between"
                    ><CardTitle class="text-base">Evaluaciones</CardTitle
                    ><Link :href="decisions()" class="text-sm underline"
                        >Decisiones del motor</Link
                    ></CardHeader
                >
                <CardContent>
                    <p
                        v-if="!assessments.length"
                        class="text-sm text-muted-foreground"
                    >
                        Todavía no has completado evaluaciones.
                    </p>
                    <ul v-else class="divide-y text-sm">
                        <li
                            v-for="a in assessments"
                            :key="a.uuid"
                            class="flex justify-between py-2"
                        >
                            <Link
                                :href="attemptShow(a.uuid)"
                                class="hover:underline"
                                >{{ a.title }}
                                <span class="text-xs text-muted-foreground"
                                    >· {{ ASSESSMENT_KIND_LABELS[a.kind] }} ·
                                    {{ formatDate(a.completed_at) }}</span
                                ></Link
                            >
                            <span class="tabular-nums"
                                >{{ a.overall ?? '—' }}/100</span
                            >
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
