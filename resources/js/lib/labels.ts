export const WEEKDAYS: { value: number; short: string; long: string }[] = [
    { value: 1, short: 'L', long: 'Lunes' },
    { value: 2, short: 'M', long: 'Martes' },
    { value: 3, short: 'X', long: 'Miércoles' },
    { value: 4, short: 'J', long: 'Jueves' },
    { value: 5, short: 'V', long: 'Viernes' },
    { value: 6, short: 'S', long: 'Sábado' },
    { value: 7, short: 'D', long: 'Domingo' },
];

export const ROLE_LABELS: Record<string, string> = {
    owner: 'Propietario',
    admin: 'Administrador',
    learner: 'Aprendiz',
};

export function formatDateTime(
    iso: string | null | undefined,
    timeZone?: string,
): string {
    if (!iso) return '—';
    return new Intl.DateTimeFormat('es-ES', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone,
    }).format(new Date(iso));
}

export function formatDate(
    iso: string | null | undefined,
    timeZone?: string,
): string {
    if (!iso) return '—';
    return new Intl.DateTimeFormat('es-ES', {
        dateStyle: 'medium',
        timeZone,
    }).format(new Date(iso));
}

export function formatMinutes(seconds: number): string {
    const minutes = Math.round(seconds / 60);
    if (minutes < 60) return `${minutes} min`;
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return m ? `${h} h ${m} min` : `${h} h`;
}

export function percent(value: number | null | undefined, digits = 0): string {
    if (value === null || value === undefined) return '—';
    return `${(value * 100).toFixed(digits)} %`;
}

export const BAND_LABELS: Record<string, { label: string; tone: string }> = {
    reinforce: { label: 'Reforzar', tone: 'text-destructive' },
    vary: { label: 'Practicar con variedad', tone: 'text-warning' },
    consolidate: { label: 'Consolidar', tone: 'text-primary' },
    advance: { label: 'Listo para avanzar', tone: 'text-success' },
};

export const RULE_LABELS: Record<string, string> = {
    R0_insufficient_evidence: 'Sin evidencia suficiente: se mantiene el nivel',
    R1_advance: 'Sube de nivel',
    R1_advance_at_max: 'Nivel máximo alcanzado',
    R2_step_down: 'Baja un nivel para consolidar',
    R2_step_down_at_min: 'Se mantiene en el nivel mínimo',
    R3_hold: 'Se mantiene el nivel',
    prior_from_external_baseline:
        'Punto de partida desde la línea base externa',
    prior_from_diagnostic: 'Punto de partida desde el diagnóstico',
    A0_insufficient_evidence:
        'Sin evidencia suficiente: se mantiene el punto de partida',
    A1_recover: 'Repaso de recuperación (baja un nivel)',
    A2_step_down: 'Baja un nivel de dificultad para consolidar',
    A2_step_down_at_min:
        'Se mantiene en la dificultad mínima, con más ejemplos guiados',
    A3_targeted_error: 'Ejercicios dirigidos a un tipo de error',
    A4_memorization_check: 'Comprobación con variantes nuevas (no se avanza)',
    A5_advance_difficulty: 'Sube la dificultad',
    A6_advance_level: 'Abre el siguiente nivel de temas',
    A7_hold: 'Se mantiene la dificultad',
    C0_calibration_staircase: 'Ajuste de calibración',
    C1_calibration_done: 'Calibración terminada',
};

/** adaptive-v2 skill/topic states (ADAPTIVE_ENGINE_SPEC.md §1). */
export const STATE_LABELS: Record<string, { label: string; tone: string }> = {
    no_evidence: {
        label: 'Evidencia insuficiente',
        tone: 'text-muted-foreground',
    },
    learning: { label: 'Aprendiendo', tone: 'text-destructive' },
    developing: { label: 'En desarrollo', tone: 'text-warning' },
    provisional: { label: 'Dominio provisional', tone: 'text-primary' },
    mastered: { label: 'Dominado', tone: 'text-success' },
    recover: { label: 'Recuperar', tone: 'text-destructive' },
};

export const PRIOR_SOURCE_LABELS: Record<string, string> = {
    default: 'valor inicial',
    external_baseline: 'evaluación externa (Forma A)',
    calibration: 'calibración',
    diagnostic: 'diagnóstico',
};

export const GATE_LABELS: Record<string, string> = {
    precision: 'Precisión (L80 ≥ 75 %)',
    independent: '12 intentos independientes en 3 sesiones',
    consistency: 'Consistencia ≥ 75 %',
    autonomy: 'Autonomía ≥ 75 %',
    retention: 'Retención ≥ 70 %',
    transfer: 'Transferencia ≥ 67 %',
    no_memorization: 'Sin señales de memorización',
};

export const SESSION_KIND_LABELS: Record<string, string> = {
    daily: 'Sesión diaria',
    short: 'Sesión corta',
    review: 'Repaso',
    free: 'Práctica libre',
};

export const DAY_TYPE_LABELS: Record<string, string> = {
    training: 'Entrenamiento',
    rest: 'Descanso',
    assessment: 'Evaluación',
};

export const DAY_STATUS_LABELS: Record<string, string> = {
    planned: 'Pendiente',
    completed: 'Completado',
    rescheduled: 'Reprogramado',
    missed: 'No realizado',
};

export const ASSESSMENT_KIND_LABELS: Record<string, string> = {
    diagnostic: 'Diagnóstico',
    weekly: 'Semanal',
    day30: 'Día 30',
    day60: 'Día 60',
    day90: 'Día 90',
    external_baseline: 'Línea base externa',
    external_followup: 'Forma B externa',
};

export const BLOCK_LABELS: Record<string, string> = {
    logic: 'Lógica',
    math: 'Matemáticas',
    critical: 'Pensamiento crítico',
    memory: 'Memoria y visual',
    programming: 'Programación',
    english: 'Inglés',
    applied: 'Reto integrado',
    review: 'Repaso',
    reflection: 'Reflexión',
    weakest: 'A reforzar',
    library: 'Biblioteca',
    recall: 'M1 · Recuperar',
    focus: 'M2 · Foco',
    complement: 'M3 · Complemento',
    practice_error: 'Practicar este error',
};

export function signed(value: number | null | undefined, digits = 1): string {
    if (value === null || value === undefined) return '—';
    return `${value > 0 ? '+' : ''}${value.toFixed(digits)}`;
}

/** Formats a calendar date ("YYYY-MM-DD") without shifting it through the browser timezone. */
export function formatDay(ymd: string | null | undefined): string {
    if (!ymd) return '—';
    return new Intl.DateTimeFormat('es-ES', {
        dateStyle: 'medium',
        timeZone: 'UTC',
    }).format(new Date(`${ymd}T00:00:00Z`));
}
