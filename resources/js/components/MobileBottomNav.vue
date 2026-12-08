<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Ellipsis, UserRound } from '@lucide/vue';
import { ref } from 'vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { mainNav } from '@/lib/navigation';
import { edit as profile } from '@/routes/profile';

/** Mobile bottom bar: Inicio · Entrenar · Evaluar · Progreso · Más (sheet with the remaining sections). */
const { isCurrentUrl } = useCurrentUrl();
const items = mainNav.filter((i) => i.mobile);
const more = mainNav.filter((i) => !i.mobile);
const open = ref(false);
const moreActive = () => more.some((i) => isCurrentUrl(i.href));

router.on('navigate', () => (open.value = false));
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-40 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
        aria-label="Navegación principal"
    >
        <ul class="grid grid-cols-5">
            <li v-for="item in items" :key="item.title">
                <Link
                    :href="item.href"
                    class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px]"
                    :class="
                        isCurrentUrl(item.href)
                            ? 'text-primary'
                            : 'text-muted-foreground'
                    "
                    :aria-current="isCurrentUrl(item.href) ? 'page' : undefined"
                >
                    <component :is="item.icon" class="size-5" />
                    {{ item.mobile }}
                </Link>
            </li>
            <li>
                <button
                    type="button"
                    class="flex min-h-14 w-full flex-col items-center justify-center gap-0.5 text-[11px]"
                    :class="
                        moreActive() ? 'text-primary' : 'text-muted-foreground'
                    "
                    aria-haspopup="dialog"
                    :aria-expanded="open"
                    data-test="mobile-more"
                    @click="open = true"
                >
                    <Ellipsis class="size-5" />
                    Más
                </button>
            </li>
        </ul>
    </nav>
    <Sheet v-model:open="open">
        <SheetContent
            side="bottom"
            class="max-h-[85dvh] overflow-y-auto rounded-t-xl pb-[calc(1rem+env(safe-area-inset-bottom))]"
        >
            <SheetHeader>
                <SheetTitle>Más secciones</SheetTitle>
                <SheetDescription class="sr-only"
                    >Resto de secciones de la aplicación</SheetDescription
                >
            </SheetHeader>
            <ul class="grid grid-cols-2 gap-2 px-4">
                <li v-for="item in more" :key="item.title">
                    <Link
                        :href="item.href"
                        class="flex min-h-12 items-center gap-2 rounded-lg border px-3 text-sm"
                        :class="
                            isCurrentUrl(item.href)
                                ? 'border-primary text-primary'
                                : ''
                        "
                        :aria-current="
                            isCurrentUrl(item.href) ? 'page' : undefined
                        "
                    >
                        <component :is="item.icon" class="size-4 shrink-0" />
                        <span class="min-w-0">{{ item.title }}</span>
                    </Link>
                </li>
                <li>
                    <Link
                        :href="profile()"
                        class="flex min-h-12 items-center gap-2 rounded-lg border px-3 text-sm"
                    >
                        <UserRound class="size-4 shrink-0" /> Perfil y ajustes
                    </Link>
                </li>
            </ul>
        </SheetContent>
    </Sheet>
</template>
