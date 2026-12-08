/* COGNITIVE X — Análisis de resultados: fortalezas y debilidades, perfil de errores, rapidez frente a precisión,
 * curva de dificultad, inconsistencias, carga de conocimiento previo y comparación entre sesiones.
 * Principio: describir lo observado sin atribuir causas psicológicas y sin suavizar los resultados. */
(function (root) {
  'use strict';
  const CX = root.CX, U = CX.util, SC = CX.scoring;
  const A = CX.analytics = {};

  A.STRENGTH_MIN = 60;   // puntuación mínima absoluta para considerar algo fortaleza
  A.WEAK_MAX = 45;       // por debajo, debilidad absoluta
  A.RELATIVE_GAP = 10;   // distancia a la media personal para fortalezas/debilidades relativas

  /** Consejo según el tipo de error dominante (describe un método, no una causa psicológica). */
  A.ERROR_ADVICE = {
    conceptual: 'Repasa el concepto o la regla implicada antes de practicar más volumen: tus errores eligen opciones que aplican una idea equivocada.',
    calculo: 'Escribe los pasos intermedios y comprueba cada operación (estimación previa del orden de magnitud, prueba inversa).',
    interpretacion: 'Antes de resolver, reformula con tus palabras qué se pregunta exactamente y en qué formato hay que responder.',
    atencion: 'Antes de confirmar, compara tu opción con el enunciado detalle a detalle: los errores difieren de la respuesta correcta en un detalle visible.',
    precipitacion: 'Ralentiza: tus errores llegaron en menos del 25 % del tiempo recomendado. Fija un mínimo de lectura y verificación antes de responder.',
    tiempo: 'Practica la gestión del tiempo: decide antes cuándo abandonar un camino que no avanza y prioriza terminar.',
    razonamiento: 'Practica en el nivel donde empiezan los fallos con un método explícito (tabla, diagrama o lista de casos) y compáralo con la explicación.',
    incompleta: 'Agrupa la información en bloques (3-4 elementos) y repasa mentalmente la secuencia antes de responder.',
    omision: 'Intenta siempre una respuesta razonada: omitir cuenta igual que fallar y no te informa de dónde está el error.',
    memoria: 'Entrena la retención con material creciente y estrategias de agrupación o visualización; no anotes durante la prueba.',
  };
  A.dominantError = function (m) {
    const e = Object.entries((m && m.errorTypes) || {}).sort((a, b) => b[1] - a[1]);
    return e.length ? { type: e[0][0], count: e[0][1], advice: A.ERROR_ADVICE[e[0][0]] || null } : null;
  };

  A.analyze = function (s) {
    const mods = s.results.modules; const g = s.results.global;
    const scored = Object.keys(mods).filter((id) => CX.modules[id].includeInIndex && mods[id].score != null);
    const mean = scored.length ? U.mean(scored.map((id) => mods[id].score)) : null;
    const strengths = scored.filter((id) => mods[id].score >= A.STRENGTH_MIN && mods[id].score >= mean + A.RELATIVE_GAP / 2).sort((a, b) => mods[b].score - mods[a].score);
    const weaknesses = scored.filter((id) => mods[id].score < A.WEAK_MAX || mods[id].score <= mean - A.RELATIVE_GAP).sort((a, b) => mods[a].score - mods[b].score);
    const ranked = scored.slice().sort((a, b) => mods[b].score - mods[a].score);

    // Perfil de errores global
    const errorTotals = {}; const errorExamples = {};
    const allRecords = [];
    s.moduleIds.forEach((id) => { const m = s.modules[id]; (m.records || []).forEach((r) => { allRecords.push(Object.assign({ module: id }, r)); }); });
    allRecords.forEach((r) => { if (r.error) { errorTotals[r.error.type] = (errorTotals[r.error.type] || 0) + 1; (errorExamples[r.error.type] = errorExamples[r.error.type] || []).push({ module: r.module, itemId: r.itemId, level: r.level }); } });
    Object.keys(mods).forEach((id) => { if (CX.modules[id].kind === 'trials') Object.entries(mods[id].errorTypes || {}).forEach(([k, v]) => { errorTotals[k] = (errorTotals[k] || 0) + v; }); });

    // Curva de dificultad agregada (solo módulos adaptativos)
    const curve = {};
    for (let l = 1; l <= 4; l++) { const rs = allRecords.filter((r) => r.level === l); curve[l] = { n: rs.length, accuracy: rs.length ? rs.filter((r) => r.correct).length / rs.length : null }; }
    let globalBreak = null; for (let l = 1; l <= 4; l++) if (curve[l].n >= 4 && curve[l].accuracy < 0.5) { globalBreak = l; break; }

    // Errores repetidos: misma subhabilidad (etiqueta) fallada ≥ 2 veces
    const tagFails = {};
    allRecords.forEach((r) => { if (!r.correct) (r.tags || []).forEach((t) => { const k = r.module + '|' + t; tagFails[k] = (tagFails[k] || 0) + 1; }); });
    const tagTotals = {};
    allRecords.forEach((r) => (r.tags || []).forEach((t) => { const k = r.module + '|' + t; tagTotals[k] = (tagTotals[k] || 0) + 1; }));
    const repeated = Object.keys(tagFails).filter((k) => tagFails[k] >= 2).map((k) => { const [module, tag] = k.split('|'); return { module, tag, fails: tagFails[k], total: tagTotals[k] }; }).sort((a, b) => b.fails - a.fails);

    // Rapidez frente a precisión (ítems no cronometrados): ¿los errores son rápidos o lentos?
    const speedAcc = scored.filter((id) => CX.modules[id].kind === 'adaptive').map((id) => {
      const m = mods[id];
      let pattern = 'sin-patron';
      if (m.relTimeWrong != null && m.relTimeCorrect != null) {
        if (m.relTimeWrong < m.relTimeCorrect * 0.6) pattern = 'errores-rapidos';
        else if (m.relTimeWrong > m.relTimeCorrect * 1.5) pattern = 'errores-lentos';
      }
      return { id, relCorrect: m.relTimeCorrect, relWrong: m.relTimeWrong, pattern, precip: (m.errorTypes || {}).precipitacion || 0, timeouts: m.timeouts };
    });

    // Inconsistencias
    const inconsistent = scored.filter((id) => (mods[id].inversions || 0) >= 2).map((id) => ({ id, inversions: mods[id].inversions }));
    const precipTotal = errorTotals.precipitacion || 0;

    // Conocimiento previo: precisión según carga de conocimiento del ítem
    const kl = {}; ['bajo', 'medio', 'alto'].forEach((k) => { const rs = allRecords.filter((r) => r.knowledgeLoad === k); kl[k] = { n: rs.length, accuracy: rs.length ? rs.filter((r) => r.correct).length / rs.length : null }; });

    // Observaciones por módulo
    const observations = {};
    Object.keys(mods).forEach((id) => { observations[id] = A.moduleObservations(id, mods[id], s); });

    const caveats = [];
    const lang = U.normText(s.profile.language || '');
    if (lang && !/espanol|castellano|spanish/.test(lang)) caveats.push('Tu idioma principal no es el español: las puntuaciones de los módulos verbal y de pensamiento crítico (y, en menor medida, las de los problemas con enunciado) pueden infraestimar tu razonamiento.');
    if (s.profile.experience === 'mucha') caveats.push('Declaraste mucha experiencia con pruebas similares: la familiaridad con los formatos suele elevar los resultados sin que ello implique mayor capacidad general.');
    if (s.seq > 1) caveats.push(`Esta es tu evaluación n.º ${s.seq}. La práctica con los formatos mejora el rendimiento aunque los ítems sean distintos (efecto de práctica).`);
    if (s.interruptions > 2) caveats.push(`La sesión se interrumpió ${s.interruptions} veces. Las interrupciones pueden afectar a la concentración y a los tiempos registrados.`);
    if ((s.focusLosses || 0) > 2) caveats.push(`Se abandonó la pestaña de la evaluación ${s.focusLosses} veces durante la prueba. Si consultaste otras fuentes, los resultados no son válidos; si fueron distracciones, pueden haber afectado al rendimiento.`);
    const disc = s.moduleIds.flatMap((id) => (s.modules[id].discarded || []).map((d) => Object.assign({ module: id }, d)));
    if (disc.length) caveats.push(`Se descartaron ${disc.length} ejercicio(s) ya vistos por interrupción (${[...new Set(disc.map((d) => d.reason))].join('; ')}). No puntúan y se sustituyeron por otros equivalentes; muchas interrupciones restan fiabilidad a la sesión.`);
    const restarts = s.moduleIds.reduce((a, id) => a + ((s.modules[id].blockRestarts || []).length), 0);
    if (restarts) caveats.push(`Se reiniciaron ${restarts} bloque(s) de velocidad de procesamiento interrumpidos a medias.`);
    if (!g.complete) caveats.push(`Solo se completaron ${g.n} de ${g.total} módulos del índice: el índice global es parcial y no comparable con sesiones completas.`);

    return {
      mean, strengths, weaknesses, ranked, errorTotals, errorExamples, curve, globalBreak, repeated, speedAcc, inconsistent, precipTotal,
      knowledgeLoad: kl, observations, caveats, totalItems: allRecords.length, discarded: disc,
      wallTime: s.finishedAt && s.createdAt ? s.finishedAt - s.createdAt : null,
      dominantErrors: Object.fromEntries(Object.keys(mods).map((id) => [id, A.dominantError(mods[id])])),
      totalCorrect: allRecords.filter((r) => r.correct).length,
      totalTime: U.sum(Object.values(mods).map((m) => m.totalTime || 0)) + U.sum(s.moduleIds.filter((id) => CX.modules[id].kind === 'creativity' && s.modules[id].tasks).flatMap((id) => s.modules[id].tasks.map((t) => t.elapsed || 0))),
    };
  };

  /** Observaciones factuales de un módulo (frases directas, sin juicios de valor sobre la persona). */
  A.moduleObservations = function (id, m, s) {
    const def = CX.modules[id]; const out = [];
    if (def.kind === 'creativity') {
      out.push(`Fluidez: ${m.fluency} ideas válidas; flexibilidad: ${m.flexibility} categorías; ideas poco frecuentes: ${m.originality}.`);
      if (m.fluency < 8) out.push('Producción baja de ideas en 6 minutos totales. Es un resultado limitado incluso considerando que la puntuación automática es aproximada.');
      return out;
    }
    if (def.kind === 'trials') {
      out.push(`Precisión corregida por azar: ${m.accuracyIndex}/100. Velocidad: ${m.speedIndex}/100 (mediana de TR en aciertos: ${Math.round(m.medianRt || 0)} ms).`);
      if (m.accuracyIndex < 60 && m.speedIndex > 60) out.push('Respondes rápido a costa de la precisión: más errores de los esperables en tareas tan simples.');
      if (m.accuracyIndex >= 80 && m.speedIndex < 40) out.push('Precisión alta con respuestas lentas: estilo conservador.');
      const worst = (m.blocks || []).slice().sort((a, b) => a.score - b.score)[0];
      if (worst) out.push(`Bloque más débil: ${worst.title} (${Math.round(worst.accuracy * 100)} % de aciertos).`);
      if (m.timeouts > 3) out.push(`${m.timeouts} ensayos caducaron sin respuesta.`);
      return out;
    }
    const lv = m.byLevel;
    out.push(`Aciertos: ${m.correct}/${m.n} (${Math.round(m.accuracy * 100)} %). Nivel más alto con algún acierto: ${m.maxLevelCorrect || 'ninguno'}.`);
    const lvTxt = [1, 2, 3, 4].filter((l) => lv[l].n).map((l) => `N${l}: ${lv[l].correct}/${lv[l].n}`).join(' · ');
    if (lvTxt) out.push('Por nivel — ' + lvTxt + '.');
    if (m.breakLevel) out.push(`La precisión cae por debajo del 50 % a partir del nivel ${m.breakLevel}.`);
    else if (m.maxLevelCorrect === 4) out.push('No se observa un punto de quiebre dentro del rango de dificultad de la prueba: el techo de este módulo puede ser insuficiente para medir tu límite.');
    if (m.correct === 0) out.push('Ningún acierto: el rendimiento en esta sesión está por debajo de lo que la prueba puede diferenciar.');
    if (m.omitted) out.push(`${m.omitted} ejercicio(s) omitido(s).`);
    if (m.timeouts) out.push(`${m.timeouts} ejercicio(s) sin terminar por tiempo agotado (lo marcado sin confirmar no puntúa).`);
    const nd = ((s.modules[id] && s.modules[id].discarded) || []).length;
    if (nd) out.push(`${nd} ejercicio(s) descartado(s) por interrupción (no puntúan).`);
    if ((m.errorTypes || {}).precipitacion) out.push(`${m.errorTypes.precipitacion} error(es) emitidos en menos del 25 % del tiempo recomendado.`);
    if (m.inversions >= 2) out.push('Inconsistencia: fallaste ítems claramente más fáciles que otros que resolviste. Suele indicar lapsos de atención o lectura apresurada, no falta de capacidad para ese nivel.');
    const sePts = m.seScore != null ? m.seScore : Math.round((m.scoreHigh - m.scoreLow) / 2);
    if (m.se > 1.0) out.push(`La estimación es especialmente imprecisa (±${sePts} puntos): interprétala con su margen.`);
    if (def.languageSensitive && s.profile.language && !/espanol|castellano|spanish/.test(U.normText(s.profile.language))) out.push('Módulo dependiente del idioma: el resultado mezcla razonamiento y dominio del español.');
    return out;
  };

  /* ---------------- Comparación entre sesiones ---------------- */
  A.compare = function (prev, cur) {
    const pm = prev.results.modules, cm = cur.results.modules;
    const ids = Object.keys(cm).filter((id) => pm[id] && cm[id].score != null && pm[id].score != null);
    const deltas = ids.map((id) => {
      // Umbral de cambio = error típico de la diferencia: √(ET₁² + ET₂²), mínimo 8 puntos.
      // (ET en puntos = semiamplitud del intervalo ±1 ET; velocidad de procesamiento no tiene ET modelado → 8.)
      // Se usa el ET en puntos sin recortar (seScore); en sesiones antiguas, la semiamplitud del intervalo.
      const se = (m) => (m.seScore != null ? m.seScore : m.scoreHigh != null && m.scoreLow != null ? (m.scoreHigh - m.scoreLow) / 2 : 0);
      const SEM = Math.max(8, Math.round(Math.sqrt(se(pm[id]) ** 2 + se(cm[id]) ** 2)));
      const d = cm[id].score - pm[id].score;
      return {
        id, before: pm[id].score, after: cm[id].score, delta: d, threshold: SEM,
        accBefore: pm[id].accuracy, accAfter: cm[id].accuracy,
        rtBefore: pm[id].medianRt, rtAfter: cm[id].medianRt,
        errBefore: (pm[id].n || 0) - (pm[id].correct || 0), errAfter: (cm[id].n || 0) - (cm[id].correct || 0),
        trend: d >= SEM ? 'mejora' : d <= -SEM ? 'empeora' : 'estable',
        levelBefore: pm[id].byLevel, levelAfter: cm[id].byLevel,
      };
    });
    const sameForm = prev.form === cur.form;
    // Sesiones puntuadas con escalas distintas (antes/después de la normalización de 2026-12) no son comparables directamente.
    const ver = (ss) => { const m = Object.values(ss.results.modules).find((x) => x && x.n && x.theta != null); return m ? (m.scoringVersion || 1) : null; };
    const scaleMismatch = ver(prev) != null && ver(cur) != null && ver(prev) !== ver(cur);
    return {
      ids, deltas, sameForm, scaleMismatch,
      globalBefore: prev.results.global.value, globalAfter: cur.results.global.value,
      accBefore: prev.results.analysis ? prev.results.analysis.totalCorrect / Math.max(1, prev.results.analysis.totalItems) : null,
      accAfter: cur.results.analysis ? cur.results.analysis.totalCorrect / Math.max(1, cur.results.analysis.totalItems) : null,
      improved: deltas.filter((d) => d.trend === 'mejora').map((d) => d.id),
      worsened: deltas.filter((d) => d.trend === 'empeora').map((d) => d.id),
    };
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = A;
})(typeof window !== 'undefined' ? window : globalThis);
