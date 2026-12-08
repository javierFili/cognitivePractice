<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

const props = defineProps<{
    passwordRules: string;
    registrationMode: 'invite' | 'open' | 'closed';
    invitation: { token: string; email: string } | null;
    invitationInvalid: boolean;
}>();

const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
const canRegister =
    props.registrationMode === 'open' ||
    (props.registrationMode === 'invite' && props.invitation !== null);

defineOptions({
    layout: {
        title: 'Crear cuenta',
        description: 'COGNITIVE X funciona por invitación',
    },
});
</script>

<template>
    <Head title="Crear cuenta" />

    <div
        v-if="!canRegister"
        class="space-y-4 text-center"
        data-test="registration-unavailable"
    >
        <p v-if="invitationInvalid" class="text-sm text-destructive">
            Esta invitación no es válida o ha caducado.
        </p>
        <p class="text-sm text-muted-foreground">
            <template v-if="registrationMode === 'closed'">
                El registro está cerrado.
            </template>
            <template v-else>
                Para crear una cuenta necesitas un enlace de invitación. Pídelo
                a la persona que administra esta instancia.
            </template>
        </p>
        <TextLink :href="login()" class="text-sm underline underline-offset-4">
            Volver a iniciar sesión
        </TextLink>
    </div>

    <Form
        v-else
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <input
            v-if="invitation"
            type="hidden"
            name="invitation"
            :value="invitation.token"
        />
        <input type="hidden" name="timezone" :value="timezone" />

        <div class="grid gap-6">
            <InputError :message="errors.invitation" />

            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="name"
                    name="name"
                    placeholder="Tu nombre"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Correo electrónico</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="2"
                    autocomplete="email"
                    name="email"
                    :default-value="invitation?.email"
                    :readonly="!!invitation"
                    placeholder="correo@ejemplo.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Contraseña</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="3"
                    autocomplete="new-password"
                    name="password"
                    placeholder="Contraseña"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirmar contraseña</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="4"
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="Repite la contraseña"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                tabindex="5"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                Crear cuenta
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            ¿Ya tienes cuenta?
            <TextLink
                :href="login()"
                class="underline underline-offset-4"
                :tabindex="6"
                >Inicia sesión</TextLink
            >
        </div>
    </Form>
</template>
