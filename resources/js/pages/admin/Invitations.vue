<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import EmptyState from '@/components/common/EmptyState.vue';
import NativeSelect from '@/components/common/NativeSelect.vue';
import Pagination from '@/components/common/Pagination.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTime, ROLE_LABELS } from '@/lib/labels';
import { destroy, index, store } from '@/routes/admin/invitations';
import type { Paginated } from '@/types/cognitive';

type InvitationRow = {
    id: number;
    email: string;
    role: string;
    expires_at: string;
    accepted_at: string | null;
    usable: boolean;
};

defineProps<{
    invitations: Paginated<InvitationRow>;
    registrationMode: string;
    createdLink: string | null;
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Invitaciones', href: index() }] },
});

const form = useForm({ email: '', role: 'learner' });
const copied = ref(false);

async function copy(link: string) {
    await navigator.clipboard.writeText(link);
    copied.value = true;
}
</script>

<template>
    <Head title="Invitaciones" />

    <section class="space-y-4">
        <Heading
            variant="small"
            title="Invitar a una persona"
            :description="`Modo de registro actual: ${registrationMode}. El enlace se muestra una sola vez.`"
        />

        <div
            v-if="createdLink"
            class="space-y-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm dark:border-emerald-900 dark:bg-emerald-950/40"
        >
            <p class="font-medium">Enlace de invitación (cópialo ahora):</p>
            <code class="block text-xs break-all" data-test="invitation-link">{{
                createdLink
            }}</code>
            <Button size="sm" variant="outline" @click="copy(createdLink)">{{
                copied ? 'Copiado' : 'Copiar'
            }}</Button>
        </div>

        <form
            class="grid gap-3 sm:grid-cols-[1fr_10rem_auto] sm:items-end"
            @submit.prevent="
                form.submit(store(), {
                    preserveScroll: true,
                    onSuccess: () => form.reset('email'),
                })
            "
        >
            <div class="grid gap-2">
                <Label for="email">Correo</Label>
                <Input id="email" v-model="form.email" type="email" required />
            </div>
            <div class="grid gap-2">
                <Label for="role">Rol</Label>
                <NativeSelect
                    id="role"
                    v-model="form.role"
                    :options="[
                        { value: 'learner', label: 'Aprendiz' },
                        { value: 'admin', label: 'Administrador' },
                    ]"
                />
            </div>
            <Button type="submit" :disabled="form.processing"
                >Crear invitación</Button
            >
        </form>
        <InputError :message="form.errors.email" />
    </section>

    <section class="space-y-3">
        <Heading variant="small" title="Invitaciones" />
        <EmptyState
            v-if="!invitations.data.length"
            title="Aún no hay invitaciones"
        />
        <ul v-else class="divide-y rounded-lg border text-sm">
            <li
                v-for="i in invitations.data"
                :key="i.id"
                class="flex flex-wrap items-center gap-3 p-3"
            >
                <div class="flex-1">
                    <p class="font-medium">{{ i.email }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ ROLE_LABELS[i.role] }} ·
                        <template v-if="i.accepted_at"
                            >aceptada
                            {{ formatDateTime(i.accepted_at) }}</template
                        >
                        <template v-else-if="i.usable"
                            >caduca {{ formatDateTime(i.expires_at) }}</template
                        >
                        <template v-else>caducada o revocada</template>
                    </p>
                </div>
                <Button
                    v-if="i.usable"
                    size="sm"
                    variant="outline"
                    @click="
                        router.delete(destroy(i.id).url, {
                            preserveScroll: true,
                        })
                    "
                    >Revocar</Button
                >
            </li>
        </ul>
        <Pagination :links="invitations.links" />
    </section>
</template>
