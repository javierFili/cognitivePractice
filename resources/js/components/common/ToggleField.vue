<script setup lang="ts">
const model = defineModel<boolean>({ required: true });
defineProps<{ id: string; label: string; description?: string }>();
</script>

<template>
    <label
        :for="id"
        class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 hover:bg-muted/40"
    >
        <input
            :id="id"
            v-model="model"
            type="checkbox"
            class="mt-0.5 size-4 accent-primary"
        />
        <span class="grid gap-0.5">
            <span class="text-sm font-medium">{{ label }}</span>
            <span v-if="description" class="text-xs text-muted-foreground">{{
                description
            }}</span>
        </span>
    </label>
</template>
