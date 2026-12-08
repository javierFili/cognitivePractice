<script setup lang="ts">
/**
 * Item-by-item review rebuilt by the original report module from the stored session (deterministic items:
 * the same seed regenerates the same exercises). Only available once the evaluation is completed.
 */
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { CX } from '@/modules/cognitive-test/review';
import type { EngineSession } from '@/modules/cognitive-test/types';
import {
    index as evaluationIndex,
    show as showRoute,
} from '@/routes/evaluation';
import type { EvaluationSummary } from '@/types/evaluation';
import '../../../css/cognitive-test.css';

const props = defineProps<{
    attempt: EvaluationSummary;
    session: EngineSession;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Evaluación Cognitiva', href: evaluationIndex() },
            { title: 'Revisión', href: '#' },
        ],
    },
});

const filter = ref<'all' | 'errors'>('all');
const html = computed(() => {
    try {
        return CX.report!.reviewHtml(props.session, filter.value);
    } catch (e) {
        return `<div class="card storage-alert">No se pudo reconstruir la revisión (${CX.util.escape((e as Error).message)}).</div>`;
    }
});
</script>

<template>
    <Head title="Revisión de la Evaluación Cognitiva" />
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-4 p-2 sm:p-4">
        <div class="flex flex-wrap items-center gap-2 px-2 sm:px-0">
            <h1 class="mr-auto text-xl font-semibold">
                Revisión · {{ attempt.date }} · Forma {{ attempt.form ?? '?' }}
            </h1>
            <Button
                size="sm"
                :variant="filter === 'all' ? 'default' : 'outline'"
                :aria-pressed="filter === 'all'"
                @click="filter = 'all'"
                >Todas</Button
            >
            <Button
                size="sm"
                :variant="filter === 'errors' ? 'default' : 'outline'"
                :aria-pressed="filter === 'errors'"
                @click="filter = 'errors'"
                >Solo errores</Button
            >
            <Button size="sm" variant="ghost" as-child
                ><Link :href="showRoute(attempt.uuid)">Volver</Link></Button
            >
        </div>
        <div class="cx-stage">
            <!-- eslint-disable-next-line vue/no-v-html -->
            <div
                class="report"
                data-test="evaluation-review-body"
                v-html="html"
            />
        </div>
    </div>
</template>
