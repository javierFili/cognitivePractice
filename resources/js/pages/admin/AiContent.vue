<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Sparkles } from '@lucide/vue';
import EmptyState from '@/components/common/EmptyState.vue';
import Pagination from '@/components/common/Pagination.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatDateTime } from '@/lib/labels';
import { approve, generate, index, reject } from '@/routes/admin/ai-content';
import type { Paginated } from '@/types';

type Item = {
    uuid: string;
    status: string;
    topic: string | null;
    payload: Record<string, any>;
    report: {
        valid: boolean;
        errors: string[];
        checks: Record<string, boolean | string | null>;
        max_similarity: number;
    } | null;
    review_note: string | null;
    created_at: string;
};

const props = defineProps<{
    status: string;
    items: Paginated<Item>;
    topics: { code: string; name: string; skill: string }[];
    types: { value: string; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Contenido IA', href: index() }] },
});

const form = useForm({
    topic: props.topics[0]?.code ?? '',
    type: 'single_choice',
    difficulty: 2,
    count: 3,
});
const STATUS: Record<string, string> = {
    needs_review: 'Pendientes de revisión',
    rejected: 'Rechazados',
    approved: 'Publicados',
    all: 'Todos',
};
const decide = (uuid: string, ok: boolean) => {
    const note = ok ? '' : (prompt('Motivo del rechazo (opcional):') ?? '');
    router.post(
        (ok ? approve(uuid) : reject(uuid)).url,
        { note },
        { preserveScroll: true },
    );
};
const input =
    'h-9 rounded-md border bg-transparent px-2 text-sm dark:bg-input/30';
</script>

<template>
    <Head title="Contenido generado por IA" />
    <div class="space-y-6">
        <Card>
            <CardHeader>
                <CardTitle class="text-base"
                    >Generar ejercicios con IA</CardTitle
                >
                <CardDescription
                    >Cada borrador pasa el mismo validador que el banco
                    (estructura, respuestas autoevaluadas, explicación,
                    duplicados) y nunca se publica sin tu
                    revisión.</CardDescription
                >
            </CardHeader>
            <CardContent class="flex flex-wrap items-end gap-2">
                <label class="grid gap-1 text-sm"
                    >Tema<select v-model="form.topic" :class="input">
                        <option
                            v-for="t in topics"
                            :key="t.code"
                            :value="t.code"
                        >
                            {{ t.skill }} · {{ t.name }}
                        </option>
                    </select></label
                >
                <label class="grid gap-1 text-sm"
                    >Tipo<select v-model="form.type" :class="input">
                        <option
                            v-for="t in types"
                            :key="t.value"
                            :value="t.value"
                        >
                            {{ t.label }}
                        </option>
                    </select></label
                >
                <label class="grid gap-1 text-sm"
                    >Nivel<select
                        v-model.number="form.difficulty"
                        :class="input"
                    >
                        <option v-for="n in 5" :key="n" :value="n">
                            {{ n }}
                        </option>
                    </select></label
                >
                <label class="grid gap-1 text-sm"
                    >Cantidad<select v-model.number="form.count" :class="input">
                        <option v-for="n in 5" :key="n" :value="n">
                            {{ n }}
                        </option>
                    </select></label
                >
                <Button
                    :disabled="form.processing"
                    @click="form.submit(generate(), { preserveScroll: true })"
                    ><Sparkles class="size-4" />
                    {{ form.processing ? 'Generando…' : 'Generar' }}</Button
                >
            </CardContent>
        </Card>

        <nav class="flex gap-3 text-sm" aria-label="Filtro de estado">
            <Link
                v-for="(label, key) in STATUS"
                :key="key"
                :href="index({ query: { status: key } })"
                :class="
                    status === key ? 'font-semibold' : 'text-muted-foreground'
                "
                >{{ label }}</Link
            >
        </nav>

        <EmptyState
            v-if="!items.data.length"
            title="No hay contenido en este estado"
        />
        <div
            v-for="item in items.data"
            :key="item.uuid"
            class="space-y-3 rounded-xl border p-4"
        >
            <div
                class="flex flex-wrap justify-between gap-2 text-xs text-muted-foreground"
            >
                <span
                    >{{ item.topic }} · {{ item.payload.type }} · nivel
                    {{ item.payload.difficulty }} ·
                    {{ item.payload.code }}</span
                >
                <span>{{ formatDateTime(item.created_at) }}</span>
            </div>
            <p class="text-sm font-medium whitespace-pre-line">
                {{ item.payload.prompt }}
            </p>
            <details class="text-sm">
                <summary class="cursor-pointer text-muted-foreground">
                    Ver definición completa
                </summary>
                <pre
                    class="mt-2 max-h-80 overflow-auto rounded-md bg-muted/40 p-3 text-xs"
                    >{{ JSON.stringify(item.payload, null, 2) }}</pre>
            </details>
            <div v-if="item.report" class="text-xs">
                <p
                    :class="
                        item.report.valid ? 'text-success' : 'text-destructive'
                    "
                >
                    {{
                        item.report.valid
                            ? 'Validación automática superada'
                            : 'No supera la validación automática'
                    }}
                    · similitud máx.
                    {{ Math.round(item.report.max_similarity * 100) }} %
                </p>
                <ul
                    v-if="item.report.errors.length"
                    class="mt-1 list-disc pl-5 text-destructive"
                >
                    <li v-for="(e, i) in item.report.errors" :key="i">
                        {{ e }}
                    </li>
                </ul>
            </div>
            <p v-if="item.review_note" class="text-xs text-muted-foreground">
                Nota: {{ item.review_note }}
            </p>
            <div v-if="item.status === 'needs_review'" class="flex gap-2">
                <Button size="sm" @click="decide(item.uuid, true)"
                    >Aprobar y publicar</Button
                >
                <Button
                    size="sm"
                    variant="outline"
                    @click="decide(item.uuid, false)"
                    >Rechazar</Button
                >
            </div>
        </div>
        <Pagination :links="items.links" />
    </div>
</template>
