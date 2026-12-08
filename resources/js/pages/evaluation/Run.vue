<script setup lang="ts">
/**
 * Cognitive Evaluation runner. The flow mirrors the original test (assets/js/app.js): module intro → adaptive
 * items (rendered by the original item view) / timed trials / creativity tasks → module closed → finish.
 * The engine runs in the browser; every change is saved locally (IndexedDB) and sent to the server in the
 * background. Without connection the evaluation can be completed and is synchronised later (decision D28).
 */
import { Head, Link, router } from '@inertiajs/vue3';
import { WifiOff } from '@lucide/vue';
import {
    computed,
    markRaw,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
} from 'vue';
import { toast } from 'vue-sonner';
import { HttpError, NetworkError, postJson } from '@/lib/http';
import { enqueueEvaluation, flushQueue } from '@/lib/offlineQueue';
import {
    clearLocal,
    loadLocal,
    requestPersistence,
    saveLocal,
} from '@/modules/cognitive-test/store';
import type {
    EngineSession,
    ModuleDef,
    Trial,
} from '@/modules/cognitive-test/types';
import { CXUI as CX } from '@/modules/cognitive-test/ui';
import {
    finish as finishRoute,
    index as evaluationIndex,
    show as showRoute,
    state as stateRoute,
} from '@/routes/evaluation';
import '../../../css/cognitive-test.css';

const props = defineProps<{
    attempt: {
        uuid: string;
        form: 'A' | 'B';
        seed: number;
        modules: string[];
        exposure: number;
    };
    snapshot: { seq: number; session: EngineSession } | null;
    engineVersion: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Evaluación Cognitiva', href: evaluationIndex() },
            { title: 'En curso', href: '#' },
        ],
    },
});

const E = CX.engine;
type Screen =
    | 'loading'
    | 'module-intro'
    | 'item'
    | 'notice'
    | 'module-done'
    | 'trials-intro'
    | 'trials-break'
    | 'trials-run'
    | 'creativity-intro'
    | 'creativity-work'
    | 'finishing'
    | 'queued'
    | 'error';

const screen = ref<Screen>('loading');
const tick = ref(0); // bumps after every engine change (the session itself is not reactive)
const host = ref<HTMLElement | null>(null);
const noticeText = ref('');
const errorText = ref('');
const online = ref(typeof navigator === 'undefined' ? true : navigator.onLine);
let session: EngineSession = null as unknown as EngineSession;
let seq = 0;
let current: { destroy: () => void } | null = null;
let serverTimer: ReturnType<typeof setTimeout> | null = null;
let disposed = false;

const moduleId = ref<string | null>(null);
const def = computed<ModuleDef | null>(() =>
    moduleId.value ? CX.modules[moduleId.value] : null,
);
const progress = computed(() => {
    void tick.value;

    if (!session) {
        return [];
    }

    return session.moduleIds.map((id) => ({
        id,
        name: CX.modules[id].name,
        color: CX.modules[id].color,
        status: session.modules[id].status,
    }));
});
const nextModuleName = computed(() => {
    void tick.value;
    const id = session ? E.nextPendingModule(session) : null;

    return id ? CX.modules[id].name : null;
});

function conditions(): Record<string, unknown> {
    return {
        tab_leaves: session.focusLosses ?? 0,
        viewport: `${window.innerWidth}x${window.innerHeight}`,
        device: window.matchMedia('(pointer: coarse)').matches
            ? window.innerWidth < 768
                ? 'mobile'
                : 'tablet'
            : 'desktop',
    };
}

/** Saves locally right away and on the server shortly after (immediately when `now`). */
function save(now = false): void {
    if (!session) {
        return;
    }
    E.checkpoint(session);
    seq++;
    tick.value++;
    void saveLocal({
        attempt: props.attempt.uuid,
        seq,
        session,
        saved_at: new Date().toISOString(),
        synced_seq: 0,
    }).catch(() => undefined);

    if (serverTimer) {
        clearTimeout(serverTimer);
    }
    serverTimer = setTimeout(() => void pushState(), now ? 0 : 1500);
}

async function pushState(): Promise<void> {
    serverTimer = null;

    if (!session || session.status === 'finished') {
        return;
    }
    const payload = {
        seq,
        session: JSON.parse(JSON.stringify(session)),
        conditions: conditions(),
    };

    try {
        await postJson(stateRoute(props.attempt.uuid).url, payload);
        online.value = true;
    } catch (e) {
        if (e instanceof NetworkError) {
            online.value = false;
            await enqueueEvaluation('evaluation_state', {
                attempt_uuid: props.attempt.uuid,
                ...payload,
            }).catch(() => undefined);
        } else if (e instanceof HttpError && e.status === 409) {
            // Finished or discarded elsewhere (another tab or device).
            disposed = true;
            current?.destroy();
            router.visit(showRoute(props.attempt.uuid).url);
        }
    }
}

/* ---------------- Flow (same rules as the original app.js) ---------------- */

function cleanup(): void {
    current?.destroy();
    current = null;
}

function viewRun(): void {
    if (disposed) {
        return;
    }
    cleanup();

    if (session.status === 'finished') {
        void finishSession();

        return;
    }
    const id = E.nextPendingModule(session);

    if (!id) {
        void finishSession();

        return;
    }
    moduleId.value = id;
    const m = session.modules[id];
    const d = CX.modules[id];

    if (m.status === 'pending') {
        screen.value = 'module-intro';

        return;
    }

    if (d.kind === 'adaptive') {
        // Coming back to an item already seen → replaced by an equivalent one (it is not scored).
        if (E.pendingSeen(session, id)) {
            E.discardPending(session, id, 'salida del ejercicio');
            save();
            showNotice('Saliste del ejercicio después de verlo.');

            return;
        }
        void runAdaptive(id);
    } else if (d.kind === 'trials') {
        runTrials(id);
    } else {
        runCreativity(id);
    }
}

function showNotice(why: string): void {
    noticeText.value = why;
    screen.value = 'notice';
}

function startModule(): void {
    if (!moduleId.value) {
        return;
    }
    E.startModule(session, moduleId.value);
    save(true);
    viewRun();
}

function moduleCount(d: ModuleDef): string {
    if (d.kind === 'adaptive') {
        return `${d.itemsPerSession} ejercicios`;
    }

    if (d.kind === 'trials') {
        return `${d.BLOCKS?.length ?? 0} bloques de ${d.trialsPerBlock} ensayos`;
    }

    return `${d.tasksFor?.(session.form).length ?? 0} tareas de 3 minutos`;
}

function pauseAndExit(): void {
    save(true);
    router.visit(evaluationIndex().url);
}

async function runAdaptive(id: string): Promise<void> {
    const d = CX.modules[id];
    const m = session.modules[id];
    let item;

    try {
        item = E.currentItem(session, id);
    } catch (e) {
        errorText.value = `Error al generar el ejercicio: ${(e as Error).message}`;
        screen.value = 'error';

        return;
    }

    if (!item) {
        moduleDone();

        return;
    }
    save();
    screen.value = 'item';
    await nextTick();

    if (!host.value || disposed) {
        return;
    }
    const pending = m.pending ?? { elapsed: 0, previewDone: false };
    const progressHtml = `<div class="item-meta"><span class="mod-pill" style="--mc:${d.color}">${d.short}</span><span>Ejercicio ${(m.step ?? 0) + 1} de ${d.itemsPerSession}</span><button class="btn ghost small" id="pause-item" type="button" title="Guarda y sale.">Pausar</button></div>`;
    let shown = false;
    current = CX.itemView.render(host.value, item, {
        previewDone: !!pending.previewDone,
        startElapsed: pending.elapsed ?? 0,
        progressHtml,
        onPreviewStart: () => {
            E.markPreviewStarted(session, id);
            save();
        },
        onShown: () => {
            shown = true;
            E.markPreviewDone(session, id);
            E.markShown(session, id);
            save();
            bindPause();
        },
        onSubmit: (resp) => {
            try {
                E.submit(session, id, resp);
            } catch (e) {
                console.warn((e as Error).message);

                return;
            }
            const closed = session.modules[id].status === 'closed';
            save(closed);
            cleanup();

            if (closed) {
                moduleDone();
            } else {
                void runAdaptive(id);
            }
        },
        onInterrupt: (reason) => {
            E.discardPending(session, id, reason);
            session.interruptions++;
            save(true);
            cleanup();
            showNotice(`El ejercicio se interrumpió (${reason}).`);
        },
    });
    // Before the item is shown (memorisation intro) pausing keeps it; once shown, pausing discards it.
    function bindPause(): void {
        const button =
            host.value?.querySelector<HTMLButtonElement>('#pause-item');

        if (!button) {
            return;
        }
        button.onclick = () => {
            if (shown) {
                if (
                    !CX.ui?.confirm(
                        'Si pausas ahora, este ejercicio no puntuará y se sustituirá por otro equivalente al volver (ya lo has visto). ¿Pausar?',
                    )
                ) {
                    return;
                }
                E.suspend(session, id);
                E.discardPending(session, id, 'pausa');
            }
            cleanup();
            pauseAndExit();
        };
    }
    bindPause();
}

function moduleDone(): void {
    screen.value = 'module-done';
    save(true);
}

/* ----- Processing speed (timed trials) ----- */
type Block = {
    title: string;
    instruction: string;
    left: string;
    right: string;
    practice: Trial[];
    trials: Trial[];
};
const block = ref<Block | null>(null);
const blockIndex = ref(0);
const blockCount = ref(0);
const trialPractice = ref(false);
const trialHtml = ref('');
const trialCount = ref('');
const trialFeedback = ref<{ text: string; ok: boolean } | null>(null);
let trialAnswer: ((k: 'L' | 'R' | null, timedOut?: boolean) => void) | null =
    null;

function runTrials(id: string): void {
    const m = session.modules[id];

    if (E.restartIfInterrupted(session, id)) {
        save(true);
        toast('El bloque interrumpido se reinicia con ensayos nuevos.');
    }
    const blocks = E.trialBlocks(session, id) as Block[];
    blockIndex.value = m.blockIdx ?? 0;
    blockCount.value = blocks.length;
    block.value = markRaw(blocks[blockIndex.value]);
    screen.value = 'trials-intro';
}

function startPractice(): void {
    if (!block.value) {
        return;
    }
    runSet(block.value.practice, true, () => {
        screen.value = 'trials-break';
    });
}

function startScoredTrials(): void {
    const id = moduleId.value;

    if (!block.value || !id) {
        return;
    }
    const bi = blockIndex.value;
    E.startTrialBlock(session, id, bi);
    save(true);
    runSet(block.value.trials, false, (results) => {
        E.submitTrialBlock(session, id, bi, results);
        const closed = session.modules[id].status === 'closed';
        save(true);

        if (closed) {
            moduleDone();
        } else {
            runTrials(id);
        }
    });
}

function runSet(
    trials: Trial[],
    practice: boolean,
    done: (results: unknown[]) => void,
): void {
    const d = def.value as ModuleDef;
    const timeout = d.trialTimeoutMs ?? 3000;
    const results: unknown[] = [];
    let i = 0;
    let t0 = 0;
    let waiting = false;
    let alive = true;
    let to: ReturnType<typeof setTimeout> | null = null;
    trialPractice.value = practice;
    trialFeedback.value = null;
    screen.value = 'trials-run';

    const answer = (k: 'L' | 'R' | null, timedOut = false) => {
        if (!waiting || !alive) {
            return;
        }
        waiting = false;

        if (to) {
            clearTimeout(to);
        }
        const rt = performance.now() - t0;
        const tr = trials[i];
        const correct = !timedOut && k === tr.answer;
        results.push({
            correct,
            rt: timedOut ? timeout : Math.round(rt),
            timedOut,
            answer: tr.answer,
            given: k || null,
        });
        trialHtml.value = '';

        if (practice) {
            trialFeedback.value = {
                text: timedOut
                    ? 'Demasiado lento'
                    : correct
                      ? 'Correcto'
                      : 'Incorrecto',
                ok: correct,
            };
        }
        i++;
        setTimeout(
            () => {
                trialFeedback.value = null;
                next();
            },
            practice ? 700 : 350,
        );
    };
    const next = () => {
        if (!alive) {
            return;
        }

        if (i >= trials.length) {
            cleanup();
            done(results);

            return;
        }
        trialCount.value = `${i + 1} / ${trials.length}`;
        trialHtml.value = '<span class="fix">+</span>';
        setTimeout(() => {
            if (!alive) {
                return;
            }
            trialHtml.value = trials[i].html;
            t0 = performance.now();
            waiting = true;
            to = setTimeout(() => answer(null, true), timeout);
        }, 300);
    };
    const onKey = (e: KeyboardEvent) => {
        const k = e.key.toLowerCase();

        if (k === 'f') {
            answer('L');
        } else if (k === 'j') {
            answer('R');
        }
    };
    document.addEventListener('keydown', onKey);
    trialAnswer = answer;
    current = {
        destroy() {
            alive = false;
            trialAnswer = null;
            document.removeEventListener('keydown', onKey);

            if (to) {
                clearTimeout(to);
            }
        },
    };
    next();
}

/* ----- Creativity ----- */
type Task = {
    id: string;
    kind: string;
    object?: string;
    problem?: string;
    seconds: number;
};
const task = ref<Task | null>(null);
const taskIndex = ref(0);
const taskCount = ref(0);
const taskResume = ref(false);
const ideas = ref('');
const timerEl = ref<HTMLElement | null>(null);
const ideaLines = computed(() =>
    ideas.value
        .split('\n')
        .map((l) => l.trim())
        .filter(Boolean),
);

function runCreativity(id: string): void {
    const m = session.modules[id];
    const ti = m.taskIdx ?? 0;
    const st = m.tasks![ti];
    task.value = CX.modules[id].tasksFor!(session.form)[ti];
    taskIndex.value = ti;
    taskCount.value = m.tasks!.length;
    taskResume.value = !!st.elapsed;
    screen.value = 'creativity-intro';
}

let finishTask: ((ask: boolean) => void) | null = null;

async function startCreativityTask(): Promise<void> {
    const id = moduleId.value as string;
    const m = session.modules[id];
    const ti = m.taskIdx ?? 0;
    const st = m.tasks![ti];
    const limit = (task.value?.seconds ?? 180) * 1000;
    ideas.value = (st.draft ?? []).join('\n');
    screen.value = 'creativity-work';
    await nextTick();
    const startAt = performance.now() - (st.elapsed || 0);
    const iv = setInterval(() => {
        st.elapsed = performance.now() - startAt;
        st.draft = ideaLines.value;
        save();
    }, 5000);
    const timer = new CX.Timer({
        el: timerEl.value,
        recMs: limit,
        limitMs: limit,
        startElapsed: st.elapsed || 0,
        onExpire: () => finish(),
    });
    const finish = () => {
        timer.stop();
        clearInterval(iv);
        E.submitCreativityTask(
            session,
            id,
            ti,
            ideaLines.value,
            Math.min(limit, performance.now() - startAt),
        );
        const closed = session.modules[id].status === 'closed';
        save(true);
        cleanup();

        if (closed) {
            moduleDone();
        } else {
            runCreativity(id);
        }
    };
    finishTask = (ask: boolean) => {
        if (
            ask &&
            performance.now() - startAt < limit - 5000 &&
            !CX.ui?.confirm('Aún queda tiempo. ¿Terminar la tarea?')
        ) {
            return;
        }
        finish();
    };
    current = {
        destroy() {
            timer.stop();
            clearInterval(iv);
            finishTask = null;
        },
    };
}

function onIdeasInput(): void {
    const id = moduleId.value;

    if (id) {
        const m = session.modules[id];
        m.tasks![m.taskIdx ?? 0].draft = ideaLines.value;
    }
}

/* ----- Finish ----- */
async function finishSession(): Promise<void> {
    if (screen.value === 'finishing') {
        return;
    }
    screen.value = 'finishing';

    if (session.status !== 'finished') {
        E.finalize(session);
    }
    save();

    if (serverTimer) {
        clearTimeout(serverTimer);
        serverTimer = null;
    }
    const payload = {
        session: JSON.parse(JSON.stringify(session)),
        conditions: conditions(),
    };

    try {
        const r = await postJson<{ redirect: string }>(
            finishRoute(props.attempt.uuid).url,
            payload,
        );
        await clearLocal(props.attempt.uuid).catch(() => undefined);
        router.visit(r.redirect);
    } catch (e) {
        if (e instanceof NetworkError) {
            await enqueueEvaluation('evaluation_finish', {
                attempt_uuid: props.attempt.uuid,
                ...payload,
            });
            online.value = false;
            screen.value = 'queued';
        } else if (e instanceof HttpError && e.status === 409) {
            router.visit(showRoute(props.attempt.uuid).url);
        } else {
            errorText.value =
                e instanceof HttpError
                    ? `El servidor no pudo guardar la evaluación (${e.message}). Tus respuestas siguen guardadas en este dispositivo: vuelve a intentarlo.`
                    : 'No se pudo guardar la evaluación. Tus respuestas siguen guardadas en este dispositivo.';
            screen.value = 'error';
        }
    }
}

function retryFinish(): void {
    screen.value = 'loading';
    void finishSession();
}

/* ----- Boot ----- */
function onVisibility(): void {
    if (document.hidden && session?.status === 'active') {
        session.focusLosses = (session.focusLosses ?? 0) + 1;
        save();
    }
}
function onOnline(): void {
    online.value = true;
}
function onOffline(): void {
    online.value = false;
}
function onSynced(e: Event): void {
    const results = (
        e as CustomEvent<{ client_uuid: string; status: string }[]>
    ).detail;

    if (
        screen.value === 'queued' &&
        results.some((r) => r.status === 'applied' || r.status === 'duplicate')
    ) {
        void clearLocal(props.attempt.uuid).catch(() => undefined);
        router.visit(showRoute(props.attempt.uuid).url);
    }
}

onMounted(async () => {
    requestPersistence();
    const local = await loadLocal(props.attempt.uuid).catch(() => null);
    const server = props.snapshot;
    const pick =
        local && (!server || local.seq > server.seq)
            ? { seq: local.seq, session: local.session }
            : server;

    if (pick && pick.session?.seed === props.attempt.seed) {
        session = pick.session;
        seq = pick.seq;
    } else {
        session = E.createSession({
            profile: {},
            modules: props.attempt.modules,
            seed: props.attempt.seed,
            form: props.attempt.form,
        });
        seq = 0;
    }

    if (session.status === 'active') {
        const id = session.moduleIds.find(
            (x) => session.modules[x].status === 'active',
        );

        if (
            id &&
            E.resume(session, id, 'recarga o cierre de la página') ===
                'rerolled'
        ) {
            toast(
                'El ejercicio que estaba en pantalla al cerrar o recargar se ha sustituido por otro equivalente (no puntúa).',
            );
        }
    }
    save(true);
    document.addEventListener('visibilitychange', onVisibility);
    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);
    window.addEventListener('cognitive-x:synced', onSynced);
    viewRun();
});

onBeforeUnmount(() => {
    disposed = true;
    cleanup();

    if (session && session.status === 'active') {
        E.checkpoint(session);
        void pushState();
    }
    document.removeEventListener('visibilitychange', onVisibility);
    window.removeEventListener('online', onOnline);
    window.removeEventListener('offline', onOffline);
    window.removeEventListener('cognitive-x:synced', onSynced);
});

function retrySync(): void {
    void flushQueue().catch(() => undefined);
}
</script>

<template>
    <Head title="Evaluación Cognitiva" />
    <div class="mx-auto w-full max-w-4xl p-2 sm:p-4">
        <div
            v-if="!online"
            class="mb-2 flex items-center gap-2 rounded-md border px-3 py-2 text-sm"
            role="status"
        >
            <WifiOff class="size-4 shrink-0" />
            Sin conexión: puedes seguir; las respuestas se guardan en este
            dispositivo y se enviarán al recuperar la conexión.
        </div>

        <div class="cx-stage" data-test="evaluation-stage">
            <div v-if="progress.length" class="run-progress" aria-hidden="true">
                <i
                    v-for="p in progress"
                    :key="p.id"
                    :class="p.status"
                    :style="{ '--mc': p.color }"
                    :title="p.name"
                />
            </div>

            <section v-if="screen === 'loading'" class="card center">
                <p class="muted">Preparando la evaluación…</p>
            </section>

            <section
                v-else-if="screen === 'module-intro' && def"
                class="card module-intro"
                :style="{ '--mc': def.color }"
            >
                <div class="eyebrow">
                    Módulo
                    {{ session.moduleIds.indexOf(moduleId as string) + 1 }} de
                    {{ session.moduleIds.length }} · {{ moduleCount(def) }}
                </div>
                <h1>{{ def.name }}</h1>
                <p class="lead">{{ def.description }}</p>
                <!-- eslint-disable-next-line vue/no-v-html -->
                <div v-html="def.instructions" />
                <div v-if="def.noPaper" class="notice warn">
                    En este módulo no se permite papel ni ningún otro apoyo
                    externo.
                </div>
                <div class="hero-actions">
                    <button
                        class="btn primary big"
                        type="button"
                        data-test="start-module"
                        @click="startModule"
                    >
                        Comenzar módulo
                    </button>
                    <button
                        class="btn ghost"
                        type="button"
                        @click="pauseAndExit"
                    >
                        Pausar y salir
                    </button>
                </div>
            </section>

            <div v-show="screen === 'item'" ref="host" data-test="item-host" />

            <section v-if="screen === 'notice'" class="card interrupt-card">
                <h2>Ejercicio sustituido</h2>
                <p>
                    {{ noticeText }} Para que nadie pueda seguir pensando fuera
                    del reloj (ni anotar el material de memoria), ese ejercicio
                    no puntúa y se sustituye por otro equivalente del mismo
                    nivel.
                </p>
                <p class="muted small">
                    Queda registrado en el informe como ejercicio descartado.
                </p>
                <div class="hero-actions" style="justify-content: center">
                    <button
                        class="btn primary big"
                        type="button"
                        @click="viewRun"
                    >
                        Continuar
                    </button>
                </div>
            </section>

            <section
                v-else-if="screen === 'module-done' && def"
                class="card center module-done"
            >
                <div class="check-icon" aria-hidden="true">✓</div>
                <h2>{{ def.name }}: bloque cerrado</h2>
                <p>
                    Las respuestas de este módulo han quedado registradas y ya
                    no pueden modificarse. Los resultados se mostrarán al final
                    de la evaluación.
                </p>
                <template v-if="nextModuleName">
                    <p class="muted">
                        Siguiente: <b>{{ nextModuleName }}</b>. Si notas
                        cansancio, pausa ahora: el progreso está guardado.
                    </p>
                    <div class="hero-actions" style="justify-content: center">
                        <button
                            class="btn primary big"
                            type="button"
                            data-test="next-module"
                            @click="viewRun"
                        >
                            Continuar
                        </button>
                        <button
                            class="btn ghost"
                            type="button"
                            @click="pauseAndExit"
                        >
                            Pausar y salir
                        </button>
                    </div>
                </template>
                <div
                    v-else
                    class="hero-actions"
                    style="justify-content: center"
                >
                    <button
                        class="btn primary big"
                        type="button"
                        data-test="see-results"
                        @click="viewRun"
                    >
                        Ver resultados
                    </button>
                </div>
            </section>

            <section
                v-else-if="screen === 'trials-intro' && block && def"
                class="card trials-intro"
            >
                <div class="eyebrow">
                    {{ def.name }} · Bloque {{ blockIndex + 1 }} de
                    {{ blockCount }}
                </div>
                <h2>{{ block.title }}</h2>
                <!-- eslint-disable-next-line vue/no-v-html -->
                <p class="lead" v-html="block.instruction" />
                <div class="keys">
                    <div>
                        <kbd>F</kbd>
                        <!-- eslint-disable-next-line vue/no-v-html -->
                        <span v-html="block.left" />
                    </div>
                    <div>
                        <kbd>J</kbd>
                        <!-- eslint-disable-next-line vue/no-v-html -->
                        <span v-html="block.right" />
                    </div>
                </div>
                <p class="muted">
                    Primero 4 ensayos de práctica con corrección (no puntúan);
                    después 16 ensayos cronometrados sin corrección. En el
                    móvil, usa los dos botones grandes.
                </p>
                <div class="hero-actions">
                    <button
                        class="btn primary big"
                        type="button"
                        @click="startPractice"
                    >
                        Empezar práctica
                    </button>
                </div>
            </section>

            <section v-else-if="screen === 'trials-break'" class="card center">
                <h2>Fin de la práctica</h2>
                <p>
                    Ahora empiezan los 16 ensayos que puntúan. Recuerda: rápido
                    pero sin errores.
                </p>
                <button
                    class="btn primary big"
                    type="button"
                    @click="startScoredTrials"
                >
                    Empezar
                </button>
            </section>

            <section
                v-else-if="screen === 'trials-run' && block"
                class="card trial-stage"
            >
                <div class="trial-top">
                    <span>{{ trialPractice ? 'Práctica' : block.title }}</span
                    ><span>{{ trialCount }}</span>
                </div>
                <!-- eslint-disable-next-line vue/no-v-html -->
                <div class="trial-box" aria-live="off" v-html="trialHtml" />
                <div
                    class="trial-feedback"
                    :class="
                        trialFeedback ? (trialFeedback.ok ? 'ok' : 'bad') : ''
                    "
                    aria-live="polite"
                >
                    {{ trialFeedback?.text }}
                </div>
                <div class="trial-buttons">
                    <button
                        class="btn big"
                        type="button"
                        @pointerdown.prevent="trialAnswer?.('L')"
                        @keydown.enter.prevent="trialAnswer?.('L')"
                    >
                        <kbd>F</kbd>
                        <!-- eslint-disable-next-line vue/no-v-html -->
                        <span v-html="block.left" />
                    </button>
                    <button
                        class="btn big"
                        type="button"
                        @pointerdown.prevent="trialAnswer?.('R')"
                        @keydown.enter.prevent="trialAnswer?.('R')"
                    >
                        <kbd>J</kbd>
                        <!-- eslint-disable-next-line vue/no-v-html -->
                        <span v-html="block.right" />
                    </button>
                </div>
            </section>

            <section
                v-else-if="screen === 'creativity-intro' && task && def"
                class="card"
            >
                <div class="eyebrow">
                    {{ def.name }} · Tarea {{ taskIndex + 1 }} de
                    {{ taskCount }}
                </div>
                <h2>
                    {{
                        task.kind === 'aut'
                            ? 'Usos alternativos'
                            : 'Soluciones alternativas'
                    }}
                </h2>
                <p v-if="task.kind === 'aut'" class="lead">
                    Escribe todos los usos
                    <b>distintos de los habituales</b> que se te ocurran para
                    <b>{{ task.object }}</b>.
                </p>
                <!-- eslint-disable-next-line vue/no-v-html -->
                <p v-else class="lead" v-html="task.problem" />
                <p>
                    Tienes {{ task.seconds / 60 }} minutos. Una idea por línea.
                    Busca ideas variadas (de categorías diferentes) y poco
                    obvias.
                </p>
                <button
                    class="btn primary big"
                    type="button"
                    @click="startCreativityTask"
                >
                    {{ taskResume ? 'Continuar' : 'Empezar' }}
                </button>
            </section>

            <section
                v-else-if="screen === 'creativity-work' && task"
                class="card"
            >
                <div ref="timerEl" />
                <p v-if="task.kind === 'aut'" class="lead">
                    Usos alternativos de <b>{{ task.object }}</b>
                </p>
                <!-- eslint-disable-next-line vue/no-v-html -->
                <p v-else class="lead" v-html="task.problem" />
                <label class="sr-only" for="cx-ideas">Tus ideas</label>
                <textarea
                    id="cx-ideas"
                    v-model="ideas"
                    rows="12"
                    placeholder="Una idea por línea…"
                    @input="onIdeasInput"
                />
                <div class="item-actions">
                    <span class="muted small"
                        >{{ ideaLines.length }} ideas</span
                    >
                    <button
                        class="btn primary"
                        type="button"
                        @click="finishTask?.(true)"
                    >
                        Terminar tarea
                    </button>
                </div>
            </section>

            <section v-else-if="screen === 'finishing'" class="card center">
                <h2>Guardando la evaluación…</h2>
                <p class="muted">
                    El servidor vuelve a calcular la puntuación con el mismo
                    motor para verificarla.
                </p>
            </section>

            <section
                v-else-if="screen === 'queued'"
                class="card center"
                data-test="evaluation-queued"
            >
                <h2>Evaluación terminada sin conexión</h2>
                <p>
                    Tus respuestas están guardadas en este dispositivo y se
                    enviarán automáticamente en cuanto haya conexión. Verás los
                    resultados cuando el servidor las verifique.
                </p>
                <div class="hero-actions" style="justify-content: center">
                    <button
                        class="btn primary"
                        type="button"
                        @click="retrySync"
                    >
                        Reintentar ahora
                    </button>
                </div>
            </section>

            <section v-else-if="screen === 'error'" class="card storage-alert">
                <h2>No se pudo continuar</h2>
                <p>{{ errorText }}</p>
                <div class="hero-actions">
                    <button
                        v-if="session?.status === 'finished'"
                        class="btn primary"
                        type="button"
                        @click="retryFinish"
                    >
                        Reintentar guardado
                    </button>
                    <Link class="btn ghost" :href="evaluationIndex()"
                        >Volver a la Evaluación Cognitiva</Link
                    >
                </div>
            </section>
        </div>

        <p class="mt-3 text-center text-xs text-muted-foreground">
            Forma {{ attempt.form }} · motor {{ engineVersion }} · Resultado
            orientativo: no es un CI, un diagnóstico ni una prueba psicométrica
            validada.
        </p>
    </div>
</template>
