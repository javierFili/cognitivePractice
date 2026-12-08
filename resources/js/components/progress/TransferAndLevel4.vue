<script setup lang="ts">
import { CheckCircle2, Lock } from '@lucide/vue';
import { computed } from 'vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

/**
 * Transfer profile T1–T5 per skill (GENERAL_COGNITIVE_TRANSFER.md §3) and Level 4 areas with what is missing to
 * open them. Values without enough evidence are shown as «—», never as 0. These are training indicators, not a
 * psychometric measure.
 */
export type TransferCell = { value: number | null; valid: boolean; n: number };
export type TransferProfile = {
    t1: TransferCell;
    t2: TransferCell;
    t3: TransferCell;
    t4: TransferCell;
    t5: TransferCell;
    familiarity_gap: number | null;
    transfer_gap: number | null;
    main_format_label: string | null;
    formats_transferred: string[];
};

const props = defineProps<{
    skills: {
        code: string;
        name: string;
        transfer_profile?: TransferProfile | null;
    }[];
    level4: {
        topic: string;
        label: string;
        open: boolean;
        missing: string[];
    }[];
}>();

const COLUMNS = [
    {
        key: 't1',
        label: 'Conocidos',
        hint: 'Ítems ya vistos o formatos muy practicados',
    },
    {
        key: 't2',
        label: 'Nuevos',
        hint: 'Primer intento de ítems nuevos del mismo formato',
    },
    { key: 't3', label: 'Retención', hint: 'Ítems nuevos ≥ 7 días después' },
    { key: 't4', label: 'Explicación', hint: 'Calidad de tus explicaciones' },
    {
        key: 't5',
        label: 'Otro formato',
        hint: 'Primer intento en otro formato o contexto',
    },
] as const;

const rows = computed(() =>
    props.skills.filter(
        (s) =>
            s.transfer_profile &&
            COLUMNS.some(
                (c) => (s.transfer_profile as TransferProfile)[c.key].n > 0,
            ),
    ),
);

function note(t: TransferProfile): string | null {
    if (t.familiarity_gap !== null && t.familiarity_gap >= 25) {
        return 'Rindes mejor en lo conocido que en lo nuevo: conviene variar los ejercicios.';
    }
    if (t.transfer_gap !== null && t.transfer_gap >= 30) {
        return `Lo dominas sobre todo en formato «${t.main_format_label ?? 'habitual'}»: el sistema te propondrá otros formatos.`;
    }

    return null;
}
</script>

<template>
    <Card data-test="transfer-profile">
        <CardHeader>
            <CardTitle class="text-base">Transferencia</CardTitle>
            <CardDescription
                >Si lo aprendido funciona en ejercicios nuevos, en otros
                formatos y con el paso del tiempo. «—» significa evidencia
                insuficiente. Son indicadores del entrenamiento, no una medida
                psicométrica.</CardDescription
            >
        </CardHeader>
        <CardContent>
            <p v-if="!rows.length" class="text-sm text-muted-foreground">
                Aún no hay datos suficientes. Aparecerán al practicar ejercicios
                nuevos y de distintos formatos.
            </p>
            <div
                v-else
                class="-mx-4 overflow-x-auto px-4"
                tabindex="0"
                role="region"
                aria-label="Tabla de transferencia (desplazable)"
            >
                <table class="w-full min-w-[34rem] text-sm">
                    <caption class="sr-only">
                        Perfil de transferencia por habilidad, en porcentaje
                    </caption>
                    <thead>
                        <tr class="text-left text-xs text-muted-foreground">
                            <th scope="col" class="py-1 pr-2 font-normal">
                                Habilidad
                            </th>
                            <th
                                v-for="c in COLUMNS"
                                :key="c.key"
                                scope="col"
                                class="px-1 py-1 text-right font-normal"
                                :title="c.hint"
                            >
                                {{ c.label }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="s in rows" :key="s.code">
                            <tr class="border-t">
                                <th scope="row" class="py-1.5 pr-2 font-medium">
                                    {{ s.name }}
                                    <span
                                        v-if="
                                            s.transfer_profile
                                                ?.formats_transferred.length
                                        "
                                        class="block text-xs font-normal text-muted-foreground"
                                        >Transferido a:
                                        {{
                                            s.transfer_profile.formats_transferred.join(
                                                ', ',
                                            )
                                        }}</span
                                    >
                                </th>
                                <td
                                    v-for="c in COLUMNS"
                                    :key="c.key"
                                    class="px-1 py-1.5 text-right tabular-nums"
                                    :class="
                                        s.transfer_profile![c.key].valid
                                            ? ''
                                            : 'text-muted-foreground'
                                    "
                                    :title="`${s.transfer_profile![c.key].n} intentos`"
                                >
                                    {{
                                        s.transfer_profile![c.key].valid
                                            ? Math.round(
                                                  s.transfer_profile![c.key]
                                                      .value ?? 0,
                                              )
                                            : '—'
                                    }}
                                </td>
                            </tr>
                            <tr v-if="note(s.transfer_profile!)">
                                <td
                                    colspan="6"
                                    class="pb-2 text-xs text-muted-foreground"
                                >
                                    {{ note(s.transfer_profile!) }}
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </CardContent>
    </Card>

    <Card data-test="level4-map">
        <CardHeader>
            <CardTitle class="text-base"
                >Nivel 4 · Integración cognitiva avanzada</CardTitle
            >
            <CardDescription
                >Ejercicios que combinan varias habilidades. Cada área se abre
                por dominio, no por calendario.</CardDescription
            >
        </CardHeader>
        <CardContent>
            <ul class="grid gap-2 sm:grid-cols-2">
                <li
                    v-for="a in level4"
                    :key="a.topic"
                    class="rounded-lg border p-3 text-sm"
                    :class="a.open ? 'border-primary/40' : ''"
                >
                    <p class="flex items-center gap-2 font-medium">
                        <CheckCircle2
                            v-if="a.open"
                            class="size-4 text-primary"
                            aria-hidden="true"
                        />
                        <Lock
                            v-else
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                        {{ a.label }}
                        <span class="sr-only">{{
                            a.open ? '(abierta)' : '(cerrada)'
                        }}</span>
                    </p>
                    <p v-if="a.open" class="mt-1 text-xs text-muted-foreground">
                        Abierta: aparecerá en las sesiones de 30 minutos.
                    </p>
                    <ul
                        v-else
                        class="mt-1 list-disc pl-5 text-xs text-muted-foreground"
                    >
                        <li v-for="m in a.missing" :key="m">Falta: {{ m }}</li>
                    </ul>
                </li>
            </ul>
        </CardContent>
    </Card>
</template>
