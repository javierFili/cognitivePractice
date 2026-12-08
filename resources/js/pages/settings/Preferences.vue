<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import NativeSelect from '@/components/common/NativeSelect.vue';
import ToggleField from '@/components/common/ToggleField.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { WEEKDAYS } from '@/lib/labels';
import { edit, update } from '@/routes/preferences';

type Settings = {
    timezone: string;
    locale: string;
    default_session_minutes: number;
    daily_goal_minutes: number;
    training_weekdays: number[];
    ai_enabled: boolean;
    ai_language: string;
    guided_mode: boolean;
    no_help_mode: boolean;
    show_timer: boolean;
    reduced_motion: boolean;
};

const props = defineProps<{
    settings: Settings;
    timezones: string[];
    sessionLengths: number[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Preferencias', href: edit() }] },
});

const form = useForm<Settings>({ ...props.settings });
const timezoneOptions = computed(() =>
    props.timezones.map((tz) => ({ value: tz, label: tz })),
);

function toggleDay(day: number) {
    form.training_weekdays = form.training_weekdays.includes(day)
        ? form.training_weekdays.filter((d) => d !== day)
        : [...form.training_weekdays, day].sort();
}

function submit() {
    form.submit(update(), { preserveScroll: true });
}
</script>

<template>
    <Head title="Preferencias" />

    <form class="space-y-8" @submit.prevent="submit">
        <section class="space-y-4">
            <Heading
                variant="small"
                title="Horario"
                description="La zona horaria define qué es «hoy» en tu programa."
            />
            <div class="grid gap-2">
                <Label for="timezone">Zona horaria</Label>
                <NativeSelect
                    id="timezone"
                    v-model="form.timezone"
                    :options="timezoneOptions"
                />
                <InputError :message="form.errors.timezone" />
            </div>
            <div class="grid gap-2">
                <Label>Días de entrenamiento</Label>
                <div
                    class="flex flex-wrap gap-2"
                    role="group"
                    aria-label="Días de entrenamiento"
                >
                    <button
                        v-for="day in WEEKDAYS"
                        :key="day.value"
                        type="button"
                        :aria-pressed="
                            form.training_weekdays.includes(day.value)
                        "
                        :title="day.long"
                        class="size-10 rounded-full border text-sm font-medium transition-colors"
                        :class="
                            form.training_weekdays.includes(day.value)
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'hover:bg-muted'
                        "
                        @click="toggleDay(day.value)"
                    >
                        {{ day.short }}
                    </button>
                </div>
                <p class="text-xs text-muted-foreground">
                    Los días no marcados son de descanso. Se aplican al crear o
                    reprogramar tu plan.
                </p>
                <InputError :message="form.errors.training_weekdays" />
            </div>
        </section>

        <section class="space-y-4">
            <Heading variant="small" title="Sesiones" />
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="default_session_minutes"
                        >Duración habitual</Label
                    >
                    <NativeSelect
                        id="default_session_minutes"
                        v-model="form.default_session_minutes"
                        :options="
                            sessionLengths.map((m) => ({
                                value: m,
                                label: `${m} minutos`,
                            }))
                        "
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="daily_goal_minutes"
                        >Objetivo diario (min)</Label
                    >
                    <Input
                        id="daily_goal_minutes"
                        v-model.number="form.daily_goal_minutes"
                        type="number"
                        min="5"
                        max="120"
                    />
                    <InputError :message="form.errors.daily_goal_minutes" />
                </div>
            </div>
            <ToggleField
                id="show_timer"
                v-model="form.show_timer"
                label="Mostrar temporizador"
                description="El tiempo se registra igualmente; ocultarlo reduce la presión."
            />
            <ToggleField
                id="guided_mode"
                v-model="form.guided_mode"
                label="Modo de aprendizaje guiado"
                description="Permite revelar la solución antes de responder. Esos intentos cuentan menos para el dominio."
            />
            <ToggleField
                id="no_help_mode"
                v-model="form.no_help_mode"
                label="Modo sin ayuda"
                description="Oculta pistas y tutor hasta que respondas. Útil si dependes mucho de las ayudas; se puede desactivar cuando quieras."
            />
            <ToggleField
                id="reduced_motion"
                v-model="form.reduced_motion"
                label="Reducir animaciones"
            />
        </section>

        <section class="space-y-4">
            <Heading variant="small" title="Tutor IA e idioma" />
            <ToggleField
                id="ai_enabled"
                v-model="form.ai_enabled"
                label="Usar el tutor IA"
                description="Si lo desactivas, no se envía ningún dato a proveedores de IA."
            />
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="ai_language"
                        >Idioma de las explicaciones IA</Label
                    >
                    <NativeSelect
                        id="ai_language"
                        v-model="form.ai_language"
                        :options="[
                            { value: 'es', label: 'Español' },
                            { value: 'en', label: 'English' },
                        ]"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="locale">Idioma de la interfaz</Label>
                    <NativeSelect
                        id="locale"
                        v-model="form.locale"
                        :options="[
                            { value: 'es', label: 'Español' },
                            { value: 'en', label: 'English (parcial)' },
                        ]"
                    />
                </div>
            </div>
        </section>

        <Button
            type="submit"
            :disabled="form.processing"
            data-test="save-preferences"
            >Guardar preferencias</Button
        >
    </form>
</template>
