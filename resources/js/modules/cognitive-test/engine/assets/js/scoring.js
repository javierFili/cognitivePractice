/* COGNITIVE X — Sistema de puntuación (documentado en docs/SCORING.md).
 *
 * Resumen:
 *  1. Cada respuesta se corrige de forma binaria (correcta / incorrecta). Las respuestas omitidas o fuera de tiempo
 *     son incorrectas. En secuencias y rejillas se registra además un crédito parcial informativo (no puntúa).
 *  2. Por módulo adaptativo se estima un nivel de habilidad θ con un modelo logístico de 1 parámetro + azar fijo
 *     (dificultades nominales por nivel, sin calibrar empíricamente) mediante estimación EAP con prior N(0, 1.5²).
 *  3. θ se transforma a 0-100 con una escala lineal a tramos anclada en tres puntos:
 *       θ_peor (todas incorrectas, nivel 1) → 0;  θ = 0 (punto medio entre las dificultades nominales N2 y N3) → 50;
 *       θ_mejor (todas correctas con el recorrido 1,1,2,2,3,3,4,4…) → 100.
 *     θ_peor y θ_mejor se calculan con los mismos parámetros de azar de los ítems presentados, de modo que el techo y
 *     el suelo no dependen del formato de respuesta, y 50 conserva su significado. Versión: SC.SCORING_VERSION.
 *  4. Velocidad de procesamiento: precisión corregida por azar y velocidad (mediana de TR) se combinan al 50 %.
 *  5. Índice global experimental = media simple de los módulos completados incluidos en el índice.
 *  Ninguna cifra es un CI ni un percentil: no hay baremos poblacionales. */
(function (root) {
  'use strict';
  const CX = root.CX, U = CX.util;
  const SC = CX.scoring = {};

  SC.LEVEL_DIFFICULTY = { 1: -2.0, 2: -0.7, 3: 0.7, 4: 2.0 };
  SC.LEVEL_WEIGHT = { 1: 1, 2: 2, 3: 3, 4: 4 };
  SC.THETA_RANGE = [-2.75, 2.75];
  SC.PRIOR_SD = 1.5;
  SC.PRECIPITATION_RATIO = 0.25;
  SC.SCORING_VERSION = 2; // 1: escala fija θ∈[−2,75; 2,75]; 2: escala normalizada por módulo (auditoría 2026-12) // fracción del tiempo recomendado por debajo de la cual un error se marca como precipitado

  /** Probabilidad de acierto por azar según el tipo de ítem. */
  SC.guessRate = (item) => (item.type === 'choice' ? 1 / (item.options ? item.options.length : 4) : 0);

  /* ---------------- Corrección de una respuesta ---------------- */
  SC.scoreResponse = function (item, resp) {
    const out = { correct: false, partial: 0, omitted: false, detail: null };
    const v = resp ? resp.value : null;
    const empty = v == null || v === '' || (Array.isArray(v) && v.length === 0);
    // Tiempo agotado: nunca puntúa, aunque hubiera algo marcado sin confirmar.
    if (resp && resp.timedOut) { out.timedOut = true; out.omitted = empty; return out; }
    if (!resp || resp.omitted || empty) { out.omitted = true; return out; }
    switch (item.type) {
      case 'choice': out.correct = Number(v) === item.answer; out.partial = out.correct ? 1 : 0; break;
      case 'numeric': {
        const x = U.parseNumber(v);
        out.correct = !isNaN(x) && Math.abs(x - item.answer) <= (item.tolerance || 0) + 1e-9;
        out.partial = out.correct ? 1 : 0; out.detail = isNaN(x) ? 'formato-no-valido' : null; break;
      }
      case 'text': {
        const n = U.normText(v); const acc = (Array.isArray(item.answer) ? item.answer : [item.answer]).map(U.normText);
        out.correct = acc.includes(n); out.partial = out.correct ? 1 : 0; break;
      }
      case 'sequence': {
        const a = U.normSeq(item.answer), b = U.normSeq(v);
        out.correct = a === b;
        let m = 0; for (let i = 0; i < a.length; i++) if (a[i] === b[i]) m++;
        out.partial = a.length ? m / a.length : 0;
        if (!out.correct && b.length !== a.length) out.detail = `longitud ${b.length} de ${a.length}`;
        break;
      }
      case 'grid': {
        const ans = item.answer, sel = v.map(Number);
        if (item.grid.mode === 'ordered') {
          out.correct = ans.length === sel.length && ans.every((x, i) => x === sel[i]);
          let m = 0; ans.forEach((x, i) => { if (sel[i] === x) m++; }); out.partial = m / ans.length;
        } else {
          const A = new Set(ans), S = new Set(sel);
          const hits = [...S].filter((x) => A.has(x)).length, fa = S.size - hits;
          out.correct = hits === A.size && fa === 0;
          out.partial = Math.max(0, (hits - fa) / A.size);
          out.detail = { hits, falseAlarms: fa, targets: A.size };
        }
        break;
      }
      default: throw new Error('Tipo de ítem desconocido: ' + item.type);
    }
    return out;
  };

  /**
   * Clasifica el error de una respuesta incorrecta con criterios observables:
   *  - omisión voluntaria → 'omision'; tiempo agotado → 'tiempo'
   *  - crédito parcial ≥ 50 % en secuencias/rejillas → 'incompleta'
   *  - respuesta en < 25 % del tiempo recomendado (ítems sin presentación previa y con ≥ 20 s recomendados) → 'precipitacion'
   *    (se conserva como secundario el tipo asociado a la opción elegida)
   *  - en opción múltiple, el tipo asociado al distractor elegido; en otros formatos, el tipo por defecto del ítem.
   * No se infiere ninguna causa psicológica: cada etiqueta describe un patrón observable.
   */
  SC.classifyError = function (item, resp, res) {
    if (res.correct) return null;
    if (resp.timedOut) return { type: 'tiempo', secondary: null };
    if (res.omitted) return { type: 'omision', secondary: null };
    if ((item.type === 'sequence' || item.type === 'grid') && res.partial >= 0.5) return { type: 'incompleta', secondary: item.defaultError || 'memoria' };
    let base = item.type === 'choice' ? (item.distractorErrors || {})[resp.value] || 'razonamiento' : item.defaultError || 'razonamiento';
    if (res.detail === 'formato-no-valido') base = 'interpretacion';
    if (!item.preview && item.timeRec >= 20 && resp.rt != null && resp.rt < SC.PRECIPITATION_RATIO * item.timeRec * 1000) return { type: 'precipitacion', secondary: base };
    return { type: base, secondary: null };
  };

  /* ---------------- Estimación de habilidad (EAP) ---------------- */
  SC.estimateTheta = function (records) {
    const grid = []; for (let t = -4; t <= 4.0001; t += 0.05) grid.push(t);
    const post = grid.map((t) => {
      let lp = -0.5 * (t / SC.PRIOR_SD) * (t / SC.PRIOR_SD);
      for (const r of records) {
        const b = SC.LEVEL_DIFFICULTY[r.level]; const c = r.guess || 0;
        const p = c + (1 - c) / (1 + Math.exp(-(t - b)));
        lp += Math.log(r.correct ? p : 1 - p);
      }
      return lp;
    });
    const mx = Math.max(...post); const w = post.map((x) => Math.exp(x - mx)); const z = U.sum(w);
    const mean = U.sum(grid.map((t, i) => t * w[i])) / z;
    const sd = Math.sqrt(U.sum(grid.map((t, i) => (t - mean) * (t - mean) * w[i])) / z);
    return { theta: mean, se: sd };
  };
  /** Recorrido canónico de quien acierta todo con la regla adaptativa: 1,1,2,2,3,3,4,4,4… */
  SC.canonicalLevel = (i) => Math.min(4, 1 + Math.floor(i / 2));
  /** θ de referencia del módulo (mismos parámetros de azar, en el mismo orden, que los ítems presentados). */
  SC.referenceThetas = function (records) {
    const best = SC.estimateTheta(records.map((r, i) => ({ level: SC.canonicalLevel(i), guess: r.guess || 0, correct: true }))).theta;
    const worst = SC.estimateTheta(records.map((r) => ({ level: 1, guess: r.guess || 0, correct: false }))).theta;
    return { best, worst };
  };
  /** Transformación θ → 0-100 para un módulo concreto: lineal a tramos (peor → 0, θ = 0 → 50, mejor → 100). */
  SC.scaleFor = function (records) {
    const ref = SC.referenceThetas(records);
    const lo = Math.min(-1e-6, ref.worst), hi = Math.max(1e-6, ref.best);
    const raw = (t) => (t <= 0 ? 50 * (t - lo) / (0 - lo) : 50 + 50 * t / hi);
    const slope = (t) => (t <= 0 ? 50 / (0 - lo) : 50 / hi); // puntos por unidad de θ en ese tramo
    return { ref, slope, toScore: (t) => U.clamp(Math.round(raw(t)), 0, 100) };
  };
  /** Escala fija de la versión 1 (se conserva para documentación y para leer sesiones antiguas). */
  SC.thetaToScore = (t) => U.clamp(Math.round(((t - SC.THETA_RANGE[0]) / (SC.THETA_RANGE[1] - SC.THETA_RANGE[0])) * 100), 0, 100);

  /* ---------------- Resumen de un módulo adaptativo ---------------- */
  SC.moduleSummary = function (records) {
    const n = records.length;
    const correct = records.filter((r) => r.correct).length;
    // Categorías disjuntas: n = correctas + errores + omitidas + tiempo agotado.
    const timeouts = records.filter((r) => r.timedOut && !r.correct).length;
    const omitted = records.filter((r) => r.omitted && !r.timedOut && !r.correct).length;
    const errors = n - correct - omitted - timeouts;
    const byLevel = {};
    for (let l = 1; l <= 4; l++) {
      const rs = records.filter((r) => r.level === l);
      byLevel[l] = { n: rs.length, correct: rs.filter((r) => r.correct).length, accuracy: rs.length ? rs.filter((r) => r.correct).length / rs.length : null, meanRt: U.mean(rs.map((r) => r.rt)) };
    }
    const raw = U.sum(records.filter((r) => r.correct).map((r) => SC.LEVEL_WEIGHT[r.level]));
    const rawMax = U.sum(records.map((r) => SC.LEVEL_WEIGHT[r.level]));
    const est = SC.estimateTheta(records);
    const scale = n ? SC.scaleFor(records) : null;
    const toScore = scale ? scale.toScore : SC.thetaToScore;
    const rts = records.filter((r) => !r.omitted).map((r) => r.rt);
    const levelsCorrect = records.filter((r) => r.correct).map((r) => r.level);
    const maxLevelCorrect = levelsCorrect.length ? Math.max(...levelsCorrect) : 0;
    // Nivel de quiebre: primer nivel con ≥ 2 ítems y precisión < 50 %
    let breakLevel = null;
    for (let l = 1; l <= 4; l++) if (byLevel[l].n >= 2 && byLevel[l].accuracy < 0.5) { breakLevel = l; break; }
    // Inconsistencias: fallos en un nivel inferior a otro nivel en el que se acierta
    let inversions = 0;
    records.forEach((a) => { if (!a.correct) records.forEach((b) => { if (b.correct && b.level >= a.level + 2) inversions++; }); });
    const errorTypes = {};
    records.forEach((r) => { if (r.error) errorTypes[r.error.type] = (errorTypes[r.error.type] || 0) + 1; });
    // Velocidad relativa: TR / tiempo recomendado, separado por aciertos y errores
    const rel = (rs) => U.mean(rs.filter((r) => !r.omitted && r.timeRec).map((r) => r.rt / (r.timeRec * 1000)));
    return {
      n, correct, omitted, timeouts, errors, accuracy: n ? correct / n : 0,
      raw, rawMax, byLevel, theta: est.theta, se: est.se, score: n ? toScore(est.theta) : null,
      scoreLow: n ? toScore(est.theta - est.se) : null, scoreHigh: n ? toScore(est.theta + est.se) : null,
      seScore: scale ? Math.round(est.se * scale.slope(est.theta)) : null,
      thetaRef: scale ? { best: scale.ref.best, worst: scale.ref.worst } : null, scoringVersion: SC.SCORING_VERSION,
      meanRt: U.mean(rts), medianRt: U.median(rts), totalTime: U.sum(records.map((r) => r.rt || 0)),
      rtCV: rts.length > 2 ? U.sd(rts) / U.mean(rts) : null,
      relTimeCorrect: rel(records.filter((r) => r.correct)), relTimeWrong: rel(records.filter((r) => !r.correct)),
      maxLevelCorrect, finalLevel: records.length ? records[records.length - 1].levelAfter : null, breakLevel, inversions, errorTypes,
    };
  };

  /* ---------------- Velocidad de procesamiento ---------------- */
  SC.speedScore = (medRt, anchors) => (medRt == null ? 0 : U.clamp((anchors[1] - medRt) / (anchors[1] - anchors[0]), 0, 1));
  SC.processingSummary = function (blocks) {
    const per = blocks.map((b) => {
      const tr = b.results || [];
      const n = tr.length, correct = tr.filter((t) => t.correct).length, timeouts = tr.filter((t) => t.timedOut).length;
      const acc = n ? correct / n : 0;
      const corrAcc = U.clamp((acc - 0.5) / 0.5, 0, 1);
      const medRt = U.median(tr.filter((t) => t.correct).map((t) => t.rt));
      const sp = SC.speedScore(medRt, b.anchors);
      const score = Math.round(100 * (0.5 * corrAcc + 0.5 * sp * corrAcc));
      const rts = tr.filter((t) => !t.timedOut).map((t) => t.rt);
      return { level: b.level, title: b.title, n, correct, timeouts, accuracy: acc, correctedAccuracy: corrAcc, medianRt: medRt, speed: sp, score, rtCV: rts.length > 2 ? U.sd(rts) / U.mean(rts) : null };
    });
    const all = blocks.flatMap((b) => b.results || []);
    const n = all.length, correct = all.filter((t) => t.correct).length;
    const byLevel = {}; per.forEach((p) => { byLevel[p.level] = { n: p.n, correct: p.correct, accuracy: p.accuracy, meanRt: p.medianRt }; });
    const errorTypes = {};
    all.forEach((t) => { if (!t.correct) { const k = t.timedOut ? 'tiempo' : (t.rt < 300 ? 'precipitacion' : 'atencion'); errorTypes[k] = (errorTypes[k] || 0) + 1; } });
    return {
      n, correct, omitted: 0, timeouts: all.filter((t) => t.timedOut).length, errors: n - correct - all.filter((t) => t.timedOut).length,
      accuracy: n ? correct / n : 0, blocks: per, byLevel,
      score: per.length ? Math.round(U.mean(per.map((p) => p.score))) : 0,
      speedIndex: per.length ? Math.round(100 * U.mean(per.map((p) => p.speed))) : 0,
      accuracyIndex: per.length ? Math.round(100 * U.mean(per.map((p) => p.correctedAccuracy))) : 0,
      medianRt: U.median(all.filter((t) => t.correct).map((t) => t.rt)), meanRt: U.mean(all.filter((t) => !t.timedOut).map((t) => t.rt)),
      totalTime: U.sum(all.map((t) => t.rt || 0)), errorTypes,
      maxLevelCorrect: Math.max(0, ...per.filter((p) => p.correctedAccuracy > 0.5).map((p) => p.level)),
      breakLevel: (per.find((p) => p.accuracy < 0.75) || {}).level || null, inversions: 0,
      rtCV: (() => { const r = all.filter((t) => !t.timedOut).map((t) => t.rt); return r.length > 2 ? U.sd(r) / U.mean(r) : null; })(),
    };
  };

  /* ---------------- Índice global experimental ---------------- */
  SC.MIN_MODULES_FOR_GLOBAL = 8;
  SC.globalIndex = function (moduleResults) {
    const ids = Object.keys(moduleResults).filter((id) => CX.modules[id] && CX.modules[id].includeInIndex && moduleResults[id] && moduleResults[id].score != null);
    if (!ids.length) return { value: null, n: 0, complete: false, ids };
    const scores = ids.map((id) => moduleResults[id].score);
    const value = Math.round(U.mean(scores));
    const total = CX.moduleOrder.filter((id) => CX.modules[id].includeInIndex).length;
    // Índice sin velocidad: misma media excluyendo los módulos que puntúan rapidez (la velocidad no es inteligencia).
    const noSpeed = ids.filter((id) => !CX.modules[id].measuresSpeed);
    const valueNoSpeed = noSpeed.length ? Math.round(U.mean(noSpeed.map((id) => moduleResults[id].score))) : null;
    return { value, n: ids.length, total, complete: ids.length >= SC.MIN_MODULES_FOR_GLOBAL, ids, spread: U.sd(scores), valueNoSpeed, nNoSpeed: noSpeed.length };
  };

  /** Bandas descriptivas del propio instrumento (NO poblacionales). */
  SC.band = function (score) {
    if (score == null) return { key: 'na', label: 'Sin datos' };
    if (score < 25) return { key: 'muy-bajo', label: 'Muy bajo en esta prueba' };
    if (score < 45) return { key: 'bajo', label: 'Bajo en esta prueba' };
    if (score < 60) return { key: 'medio', label: 'Intermedio en esta prueba' };
    if (score < 75) return { key: 'alto', label: 'Alto en esta prueba' };
    return { key: 'muy-alto', label: 'Muy alto en esta prueba' };
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = SC;
})(typeof window !== 'undefined' ? window : globalThis);
