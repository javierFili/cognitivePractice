<script setup lang="ts">
import OptionList from './OptionList.vue';
import type {
    ExerciseResponse,
    Option,
    PublicExercise,
} from '@/types/exercise';

type Question = { id: string; prompt: string; options: Option[] };

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

function choose(qid: string, key: string) {
    emit('update:modelValue', {
        answers: { ...props.modelValue.answers, [qid]: key },
    });
}
</script>

<template>
    <div class="space-y-5">
        <article
            class="max-h-96 overflow-y-auto rounded-lg border bg-muted/30 p-4 text-sm leading-relaxed whitespace-pre-line"
            lang="en"
        >
            {{ exercise.payload.passage }}
        </article>
        <div
            v-for="(q, i) in exercise.payload.questions as Question[]"
            :key="q.id"
            class="space-y-2"
        >
            <p class="text-sm font-medium">{{ i + 1 }}. {{ q.prompt }}</p>
            <OptionList
                :name="`rc-${exercise.exercise_uuid}-${q.id}`"
                :options="q.options"
                :selected="
                    modelValue.answers?.[q.id] ? [modelValue.answers[q.id]] : []
                "
                :disabled="disabled"
                @toggle="(k) => choose(q.id, k)"
            />
        </div>
    </div>
</template>
