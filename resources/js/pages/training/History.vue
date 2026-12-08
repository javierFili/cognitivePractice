<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import EmptyState from '@/components/common/EmptyState.vue';
import Pagination from '@/components/common/Pagination.vue';
import {
    formatDateTime,
    formatMinutes,
    SESSION_KIND_LABELS,
} from '@/lib/labels';
import { history, index as trainingIndex } from '@/routes/training';
import { show } from '@/routes/training/sessions';
import type { Paginated } from '@/types';

type Row = {
    uuid: string;
    kind: string;
    status: string;
    planned_minutes: number;
    started_at: string;
    active_seconds: number;
    items: number;
    answered: number;
    correct: number;
};

defineProps<{ sessions: Paginated<Row> }>();
defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Entrenar', href: trainingIndex() },
            { title: 'Historial', href: history() },
        ],
    },
});
</script>

<template>
    <Head title="Historial de sesiones" />
    <div class="mx-auto w-full max-w-4xl space-y-4 p-4">
        <h1 class="text-2xl font-semibold">Historial de sesiones</h1>
        <EmptyState
            v-if="!sessions.data.length"
            title="Todavía no hay sesiones"
            description="Cuando completes tu primera sesión aparecerá aquí."
        />
        <div
            v-else
            class="overflow-x-auto rounded-xl border"
            tabindex="0"
            role="region"
            aria-label="Historial de sesiones (desplazable)"
        >
            <table class="w-full text-sm">
                <thead
                    class="bg-muted/40 text-left text-xs text-muted-foreground"
                >
                    <tr>
                        <th class="p-3">Fecha</th>
                        <th class="p-3">Tipo</th>
                        <th class="p-3">Aciertos</th>
                        <th class="p-3">Tiempo activo</th>
                        <th class="p-3">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="s in sessions.data"
                        :key="s.uuid"
                        class="border-t"
                    >
                        <td class="p-3">
                            <Link
                                :href="show(s.uuid)"
                                class="underline-offset-4 hover:underline"
                                >{{ formatDateTime(s.started_at) }}</Link
                            >
                        </td>
                        <td class="p-3">
                            {{ SESSION_KIND_LABELS[s.kind] ?? s.kind }} ·
                            {{ s.planned_minutes }} min
                        </td>
                        <td class="p-3">{{ s.correct }}/{{ s.answered }}</td>
                        <td class="p-3">
                            {{ formatMinutes(s.active_seconds) }}
                        </td>
                        <td class="p-3">
                            {{
                                s.status === 'completed'
                                    ? 'Completada'
                                    : 'Abandonada'
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="sessions.links" />
    </div>
</template>
