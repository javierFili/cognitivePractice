<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { formatDateTime } from '@/lib/labels';
import { show } from '@/routes/ai-usage';

type Summary = {
    requests: number;
    input_tokens: number;
    output_tokens: number;
    cost_usd: number;
    errors: number;
    by_kind: { kind: string; requests: number; cost: number }[];
};

defineProps<{
    mine: Summary;
    global: Summary | null;
    limits: {
        requests_per_day: number;
        user_monthly_usd: number;
        global_monthly_usd: number;
    };
    provider: { name: string; enabled: boolean };
    recent: {
        kind: string;
        provider: string;
        model: string;
        input_tokens: number;
        output_tokens: number;
        cost_usd: number;
        latency_ms: number;
        status: string;
        error_code: string | null;
        created_at: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Uso de IA', href: show() }] },
});
const KIND: Record<string, string> = {
    chat: 'Chat',
    hint: 'Pista',
    explain: 'Explicación',
    error_analysis: 'Análisis de errores',
    generate: 'Generación',
    report: 'Informe',
};
const usd = (v: number) => `${v.toFixed(4)} $`;
</script>

<template>
    <Head title="Uso de IA" />
    <div class="space-y-8">
        <Heading
            variant="small"
            title="Uso de IA"
            :description="
                provider.enabled
                    ? `Proveedor: ${provider.name}. Costes estimados con la tabla de precios configurada.`
                    : 'La IA está desactivada en esta instancia.'
            "
        />

        <section class="space-y-3">
            <h3 class="text-sm font-medium">Este mes (tú)</h3>
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-lg border p-3">
                    <dt class="text-xs text-muted-foreground">Consultas</dt>
                    <dd class="text-xl font-semibold">{{ mine.requests }}</dd>
                </div>
                <div class="rounded-lg border p-3">
                    <dt class="text-xs text-muted-foreground">
                        Tokens entrada / salida
                    </dt>
                    <dd class="text-sm font-semibold">
                        {{ mine.input_tokens }} / {{ mine.output_tokens }}
                    </dd>
                </div>
                <div class="rounded-lg border p-3">
                    <dt class="text-xs text-muted-foreground">
                        Coste estimado
                    </dt>
                    <dd class="text-xl font-semibold">
                        {{ usd(mine.cost_usd) }}
                    </dd>
                </div>
                <div class="rounded-lg border p-3">
                    <dt class="text-xs text-muted-foreground">
                        Errores / bloqueos
                    </dt>
                    <dd class="text-xl font-semibold">{{ mine.errors }}</dd>
                </div>
            </dl>
            <p class="text-xs text-muted-foreground">
                Límites: {{ limits.requests_per_day }} consultas al día ·
                {{ limits.user_monthly_usd }} $ al mes por usuario ·
                {{ limits.global_monthly_usd }} $ al mes en total.
            </p>
            <ul v-if="mine.by_kind.length" class="text-sm">
                <li
                    v-for="k in mine.by_kind"
                    :key="k.kind"
                    class="flex justify-between border-b py-1"
                >
                    <span>{{ KIND[k.kind] ?? k.kind }}</span
                    ><span class="text-muted-foreground"
                        >{{ k.requests }} · {{ usd(k.cost) }}</span
                    >
                </li>
            </ul>
        </section>

        <section v-if="global" class="space-y-2">
            <h3 class="text-sm font-medium">Este mes (toda la instancia)</h3>
            <p class="text-sm">
                {{ global.requests }} consultas · {{ usd(global.cost_usd) }} ·
                {{ global.errors }} errores
            </p>
        </section>

        <section class="space-y-2">
            <h3 class="text-sm font-medium">Últimas consultas</h3>
            <p v-if="!recent.length" class="text-sm text-muted-foreground">
                Sin consultas todavía.
            </p>
            <div
                v-else
                class="overflow-x-auto"
                tabindex="0"
                role="region"
                aria-label="Uso de la IA (desplazable)"
            >
                <table class="w-full text-xs">
                    <thead class="text-left text-muted-foreground">
                        <tr>
                            <th class="p-1">Fecha</th>
                            <th class="p-1">Tipo</th>
                            <th class="p-1">Modelo</th>
                            <th class="p-1">Tokens</th>
                            <th class="p-1">Coste</th>
                            <th class="p-1">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(r, i) in recent" :key="i" class="border-t">
                            <td class="p-1">
                                {{ formatDateTime(r.created_at) }}
                            </td>
                            <td class="p-1">{{ KIND[r.kind] ?? r.kind }}</td>
                            <td class="p-1">{{ r.model }}</td>
                            <td class="p-1">
                                {{ r.input_tokens }}/{{ r.output_tokens }}
                            </td>
                            <td class="p-1">{{ usd(r.cost_usd) }}</td>
                            <td class="p-1">
                                {{ r.status
                                }}<template v-if="r.error_code">
                                    ({{ r.error_code }})</template
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
