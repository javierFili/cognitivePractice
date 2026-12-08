<script setup lang="ts">
import { BookOpen } from '@lucide/vue';
import { ref } from 'vue';
import type { Lesson } from '@/types/exercise';

const props = defineProps<{ lesson: Lesson; open?: boolean }>();
const emit = defineEmits<{ viewed: [] }>();
const expanded = ref(!!props.open);
let reported = false;

function report() {
    if (!reported) {
        reported = true;
        emit('viewed');
    }
}
if (props.open) {
    report();
}

function toggle() {
    expanded.value = !expanded.value;
    if (expanded.value) {
        report();
    }
}
</script>

<template>
    <section
        class="rounded-xl border border-primary/30 bg-primary/5 p-4 text-sm"
        data-test="lesson-card"
    >
        <button
            type="button"
            class="flex w-full items-start gap-2 text-left"
            :aria-expanded="expanded"
            @click="toggle"
        >
            <BookOpen class="mt-0.5 size-4 shrink-0 text-primary" />
            <span class="flex-1">
                <span class="block font-semibold"
                    >Lección breve · {{ lesson.title }}</span
                >
                <span class="block text-muted-foreground">{{
                    lesson.summary
                }}</span>
            </span>
            <span class="text-xs text-primary">{{
                expanded ? 'Ocultar' : 'Leer'
            }}</span>
        </button>
        <div v-if="expanded" class="mt-3 space-y-3 leading-relaxed">
            <p class="whitespace-pre-line">{{ lesson.body }}</p>
            <div v-if="lesson.method">
                <p class="font-medium">Método: {{ lesson.method.name }}</p>
                <ol class="mt-1 list-decimal space-y-0.5 pl-5">
                    <li v-for="(s, i) in lesson.method.steps" :key="i">
                        {{ s }}
                    </li>
                </ol>
            </div>
            <div
                v-if="lesson.worked_example"
                class="rounded-lg border bg-background p-3"
            >
                <p class="font-medium">Ejemplo resuelto</p>
                <p class="mt-1 whitespace-pre-line">
                    {{ lesson.worked_example.problem }}
                </p>
                <ol
                    class="mt-2 list-decimal space-y-0.5 pl-5 text-muted-foreground"
                >
                    <li
                        v-for="(s, i) in lesson.worked_example.steps"
                        :key="i"
                        class="whitespace-pre-line"
                    >
                        {{ s }}
                    </li>
                </ol>
                <p v-if="lesson.worked_example.answer" class="mt-2">
                    <span class="font-medium">Resultado:</span>
                    {{ lesson.worked_example.answer }}
                </p>
            </div>
            <ul
                v-if="lesson.key_ideas?.length"
                class="list-disc space-y-0.5 pl-5"
            >
                <li v-for="(k, i) in lesson.key_ideas" :key="i">{{ k }}</li>
            </ul>
            <details v-if="lesson.common_pitfalls.length">
                <summary class="cursor-pointer font-medium">
                    Errores típicos
                </summary>
                <ul
                    class="mt-1 list-disc space-y-0.5 pl-5 text-muted-foreground"
                >
                    <li v-for="(k, i) in lesson.common_pitfalls" :key="i">
                        {{ k }}
                    </li>
                </ul>
            </details>
        </div>
    </section>
</template>
