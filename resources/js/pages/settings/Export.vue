<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { csv, json, show } from '@/routes/export';

defineProps<{
    counts: {
        attempts: number;
        sessions: number;
        reports: number;
        ai_interactions: number;
    };
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Exportar mis datos', href: show() }] },
});
</script>

<template>
    <Head title="Exportar mis datos" />
    <div class="space-y-6">
        <Heading
            variant="small"
            title="Exportar mis datos"
            description="Descarga una copia de todo lo que COGNITIVE X guarda sobre tu aprendizaje."
        />
        <p class="text-sm text-muted-foreground">
            Ahora mismo: {{ counts.attempts }} respuestas,
            {{ counts.sessions }} sesiones, {{ counts.reports }} informes y
            {{ counts.ai_interactions }} conversaciones con el tutor IA. La
            exportación nunca incluye tu contraseña, claves de dispositivos ni
            secretos de doble factor.
        </p>
        <div class="space-y-3">
            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-4"
            >
                <div>
                    <p class="font-medium">Copia completa (JSON)</p>
                    <p class="text-sm text-muted-foreground">
                        Cuenta, perfil, programa, sesiones, respuestas,
                        habilidades, evaluaciones, informes y tutor IA.
                    </p>
                </div>
                <Button
                    as="a"
                    :href="json().url"
                    download
                    data-test="export-json"
                    ><Download class="size-4" /> Descargar JSON</Button
                >
            </div>
            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-4"
            >
                <div>
                    <p class="font-medium">Respuestas (CSV)</p>
                    <p class="text-sm text-muted-foreground">
                        Una fila por respuesta, lista para abrir en una hoja de
                        cálculo.
                    </p>
                </div>
                <Button
                    as="a"
                    variant="outline"
                    :href="csv().url"
                    download
                    data-test="export-csv"
                    ><Download class="size-4" /> Descargar CSV</Button
                >
            </div>
        </div>
    </div>
</template>
