<script setup lang="ts">
import type { Option } from '@/types/exercise';

/** Accessible radio/checkbox list of options (keyboard: Tab + Space/arrows via native inputs). */
const props = defineProps<{
    options: Option[];
    selected: string[];
    multiple?: boolean;
    disabled?: boolean;
    name: string;
}>();
const emit = defineEmits<{ toggle: [key: string] }>();
const isGrid = (label: string) => /[■□▲△●○◆◇]/.test(label);
</script>

<template>
    <fieldset class="grid gap-2" :disabled="disabled">
        <legend class="sr-only">Opciones</legend>
        <label
            v-for="(option, i) in props.options"
            :key="option.key"
            class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors hover:bg-accent/50 has-[:checked]:border-primary has-[:checked]:bg-primary/5 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring"
            :class="disabled ? 'cursor-default opacity-80' : ''"
        >
            <input
                :type="multiple ? 'checkbox' : 'radio'"
                :name="name"
                :value="option.key"
                :checked="selected.includes(option.key)"
                class="mt-1 size-4 accent-primary"
                @change="emit('toggle', option.key)"
            />
            <span class="text-sm font-medium text-muted-foreground"
                >{{ String.fromCharCode(65 + i) }}.</span
            >
            <span
                class="text-sm leading-relaxed"
                :class="
                    isGrid(option.label) ? 'font-mono whitespace-pre-line' : ''
                "
                >{{
                    isGrid(option.label)
                        ? option.label.split(' / ').join('\n')
                        : option.label
                }}</span
            >
        </label>
    </fieldset>
</template>
