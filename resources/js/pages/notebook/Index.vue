<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { NotebookPen } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatDateTime } from '@/lib/labels';
import {
    destroy,
    index as notebookIndex,
    store,
    update,
} from '@/routes/notebook';

type Entry = {
    uuid: string;
    title: string | null;
    body: string;
    topic: string | null;
    updated_at: string | null;
};
type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
};

defineProps<{
    entries: Paginated<Entry>;
    topics: { code: string; name: string }[];
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Cuaderno', href: notebookIndex() }] },
});

const form = useForm({ title: '', body: '', topic: '' });
function save() {
    form.transform((d) => ({ ...d, topic: d.topic || null })).submit(store(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

const editing = ref<string | null>(null);
const editForm = useForm({ title: '', body: '' });
function startEdit(e: Entry) {
    editing.value = e.uuid;
    editForm.title = e.title ?? '';
    editForm.body = e.body;
}
function saveEdit(uuid: string) {
    editForm.submit(update(uuid), {
        preserveScroll: true,
        onSuccess: () => (editing.value = null),
    });
}
function remove(uuid: string) {
    if (confirm('¿Eliminar esta nota?')) {
        router.delete(destroy(uuid).url, { preserveScroll: true });
    }
}
const pageLabel = (label: string) =>
    label.replace('&laquo;', '«').replace('&raquo;', '»');
const input =
    'w-full rounded-md border bg-transparent px-3 py-2 text-sm dark:bg-input/30';
</script>

<template>
    <Head title="Cuaderno" />
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
        <div>
            <h1 class="flex items-center gap-2 text-2xl font-semibold">
                <NotebookPen class="size-6" /> Cuaderno
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Tus reglas, métodos y errores que no quieres repetir. Es
                opcional y privado. Si lo consultas durante un ejercicio,
                márcalo: el intento cuenta como apoyado.
            </p>
        </div>

        <Card>
            <CardHeader
                ><CardTitle class="text-base">Nueva nota</CardTitle></CardHeader
            >
            <CardContent>
                <form class="space-y-3" @submit.prevent="save">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="grid gap-1 text-sm"
                            >Título<input
                                v-model="form.title"
                                maxlength="160"
                                :class="input"
                        /></label>
                        <label class="grid gap-1 text-sm">
                            Tema (opcional)
                            <select v-model="form.topic" :class="input">
                                <option value="">—</option>
                                <option
                                    v-for="t in topics"
                                    :key="t.code"
                                    :value="t.code"
                                >
                                    {{ t.name }}
                                </option>
                            </select>
                        </label>
                    </div>
                    <label class="grid gap-1 text-sm"
                        >Nota<textarea
                            v-model="form.body"
                            rows="4"
                            maxlength="10000"
                            required
                            :class="input"
                        />
                    </label>
                    <p v-if="form.errors.body" class="text-sm text-destructive">
                        {{ form.errors.body }}
                    </p>
                    <Button
                        type="submit"
                        :disabled="form.processing || !form.body.trim()"
                        >Guardar nota</Button
                    >
                </form>
            </CardContent>
        </Card>

        <p v-if="!entries.data.length" class="text-sm text-muted-foreground">
            Todavía no tienes notas.
        </p>
        <Card v-for="e in entries.data" :key="e.uuid">
            <CardHeader>
                <CardTitle class="text-base">{{
                    e.title || 'Sin título'
                }}</CardTitle>
                <CardDescription
                    >{{ e.topic ?? 'Sin tema' }} ·
                    {{ formatDateTime(e.updated_at) }}</CardDescription
                >
            </CardHeader>
            <CardContent class="space-y-3">
                <template v-if="editing === e.uuid">
                    <input
                        v-model="editForm.title"
                        maxlength="160"
                        :class="input"
                        aria-label="Título"
                    />
                    <textarea
                        v-model="editForm.body"
                        rows="5"
                        maxlength="10000"
                        :class="input"
                        aria-label="Nota"
                    />
                    <div class="flex gap-2">
                        <Button
                            size="sm"
                            :disabled="
                                editForm.processing || !editForm.body.trim()
                            "
                            @click="saveEdit(e.uuid)"
                            >Guardar</Button
                        >
                        <Button
                            size="sm"
                            variant="ghost"
                            @click="editing = null"
                            >Cancelar</Button
                        >
                    </div>
                </template>
                <template v-else>
                    <p class="text-sm whitespace-pre-line">{{ e.body }}</p>
                    <div class="flex gap-2">
                        <Button
                            size="sm"
                            variant="outline"
                            @click="startEdit(e)"
                            >Editar</Button
                        >
                        <Button
                            size="sm"
                            variant="ghost"
                            @click="remove(e.uuid)"
                            >Eliminar</Button
                        >
                    </div>
                </template>
            </CardContent>
        </Card>

        <nav
            v-if="entries.last_page > 1"
            class="flex flex-wrap gap-1"
            aria-label="Páginas"
        >
            <template v-for="l in entries.links" :key="l.label">
                <Button
                    v-if="l.url"
                    size="sm"
                    :variant="l.active ? 'default' : 'outline'"
                    @click="router.get(l.url, {}, { preserveScroll: true })"
                    >{{ pageLabel(l.label) }}</Button
                >
            </template>
        </nav>
    </div>
</template>
