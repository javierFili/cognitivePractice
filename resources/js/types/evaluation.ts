/** Props of the Cognitive Evaluation pages (EvaluationController). */
export type EvaluationSummary = {
    uuid: string;
    form: 'A' | 'B' | null;
    status: string;
    source: string;
    scoring_status: string | null;
    engine_version: string | null;
    started_at: string | null;
    completed_at: string | null;
    date: string | null;
    global_index: number | null;
    global_index_se: number | null;
    exposure: number | null;
};

export type EvaluationComparison = {
    before: {
        uuid: string;
        form: string | null;
        source: string;
        date: string | null;
    };
    after: {
        uuid: string;
        form: string | null;
        source: string;
        date: string | null;
    };
    rows: {
        module: string;
        label: string;
        before: number | null;
        after: number | null;
        delta: number | null;
        threshold: number;
        trend: 'up' | 'down' | 'stable' | null;
    }[];
    global: {
        before: number | null;
        after: number | null;
        delta: number | null;
        threshold: number;
        trend: 'up' | 'down' | 'stable' | null;
    };
    same_form: boolean;
    caveats: string[];
};

export type EvaluationPolicy = {
    next_form: 'A' | 'B';
    exposure: number;
    last_date: string | null;
    recommended_from: string | null;
    training_day: number;
    early: boolean;
    early_reason: string | null;
};

export const SOURCE_LABELS: Record<string, string> = {
    platform: 'En la plataforma',
    imported_json: 'Importada (JSON del test)',
    imported_pdf: 'Importada (informe PDF)',
    legacy_external_baseline: 'Registro anterior (Forma A, PDF)',
    legacy_external_followup: 'Registro anterior (introducción manual)',
};

export const SCORING_LABELS: Record<string, string> = {
    server_verified: 'Verificada en el servidor',
    client_scored: 'Calculada en el dispositivo (sin verificar)',
    mismatch: 'Discrepancia en la verificación',
    imported: 'Importada',
};

export const TREND_LABELS: Record<string, string> = {
    up: 'Sube (supera el umbral)',
    down: 'Baja (supera el umbral)',
    stable: 'Sin cambio interpretable',
};
