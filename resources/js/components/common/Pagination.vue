<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types/cognitive';

defineProps<{ links: PaginationLink[] }>();

function clean(label: string): string {
    return label
        .replace('&laquo; Previous', '‹ Anterior')
        .replace('Next &raquo;', 'Siguiente ›')
        .replace(/&[a-z]+;/g, '');
}
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="flex flex-wrap gap-1"
        aria-label="Paginación"
    >
        <template v-for="(link, i) in links" :key="i">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="rounded-md border px-3 py-1.5 text-sm"
                :class="
                    link.active
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-muted'
                "
                >{{ clean(link.label) }}</Link
            >
            <span v-else class="px-3 py-1.5 text-sm text-muted-foreground">{{
                clean(link.label)
            }}</span>
        </template>
    </nav>
</template>
