<script setup lang="ts">
import {
    BAND_LABELS,
    GATE_LABELS,
    PRIOR_SOURCE_LABELS,
    signed,
    STATE_LABELS,
} from '@/lib/labels';

type Indicator = {
    value: number | null;
    valid: boolean;
    n?: number;
    lower?: number | null;
};

export type SkillRow = {
    code: string;
    name: string;
    domain: string;
    mastery: number;
    prior: number;
    prior_source: string;
    evidence: number;
    band: string;
    difficulty: number;
    accuracy_recent: number | null;
    hint_rate: number | null;
    trend_7d: number | null;
    trend_30d: number | null;
    reviews_due: number;
    state?: string;
    level?: number;
    memorization?: boolean;
    calibrated?: boolean;
    targeted_category?: string | null;
    indicators?: Record<
        | 'precision'
        | 'consistency'
        | 'complexity'
        | 'fluency'
        | 'autonomy'
        | 'retention'
        | 'transfer',
        Indicator
    > | null;
    level_gates?: { checks: Record<string, boolean>; passed: boolean } | null;
};

const INDICATORS: {
    key: keyof NonNullable<SkillRow['indicators']>;
    label: string;
    unit: string;
}[] = [
    { key: 'precision', label: 'Precisión', unit: '%' },
    { key: 'consistency', label: 'Consistencia entre sesiones', unit: '%' },
    { key: 'complexity', label: 'Dificultad dominada', unit: '' },
    { key: 'fluency', label: 'Fluidez (tiempo / estimado)', unit: '×' },
    { key: 'autonomy', label: 'Autonomía (sin ayudas)', unit: '%' },
    { key: 'retention', label: 'Retención (≥ 7 días)', unit: '%' },
    { key: 'transfer', label: 'Transferencia a familias nuevas', unit: '%' },
];
const fmt = (i: Indicator | undefined, unit: string) =>
    !i || !i.valid || i.value === null
        ? 'evidencia insuficiente'
        : `${i.value}${unit === '%' ? ' %' : unit}`;

/** Mastery as thin bars with the starting point marked; numbers are always visible (no color-only meaning). */
defineProps<{ skills: SkillRow[]; compact?: boolean }>();
</script>

<template>
    <ul class="space-y-3">
        <li v-for="s in skills" :key="s.code" class="space-y-1">
            <div class="flex items-baseline justify-between gap-2 text-sm">
                <span class="font-medium">{{ s.name }}</span>
                <span class="text-xs text-muted-foreground tabular-nums">
                    <span class="text-foreground">{{
                        Math.round(s.mastery)
                    }}</span
                    >/100
                    <template v-if="!compact">
                        · nivel {{ s.difficulty }} ·
                        {{ s.evidence }} intentos<template
                            v-if="s.trend_7d !== null"
                        >
                            · 7 d: {{ signed(s.trend_7d) }}</template
                        ></template
                    >
                </span>
            </div>
            <div
                class="relative h-2 rounded-full bg-muted"
                role="meter"
                :aria-valuenow="Math.round(s.mastery)"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-label="`Dominio de ${s.name}`"
            >
                <div
                    class="h-full rounded-full bg-primary"
                    :style="{ width: `${Math.max(1, s.mastery)}%` }"
                />
                <div
                    class="absolute -top-1 h-4 w-0.5 bg-foreground/50"
                    :style="{ left: `${s.prior}%` }"
                    :title="`Punto de partida: ${Math.round(s.prior)}`"
                />
            </div>
            <p
                v-if="!compact"
                class="text-xs"
                :class="BAND_LABELS[s.band]?.tone"
            >
                <template v-if="s.state">
                    <span :class="STATE_LABELS[s.state]?.tone">{{
                        STATE_LABELS[s.state]?.label ?? s.state
                    }}</span>
                    <span class="text-muted-foreground">
                        · nivel de temas {{ s.level }}</span
                    >
                </template>
                <template v-else>{{ BAND_LABELS[s.band]?.label }}</template>
                <span v-if="s.evidence === 0" class="text-muted-foreground">
                    · sin práctica todavía ({{
                        PRIOR_SOURCE_LABELS[s.prior_source] ?? 'valor inicial'
                    }})</span
                >
                <span
                    v-if="s.calibrated === false && s.evidence > 0"
                    class="text-muted-foreground"
                >
                    · calibrando</span
                >
                <span v-if="s.memorization" class="text-warning">
                    · se comprueba con variantes nuevas</span
                >
                <span v-if="s.reviews_due" class="text-muted-foreground">
                    · {{ s.reviews_due }} repaso(s) pendiente(s)</span
                >
            </p>
            <details v-if="!compact && s.indicators" class="text-xs">
                <summary class="cursor-pointer text-muted-foreground">
                    Indicadores
                </summary>
                <dl
                    class="mt-2 grid grid-cols-1 gap-x-4 gap-y-1 sm:grid-cols-2"
                >
                    <div
                        v-for="ind in INDICATORS"
                        :key="ind.key"
                        class="flex justify-between gap-2"
                    >
                        <dt class="text-muted-foreground">{{ ind.label }}</dt>
                        <dd class="tabular-nums">
                            {{ fmt(s.indicators[ind.key], ind.unit) }}
                            <span
                                v-if="
                                    ind.key === 'precision' &&
                                    s.indicators.precision.valid &&
                                    s.indicators.precision.lower !== null
                                "
                                class="text-muted-foreground"
                            >
                                (mín. prudente
                                {{ s.indicators.precision.lower }} %)
                            </span>
                        </dd>
                    </div>
                </dl>
                <div v-if="s.level_gates" class="mt-2">
                    <p class="font-medium">Para abrir el siguiente nivel</p>
                    <ul class="mt-1 space-y-0.5">
                        <li
                            v-for="(ok, gate) in s.level_gates.checks"
                            :key="gate"
                            :class="
                                ok ? 'text-success' : 'text-muted-foreground'
                            "
                        >
                            {{ ok ? '✓' : '○' }} {{ GATE_LABELS[gate] ?? gate }}
                        </li>
                    </ul>
                </div>
            </details>
        </li>
    </ul>
</template>
