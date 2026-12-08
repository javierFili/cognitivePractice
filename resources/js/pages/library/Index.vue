<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Play } from '@lucide/vue';
import { computed, reactive, watch } from 'vue';
import EmptyState from '@/components/common/EmptyState.vue';
import Pagination from '@/components/common/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as libraryIndex } from '@/routes/library';
import { practice } from '@/routes/training';
import type { Paginated } from '@/types';

type Row = {
    uuid: string;
    type: string;
    type_label: string;
    difficulty: number;
    estimated_seconds: number;
    skill: string;
    topic: string;
    prompt: string;
    objective: string | null;
    source: string;
    attempts: number;
    solved: boolean | null;
};

const props = defineProps<{
    exercises: Paginated<Row>;
    filters: {
        q?: string;
        domain?: string;
        skill?: string;
        type?: string;
        difficulty?: number;
        status?: string;
    };
    domains: {
        code: string;
        name: string;
        skills: { code: string; name: string }[];
    }[];
    types: { value: string; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Biblioteca', href: libraryIndex() }] },
});

const f = reactive({
    q: props.filters.q ?? '',
    domain: props.filters.domain ?? '',
    skill: props.filters.skill ?? '',
    type: props.filters.type ?? '',
    difficulty: props.filters.difficulty
        ? String(props.filters.difficulty)
        : '',
    status: props.filters.status ?? '',
});
const skills = computed(() =>
    f.domain
        ? (props.domains.find((d) => d.code === f.domain)?.skills ?? [])
        : props.domains.flatMap((d) => d.skills),
);
let timer: ReturnType<typeof setTimeout>;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        const query = Object.fromEntries(
            Object.entries(f).filter(([, v]) => v !== ''),
        );
        router.get(libraryIndex().url, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 300);
});
watch(
    () => f.domain,
    () => {
        if (f.skill && !skills.value.some((s) => s.code === f.skill))
            f.skill = '';
    },
);
const selectClass =
    'h-9 rounded-md border bg-transparent px-2 text-sm dark:bg-input/30';
const start = (uuid: string) => router.post(practice(uuid).url);
</script>

<template>
    <Head title="Biblioteca" />
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 p-4">
        <h1 class="text-2xl font-semibold">Biblioteca de ejercicios</h1>
        <p class="text-sm text-muted-foreground">
            Practica cualquier ejercicio publicado. Cuenta para tu progreso
            igual que en una sesión. Los ejercicios reservados para evaluaciones
            no aparecen aquí.
        </p>

        <div class="flex flex-wrap gap-2" role="search">
            <Input
                v-model="f.q"
                placeholder="Buscar en el enunciado…"
                class="w-full sm:w-64"
                aria-label="Buscar"
            />
            <select
                v-model="f.domain"
                :class="selectClass"
                aria-label="Dominio"
            >
                <option value="">Todos los dominios</option>
                <option v-for="d in domains" :key="d.code" :value="d.code">
                    {{ d.name }}
                </option>
            </select>
            <select
                v-model="f.skill"
                :class="selectClass"
                aria-label="Habilidad"
            >
                <option value="">Todas las habilidades</option>
                <option v-for="s in skills" :key="s.code" :value="s.code">
                    {{ s.name }}
                </option>
            </select>
            <select v-model="f.type" :class="selectClass" aria-label="Tipo">
                <option value="">Todos los tipos</option>
                <option v-for="t in types" :key="t.value" :value="t.value">
                    {{ t.label }}
                </option>
            </select>
            <select
                v-model="f.difficulty"
                :class="selectClass"
                aria-label="Dificultad"
            >
                <option value="">Cualquier nivel</option>
                <option v-for="n in 5" :key="n" :value="String(n)">
                    Nivel {{ n }}
                </option>
            </select>
            <select v-model="f.status" :class="selectClass" aria-label="Estado">
                <option value="">Todos</option>
                <option value="new">Sin intentar</option>
                <option value="failed">Fallados</option>
                <option value="solved">Resueltos</option>
            </select>
        </div>

        <p class="text-xs text-muted-foreground">
            {{ exercises.total }} ejercicios
        </p>
        <EmptyState
            v-if="!exercises.data.length"
            title="No hay ejercicios con estos filtros"
        />
        <ul v-else class="grid gap-3 md:grid-cols-2">
            <li
                v-for="e in exercises.data"
                :key="e.uuid"
                class="flex flex-col gap-2 rounded-xl border p-4"
            >
                <div
                    class="flex flex-wrap gap-1.5 text-xs text-muted-foreground"
                >
                    <span class="rounded-full border px-2 py-0.5">{{
                        e.skill
                    }}</span>
                    <span class="rounded-full border px-2 py-0.5">{{
                        e.type_label
                    }}</span>
                    <span class="rounded-full border px-2 py-0.5"
                        >Nivel {{ e.difficulty }}</span
                    >
                    <span
                        v-if="e.solved === true"
                        class="rounded-full border border-success/50 px-2 py-0.5 text-success"
                        >Resuelto</span
                    >
                    <span
                        v-else-if="e.solved === false"
                        class="rounded-full border border-destructive/40 px-2 py-0.5 text-destructive"
                        >Fallado</span
                    >
                </div>
                <p class="text-sm whitespace-pre-line">{{ e.prompt }}</p>
                <p class="text-xs text-muted-foreground">
                    {{ e.topic }} · ~{{
                        Math.ceil(e.estimated_seconds / 60)
                    }}
                    min<template v-if="e.attempts">
                        · {{ e.attempts }} intento(s)</template
                    >
                </p>
                <Button
                    size="sm"
                    variant="outline"
                    class="mt-auto self-start"
                    @click="start(e.uuid)"
                    ><Play class="size-4" /> Practicar</Button
                >
            </li>
        </ul>
        <Pagination :links="exercises.links" />
    </div>
</template>
