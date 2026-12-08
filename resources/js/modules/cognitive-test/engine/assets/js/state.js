/* COGNITIVE X — Motor de evaluación (sin DOM): sesiones, regla adaptativa, administración de ítems, cierre de bloques.
 *
 * Regla adaptativa (escalera fija, idéntica en todas las sesiones para que los resultados sean comparables):
 *  - Todos los módulos empiezan en el nivel 1.
 *  - 2 aciertos consecutivos en el nivel actual → sube un nivel (máx. 4).
 *  - 2 errores consecutivos (omisiones y tiempo agotado cuentan como error) → baja un nivel (mín. 1).
 *  - Número fijo de ítems por módulo. La puntuación usa dificultades fijas por nivel (scoring.js), de modo que
 *    dos personas con recorridos distintos son comparables en la misma escala. */
(function (root) {
  'use strict';
  const CX = root.CX, U = CX.util, SC = CX.scoring;
  const E = CX.engine = {};
  E.START_LEVEL = 1; E.UP_AFTER = 2; E.DOWN_AFTER = 2;
  E.SCHEMA_VERSION = 1;

  E.now = () => Date.now();
  const itemCache = new Map();

  /** Número de la próxima sesión: máximo existente + 1 (no depende de cuántas se hayan borrado). */
  E.nextSeq = (history) => (history || []).reduce((a, s) => Math.max(a, s.seq || 0), 0) + 1;
  /** Forma alternativa a la de la última evaluación terminada (por fecha); A si no hay historial. */
  E.nextForm = function (history) {
    const h = (history || []).filter((s) => s && (s.form === 'A' || s.form === 'B')).slice().sort((a, b) => a.createdAt - b.createdAt);
    if (!h.length) return 'A';
    return h[h.length - 1].form === 'A' ? 'B' : 'A';
  };

  E.createSession = function (opts) {
    const history = opts.history || [];
    const seq = E.nextSeq(history);
    const form = opts.form || E.nextForm(history);
    const ids = (opts.modules && opts.modules.length ? opts.modules : CX.moduleOrder.slice()).filter((id) => CX.modules[id] && !CX.modules[id].hidden);
    const s = {
      schema: E.SCHEMA_VERSION, appVersion: CX.VERSION, id: U.uid(), seq, form, seed: opts.seed != null ? opts.seed : CX.newSeed(),
      createdAt: E.now(), profile: opts.profile || {}, moduleIds: ids, modules: {}, status: 'active', finishedAt: null, interruptions: 0, discards: 0, activeMs: 0,
    };
    ids.forEach((id) => { s.modules[id] = { status: 'pending' }; });
    return s;
  };

  E.nextPendingModule = (s) => s.moduleIds.find((id) => s.modules[id].status !== 'closed') || null;

  E.startModule = function (s, id) {
    const m = s.modules[id];
    if (m.status === 'closed') throw new Error('El bloque ' + id + ' ya está cerrado y no puede modificarse.');
    if (m.status === 'active') return m;
    Object.assign(m, { status: 'active', level: E.START_LEVEL, runCorrect: 0, runWrong: 0, step: 0, records: [], usedIds: [], usedSigs: [], subUsage: {}, discarded: [], startedAt: E.now(), pending: null });
    const def = CX.modules[id];
    if (def.kind === 'trials') { m.blockSeed = (s.seed ^ CX.hashString(id)) >>> 0; m.blockIdx = 0; m.blockStarted = null; m.blockRestarts = []; m.blocks = def.BLOCKS.map((b) => ({ level: b.level, title: b.title, anchors: b.anchors, results: [] })); }
    if (def.kind === 'creativity') { m.taskIdx = 0; m.tasks = def.tasksFor(s.form).map((t) => ({ id: t.id, lines: [], startedAt: null, elapsed: 0 })); }
    return m;
  };

  function itemSeed(s, id, step, reroll) { return (CX.hashString(`${s.seed}:${id}:${step}:${reroll || 0}`)) >>> 0; }

  /** Devuelve el ítem en curso del módulo (lo crea si no existe). Determinista: reanudar reconstruye el mismo ítem. */
  E.currentItem = function (s, id) {
    const m = s.modules[id], def = CX.modules[id];
    if (m.status !== 'active') return null;
    if (m.step >= def.itemsPerSession) return null;
    if (m.pending) {
      const key = s.id + JSON.stringify(m.pending.ref);
      if (!itemCache.has(key)) itemCache.set(key, def.rebuild(m.pending.ref));
      return itemCache.get(key);
    }
    const ctx = { level: m.level, form: s.form, seed: itemSeed(s, id, m.step, m.reroll), usedIds: m.usedIds, usedSigs: m.usedSigs, step: m.step, subUsage: m.subUsage };
    const item = def.makeItem(ctx);
    m.pending = { ref: item.ref, level: m.level, shownAt: null, elapsed: 0, previewDone: false };
    itemCache.set(s.id + JSON.stringify(item.ref), item);
    return item;
  };

  /** Marca el inicio (o reanudación) de la fase de respuesta. */
  E.markShown = function (s, id) { const p = s.modules[id].pending; if (p) { p.seen = true; if (!p.shownAt) p.shownAt = E.now(); } };
  E.markPreviewDone = function (s, id) { const p = s.modules[id].pending; if (p) p.previewDone = true; };
  E.markPreviewStarted = function (s, id) { const p = s.modules[id].pending; if (p) { p.previewStarted = true; p.seen = true; } };
  /** ¿El ítem en curso ya fue visto (enunciado o presentación de memoria)? */
  E.pendingSeen = (s, id) => { const p = s.modules[id] && s.modules[id].pending; return !!(p && (p.seen || p.previewStarted || p.shownAt || p.elapsed > 0)); };

  /**
   * Descarta el ítem en curso (ya visto) y prepara otro equivalente del mismo nivel.
   * Motivo: si la persona pudo ver el ejercicio y salir (pausa, recarga, pestaña oculta mucho tiempo, suspensión
   * del equipo), podría seguir pensando fuera del reloj o anotar el material de memoria. El ítem descartado no
   * puntúa, queda registrado (m.discarded) y se añade a los usados para no volver a aparecer.
   */
  E.discardPending = function (s, id, reason) {
    const m = s.modules[id];
    if (!m || m.status !== 'active' || !m.pending) return false;
    let item = null;
    try { item = E.currentItem(s, id); } catch (e) { item = null; }
    const p = m.pending;
    (m.discarded || (m.discarded = [])).push({ step: m.step, itemId: item ? item.id : null, level: p.level, reason: reason || 'interrupcion', elapsed: Math.round(E.elapsed(p)), at: E.now() });
    if (item) { m.usedIds.push(item.id); m.usedSigs.push(item.signature); }
    m.reroll = (m.reroll || 0) + 1; m.pending = null;
    s.discards = (s.discards || 0) + 1;
    return true;
  };
  /** Al interrumpir: acumula el tiempo transcurrido para no perderlo ni contarlo doble. */
  E.suspend = function (s, id) {
    const p = s.modules[id] && s.modules[id].pending;
    if (p && p.shownAt) { p.elapsed += E.now() - p.shownAt; p.shownAt = null; }
    s.interruptions++;
  };
  /**
   * Reanudación tras recargar: si el ítem tenía presentación previa (memoria) y ya se había visto,
   * se sustituye por otro equivalente del mismo nivel (volver a mostrarlo invalidaría la medida).
   */
  E.resume = function (s, id, reason) {
    const m = s.modules[id];
    if (m && m.pending && E.pendingSeen(s, id)) { E.discardPending(s, id, reason || 'recarga'); return 'rerolled'; }
    if (m && m.pending) m.pending.shownAt = null;
    return 'resumed';
  };
  /** Acumula el tiempo transcurrido del ítem en curso (se llama antes de cada guardado). */
  E.checkpoint = function (s) {
    s.moduleIds.forEach((id) => { const p = s.modules[id].pending; if (p && p.shownAt) { const t = E.now(); p.elapsed += t - p.shownAt; p.shownAt = t; } });
  };
  E.elapsed = (p) => (p ? p.elapsed + (p.shownAt ? E.now() - p.shownAt : 0) : 0);

  /**
   * Registra la respuesta al ítem en curso. resp = { value, omitted?, timedOut? }. El TR se calcula aquí.
   * Devuelve el registro (sin revelar la corrección a la interfaz durante la prueba).
   */
  E.submit = function (s, id, resp) {
    const m = s.modules[id], def = CX.modules[id];
    if (m.status !== 'active' || !m.pending) throw new Error('No hay ítem en curso.');
    const item = E.currentItem(s, id);
    // Protección ante dobles envíos o respuestas tardías destinadas a otro ítem.
    if (resp.itemId != null && resp.itemId !== item.id) throw new Error('La respuesta no corresponde al ítem en curso.');
    const limitMs = (item.timeLimit || item.timeRec * 2) * 1000;
    let rt = Number(resp.rt != null ? resp.rt : E.elapsed(m.pending));
    if (!isFinite(rt) || rt < 0) rt = 0;
    if (limitMs > 0) rt = Math.min(rt, limitMs);
    rt = Math.round(rt);
    // Tiempo agotado: lo que estuviera marcado sin confirmar NO cuenta como respuesta (se conserva solo como dato).
    const timedOut = !!resp.timedOut;
    const unconfirmed = timedOut && resp.value != null && resp.value !== '' && !(Array.isArray(resp.value) && !resp.value.length) ? resp.value : null;
    const r = { value: timedOut ? null : resp.value, omitted: !!resp.omitted, timedOut, rt };
    const res = SC.scoreResponse(item, r);
    const err = SC.classifyError(item, r, res);
    const rec = {
      step: m.step, ref: item.ref, itemId: item.id, level: m.pending.level, type: item.type, value: r.value, unconfirmedValue: unconfirmed,
      correct: res.correct, partial: res.partial, detail: res.detail, omitted: res.omitted, timedOut: r.timedOut, rt,
      timeRec: item.timeRec, guess: SC.guessRate(item), error: err, tags: item.tags || [], knowledgeLoad: item.knowledgeLoad || 'bajo',
      fallback: !!item.ref.fallback, at: E.now(),
    };
    // escalera
    if (res.correct) { m.runCorrect++; m.runWrong = 0; if (m.runCorrect >= E.UP_AFTER && m.level < 4) { m.level++; m.runCorrect = 0; } }
    else { m.runWrong++; m.runCorrect = 0; if (m.runWrong >= E.DOWN_AFTER && m.level > 1) { m.level--; m.runWrong = 0; } }
    rec.levelAfter = m.level;
    m.records.push(rec);
    m.usedIds.push(item.id); m.usedSigs.push(item.signature);
    if (item.ref.sub) m.subUsage[item.ref.sub] = (m.subUsage[item.ref.sub] || 0) + 1;
    m.step++; m.pending = null; m.reroll = 0;
    if (m.step >= def.itemsPerSession) E.closeModule(s, id);
    return rec;
  };

  /* ---------- Velocidad de procesamiento ---------- */
  /** Bloques de ensayos. Si un bloque puntuable se reinicia (recarga a mitad), se generan ensayos nuevos. */
  E.trialBlocks = (s, id) => { const m = s.modules[id]; const r = (m.blockRestarts || []).length; return CX.modules[id].makeBlocks((m.blockSeed + r * 7919) >>> 0); };
  /** Marca el inicio de los ensayos puntuables del bloque; si ya se habían empezado, cuenta un reinicio. */
  E.startTrialBlock = function (s, id, blockIdx) { s.modules[id].blockStarted = blockIdx; };
  /** Al volver a un bloque cuyos ensayos puntuables ya habían empezado: registra el reinicio (ensayos nuevos). */
  E.restartIfInterrupted = function (s, id) {
    const m = s.modules[id];
    if (m.status !== 'active' || m.blockStarted == null || m.blockStarted !== m.blockIdx) return false;
    (m.blockRestarts || (m.blockRestarts = [])).push({ block: m.blockIdx, at: E.now() });
    m.blockStarted = null; s.interruptions++;
    return true;
  };
  E.submitTrialBlock = function (s, id, blockIdx, results) {
    const m = s.modules[id];
    if (m.status !== 'active') throw new Error('Bloque cerrado.');
    if (blockIdx !== m.blockIdx) throw new Error('Bloque fuera de orden.');
    m.blocks[blockIdx].results = results;
    m.blockIdx = blockIdx + 1; m.blockStarted = null;
    if (m.blockIdx >= m.blocks.length) E.closeModule(s, id);
  };

  /* ---------- Creatividad ---------- */
  E.submitCreativityTask = function (s, id, taskIdx, lines, elapsed) {
    const m = s.modules[id];
    if (m.status !== 'active' || taskIdx !== m.taskIdx) throw new Error('Tarea cerrada o fuera de orden.');
    m.tasks[taskIdx].lines = lines; m.tasks[taskIdx].elapsed = elapsed;
    m.taskIdx = taskIdx + 1;
    if (m.taskIdx >= m.tasks.length) E.closeModule(s, id);
  };

  /** Cierra un bloque: a partir de aquí sus respuestas son inmutables. */
  E.closeModule = function (s, id) {
    const m = s.modules[id], def = CX.modules[id];
    m.status = 'closed'; m.closedAt = E.now(); m.pending = null;
    if (def.kind === 'adaptive') m.summary = SC.moduleSummary(m.records);
    else if (def.kind === 'trials') m.summary = SC.processingSummary(m.blocks);
    else if (def.kind === 'creativity') {
      const tasks = def.tasksFor(s.form);
      m.summary = { tasks: m.tasks.map((t, i) => Object.assign({ id: t.id, elapsed: t.elapsed }, def.scoreTask(tasks[i], t.lines))) };
      m.summary.fluency = U.sum(m.summary.tasks.map((t) => t.fluency));
      m.summary.flexibility = U.sum(m.summary.tasks.map((t) => t.flexibility));
      m.summary.originality = U.sum(m.summary.tasks.map((t) => t.originality));
      m.summary.score = null; // no se combina en una cifra única
    }
    Object.freeze && m.records && Object.freeze(m.records);
  };

  E.isComplete = (s) => s.moduleIds.every((id) => s.modules[id].status === 'closed');

  /** Calcula los resultados finales de la sesión. */
  E.finalize = function (s) {
    if (s.status === 'finished' && s.results) return s; // idempotente: una evaluación terminada no se recalcula
    const results = {};
    s.moduleIds.forEach((id) => { if (s.modules[id].status === 'closed') results[id] = s.modules[id].summary; });
    s.results = { modules: results, global: SC.globalIndex(results) };
    s.status = 'finished'; s.finishedAt = s.finishedAt || E.now();
    if (CX.analytics) s.results.analysis = CX.analytics.analyze(s);
    return s;
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = E;
})(typeof window !== 'undefined' ? window : globalThis);
