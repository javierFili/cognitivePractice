<script setup lang="ts">
import { computed } from 'vue';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

/** Template with ___N___ blanks: free inputs for code (short_programming) or selects for grammar. */
const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const isCode = props.exercise.type === 'short_programming';
const source = computed<string>(
    () =>
        (isCode
            ? props.exercise.payload.template
            : props.exercise.payload.text) ?? '',
);
const blankOptions = computed<Record<string, string[]>>(() =>
    Object.fromEntries(
        (props.exercise.payload.blanks ?? []).map(
            (b: { id: string; options?: string[] }) => [b.id, b.options ?? []],
        ),
    ),
);
const parts = computed(() =>
    source.value.split(/(___\w+___)/g).map((part) => {
        const m = part.match(/^___(\w+)___$/);

        return m ? { blank: m[1] } : { text: part };
    }),
);

function update(id: string, value: string) {
    emit('update:modelValue', {
        blanks: { ...props.modelValue.blanks, [id]: value },
    });
}
</script>

<template>
    <p
        v-if="exercise.payload.description"
        class="mb-3 text-sm whitespace-pre-line text-muted-foreground"
    >
        {{ exercise.payload.description }}
    </p>
    <div
        class="rounded-lg border p-4 leading-loose"
        :class="
            isCode
                ? 'overflow-x-auto bg-muted/40 font-mono text-sm whitespace-pre'
                : 'text-base whitespace-pre-line'
        "
    >
        <div
            v-if="isCode && exercise.payload.language"
            class="mb-2 text-xs tracking-wide text-muted-foreground uppercase"
        >
            {{ exercise.payload.language }}
        </div>
        <template v-for="(part, i) in parts" :key="i">
            <span v-if="part.text !== undefined">{{ part.text }}</span>
            <select
                v-else-if="blankOptions[part.blank!]?.length"
                :aria-label="`Hueco ${part.blank}`"
                :disabled="disabled"
                :value="modelValue.blanks?.[part.blank!] ?? ''"
                class="mx-1 rounded-md border-2 border-dashed border-primary/60 bg-background px-2 py-0.5 text-sm"
                @change="
                    update(
                        part.blank!,
                        ($event.target as HTMLSelectElement).value,
                    )
                "
            >
                <option value="">({{ part.blank }}) …</option>
                <option
                    v-for="o in blankOptions[part.blank!]"
                    :key="o"
                    :value="o"
                >
                    {{ o }}
                </option>
            </select>
            <input
                v-else
                :aria-label="`Hueco ${part.blank}`"
                :disabled="disabled"
                :value="modelValue.blanks?.[part.blank!] ?? ''"
                :placeholder="part.blank"
                autocomplete="off"
                spellcheck="false"
                class="mx-1 w-40 rounded-md border-2 border-dashed border-primary/60 bg-background px-2 py-0.5 font-mono text-sm"
                @input="
                    update(
                        part.blank!,
                        ($event.target as HTMLInputElement).value,
                    )
                "
            />
        </template>
    </div>
</template>
