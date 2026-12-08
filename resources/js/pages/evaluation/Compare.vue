<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ComparisonTable from '@/components/evaluation/ComparisonTable.vue';
import ValidityNotice from '@/components/evaluation/ValidityNotice.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { compare, index as evaluationIndex } from '@/routes/evaluation';
import type {
    EvaluationComparison,
    EvaluationSummary,
} from '@/types/evaluation';

const props = defineProps<{
    comparison: EvaluationComparison;
    options: EvaluationSummary[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Evaluación Cognitiva', href: evaluationIndex() },
            { title: 'Comparar', href: '#' },
        ],
    },
});

const a = ref(props.comparison.before.uuid);
const b = ref(props.comparison.after.uuid);
const label = (o: EvaluationSummary) => `${o.date} · Forma ${o.form ?? '?'}`;

function submit(): void {
    if (a.value && b.value && a.value !== b.value) {
        router.get(compare({ query: { a: a.value, b: b.value } }).url);
    }
}
</script>

<template>
    <Head title="Comparar evaluaciones" />
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-semibold">Comparar evaluaciones</h1>
            <div class="mt-1"><ValidityNotice /></div>
        </div>
        <form
            class="flex flex-col gap-2 sm:flex-row sm:items-end"
            @submit.prevent="submit"
        >
            <label class="flex flex-1 flex-col gap-1 text-sm"
                >Antes
                <select
                    v-model="a"
                    class="h-10 rounded-md border bg-background px-2"
                >
                    <option v-for="o in options" :key="o.uuid" :value="o.uuid">
                        {{ label(o) }}
                    </option>
                </select></label
            >
            <label class="flex flex-1 flex-col gap-1 text-sm"
                >Después
                <select
                    v-model="b"
                    class="h-10 rounded-md border bg-background px-2"
                >
                    <option v-for="o in options" :key="o.uuid" :value="o.uuid">
                        {{ label(o) }}
                    </option>
                </select></label
            >
            <Button type="submit" :disabled="a === b">Comparar</Button>
        </form>
        <Card>
            <CardHeader
                ><CardTitle class="text-base">Resultado</CardTitle></CardHeader
            >
            <CardContent
                ><ComparisonTable :comparison="comparison"
            /></CardContent>
        </Card>
    </div>
</template>
