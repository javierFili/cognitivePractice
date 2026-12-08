<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import EmptyState from '@/components/common/EmptyState.vue';
import Pagination from '@/components/common/Pagination.vue';
import { formatDateTime, RULE_LABELS } from '@/lib/labels';
import {
    decisions as decisionsRoute,
    index as progressIndex,
} from '@/routes/progress';
import type { Paginated } from '@/types';

type Decision = {
    id: number;
    skill: string | null;
    type: string;
    rule: string;
    reasons: string[];
    recommendation: { difficulty?: number; band?: string; changed?: boolean };
    before: { mastery?: number; difficulty?: number } | null;
    after: { mastery?: number; difficulty?: number } | null;
    evidence: Record<string, number | null>;
    algorithm_version: string;
    created_at: string;
};

defineProps<{ decisions: Paginated<Decision>; onlyChanges: boolean }>();
defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Mi progreso', href: progressIndex() },
            { title: 'Decisiones', href: decisionsRoute() },
        ],
    },
});
const pct = (v: number | undefined) =>
    v === undefined || v === null ? '—' : Math.round(v * 100);
</script>

<template>
    <Head title="Decisiones del motor adaptativo" />
    <div class="mx-auto w-full max-w-4xl space-y-4 p-4">
        <h1 class="text-2xl font-semibold">Decisiones del motor adaptativo</h1>
        <p class="text-sm text-muted-foreground">
            Cada cambio de dificultad queda registrado con la evidencia y la
            regla aplicada, para que puedas entender por qué.
        </p>
        <div class="flex gap-2 text-sm">
            <Link
                :href="decisionsRoute()"
                :class="
                    !onlyChanges ? 'font-semibold' : 'text-muted-foreground'
                "
                >Todas</Link
            >
            <span>·</span>
            <Link
                :href="decisionsRoute({ query: { changes: 1 } })"
                :class="onlyChanges ? 'font-semibold' : 'text-muted-foreground'"
                >Solo cambios</Link
            >
        </div>
        <EmptyState
            v-if="!decisions.data.length"
            title="Aún no hay decisiones"
            description="Se registran a partir de tu primera respuesta corregida."
        />
        <ul v-else class="space-y-3">
            <li
                v-for="d in decisions.data"
                :key="d.id"
                class="rounded-lg border p-3 text-sm"
            >
                <div class="flex flex-wrap justify-between gap-2">
                    <span class="font-medium"
                        >{{ d.skill }} ·
                        {{ RULE_LABELS[d.rule] ?? d.rule }}</span
                    >
                    <span class="text-xs text-muted-foreground"
                        >{{ formatDateTime(d.created_at) }} ·
                        {{ d.algorithm_version }}</span
                    >
                </div>
                <p class="mt-1 text-muted-foreground">
                    {{ d.reasons.join(' ') }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Dominio {{ pct(d.before?.mastery) }} →
                    {{ pct(d.after?.mastery) }} · nivel
                    {{ d.before?.difficulty ?? '—' }} →
                    {{ d.after?.difficulty ?? d.recommendation.difficulty }}
                    <template v-if="d.evidence.evidence !== undefined">
                        · {{ d.evidence.evidence }} intentos
                        considerados</template
                    >
                </p>
            </li>
        </ul>
        <Pagination :links="decisions.links" />
    </div>
</template>
