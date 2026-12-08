<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Bot,
    CalendarCheck,
    Lightbulb,
    NotebookPen,
    Pause,
    Play,
    Timer,
    WifiOff,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AiMessage from '@/components/ai/AiMessage.vue';
import ExerciseRenderer from '@/components/exercises/ExerciseRenderer.vue';
import FeedbackPanel from '@/components/exercises/FeedbackPanel.vue';
import LessonCard from '@/components/training/LessonCard.vue';
import { Button } from '@/components/ui/button';
import { useOutbox } from '@/composables/useOutbox';
import { emptyResponse, isAnswerable } from '@/lib/exerciseResponse';
import { getJson, HttpError, NetworkError, postJson, uuid } from '@/lib/http';
import { formatMinutes, percent } from '@/lib/labels';
import { enqueueAttempt, flushQueue } from '@/lib/offlineQueue';
import { index as assessmentsIndex } from '@/routes/assessments';
import {
    explain as aiExplain,
    hint as aiHint,
    methods as aiMethods,
    reasoning as aiReasoning,
} from '@/routes/ai';
import {
    index as notebookIndex,
    store as notebookStore,
} from '@/routes/notebook';
import { index as trainingIndex, practiceError } from '@/routes/training';
import {
    abandon,
    answer,
    complete,
    help,
    hint,
    lesson as lessonView,
    pause,
    plan,
    resume,
    reveal,
    skip,
} from '@/routes/training/sessions';
import type {
    ExerciseResponse,
    Feedback,
    HelpState,
    SessionItemView,
} from '@/types/exercise';

type Block = { block: string; label: string; minutes: number };
type Summary = {
    answered: number;
    correct: number;
    accuracy: number | null;
    avg_score: number | null;
    hints_used: number;
    skipped: number;
    active_seconds: number;
    pause_seconds: number;
    by_skill: { skill: string; answered: number; correct: number }[];
    mistakes: Record<string, number>;
    error_categories?: { category: string; label: string; count: number }[];
};
type FailedAttempt = {
    attempt_uuid: string;
    topic: string;
    error_category: string | null;
    self_category: string | null;
};

const props = defineProps<{
    session: {
        uuid: string;
        kind: string;
        status: string;
        planned_minutes: number;
        started_at: string;
        paused: boolean;
        pause_seconds: number;
        blocks: Block[];
        reflection: string | null;
        calibrating?: boolean;
        source?: string | null;
    };
    items: { id: number; position: number; block: string; status: string }[];
    current: SessionItemView | null;
    upcoming: SessionItemView[];
    summary: Summary | null;
    guidedMode: boolean;
    noHelpMode?: boolean;
    aiAvailable: boolean;
    failed?: FailedAttempt[];
    errorCategories?: { value: string; label: string }[];
    review:
        | {
              prompt: string;
              is_correct: boolean | null;
              score: number;
              feedback: Feedback;
          }[]
        | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Entrenar', href: '/train' },
            { title: 'Sesión', href: '#' },
        ],
    },
});

const page = usePage();
const showTimer = computed(
    () =>
        (page.props.preferences as { show_timer?: boolean } | null)
            ?.show_timer !== false,
);
const { pending, online } = useOutbox();

// Offline continuation: after an answer is queued without connection, the runner advances through the
// already-downloaded upcoming items. The server state is reloaded as soon as the queue is synced.
const localItemId = ref<number | null>(null);
const localDone = ref<number[]>([]);
const current = computed<SessionItemView | null>(() =>
    localItemId.value === null
        ? props.current
        : (props.upcoming.find((i) => i.item_id === localItemId.value) ?? null),
);
const offlineFinished = ref(false);

const response = ref<ExerciseResponse>({});
const feedback = ref<Feedback | null>(null);
const queued = ref(false);
const hints = ref<string[]>([]);
const revealed = ref<{
    explanation: string | null;
    solution_steps: string[];
} | null>(null);
const busy = ref(false);
type AiReply = { status: string; text: string | null; notice: string | null };
const aiHintReply = ref<AiReply | null>(null);
const aiExplainReply = ref<AiReply | null>(null);
const aiBusy = ref(false);
const attemptUuid = ref(uuid());
// Help ladder (D12): server state, refreshed when the local countdown ends.
const helpState = ref<HelpState | null>(null);
const unlockIn = ref(0);
const planText = ref('');
const planBusy = ref(false);
const reasoningText = ref('');
const reasoningReply = ref<AiReply | null>(null);
const methodsReply = ref<AiReply | null>(null);
const selfExplanation = ref('');
const notesUsed = ref(false);
const noteSaved = ref(false);
let shownAt = performance.now();
let activeMs = 0;
let visibleSince: number | null = performance.now();

function resetForItem() {
    response.value = current.value ? emptyResponse(current.value.exercise) : {};
    feedback.value = null;
    queued.value = false;
    hints.value = current.value?.hints ?? [];
    revealed.value = null;
    aiHintReply.value = null;
    aiExplainReply.value = null;
    reasoningReply.value = null;
    methodsReply.value = null;
    reasoningText.value = '';
    planText.value = '';
    selfExplanation.value = '';
    notesUsed.value = false;
    noteSaved.value = false;
    helpState.value = current.value?.help ?? null;
    unlockIn.value = helpState.value?.unlock_in ?? 0;
    attemptUuid.value = uuid();
    shownAt = performance.now();
    activeMs = 0;
    visibleSince =
        document.visibilityState === 'visible' ? performance.now() : null;
}
watch(() => current.value?.item_id, resetForItem, { immediate: true });

function onVisibility() {
    if (document.visibilityState === 'hidden' && visibleSince !== null) {
        activeMs += performance.now() - visibleSince;
        visibleSince = null;
    } else if (document.visibilityState === 'visible') {
        visibleSince = performance.now();
    }
}

// Timer: server start time minus server-recorded pauses; frozen while paused.
const now = ref(Date.now());
let tick: ReturnType<typeof setInterval>;
onMounted(() => {
    tick = setInterval(() => {
        now.value = Date.now();
        countdown();
    }, 1000);
    document.addEventListener('visibilitychange', onVisibility);
    window.addEventListener('cognitive-x:synced', onSynced);
});
onBeforeUnmount(() => {
    clearInterval(tick);
    document.removeEventListener('visibilitychange', onVisibility);
    window.removeEventListener('cognitive-x:synced', onSynced);
});
function countdown() {
    if (
        !helpState.value ||
        helpState.value.unlocked ||
        helpState.value.blocked ||
        props.session.paused ||
        feedback.value ||
        document.visibilityState !== 'visible'
    ) {
        return;
    }
    if (unlockIn.value > 0) {
        unlockIn.value -= 1;
        if (unlockIn.value === 0) {
            refreshHelp();
        }
    }
}

async function refreshHelp() {
    if (!current.value) return;
    try {
        helpState.value = await getJson<HelpState>(
            help({ session: props.session.uuid, item: current.value.item_id })
                .url,
        );
        unlockIn.value = helpState.value.unlock_in;
    } catch {
        // Offline: keep the local state; hints need the server anyway.
    }
}

async function submitPlan() {
    if (!current.value || planText.value.trim().length < 10) return;
    planBusy.value = true;
    try {
        helpState.value = await postJson<HelpState>(
            plan({ session: props.session.uuid, item: current.value.item_id })
                .url,
            { text: planText.value },
        );
        unlockIn.value = 0;
    } catch (e) {
        toast.error(
            e instanceof Error ? e.message : 'No se pudo guardar tu plan.',
        );
    } finally {
        planBusy.value = false;
    }
}

const helpUnlocked = computed(
    () => !helpState.value || helpState.value.unlocked,
);
const helpBlocked = computed(() => !!helpState.value?.blocked);

function onLessonViewed() {
    if (current.value) {
        postJson(
            lessonView({
                session: props.session.uuid,
                item: current.value.item_id,
            }).url,
        ).catch(() => undefined);
    }
}

async function askReasoning() {
    if (!current.value || reasoningText.value.trim().length < 5) return;
    aiBusy.value = true;
    try {
        reasoningReply.value = await postJson<AiReply>(
            aiReasoning({
                session: props.session.uuid,
                item: current.value.item_id,
            }).url,
            { reasoning: reasoningText.value },
        );
    } catch (e) {
        toast.error(
            e instanceof HttpError
                ? e.message
                : 'El tutor no está disponible ahora.',
        );
    } finally {
        aiBusy.value = false;
    }
}

async function askMethods() {
    if (!feedback.value?.attempt_uuid) return;
    aiBusy.value = true;
    try {
        methodsReply.value = await postJson<AiReply>(
            aiMethods(feedback.value.attempt_uuid).url,
        );
    } catch (e) {
        toast.error(
            e instanceof HttpError
                ? e.message
                : 'El tutor no está disponible ahora.',
        );
    } finally {
        aiBusy.value = false;
    }
}

async function saveNote() {
    if (!current.value || !feedback.value) return;
    const body = [current.value.exercise.prompt, feedback.value.explanation]
        .filter(Boolean)
        .join('\n\n');
    try {
        await postJson(notebookStore().url, {
            title: current.value.exercise.topic ?? 'Nota',
            body: body.slice(0, 10000),
            exercise: current.value.exercise.exercise_uuid,
        });
        noteSaved.value = true;
        toast.success('Guardado en tu cuaderno.');
    } catch (e) {
        toast.error(
            e instanceof Error ? e.message : 'No se pudo guardar la nota.',
        );
    }
}

const elapsed = computed(() =>
    Math.max(
        0,
        Math.floor(
            (now.value - new Date(props.session.started_at).getTime()) / 1000,
        ) - props.session.pause_seconds,
    ),
);
const clock = computed(
    () =>
        `${String(Math.floor(elapsed.value / 60)).padStart(2, '0')}:${String(elapsed.value % 60).padStart(2, '0')}`,
);

const done = computed(
    () =>
        props.items.filter(
            (i) => i.status !== 'pending' || localDone.value.includes(i.id),
        ).length,
);
const total = computed(() => props.items.length);
const blockLabel = computed(
    () =>
        props.session.blocks.find((b) => b.block === current.value?.block)
            ?.label ?? current.value?.block,
);
const canSubmit = computed(
    () =>
        !!current.value &&
        !feedback.value &&
        !queued.value &&
        !busy.value &&
        isAnswerable(current.value.exercise, response.value),
);
const isOpen = computed(() => props.session.status === 'in_progress');

function resetLocal() {
    localItemId.value = null;
    localDone.value = [];
    offlineFinished.value = false;
}

function onSynced() {
    if (queued.value || localDone.value.length > 0) {
        router.reload({
            only: ['items', 'current', 'upcoming'],
            onSuccess: resetLocal,
        });
    }
}

async function submit() {
    if (!current.value || !canSubmit.value) {
        return;
    }
    busy.value = true;
    const active = Math.round(
        activeMs +
            (visibleSince !== null ? performance.now() - visibleSince : 0),
    );
    const payload = {
        attempt_uuid: attemptUuid.value,
        response: response.value,
        client_ms: Math.round(performance.now() - shownAt),
        active_ms: active,
        self_explanation: selfExplanation.value.trim() || null,
        notes_used: notesUsed.value,
    };

    try {
        const result = await postJson<{ feedback: Feedback }>(
            answer({ session: props.session.uuid, item: current.value.item_id })
                .url,
            payload,
        );
        feedback.value = result.feedback;
    } catch (e) {
        if (e instanceof NetworkError) {
            await enqueueAttempt({
                session_uuid: props.session.uuid,
                item_id: current.value.item_id,
                ...payload,
                submitted_at: new Date().toISOString(),
            });
            queued.value = true;
            localDone.value = [...localDone.value, current.value.item_id];
            toast.info(
                'Sin conexión: tu respuesta se guardó y se enviará al reconectar.',
            );
        } else if (e instanceof HttpError) {
            toast.error(e.message);
            if (e.status === 409) {
                router.reload({
                    only: ['items', 'current', 'upcoming'],
                    onSuccess: resetLocal,
                });
            }
        }
    } finally {
        busy.value = false;
    }
}

async function askHint() {
    if (!current.value) {
        return;
    }
    try {
        const r = await postJson<{ content: string }>(
            hint({ session: props.session.uuid, item: current.value.item_id })
                .url,
        );
        hints.value = [...hints.value, r.content];
    } catch (e) {
        toast.error(
            e instanceof Error ? e.message : 'No se pudo obtener la pista.',
        );
    }
}

async function showSolution() {
    if (
        !current.value ||
        !confirm(
            'Si ves la solución, este ejercicio contará como guiado y no subirá tu nivel igual que uno resuelto solo. ¿Continuar?',
        )
    ) {
        return;
    }
    try {
        revealed.value = await postJson(
            reveal({ session: props.session.uuid, item: current.value.item_id })
                .url,
        );
    } catch (e) {
        toast.error(e instanceof Error ? e.message : 'No disponible.');
    }
}

async function askAi(kind: 'hint' | 'explain') {
    if (!current.value) return;
    aiBusy.value = true;
    try {
        const url =
            kind === 'hint'
                ? aiHint({
                      session: props.session.uuid,
                      item: current.value.item_id,
                  }).url
                : aiExplain(feedback.value?.attempt_uuid ?? '').url;
        const reply = await postJson<AiReply>(url);
        if (kind === 'hint') aiHintReply.value = reply;
        else aiExplainReply.value = reply;
    } catch (e) {
        toast.error(
            e instanceof NetworkError
                ? 'Sin conexión: el tutor necesita internet.'
                : e instanceof HttpError
                  ? e.message
                  : 'Error del tutor.',
        );
    } finally {
        aiBusy.value = false;
    }
}

function next() {
    if (queued.value && !online.value) {
        const nextItem = props.upcoming.find(
            (i) => !localDone.value.includes(i.item_id),
        );
        if (nextItem) {
            localItemId.value = nextItem.item_id;
        } else {
            offlineFinished.value = true;
        }

        return;
    }
    router.reload({
        only: ['items', 'current', 'upcoming', 'session'],
        onSuccess: resetLocal,
    });
}
const doSkip = () =>
    current.value &&
    router.post(
        skip({ session: props.session.uuid, item: current.value.item_id }).url,
        {},
        { preserveScroll: true },
    );
const doPause = () =>
    router.post(pause(props.session.uuid).url, {}, { preserveScroll: true });
const doResume = () =>
    router.post(
        resume(props.session.uuid).url,
        {},
        {
            preserveScroll: true,
            onSuccess: () => (shownAt = performance.now()),
        },
    );
const doAbandon = () =>
    confirm('¿Abandonar la sesión? Lo que ya respondiste queda guardado.') &&
    router.post(abandon(props.session.uuid).url);

const completeForm = useForm<{
    reflection: string;
    self_classification: Record<string, string>;
}>({
    reflection: '',
    self_classification: Object.fromEntries(
        (props.failed ?? [])
            .filter((f) => f.self_category)
            .map((f) => [f.attempt_uuid, f.self_category as string]),
    ),
});
const isSaturday = new Date().getDay() === 6;
const categoryLabel = (value: string | null) =>
    props.errorCategories?.find((c) => c.value === value)?.label ??
    value ??
    '—';
const practice = (attempt: string, ai = false) =>
    router.post(practiceError(attempt).url, ai ? { ai: true } : {});
async function finish() {
    if (pending.value > 0) {
        await flushQueue().catch(() => undefined);
    }
    completeForm.submit(complete(props.session.uuid));
}

const hintsLeft = computed(() =>
    current.value ? current.value.exercise.hint_count - hints.value.length : 0,
);
</script>

<template>
    <Head title="Sesión de entrenamiento" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-5 p-4 pb-24 md:pb-8">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-muted-foreground">
                    {{
                        session.kind === 'free'
                            ? 'Práctica libre'
                            : `Sesión de ${session.planned_minutes} min`
                    }}
                    <template v-if="current && isOpen">
                        · {{ blockLabel }}</template
                    >
                </p>
                <p class="text-xs text-muted-foreground">
                    Ejercicio {{ Math.min(done + 1, total) }} de {{ total }}
                </p>
            </div>
            <div v-if="isOpen" class="flex items-center gap-2">
                <span
                    v-if="!online"
                    class="flex items-center gap-1 text-xs text-warning"
                    ><WifiOff class="size-4" /> Sin conexión</span
                >
                <span v-if="pending" class="text-xs text-muted-foreground"
                    >{{ pending }} pendiente(s) de enviar</span
                >
                <span
                    v-if="showTimer"
                    class="font-mono text-sm tabular-nums"
                    aria-label="Tiempo activo"
                    >{{ clock }}</span
                >
                <Button
                    v-if="!session.paused"
                    variant="outline"
                    size="sm"
                    @click="doPause"
                    ><Pause class="size-4" /> Pausa</Button
                >
            </div>
        </div>
        <p
            v-if="isOpen && session.calibrating"
            class="rounded-lg border border-dashed px-3 py-2 text-xs text-muted-foreground"
            data-test="calibrating"
        >
            Calibración (semanas 1–2): algunos ejercicios sirven para ajustar tu
            punto de partida. Responde sin ayudas cuando puedas.
        </p>
        <p
            v-if="isOpen && session.source === 'ai_practice'"
            class="rounded-lg border border-warning/40 bg-warning/5 px-3 py-2 text-xs"
        >
            Práctica generada por IA y aún sin revisar: no cuenta para tu
            dominio.
        </p>
        <div
            class="h-2 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-valuenow="done"
            :aria-valuemax="total"
            aria-label="Progreso de la sesión"
        >
            <div
                class="h-full bg-primary transition-all"
                :style="{ width: `${total ? (done / total) * 100 : 0}%` }"
            />
        </div>

        <!-- Paused -->
        <div
            v-if="isOpen && session.paused"
            class="rounded-xl border p-8 text-center"
        >
            <p class="mb-4 text-lg font-medium">Sesión en pausa</p>
            <p class="mb-6 text-sm text-muted-foreground">
                El tiempo en pausa no cuenta como práctica.
            </p>
            <div class="flex justify-center gap-2">
                <Button @click="doResume"
                    ><Play class="size-4" /> Continuar</Button
                >
                <Button variant="ghost" @click="doAbandon">Abandonar</Button>
            </div>
        </div>

        <!-- Exercise -->
        <div
            v-else-if="isOpen && offlineFinished"
            class="space-y-2 rounded-xl border border-dashed p-6"
            data-test="offline-finished"
        >
            <h2 class="flex items-center gap-2 text-lg font-semibold">
                <WifiOff class="size-5" /> Ejercicios respondidos sin conexión
            </h2>
            <p class="text-sm text-muted-foreground">
                Tus respuestas están guardadas en este dispositivo. Cuando
                vuelva la conexión se enviarán y podrás ver la corrección y
                completar la sesión.
            </p>
        </div>

        <template v-else-if="isOpen && current">
            <LessonCard
                v-if="current.lesson"
                :key="`lesson-${current.item_id}`"
                :lesson="current.lesson"
                :open="current.item_mode === 'guided'"
                @viewed="onLessonViewed"
            />
            <p
                v-if="current.item_mode === 'guided'"
                class="-mb-2 text-xs font-medium text-primary"
                data-test="guided-badge"
            >
                Ejercicio guiado: las ayudas están disponibles desde el inicio.
            </p>

            <ExerciseRenderer
                v-model="response"
                :exercise="current.exercise"
                :disabled="!!feedback || queued"
            />

            <!-- Help ladder: plan first, then hints and the tutor (D12). -->
            <div
                v-if="!feedback && !queued && helpBlocked"
                class="rounded-lg border border-dashed p-3 text-xs text-muted-foreground"
                data-test="no-help"
            >
                Modo sin ayuda activado: las pistas y el tutor aparecen después
                de responder.
            </div>
            <div
                v-else-if="!feedback && !queued && !helpUnlocked"
                class="space-y-2 rounded-lg border p-3 text-sm"
                data-test="plan-box"
            >
                <label for="plan" class="font-medium">Mi plan</label>
                <p class="text-xs text-muted-foreground">
                    Escribe en una frase cómo vas a abordarlo. Las pistas se
                    abren al guardar tu plan
                    <template v-if="unlockIn > 0">
                        o en
                        <span class="font-mono tabular-nums">{{
                            unlockIn
                        }}</span>
                        s</template
                    >.
                </p>
                <textarea
                    id="plan"
                    v-model="planText"
                    rows="2"
                    maxlength="1000"
                    class="w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                    placeholder="Primero… luego…"
                />
                <Button
                    size="sm"
                    variant="outline"
                    :disabled="planBusy || planText.trim().length < 10"
                    @click="submitPlan"
                    ><Timer class="size-4" /> Guardar plan</Button
                >
            </div>
            <div
                v-if="
                    !feedback &&
                    !queued &&
                    helpUnlocked &&
                    !helpBlocked &&
                    aiAvailable
                "
                class="space-y-2 rounded-lg border p-3 text-sm"
            >
                <label for="reasoning" class="font-medium">¿Voy bien?</label>
                <p class="text-xs text-muted-foreground">
                    Cuenta tu razonamiento y el tutor te dirá dónde revisar, sin
                    darte la respuesta.
                </p>
                <textarea
                    id="reasoning"
                    v-model="reasoningText"
                    rows="2"
                    maxlength="2000"
                    class="w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                />
                <Button
                    size="sm"
                    variant="outline"
                    :disabled="aiBusy || reasoningText.trim().length < 5"
                    @click="askReasoning"
                    ><Bot class="size-4" /> Revisar mi razonamiento</Button
                >
                <div
                    v-if="reasoningReply"
                    class="flex gap-2 rounded-lg border border-primary/30 bg-primary/5 p-3"
                >
                    <Bot class="mt-0.5 size-4 shrink-0" /><AiMessage
                        :text="reasoningReply.text"
                        :notice="reasoningReply.notice"
                    />
                </div>
            </div>
            <div
                v-if="!feedback && !queued && current.ask_explanation"
                class="space-y-1 text-sm"
            >
                <label for="self-explanation" class="font-medium"
                    >Explica en una frase por qué</label
                >
                <input
                    id="self-explanation"
                    v-model="selfExplanation"
                    maxlength="1000"
                    class="w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                    data-test="self-explanation"
                />
            </div>
            <label
                v-if="!feedback && !queued"
                class="flex items-center gap-2 text-xs text-muted-foreground"
            >
                <input
                    v-model="notesUsed"
                    type="checkbox"
                    class="rounded border"
                />
                Consulté mi cuaderno para este ejercicio
                <Link
                    :href="notebookIndex()"
                    target="_blank"
                    class="ml-1 inline-flex items-center gap-1 text-primary hover:underline"
                    ><NotebookPen class="size-3" /> abrir</Link
                >
            </label>

            <div
                v-if="hints.length"
                class="space-y-2 rounded-lg border border-warning/40 bg-warning/5 p-3 text-sm"
            >
                <p v-for="(h, i) in hints" :key="i">
                    <span class="font-medium">Pista {{ i + 1 }}:</span> {{ h }}
                </p>
            </div>
            <div
                v-if="aiHintReply"
                class="flex gap-2 rounded-lg border border-primary/30 bg-primary/5 p-3"
            >
                <Bot class="mt-0.5 size-4 shrink-0" /><AiMessage
                    :text="aiHintReply.text"
                    :notice="aiHintReply.notice"
                />
            </div>
            <div
                v-if="revealed"
                class="space-y-2 rounded-lg border p-3 text-sm"
            >
                <p class="font-medium">Solución</p>
                <p class="whitespace-pre-line">{{ revealed.explanation }}</p>
                <ol class="list-decimal pl-5">
                    <li v-for="(s, i) in revealed.solution_steps" :key="i">
                        {{ s }}
                    </li>
                </ol>
                <p class="text-xs text-muted-foreground">
                    Ahora responde tú: el intento quedará marcado como guiado.
                </p>
            </div>

            <FeedbackPanel
                v-if="feedback"
                :exercise="current.exercise"
                :feedback="feedback"
                stepwise
            />
            <div
                v-if="methodsReply"
                class="flex gap-2 rounded-lg border border-primary/30 bg-primary/5 p-3"
            >
                <Bot class="mt-0.5 size-4 shrink-0" /><AiMessage
                    :text="methodsReply.text"
                    :notice="methodsReply.notice"
                />
            </div>
            <div
                v-if="aiExplainReply"
                class="flex gap-2 rounded-lg border border-primary/30 bg-primary/5 p-3"
            >
                <Bot class="mt-0.5 size-4 shrink-0" /><AiMessage
                    :text="aiExplainReply.text"
                    :notice="aiExplainReply.notice"
                />
            </div>
            <div
                v-if="queued"
                class="rounded-lg border border-dashed p-3 text-sm text-muted-foreground"
            >
                Respuesta guardada sin conexión. La corrección aparecerá al
                sincronizar.
            </div>

            <div
                class="sticky bottom-0 z-10 flex flex-wrap items-center gap-2 border-t bg-background/95 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur [&_button]:min-h-11"
            >
                <template v-if="!feedback && !queued">
                    <Button
                        :disabled="!canSubmit"
                        data-test="submit-answer"
                        @click="submit"
                        >Responder</Button
                    >
                    <Button
                        variant="outline"
                        :disabled="
                            hintsLeft <= 0 || !helpUnlocked || helpBlocked
                        "
                        @click="askHint"
                    >
                        <Lightbulb class="size-4" /> Pista
                        <span v-if="current.exercise.hint_count"
                            >({{ Math.max(0, hintsLeft) }})</span
                        >
                    </Button>
                    <Button
                        v-if="aiAvailable && !aiHintReply && !helpBlocked"
                        variant="outline"
                        :disabled="aiBusy || !helpUnlocked"
                        title="Pista socrática del tutor IA (cuenta como pista)"
                        @click="askAi('hint')"
                        ><Bot class="size-4" /> Tutor</Button
                    >
                    <Button
                        v-if="guidedMode && !revealed"
                        variant="ghost"
                        @click="showSolution"
                        >Ver solución</Button
                    >
                    <Button variant="ghost" class="ml-auto" @click="doSkip"
                        >Saltar</Button
                    >
                </template>
                <template v-else>
                    <Button data-test="next-exercise" @click="next"
                        >Siguiente</Button
                    >
                    <Button
                        v-if="
                            aiAvailable &&
                            feedback?.attempt_uuid &&
                            !aiExplainReply
                        "
                        variant="outline"
                        :disabled="aiBusy"
                        @click="askAi('explain')"
                        ><Bot class="size-4" /> Explícamelo</Button
                    >
                    <Button
                        v-if="
                            aiAvailable &&
                            feedback?.attempt_uuid &&
                            feedback.is_correct === false &&
                            !methodsReply
                        "
                        variant="outline"
                        :disabled="aiBusy"
                        @click="askMethods"
                    >
                        <Bot class="size-4" /> Otra forma de resolverlo
                    </Button>
                    <Button
                        v-if="feedback && !noteSaved"
                        variant="ghost"
                        size="sm"
                        @click="saveNote"
                        ><NotebookPen class="size-4" /> Guardar en
                        cuaderno</Button
                    >
                </template>
            </div>
        </template>

        <!-- All answered: reflection and completion -->
        <div v-else-if="isOpen" class="space-y-4 rounded-xl border p-6">
            <h2 class="text-lg font-semibold">Has terminado los ejercicios</h2>
            <p class="text-sm text-muted-foreground">
                Antes de cerrar, una reflexión breve ayuda a fijar lo aprendido
                (opcional).
            </p>
            <label for="reflection" class="text-sm font-medium"
                >¿Qué te costó más hoy y qué harías distinto?</label
            >
            <textarea
                id="reflection"
                v-model="completeForm.reflection"
                rows="4"
                maxlength="2000"
                class="w-full rounded-md border bg-transparent px-3 py-2 text-sm"
            />
            <div
                v-if="failed?.length"
                class="space-y-2"
                data-test="self-classification"
            >
                <p class="text-sm font-medium">
                    ¿Qué tipo de error crees que fue? (opcional)
                </p>
                <p class="text-xs text-muted-foreground">
                    Tu clasificación se guarda junto a la automática; no cambia
                    tu puntuación.
                </p>
                <div
                    v-for="f in failed"
                    :key="f.attempt_uuid"
                    class="flex flex-wrap items-center gap-2 text-sm"
                >
                    <span class="min-w-40 flex-1"
                        >{{ f.topic }}
                        <span class="text-xs text-muted-foreground"
                            >(automático:
                            {{ categoryLabel(f.error_category) }})</span
                        ></span
                    >
                    <select
                        v-model="
                            completeForm.self_classification[f.attempt_uuid]
                        "
                        class="rounded-md border bg-transparent px-2 py-1 text-sm"
                        :aria-label="`Tipo de error en ${f.topic}`"
                    >
                        <option :value="undefined">Sin clasificar</option>
                        <option
                            v-for="c in errorCategories"
                            :key="c.value"
                            :value="c.value"
                        >
                            {{ c.label }}
                        </option>
                    </select>
                </div>
            </div>
            <p
                v-if="isSaturday && session.kind !== 'free'"
                class="flex items-center gap-2 text-sm"
            >
                <CalendarCheck class="size-4 text-primary" /> Hoy toca la
                revisión semanal (10 min).
                <Link
                    :href="assessmentsIndex()"
                    class="text-primary hover:underline"
                    >Ir a evaluaciones</Link
                >
            </p>
            <Button
                :disabled="completeForm.processing"
                data-test="complete-session"
                @click="finish"
                >Completar sesión</Button
            >
        </div>

        <!-- Summary -->
        <template v-else-if="summary">
            <div class="rounded-xl border p-6">
                <h2 class="mb-4 text-lg font-semibold">
                    {{
                        session.status === 'completed'
                            ? 'Sesión completada'
                            : 'Sesión abandonada'
                    }}
                </h2>
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Respondidos
                        </dt>
                        <dd class="text-2xl font-semibold">
                            {{ summary.answered }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Aciertos</dt>
                        <dd class="text-2xl font-semibold">
                            {{
                                summary.accuracy === null
                                    ? '—'
                                    : percent(summary.accuracy)
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Tiempo activo
                        </dt>
                        <dd class="text-2xl font-semibold">
                            {{ formatMinutes(summary.active_seconds) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Pistas</dt>
                        <dd class="text-2xl font-semibold">
                            {{ summary.hints_used }}
                        </dd>
                    </div>
                </dl>
                <div v-if="summary.error_categories?.length" class="mt-6">
                    <p class="mb-2 text-sm font-medium">Tipos de error</p>
                    <ul class="flex flex-wrap gap-2 text-xs">
                        <li
                            v-for="c in summary.error_categories"
                            :key="c.category"
                            class="rounded-full border px-2 py-0.5"
                        >
                            {{ c.label }} · {{ c.count }}
                        </li>
                    </ul>
                </div>
                <div v-if="summary.by_skill.length" class="mt-6">
                    <p class="mb-2 text-sm font-medium">Por habilidad</p>
                    <ul class="space-y-1 text-sm">
                        <li
                            v-for="s in summary.by_skill"
                            :key="s.skill"
                            class="flex justify-between"
                        >
                            <span>{{ s.skill }}</span
                            ><span class="text-muted-foreground"
                                >{{ s.correct }}/{{ s.answered }}</span
                            >
                        </li>
                    </ul>
                </div>
                <p
                    v-if="session.reflection"
                    class="mt-6 rounded-lg bg-muted/40 p-3 text-sm whitespace-pre-line"
                >
                    <span class="font-medium">Tu reflexión:</span>
                    {{ session.reflection }}
                </p>
                <div class="mt-6 flex gap-2">
                    <Button as-child
                        ><Link :href="trainingIndex()"
                            >Volver a Entrenar</Link
                        ></Button
                    >
                </div>
            </div>

            <div v-if="review?.length" class="space-y-3">
                <h3 class="font-semibold">Revisión de respuestas</h3>
                <details
                    v-for="(r, i) in review"
                    :key="i"
                    class="rounded-lg border p-3"
                >
                    <summary class="cursor-pointer text-sm">
                        <span
                            :class="
                                r.is_correct
                                    ? 'text-success'
                                    : 'text-destructive'
                            "
                            >{{ r.is_correct ? '✓' : '✗' }}</span
                        >
                        {{
                            r.prompt.length > 120
                                ? r.prompt.slice(0, 120) + '…'
                                : r.prompt
                        }}
                    </summary>
                    <div class="mt-3 space-y-2 text-sm">
                        <p
                            v-if="r.feedback.error_category_label"
                            class="text-xs text-muted-foreground"
                        >
                            Tipo de error: {{ r.feedback.error_category_label }}
                        </p>
                        <p
                            v-if="r.feedback.explanation"
                            class="whitespace-pre-line"
                        >
                            {{ r.feedback.explanation }}
                        </p>
                        <ol
                            v-if="r.feedback.solution_steps.length"
                            class="list-decimal pl-5 text-muted-foreground"
                        >
                            <li
                                v-for="(s, j) in r.feedback.solution_steps"
                                :key="j"
                            >
                                {{ s }}
                            </li>
                        </ol>
                        <div
                            v-if="
                                r.is_correct === false &&
                                r.feedback.attempt_uuid
                            "
                            class="flex flex-wrap gap-2 pt-1"
                        >
                            <Button
                                size="sm"
                                variant="outline"
                                data-test="practice-error"
                                @click="practice(r.feedback.attempt_uuid)"
                                >Practicar este error</Button
                            >
                            <Button
                                v-if="aiAvailable"
                                size="sm"
                                variant="ghost"
                                title="Variantes generadas por IA: práctica sin efecto en tu dominio"
                                @click="practice(r.feedback.attempt_uuid, true)"
                            >
                                Variantes con IA
                            </Button>
                        </div>
                    </div>
                </details>
            </div>
        </template>
    </div>
</template>
