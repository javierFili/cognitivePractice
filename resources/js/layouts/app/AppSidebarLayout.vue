<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import MobileBottomNav from '@/components/MobileBottomNav.vue';
import { Toaster } from '@/components/ui/sonner';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

// Focus mode on mobile: no bottom bar while answering a training session or the evaluation.
const page = usePage();
const focus = computed(() =>
    /^\/(train\/sessions\/[^/?]+|evaluation\/[^/?]+\/run)(\?|$)/.test(page.url),
);
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar class="print:hidden" />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" class="print:hidden" />
            <div
                :class="
                    focus
                        ? 'pb-[env(safe-area-inset-bottom)]'
                        : 'pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0'
                "
            >
                <slot />
            </div>
        </AppContent>
        <MobileBottomNav v-if="!focus" class="print:hidden" />
        <Toaster />
    </AppShell>
</template>
