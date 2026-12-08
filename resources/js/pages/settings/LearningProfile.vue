<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import NativeSelect from '@/components/common/NativeSelect.vue';
import TagInput from '@/components/common/TagInput.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, update } from '@/routes/learning-profile';

type Profile = {
    primary_language: string;
    english_level: string | null;
    professional_interest: string | null;
    current_technologies: string[] | null;
    technical_goal: string | null;
    future_interests: string[] | null;
    learning_preferences: string[] | null;
    notes: string | null;
};

const props = defineProps<{ profile: Profile }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Perfil de aprendizaje', href: edit() }] },
});

const form = useForm({
    ...props.profile,
    professional_interest: props.profile.professional_interest ?? '',
    technical_goal: props.profile.technical_goal ?? '',
    notes: props.profile.notes ?? '',
    current_technologies: props.profile.current_technologies ?? [],
    future_interests: props.profile.future_interests ?? [],
    learning_preferences: props.profile.learning_preferences ?? [],
});

const levels = ['A1', 'A1-A2', 'A2', 'B1', 'B2', 'C1', 'C2'].map((l) => ({
    value: l,
    label: l,
}));
</script>

<template>
    <Head title="Perfil de aprendizaje" />

    <form
        class="space-y-6"
        @submit.prevent="form.submit(update(), { preserveScroll: true })"
    >
        <Heading
            variant="small"
            title="Perfil de aprendizaje"
            description="Personaliza el programa y el contexto que usa el tutor. No se comparte con nadie."
        />

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="primary_language">Idioma principal</Label>
                <NativeSelect
                    id="primary_language"
                    v-model="form.primary_language"
                    :options="[
                        { value: 'es', label: 'Español' },
                        { value: 'en', label: 'English' },
                    ]"
                />
            </div>
            <div class="grid gap-2">
                <Label for="english_level">Nivel de inglés (aprox.)</Label>
                <NativeSelect
                    id="english_level"
                    v-model="form.english_level"
                    :options="levels"
                    placeholder="Sin indicar"
                />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="professional_interest">Interés profesional</Label>
            <Input
                id="professional_interest"
                v-model="form.professional_interest"
                placeholder="p. ej. desarrollo backend"
            />
            <InputError :message="form.errors.professional_interest" />
        </div>
        <div class="grid gap-2">
            <Label for="technical_goal">Objetivo técnico</Label>
            <Input
                id="technical_goal"
                v-model="form.technical_goal"
                placeholder="p. ej. Java y Spring Boot"
            />
        </div>
        <div class="grid gap-2">
            <Label for="current_technologies">Tecnologías actuales</Label>
            <TagInput
                id="current_technologies"
                v-model="form.current_technologies"
            />
        </div>
        <div class="grid gap-2">
            <Label for="future_interests">Intereses futuros</Label>
            <TagInput id="future_interests" v-model="form.future_interests" />
        </div>
        <div class="grid gap-2">
            <Label for="learning_preferences"
                >Preferencias de aprendizaje</Label
            >
            <TagInput
                id="learning_preferences"
                v-model="form.learning_preferences"
            />
        </div>
        <div class="grid gap-2">
            <Label for="notes">Notas</Label>
            <textarea
                id="notes"
                v-model="form.notes"
                rows="3"
                maxlength="2000"
                class="rounded-md border border-input bg-transparent p-3 text-sm dark:bg-input/30"
            />
            <InputError :message="form.errors.notes" />
        </div>

        <Button type="submit" :disabled="form.processing">Guardar</Button>
    </form>
</template>
