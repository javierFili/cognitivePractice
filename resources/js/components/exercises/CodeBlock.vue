<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        code: string;
        language?: string;
        selectable?: boolean;
        selectedLine?: number | null;
        disabled?: boolean;
    }>(),
    { language: '', selectable: false, selectedLine: null, disabled: false },
);
const emit = defineEmits<{ select: [line: number] }>();
const lines = computed(() => props.code.replace(/\n$/, '').split('\n'));
</script>

<template>
    <div
        class="overflow-x-auto rounded-lg border bg-muted/40 text-sm"
        tabindex="0"
        :aria-label="`Código ${language}`"
    >
        <div
            v-if="language"
            class="border-b px-3 py-1 text-xs tracking-wide text-muted-foreground uppercase"
        >
            {{ language }}
        </div>
        <ol class="py-2 font-mono">
            <li v-for="(line, i) in lines" :key="i" class="flex">
                <component
                    :is="selectable ? 'button' : 'span'"
                    :type="selectable ? 'button' : undefined"
                    :disabled="selectable ? disabled : undefined"
                    :aria-pressed="
                        selectable ? selectedLine === i + 1 : undefined
                    "
                    :aria-label="
                        selectable ? `Seleccionar línea ${i + 1}` : undefined
                    "
                    class="flex w-full text-left"
                    :class="[
                        selectable && !disabled
                            ? 'cursor-pointer hover:bg-accent'
                            : '',
                        selectedLine === i + 1
                            ? 'bg-warning/20 ring-1 ring-warning ring-inset'
                            : '',
                    ]"
                    @click="selectable && !disabled && emit('select', i + 1)"
                >
                    <span
                        class="w-10 shrink-0 pr-3 text-right text-muted-foreground select-none"
                        >{{ i + 1 }}</span
                    >
                    <span class="pr-4 whitespace-pre">{{ line || ' ' }}</span>
                </component>
            </li>
        </ol>
    </div>
</template>
