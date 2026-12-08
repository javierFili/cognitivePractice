<script setup lang="ts">
import { cn } from '@/lib/utils';

type Option = { value: string | number; label: string };

const model = defineModel<string | number | null>();
const props = defineProps<{
    options: Option[];
    id?: string;
    class?: string;
    placeholder?: string;
}>();
</script>

<template>
    <select
        :id="id"
        v-model="model"
        :class="
            cn(
                'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30',
                props.class,
            )
        "
    >
        <option v-if="placeholder" :value="null" disabled>
            {{ placeholder }}
        </option>
        <option
            v-for="option in options"
            :key="option.value"
            :value="option.value"
        >
            {{ option.label }}
        </option>
    </select>
</template>
