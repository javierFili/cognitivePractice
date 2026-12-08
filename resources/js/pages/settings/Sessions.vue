<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Monitor, Smartphone } from '@lucide/vue';
import EmptyState from '@/components/common/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { formatDateTime } from '@/lib/labels';
import { revoke as revokeDevice } from '@/routes/devices';
import { destroy, destroyOthers, index } from '@/routes/sessions';

type SessionRow = {
    key: string;
    ip_address: string | null;
    agent: { browser: string; platform: string; mobile: boolean };
    last_active: string;
    is_current: boolean;
};
type DeviceRow = {
    uuid: string;
    label: string | null;
    user_agent: string | null;
    last_seen_at: string | null;
    revoked: boolean;
};

defineProps<{ sessions: SessionRow[]; devices: DeviceRow[] }>();
defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Sesiones y dispositivos', href: index() }],
    },
});

const page = usePage();
const tz = page.props.preferences?.timezone as string | undefined;
const form = useForm({ password: '' });

function closeSession(key: string) {
    router.delete(destroy(key).url, { preserveScroll: true });
}
function closeOthers() {
    form.submit(destroyOthers(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
function unlink(uuid: string) {
    router.delete(revokeDevice(uuid).url, { preserveScroll: true });
}
</script>

<template>
    <Head title="Sesiones y dispositivos" />

    <section class="space-y-4">
        <Heading
            variant="small"
            title="Sesiones activas"
            description="Navegadores con la sesión iniciada en tu cuenta."
        />
        <ul class="divide-y rounded-lg border">
            <li
                v-for="s in sessions"
                :key="s.key"
                class="flex items-center gap-3 p-3"
            >
                <component
                    :is="s.agent.mobile ? Smartphone : Monitor"
                    class="size-5 text-muted-foreground"
                />
                <div class="flex-1 text-sm">
                    <p class="font-medium">
                        {{ s.agent.browser }} · {{ s.agent.platform }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ s.ip_address ?? 'IP desconocida' }} ·
                        <span
                            v-if="s.is_current"
                            class="font-medium text-emerald-700 dark:text-emerald-400"
                            >esta sesión</span
                        >
                        <span v-else
                            >última actividad
                            {{ formatDateTime(s.last_active, tz) }}</span
                        >
                    </p>
                </div>
                <Button
                    v-if="!s.is_current"
                    variant="outline"
                    size="sm"
                    @click="closeSession(s.key)"
                    >Cerrar</Button
                >
            </li>
        </ul>

        <form
            class="space-y-3 rounded-lg border p-4"
            @submit.prevent="closeOthers"
        >
            <p class="text-sm">
                Cerrar todas las demás sesiones (te pedimos la contraseña por
                seguridad).
            </p>
            <div class="grid gap-2">
                <Label for="password">Contraseña actual</Label>
                <PasswordInput
                    id="password"
                    v-model="form.password"
                    autocomplete="current-password"
                />
                <InputError :message="form.errors.password" />
            </div>
            <Button
                type="submit"
                variant="secondary"
                :disabled="form.processing || !form.password"
                >Cerrar las demás sesiones</Button
            >
        </form>
    </section>

    <section class="space-y-4">
        <Heading
            variant="small"
            title="Dispositivos vinculados"
            description="Dispositivos que han sincronizado práctica sin conexión."
        />
        <EmptyState
            v-if="!devices.length"
            title="Sin dispositivos"
            description="Aparecerán aquí cuando uses la app instalada o sincronices práctica sin conexión."
        />
        <ul v-else class="divide-y rounded-lg border">
            <li
                v-for="d in devices"
                :key="d.uuid"
                class="flex items-center gap-3 p-3 text-sm"
            >
                <div class="flex-1">
                    <p class="font-medium">{{ d.label ?? 'Dispositivo' }}</p>
                    <p class="text-xs text-muted-foreground">
                        Visto {{ formatDateTime(d.last_seen_at, tz) }}
                    </p>
                </div>
                <span v-if="d.revoked" class="text-xs text-muted-foreground"
                    >Desvinculado</span
                >
                <Button
                    v-else
                    variant="outline"
                    size="sm"
                    @click="unlink(d.uuid)"
                    >Desvincular</Button
                >
            </li>
        </ul>
    </section>
</template>
