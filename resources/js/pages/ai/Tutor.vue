<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bot, Plus, Send, Sparkles } from '@lucide/vue';
import { nextTick, ref } from 'vue';
import { toast } from 'vue-sonner';
import AiMessage from '@/components/ai/AiMessage.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { HttpError, NetworkError, postJson } from '@/lib/http';
import { formatDateTime } from '@/lib/labels';
import { analysis as analysisRoute, chat as chatRoute } from '@/routes/ai';
import { edit as preferences } from '@/routes/preferences';
import { index as tutorIndex } from '@/routes/tutor';

type Message = {
    uuid: string;
    thread: string;
    status: string;
    user_message: string | null;
    text: string | null;
    notice: string | null;
    created_at: string;
};

const props = defineProps<{
    status: {
        configured: boolean;
        enabled_for_user: boolean;
        provider: string;
        model: string;
        language: string;
    };
    threads: {
        uuid: string;
        title: string;
        turns: number;
        started_at: string;
    }[];
    thread: string | null;
    messages: Message[];
    analyses: Message[];
    modes: string[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tutor IA', href: tutorIndex() }] },
});

const MODE_LABELS: Record<string, string> = {
    socratic: 'Socrático (te guía con preguntas)',
    programming: 'Programación',
    english: 'Inglés',
};
const conversation = ref<Message[]>([...props.messages]);
const threadId = ref<string | null>(props.thread);
const input = ref('');
const mode = ref('socratic');
const language = ref(props.status.language);
const sending = ref(false);
const analyses = ref<Message[]>([...props.analyses]);
const analysing = ref(false);
const list = ref<HTMLElement | null>(null);
const available = props.status.configured && props.status.enabled_for_user;

async function send() {
    const message = input.value.trim();
    if (!message || sending.value) return;
    sending.value = true;
    conversation.value.push({
        uuid: 'pending',
        thread: threadId.value ?? '',
        status: 'pending',
        user_message: message,
        text: null,
        notice: null,
        created_at: new Date().toISOString(),
    });
    input.value = '';
    await nextTick();
    list.value?.scrollTo({ top: list.value.scrollHeight });
    try {
        const reply = await postJson<Message>(chatRoute().url, {
            message,
            thread: threadId.value,
            mode: mode.value,
            language: language.value,
        });
        conversation.value[conversation.value.length - 1] = reply;
        threadId.value = reply.thread;
    } catch (e) {
        conversation.value.pop();
        input.value = message;
        toast.error(
            e instanceof NetworkError
                ? 'Sin conexión: el tutor necesita internet.'
                : e instanceof HttpError
                  ? e.message
                  : 'Error inesperado.',
        );
    } finally {
        sending.value = false;
        await nextTick();
        list.value?.scrollTo({
            top: list.value.scrollHeight,
            behavior: 'smooth',
        });
    }
}

async function analyse() {
    analysing.value = true;
    try {
        analyses.value.unshift(
            await postJson<Message>(analysisRoute().url, {
                language: language.value,
            }),
        );
    } catch (e) {
        toast.error(
            e instanceof HttpError
                ? e.message
                : 'No se pudo generar el análisis.',
        );
    } finally {
        analysing.value = false;
    }
}

function newThread() {
    threadId.value = null;
    conversation.value = [];
    router.get(tutorIndex().url, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Tutor IA" />
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-semibold">Tutor IA</h1>
            <p class="text-sm text-muted-foreground">
                Un apoyo opcional: explica, guía con preguntas y analiza tus
                errores. Nunca cambia tus resultados.
            </p>
        </div>

        <Card v-if="!status.configured">
            <CardHeader
                ><CardTitle class="text-base">IA no configurada</CardTitle>
                <CardDescription
                    >Esta instancia no tiene un proveedor de IA configurado
                    (AI_PROVIDER y su clave en el servidor). Todo el
                    entrenamiento funciona igual sin IA.</CardDescription
                >
            </CardHeader>
        </Card>
        <Card v-else-if="!status.enabled_for_user">
            <CardHeader
                ><CardTitle class="text-base">Has desactivado la IA</CardTitle>
                <CardDescription
                    >Puedes activarla en
                    <Link :href="preferences()" class="underline"
                        >Preferencias</Link
                    >.</CardDescription
                >
            </CardHeader>
        </Card>

        <div v-if="available" class="grid gap-6 lg:grid-cols-[220px_1fr]">
            <aside class="space-y-2">
                <Button
                    variant="outline"
                    size="sm"
                    class="w-full"
                    @click="newThread"
                    ><Plus class="size-4" /> Nueva conversación</Button
                >
                <nav aria-label="Conversaciones" class="space-y-1">
                    <Link
                        v-for="t in threads"
                        :key="t.uuid"
                        :href="tutorIndex({ query: { thread: t.uuid } })"
                        class="block truncate rounded-md px-2 py-1.5 text-sm hover:bg-accent"
                        :class="t.uuid === threadId ? 'bg-accent' : ''"
                        >{{ t.title }}</Link
                    >
                </nav>
            </aside>

            <section class="flex min-h-[60vh] flex-col rounded-xl border">
                <div
                    class="flex flex-wrap items-center gap-2 border-b p-3 text-sm"
                >
                    <label class="flex items-center gap-1"
                        >Modo
                        <select
                            v-model="mode"
                            class="h-8 rounded-md border bg-transparent px-2 dark:bg-input/30"
                        >
                            <option v-for="m in modes" :key="m" :value="m">
                                {{ MODE_LABELS[m] ?? m }}
                            </option>
                        </select>
                    </label>
                    <label class="flex items-center gap-1"
                        >Idioma
                        <select
                            v-model="language"
                            class="h-8 rounded-md border bg-transparent px-2 dark:bg-input/30"
                        >
                            <option value="es">Español</option>
                            <option value="en">English</option>
                        </select>
                    </label>
                    <span class="ml-auto text-xs text-muted-foreground"
                        >{{ status.provider }} · {{ status.model }}</span
                    >
                </div>
                <div
                    ref="list"
                    class="flex-1 space-y-4 overflow-y-auto p-4"
                    aria-live="polite"
                >
                    <p
                        v-if="!conversation.length"
                        class="text-sm text-muted-foreground"
                    >
                        Pregunta lo que quieras sobre lógica, matemáticas,
                        programación o inglés. El tutor conoce tus habilidades
                        más débiles y tus errores frecuentes (solo datos
                        agregados).
                    </p>
                    <template
                        v-for="m in conversation"
                        :key="m.uuid + m.created_at"
                    >
                        <div
                            class="ml-auto max-w-[85%] rounded-xl bg-primary/10 px-3 py-2 text-sm whitespace-pre-line"
                        >
                            {{ m.user_message }}
                        </div>
                        <div class="flex max-w-[95%] gap-2">
                            <Bot
                                class="mt-1 size-4 shrink-0 text-muted-foreground"
                            />
                            <span
                                v-if="m.status === 'pending'"
                                class="text-sm text-muted-foreground"
                                >Pensando…</span
                            >
                            <AiMessage
                                v-else
                                :text="m.text"
                                :notice="m.notice"
                            />
                        </div>
                    </template>
                </div>
                <form class="flex gap-2 border-t p-3" @submit.prevent="send">
                    <label for="tutor-input" class="sr-only">Mensaje</label>
                    <textarea
                        id="tutor-input"
                        v-model="input"
                        rows="2"
                        maxlength="2000"
                        class="flex-1 resize-none rounded-md border bg-transparent px-3 py-2 text-sm"
                        placeholder="Escribe tu pregunta…"
                        @keydown.enter.exact.prevent="send"
                    />
                    <Button
                        type="submit"
                        :disabled="sending || !input.trim()"
                        aria-label="Enviar"
                        ><Send class="size-4"
                    /></Button>
                </form>
            </section>
        </div>

        <Card v-if="available">
            <CardHeader class="flex-row items-center justify-between gap-2">
                <div>
                    <CardTitle class="text-base"
                        >Análisis de mis errores</CardTitle
                    ><CardDescription
                        >Usa tus patrones de error de los últimos 30 días y tu
                        dominio por habilidad.</CardDescription
                    >
                </div>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="analysing"
                    @click="analyse"
                    ><Sparkles class="size-4" />
                    {{ analysing ? 'Analizando…' : 'Analizar' }}</Button
                >
            </CardHeader>
            <CardContent class="space-y-4">
                <p
                    v-if="!analyses.length"
                    class="text-sm text-muted-foreground"
                >
                    Todavía no has pedido ningún análisis.
                </p>
                <div
                    v-for="a in analyses"
                    :key="a.uuid"
                    class="rounded-lg border p-3"
                >
                    <p class="mb-2 text-xs text-muted-foreground">
                        {{ formatDateTime(a.created_at) }}
                    </p>
                    <AiMessage :text="a.text" :notice="a.notice" />
                </div>
            </CardContent>
        </Card>
    </div>
</template>
