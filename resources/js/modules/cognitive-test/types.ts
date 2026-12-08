/**
 * Minimal typing of the vendored test engine (engine/assets/js, loaded as classic scripts on globalThis.CX).
 * The engine itself is plain JavaScript and stays untouched (docs/COGNITIVE_TEST_INTEGRATION.md, decision D17).
 */
export type EngineItem = {
    id: string;
    type: 'choice' | 'numeric' | 'text' | 'sequence' | 'grid';
    prompt: string;
    stimulus?: string;
    options?: string[];
    layout?: 'visual' | 'visual-8' | 'list' | 'text';
    unit?: string;
    timeRec: number;
    timeLimit?: number;
    preview?: {
        intro: string;
        frames: string[];
        frameMs: number;
        gapMs: number;
    };
    grid?: {
        rows: number;
        cols: number;
        mode: 'single' | 'multi' | 'ordered';
        need?: number;
        cells?: string[];
        compact?: boolean;
    };
    ref: Record<string, unknown>;
};

export type EngineModuleState = {
    status: 'pending' | 'active' | 'closed';
    step?: number;
    level?: number;
    records?: Record<string, any>[];
    pending?: {
        previewDone?: boolean;
        elapsed: number;
        shownAt: number | null;
    } | null;
    blockIdx?: number;
    blocks?: { results: unknown[] }[];
    taskIdx?: number;
    tasks?: {
        id: string;
        lines: string[];
        elapsed: number;
        draft?: string[];
    }[];
    discarded?: unknown[];
    [key: string]: unknown;
};

export type EngineSession = {
    id: string;
    seed: number;
    form: 'A' | 'B';
    moduleIds: string[];
    modules: Record<string, EngineModuleState>;
    status: 'active' | 'finished';
    results?: { modules: Record<string, any>; global: Record<string, any> };
    interruptions: number;
    discards?: number;
    focusLosses?: number;
    activeMs?: number;
    [key: string]: unknown;
};

export type ModuleDef = {
    id: string;
    name: string;
    short: string;
    color: string;
    kind: 'adaptive' | 'trials' | 'creativity';
    description: string;
    instructions: string;
    itemsPerSession?: number;
    noPaper?: boolean;
    includeInIndex?: boolean;
    BLOCKS?: {
        level: number;
        title: string;
        instruction: string;
        left: string;
        right: string;
    }[];
    trialsPerBlock?: number;
    trialTimeoutMs?: number;
    tasksFor?: (form: string) => {
        id: string;
        kind: string;
        object?: string;
        problem?: string;
        seconds: number;
    }[];
    rebuild: (ref: unknown) => EngineItem;
};

export type Engine = {
    START_LEVEL: number;
    createSession: (o: {
        profile?: object;
        modules?: string[];
        history?: unknown[];
        seed?: number;
        form?: string;
    }) => EngineSession;
    nextPendingModule: (s: EngineSession) => string | null;
    startModule: (s: EngineSession, id: string) => EngineModuleState;
    currentItem: (s: EngineSession, id: string) => EngineItem | null;
    markShown: (s: EngineSession, id: string) => void;
    markPreviewDone: (s: EngineSession, id: string) => void;
    markPreviewStarted: (s: EngineSession, id: string) => void;
    pendingSeen: (s: EngineSession, id: string) => boolean;
    discardPending: (s: EngineSession, id: string, reason?: string) => boolean;
    suspend: (s: EngineSession, id: string) => void;
    resume: (
        s: EngineSession,
        id: string,
        reason?: string,
    ) => 'rerolled' | 'resumed';
    checkpoint: (s: EngineSession) => void;
    submit: (
        s: EngineSession,
        id: string,
        resp: Record<string, unknown>,
    ) => Record<string, unknown>;
    trialBlocks: (
        s: EngineSession,
        id: string,
    ) => {
        title: string;
        instruction: string;
        left: string;
        right: string;
        practice: Trial[];
        trials: Trial[];
    }[];
    startTrialBlock: (s: EngineSession, id: string, idx: number) => void;
    restartIfInterrupted: (s: EngineSession, id: string) => boolean;
    submitTrialBlock: (
        s: EngineSession,
        id: string,
        idx: number,
        results: unknown[],
    ) => void;
    submitCreativityTask: (
        s: EngineSession,
        id: string,
        idx: number,
        lines: string[],
        elapsed: number,
    ) => void;
    isComplete: (s: EngineSession) => boolean;
    finalize: (s: EngineSession) => EngineSession;
};

export type Trial = { html: string; answer: 'L' | 'R' };

export type CXNamespace = {
    VERSION: string;
    modules: Record<string, ModuleDef>;
    moduleOrder: string[];
    engine: Engine;
    util: { parseNumber: (s: string) => number; escape: (s: string) => string };
    scoring: { band: (score: number | null) => { key: string; label: string } };
    report?: { reviewHtml: (s: EngineSession, filter?: string) => string };
};
