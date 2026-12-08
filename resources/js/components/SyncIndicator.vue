<script setup lang="ts">
import { CloudOff, RefreshCw } from '@lucide/vue';
import { useOutbox } from '@/composables/useOutbox';
import { flushQueue } from '@/lib/offlineQueue';

/** Global, discreet notice of answers waiting to be sent (offline queue). Hidden when there is nothing pending. */
const { pending, online } = useOutbox();
</script>

<template>
    <button
        v-if="pending > 0 || !online"
        type="button"
        class="inline-flex min-h-9 items-center gap-1.5 rounded-full border px-3 text-xs text-muted-foreground"
        data-test="sync-indicator"
        :aria-label="
            online
                ? `${pending} respuestas pendientes de enviar. Pulsa para reintentar.`
                : `Sin conexión. ${pending} respuestas guardadas en este dispositivo.`
        "
        :disabled="!online"
        @click="flushQueue().catch(() => undefined)"
    >
        <CloudOff v-if="!online" class="size-3.5" />
        <RefreshCw v-else class="size-3.5" />
        <span v-if="!online">Sin conexión</span>
        <span v-if="pending > 0">{{ pending }} pendientes</span>
    </button>
</template>
