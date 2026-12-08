<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { index as aiContent } from '@/routes/admin/ai-content';
import { index as invitations } from '@/routes/admin/invitations';
import { show as aiUsage } from '@/routes/ai-usage';
import { edit as editAppearance } from '@/routes/appearance';
import { show as exportData } from '@/routes/export';
import { edit as editLearningProfile } from '@/routes/learning-profile';
import { edit as editPreferences } from '@/routes/preferences';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { index as sessions } from '@/routes/sessions';
import type { NavItem } from '@/types';

const page = usePage();

const sidebarNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        { title: 'Cuenta', href: editProfile() },
        { title: 'Perfil de aprendizaje', href: editLearningProfile() },
        { title: 'Preferencias', href: editPreferences() },
        { title: 'Seguridad', href: editSecurity() },
        { title: 'Sesiones y dispositivos', href: sessions() },
        { title: 'Apariencia', href: editAppearance() },
        { title: 'Uso de IA', href: aiUsage() },
        { title: 'Exportar mis datos', href: exportData() },
    ];
    if (page.props.auth.user?.is_staff) {
        items.push({ title: 'Invitaciones', href: invitations() });
        items.push({ title: 'Contenido IA (revisión)', href: aiContent() });
    }
    return items;
});

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="px-4 py-6">
        <Heading
            title="Perfil"
            description="Tu cuenta, tus preferencias y tus datos"
        />

        <div class="flex flex-col lg:flex-row lg:space-x-12">
            <aside class="w-full max-w-xl lg:w-56">
                <nav
                    class="flex gap-1 overflow-x-auto pb-2 lg:flex-col lg:overflow-visible lg:pb-0"
                    aria-label="Ajustes"
                >
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        variant="ghost"
                        :class="[
                            'shrink-0 justify-start lg:w-full',
                            { 'bg-muted': isCurrentOrParentUrl(item.href) },
                        ]"
                        as-child
                    >
                        <Link :href="item.href">{{ item.title }}</Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="my-6 lg:hidden" />

            <div class="flex-1 md:max-w-2xl">
                <section class="max-w-xl space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
