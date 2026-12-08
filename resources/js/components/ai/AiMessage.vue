<script setup lang="ts">
import { computed } from 'vue';
import { renderMarkdown } from '@/lib/markdown';

const props = defineProps<{ text: string | null; notice?: string | null }>();
// Safe: renderMarkdown escapes all HTML before applying a small whitelist of formatting.
const html = computed(() => renderMarkdown(props.text ?? ''));
</script>

<template>
    <div>
        <p v-if="notice" class="text-sm text-warning">{{ notice }}</p>
        <!-- eslint-disable-next-line vue/no-v-html -->
        <div
            v-if="text"
            class="prose-ai space-y-2 text-sm leading-relaxed"
            v-html="html"
        />
    </div>
</template>

<style scoped>
.prose-ai :deep(ul) {
    list-style: disc;
    padding-left: 1.25rem;
}
.prose-ai :deep(ol) {
    list-style: decimal;
    padding-left: 1.25rem;
}
.prose-ai :deep(code) {
    font-family: ui-monospace, monospace;
    font-size: 0.9em;
    background: color-mix(in oklch, currentColor 8%, transparent);
    padding: 0 0.25rem;
    border-radius: 0.25rem;
}
.prose-ai :deep(pre) {
    overflow-x: auto;
    border-radius: 0.5rem;
    padding: 0.75rem;
    background: color-mix(in oklch, currentColor 6%, transparent);
}
.prose-ai :deep(pre code) {
    background: none;
    padding: 0;
}
</style>
