/* COGNITIVE X — Informe final, revisión de respuestas y comparación entre sesiones (HTML imprimible). */
(function (root) {
  'use strict';
  const CX = root.CX, U = CX.util, SC = CX.scoring, CH = CX.charts;
  const R = CX.report = {};
  const name = (id) => (CX.modules[id] ? CX.modules[id].name : id);
  const short = (id) => (CX.modules[id] ? CX.modules[id].short : id);
  const color = (id) => (CX.modules[id] ? CX.modules[id].color : '#7c8cff');
  const ET = (k) => (CX.ERROR_TYPES[k] ? CX.ERROR_TYPES[k].label : k);

  R.summaryText = function (g, an) {
    if (g.value == null) return 'No se completó ningún módulo puntuable: no hay índice.';
    const v = g.value; let t;
    if (v < 25) t = 'Rendimiento muy bajo en esta prueba.';
    else if (v < 45) t = 'Rendimiento bajo en esta prueba.';
    else if (v < 60) t = 'Rendimiento intermedio en esta prueba.';
    else if (v < 75) t = 'Rendimiento alto en esta prueba.';
    else t = 'Rendimiento muy alto en esta prueba.';
    const lv = [1, 2, 3, 4].filter((l) => an.curve[l].n).map((l) => `nivel ${l}: ${Math.round(an.curve[l].accuracy * 100)} % (${an.curve[l].n} ítems)`);
    if (lv.length) t += ' Precisión observada por nivel de dificultad — ' + lv.join('; ') + '.';
    if (an.curve[4].n === 0) t += ' No llegaste a recibir ítems de nivel experto en ningún módulo.';
    if (g.spread != null && g.spread >= 15) t += ' El perfil es desigual: la diferencia entre tus mejores y peores áreas es grande, así que la cifra global resume mal tu rendimiento; mira los módulos por separado.';
    if (an.globalBreak) t += ` En conjunto, la precisión cae por debajo del 50 % a partir del nivel ${an.globalBreak}.`;
    t += ' Esta cifra describe tu rendimiento observado en esta sesión y en este instrumento; no es un CI ni un percentil.';
    return t;
  };

  R.render = function (s, history) {
    const res = s.results, an = res.analysis, g = res.global, mods = res.modules;
    const scored = an.ranked;
    const plan = CX.training.build(s);
    const prev = (history || []).filter((h) => h.id !== s.id && h.createdAt < s.createdAt && h.results).pop();
    let h = '';
    h += `<header class="report-head"><div><div class="eyebrow">Informe de evaluación · ${s.form === 'A' ? 'Forma A' : 'Forma B'} · Sesión n.º ${s.seq}</div><h1>COGNITIVE X</h1><p class="muted">${U.fmtDate(s.createdAt)} · Tiempo de trabajo efectivo: ${U.fmtTime(an.totalTime)}${an.wallTime ? ` · Tiempo transcurrido (con pausas): ${U.fmtTime(an.wallTime)}` : ''} · ${an.totalItems} ejercicios adaptativos</p></div>
      <div class="report-actions no-print"><button class="btn" data-act="print">Exportar PDF</button><button class="btn" data-act="review">Revisar respuestas</button><button class="btn ghost" data-act="dashboard">Dashboard</button></div></header>`;
    h += `<div class="notice"><b>Índices experimentales.</b> COGNITIVE X no dispone de baremos poblacionales ni de validación psicométrica formal. Las puntuaciones 0-100 son posiciones en la escala interna de esta prueba: <b>no son un CI, no son percentiles y no constituyen un diagnóstico clínico</b>.</div>`;

    // 1. Resumen general
    h += `<section class="rsec"><h2>1. Resumen general</h2><div class="summary-grid">
      <div class="card center">${CH.gauge(g.value, g.complete ? 'Índice global experimental' : 'Índice PARCIAL')}<p class="small muted">Media de ${g.n} módulo(s)${g.spread != null ? ` · dispersión entre módulos: ${Math.round(g.spread)} puntos` : ''}</p>${g.valueNoSpeed != null && g.nNoSpeed < g.n ? `<p class="small">Índice sin velocidad de procesamiento: <b>${g.valueNoSpeed}</b> (${g.nNoSpeed} módulos). La rapidez es un rasgo distinto del razonamiento.</p>` : ''}</div>
      <div class="card"><div class="kpis">
        <div><span>Precisión general</span><b>${U.fmtPct(an.totalCorrect / Math.max(1, an.totalItems))}</b></div>
        <div><span>Ejercicios correctos</span><b>${an.totalCorrect} / ${an.totalItems}</b></div>
        <div><span>Tiempo efectivo</span><b>${U.fmtTime(an.totalTime)}</b></div>
        <div><span>Banda</span><b>${SC.band(g.value).label}</b></div></div>
        <p class="lead">${R.summaryText(g, an)}</p></div></div>
      <div class="two-col"><div class="card"><h3>Fortalezas principales</h3>${an.strengths.length ? '<ul>' + an.strengths.map((id) => `<li><b>${name(id)}</b> — ${mods[id].score}/100 (${U.fmtPct(mods[id].accuracy)} de aciertos)</li>`).join('') + '</ul>' : '<p>No se identifica ninguna fortaleza clara en esta sesión: ningún módulo alcanza a la vez ≥ 60 puntos y queda claramente por encima de tu media personal.</p>'}</div>
      <div class="card"><h3>Debilidades principales</h3>${an.weaknesses.length ? '<ul>' + an.weaknesses.map((id) => `<li><b>${name(id)}</b> — ${mods[id].score}/100 (${U.fmtPct(mods[id].accuracy)} de aciertos)</li>`).join('') + '</ul>' : '<p>Ningún módulo queda por debajo de 45 puntos ni claramente por debajo de tu media personal.</p>'}</div></div>
      ${an.caveats.length ? `<div class="card warn"><h3>Factores a tener en cuenta</h3><ul>${an.caveats.map((c) => `<li>${c}</li>`).join('')}</ul></div>` : ''}
    </section>`;

    // Perfil
    const radarIds = scored;
    h += `<section class="rsec"><h2>2. Perfil por capacidad</h2><div class="two-col"><div class="card center">${CH.radar(radarIds.map(short), [{ values: radarIds.map((id) => mods[id].score), color: '#22d3ee' }].concat(prev ? [{ values: radarIds.map((id) => (prev.results.modules[id] ? prev.results.modules[id].score : null)), color: '#a78bfa', fillOpacity: 0, dashed: true }] : []), 360)}${prev ? '<p class="small muted center">Cian: esta sesión · Violeta discontinuo: sesión anterior</p>' : ''}</div>
      <div class="card">${CH.hbars(radarIds.map((id) => ({ label: short(id), value: mods[id].score, color: color(id), low: mods[id].scoreLow, high: mods[id].scoreHigh })), { width: 520, labelWidth: 120 })}<p class="small muted">Las líneas blancas indican ± 1 error típico de la estimación: diferencias más pequeñas entre módulos no son interpretables.</p></div></div></section>`;

    // 3. Análisis individual
    h += `<section class="rsec"><h2>3. Análisis individual por capacidad</h2>`;
    s.moduleIds.forEach((id) => {
      const m = mods[id]; if (!m) return; const def = CX.modules[id];
      if (def.kind === 'creativity') return;
      const errs = Object.entries(m.errorTypes || {}).sort((a, b) => b[1] - a[1]);
      const lib = CX.training.LIBRARY[id];
      const dom = CX.analytics.dominantError(m);
      h += `<div class="card module-card" style="--mc:${color(id)}"><div class="mc-head"><h3>${name(id)}</h3><div class="mc-score"><b>${m.score}</b><span>/100${m.seScore != null ? ` ± ${m.seScore}` : ''} · ${SC.band(m.score).label}</span></div></div>
        <div class="kpis small">
          <div><span>Aciertos</span><b>${m.correct}/${m.n} (${U.fmtPct(m.accuracy)})</b></div>
          ${def.kind === 'trials' ? `<div><span>Precisión (corregida)</span><b>${m.accuracyIndex}/100</b></div><div><span>Velocidad</span><b>${m.speedIndex}/100</b></div><div><span>Mediana TR</span><b>${Math.round(m.medianRt || 0)} ms</b></div>`
            : `<div><span>Puntuación bruta</span><b>${m.raw} / ${m.rawMax}</b></div><div><span>Tiempo medio</span><b>${U.fmtTime(m.meanRt)}</b></div><div><span>Nivel máx. con acierto</span><b>${m.maxLevelCorrect || '—'}</b></div><div><span>Errores · omisiones · tiempo</span><b>${m.errors} · ${m.omitted} · ${m.timeouts}</b></div>`}
        </div>
        ${def.kind === 'trials' ? `<table class="tbl"><tr><th>Bloque</th><th>Aciertos</th><th>Mediana TR</th><th>Puntuación</th></tr>${m.blocks.map((b) => `<tr><td>${b.title}</td><td>${b.correct}/${b.n}</td><td>${b.medianRt ? Math.round(b.medianRt) + ' ms' : '—'}</td><td>${b.score}</td></tr>`).join('')}</table>`
          : `<div class="lvl-row">${[1, 2, 3, 4].map((l) => `<div class="lvl ${m.byLevel[l].n ? '' : 'empty'}"><span>Nivel ${l}</span><b>${m.byLevel[l].n ? m.byLevel[l].correct + '/' + m.byLevel[l].n : '—'}</b></div>`).join('')}</div>`}
        <p><b>Errores frecuentes:</b> ${errs.length ? errs.map(([k, v]) => `${ET(k)} (${v})`).join(', ') : 'ninguno'}.</p>
        <ul class="obs">${(an.observations[id] || []).map((o) => `<li>${o}</li>`).join('')}</ul>
        ${dom && dom.advice && m.correct < m.n ? `<p class="rec"><b>Según tu error más frecuente (${ET(dom.type).toLowerCase()}, ${dom.count}):</b> ${dom.advice}</p>` : ''}
        ${lib ? `<p class="rec"><b>Ejercicio recomendado:</b> ${lib.ex[0]}</p>` : ''}</div>`;
    });
    h += `</section>`;

    // 4. Errores
    const et = Object.entries(an.errorTotals).sort((a, b) => b[1] - a[1]);
    const totalErr = U.sum(et.map((x) => x[1]));
    h += `<section class="rsec"><h2>4. Análisis de errores</h2><div class="card">
      ${et.length ? CH.hbars(et.map(([k, v]) => ({ label: ET(k), value: (v / totalErr) * 100, text: v + ' (' + Math.round((v / totalErr) * 100) + ' %)', color: '#a78bfa' })), { width: 620, labelWidth: 190, unit: '%' }) : '<p>Sin errores registrados.</p>'}
      <table class="tbl"><tr><th>Tipo</th><th>Criterio de clasificación</th></tr>${Object.keys(CX.ERROR_TYPES).map((k) => `<tr><td>${ET(k)}</td><td>${CX.ERROR_TYPES[k].desc}</td></tr>`).join('')}</table>
      <p class="small muted">La clasificación se basa en hechos observables: la alternativa elegida (cada distractor está diseñado para representar un tipo de error), el tiempo empleado y si la respuesta fue parcial. No se atribuyen causas psicológicas: un "error de atención" significa que la opción elegida difiere de la correcta en un detalle visible, no que tengas un problema de atención.</p></div></section>`;

    // 5. Rendimiento
    const sa = an.speedAcc.filter((x) => x.pattern !== 'sin-patron');
    h += `<section class="rsec"><h2>5. Análisis de rendimiento</h2><div class="two-col">
      <div class="card"><h3>Precisión según dificultad (todos los módulos adaptativos)</h3>${CH.vbars([1, 2, 3, 4].map((l) => ({ label: 'Nivel ' + l + ' (n=' + an.curve[l].n + ')', bars: [{ value: an.curve[l].accuracy == null ? null : an.curve[l].accuracy * 100, color: ['#22d3ee', '#3b82f6', '#7c3aed', '#c026d3'][l - 1] }] })), { unit: '%', width: 440 })}
        <p class="small">${an.globalBreak ? `Punto de quiebre global: nivel ${an.globalBreak} (primer nivel con precisión < 50 % y al menos 4 ítems).` : 'No hay un nivel con suficientes ítems y precisión inferior al 50 %.'}</p></div>
      <div class="card"><h3>Mejor y peor desempeño</h3><p><b>Mejores:</b> ${scored.slice(0, 3).map((id) => `${short(id)} (${mods[id].score})`).join(', ')}.</p><p><b>Peores:</b> ${scored.slice(-3).reverse().map((id) => `${short(id)} (${mods[id].score})`).join(', ')}.</p>
        <h3>Rapidez frente a precisión</h3>${sa.length ? '<ul>' + sa.map((x) => `<li>${short(x.id)}: ${x.pattern === 'errores-rapidos' ? `tus errores fueron mucho más rápidos que tus aciertos (${Math.round(x.relWrong * 100)} % frente a ${Math.round(x.relCorrect * 100)} % del tiempo recomendado): posible respuesta impulsiva.` : `tus errores llegaron tras más tiempo que tus aciertos: probablemente ítems que superaban tu nivel y no prisa.`}</li>`).join('') + '</ul>' : '<p>No hay diferencias marcadas entre el tiempo empleado en aciertos y en errores.</p>'}
        ${mods.processing ? `<p>Velocidad de procesamiento: precisión ${mods.processing.accuracyIndex}/100, velocidad ${mods.processing.speedIndex}/100.</p>` : ''}
      </div></div>
      <div class="two-col"><div class="card"><h3>Errores repetitivos</h3>${an.repeated.length ? '<ul>' + an.repeated.slice(0, 8).map((r) => `<li>${short(r.module)} · <i>${r.tag}</i>: ${r.fails} fallos de ${r.total}</li>`).join('') + '</ul>' : '<p>No hay subhabilidades falladas dos o más veces.</p>'}</div>
      <div class="card"><h3>Consistencia</h3>${an.inconsistent.length ? '<ul>' + an.inconsistent.map((x) => `<li>${short(x.id)}: ${x.inversions} inversiones (fallos en ítems 2 o más niveles por debajo de otros que acertaste).</li>`).join('') + '</ul>' : '<p>No se detectan patrones de inconsistencia relevantes.</p>'}
        <p class="small">${an.precipTotal ? `${an.precipTotal} error(es) emitidos en menos del 25 % del tiempo recomendado.` : 'Sin errores precipitados.'}</p>
        <h3>Conocimiento previo</h3><p class="small">Precisión en ítems de baja carga de conocimiento: ${U.fmtPct(an.knowledgeLoad.bajo.accuracy)} (n=${an.knowledgeLoad.bajo.n}); media/alta: ${U.fmtPct(((an.knowledgeLoad.medio.accuracy || 0) * an.knowledgeLoad.medio.n + (an.knowledgeLoad.alto.accuracy || 0) * an.knowledgeLoad.alto.n) / Math.max(1, an.knowledgeLoad.medio.n + an.knowledgeLoad.alto.n))} (n=${an.knowledgeLoad.medio.n + an.knowledgeLoad.alto.n}).</p></div></div></section>`;

    // 6. Creatividad
    if (mods.creativity) {
      const c = mods.creativity; const tasks = CX.modules.creativity.tasksFor(s.form);
      h += `<section class="rsec"><h2>6. Creatividad y pensamiento divergente <small>(fuera del índice global)</small></h2><div class="card">
        <div class="kpis"><div><span>Fluidez</span><b>${c.fluency}</b></div><div><span>Flexibilidad</span><b>${c.flexibility}</b></div><div><span>Ideas poco frecuentes</span><b>${c.originality}</b></div></div>
        ${c.tasks.map((t, i) => `<h3>${tasks[i].kind === 'aut' ? 'Usos alternativos de ' + tasks[i].object : 'Soluciones alternativas'}</h3><p class="small muted">Válidas: ${t.fluency} · categorías: ${t.flexibility}${t.categories.length ? ' (' + t.categories.join(', ') + ')' : ''} · poco frecuentes: ${t.originality}</p><ol class="ideas">${t.details.map((d) => `<li class="${d.status}">${U.escape(d.text)} <small>${d.status !== 'valida' ? '— ' + d.status.replace('-', ' ') : d.common ? '— frecuente' : '— poco frecuente'}</small></li>`).join('')}</ol>`).join('')}
        <p class="small muted"><b>Criterios:</b> válida = al menos 2 palabras y 6 caracteres, no duplicada. Flexibilidad = número de categorías temáticas distintas detectadas por palabras clave (+1 si hay ideas no clasificables). Poco frecuente = no contiene ninguna palabra de la lista de usos/soluciones habituales. <b>Limitación:</b> el diccionario no entiende el sentido; una idea banal con palabras raras puede contarse como poco frecuente y viceversa. Usa esta sección como registro de tus ideas, no como medida precisa.</p></div></section>`;
    }

    // 7. Plan
    h += `<section class="rsec"><h2>7. Programa de entrenamiento</h2><p class="small">${plan.note}</p>`;
    plan.plans.forEach((p) => {
      h += `<div class="card plan"><h3>${p.title}</h3><table class="tbl"><tr><th>Habilidad</th><th>Ejercicios</th><th>Frecuencia</th><th>Duración</th><th>Objetivo</th><th>Indicador de progreso</th></tr>${p.items.map((it) => `<tr><td><b>${short(it.module)}</b><br><small>${it.skill}</small></td><td><ul>${it.exercises.map((e) => `<li>${e}</li>`).join('')}</ul></td><td>${it.frequency}</td><td>${it.duration}</td><td>${it.objective}</td><td>${it.indicator}</td></tr>`).join('')}</table>${p.retest ? `<p class="small">${p.retest}</p>` : ''}</div>`;
    });
    h += '</section>';

    if (prev) h += `<section class="rsec"><h2>8. Comparación con la sesión anterior</h2>${R.compareHtml(prev, s)}</section>`;

    h += `<section class="rsec"><h2>${prev ? 9 : 8}. Cómo interpretar este informe</h2><div class="card">${R.interpretationHtml()}</div></section>`;
    return h;
  };

  R.interpretationHtml = () => `<ul>
    <li><b>Rendimiento observado ≠ capacidad intelectual general.</b> El informe describe cómo resolviste estos ejercicios hoy, en estas condiciones. El cansancio, la motivación, el idioma, la familiaridad con este tipo de pruebas o el dispositivo influyen.</li>
    <li><b>Escala interna.</b> 0-100 es la posición en la escala de dificultad de esta prueba (estimada con un modelo logístico y dificultades nominales por nivel, sin calibrar con datos de población). 50 no significa "promedio de la población".</li>
    <li><b>Imprecisión.</b> Cada módulo tiene 8-9 ejercicios adaptativos (16 ensayos por bloque en velocidad): el error típico de cada puntuación de módulo suele estar entre 11 y 22 puntos (se muestra junto a cada puntuación; es mayor en la zona alta de los módulos de opción múltiple). Diferencias de menos de ~25 puntos entre dos módulos, o entre dos sesiones en un mismo módulo, no son fiables. El índice global, al promediar 12 módulos, es bastante más estable (error aproximado de 5-6 puntos).</li>
    <li><b>La velocidad no es inteligencia.</b> Fuera del módulo de velocidad de procesamiento, el tiempo no puntúa. El informe muestra además el índice sin ese módulo.</li>
    <li><b>Sin equivalencia con CI.</b> No existe una conversión válida de estas puntuaciones a CI ni a percentiles. Cualquier conversión sería inventada.</li>
    <li><b>No es diagnóstico.</b> Si te preocupa tu memoria, atención u otra función, consulta con un profesional (neuropsicología); esta herramienta no sirve para detectar trastornos.</li>
    <li><b>Reevaluaciones.</b> Las formas A y B usan ítems distintos de dificultad equivalente; aun así, la práctica mejora los resultados sin implicar mayor inteligencia general.</li></ul>`;

  R.compareHtml = function (prev, cur) {
    const c = CX.analytics.compare(prev, cur);
    let h = `<div class="card"><p>Sesión n.º ${prev.seq} (${U.fmtDate(prev.createdAt)}, forma ${prev.form}) → sesión n.º ${cur.seq} (${U.fmtDate(cur.createdAt)}, forma ${cur.form}).${c.sameForm ? ' <b>Atención: ambas sesiones usaron la misma forma; los ítems redactados pueden repetirse y la comparación está sesgada a favor de la segunda.</b>' : ''}${c.scaleMismatch ? ' <b>Atención: las sesiones se puntuaron con versiones distintas de la escala (antes y después de la normalización por módulo); las diferencias de puntuación no son directamente comparables. Compara la precisión por nivel.</b>' : ''}</p>
      <div class="kpis"><div><span>Índice global</span><b>${c.globalBefore ?? '—'} → ${c.globalAfter ?? '—'}</b></div><div><span>Precisión general</span><b>${U.fmtPct(c.accBefore)} → ${U.fmtPct(c.accAfter)}</b></div><div><span>Mejoran</span><b>${c.improved.length}</b></div><div><span>Empeoran</span><b>${c.worsened.length}</b></div></div>
      <table class="tbl"><tr><th>Capacidad</th><th>Puntuación</th><th>Precisión</th><th>Mediana de tiempo</th><th>Errores</th><th>Umbral</th><th>Tendencia</th></tr>${c.deltas.map((d) => `<tr><td>${short(d.id)}</td><td>${d.before} → ${d.after} (${d.delta >= 0 ? '+' : ''}${d.delta})</td><td>${U.fmtPct(d.accBefore)} → ${U.fmtPct(d.accAfter)}</td><td>${d.rtBefore != null ? U.fmtTime(d.rtBefore) : '—'} → ${d.rtAfter != null ? U.fmtTime(d.rtAfter) : '—'}</td><td>${d.errBefore} → ${d.errAfter}</td><td>±${d.threshold}</td><td class="trend ${d.trend}">${d.trend}</td></tr>`).join('')}</table>
      <h3>Rendimiento por dificultad (precisión por nivel)</h3>${CH.vbars([1, 2, 3, 4].map((l) => { const acc = (ss) => { const rs = ss.moduleIds.flatMap((id) => (ss.modules[id].records || []).filter((r) => r.level === l)); return rs.length ? (rs.filter((r) => r.correct).length / rs.length) * 100 : null; }; return { label: 'Nivel ' + l, bars: [{ value: acc(prev), color: '#a78bfa', name: 'antes' }, { value: acc(cur), color: '#22d3ee', name: 'ahora' }] }; }), { unit: '%', width: 460 })}
      <p class="small muted">Violeta: sesión anterior · Cian: actual. Solo se considera "mejora" o "empeora" un cambio mayor que el umbral de cada módulo (error típico de la diferencia entre ambas estimaciones, mínimo 8 puntos); con 8 ítems por módulo suele estar entre 15 y 30 puntos. La práctica y la familiaridad con los formatos pueden mejorar los resultados sin representar un aumento de la inteligencia general.</p></div>`;
    return h;
  };

  /* ---------------- Revisión de respuestas ---------------- */
  function answerText(item, v) {
    if (v == null || v === '' || (Array.isArray(v) && !v.length)) return '<i>sin respuesta</i>';
    if (item.type === 'choice') return `<span class="opt-key">${String.fromCharCode(65 + Number(v))}</span>`;
    if (item.type === 'grid') { const c = item.grid.cols; return (Array.isArray(v) ? v : [v]).map((i) => `(${Math.floor(i / c) + 1},${i % c + 1})`).join(item.grid.mode === 'ordered' ? ' → ' : ', '); }
    return U.escape(String(v));
  }
  function correctText(item) {
    if (item.type === 'choice') return `<span class="opt-key">${String.fromCharCode(65 + item.answer)}</span>`;
    if (item.type === 'grid') return answerText(item, item.answer);
    if (item.type === 'text') return U.escape([].concat(item.answer)[0]);
    return U.escape(String(item.answer)) + (item.unit ? ' ' + U.escape(item.unit) : '');
  }
  R.reviewItemHtml = function (item, rec, idx) {
    let body = `<div class="prompt">${item.prompt}</div>`;
    if (item.preview) body += `<details class="pv"><summary>Ver el material presentado</summary><div class="pv-frames">${item.preview.frames.map((f) => `<div class="pv-frame">${f}</div>`).join('')}</div></details>`;
    if (item.stimulus) body += `<div class="stimulus">${item.stimulus}</div>`;
    if (item.type === 'choice') {
      const cls = item.layout === 'visual-8' ? 'opts grid8' : item.layout === 'visual' ? 'opts gridv' : item.layout === 'list' ? 'opts list' : 'opts text';
      body += `<div class="${cls} review">${item.options.map((o, i) => `<div class="opt ${i === item.answer ? 'correct' : ''} ${String(i) === String(rec.value) && i !== item.answer ? 'wrong' : ''}"><span class="opt-key">${String.fromCharCode(65 + i)}</span><span class="opt-body">${o}</span>${item.optionNotes && item.optionNotes[i] ? `<small class="note">${item.optionNotes[i]}</small>` : ''}</div>`).join('')}</div>`;
    }
    if (item.type === 'grid') {
      const g = item.grid; const sel = (rec.value || []).map(Number); const ans = new Set(item.answer);
      body += `<div class="rgrid review ${g.compact ? 'compact' : ''}" style="--cols:${g.cols}">${U.range(g.rows * g.cols).map((i) => `<div class="rcell ${ans.has(i) ? 'correct' : ''} ${sel.includes(i) && !ans.has(i) ? 'wrong' : ''} ${sel.includes(i) ? 'sel' : ''}">${g.cells ? g.cells[i] || '' : ''}<b class="ord">${g.mode === 'ordered' ? (item.answer.indexOf(i) + 1 || '') : ''}</b></div>`).join('')}</div><p class="small muted">Verde: casillas correctas${g.mode === 'ordered' ? ' (con su orden)' : ''} · Rojo: seleccionadas por error · Contorno: tu selección.</p>`;
    }
    const unconf = rec.unconfirmedValue != null ? `<p class="small muted">Al agotarse el tiempo había marcada, sin confirmar, la respuesta ${answerText(item, rec.unconfirmedValue)}. No puntúa.</p>` : '';
    const status = rec.correct ? '<span class="tag ok">Correcta</span>' : rec.timedOut ? '<span class="tag bad">Tiempo agotado</span>' : rec.omitted ? '<span class="tag warn">Omitida</span>' : '<span class="tag bad">Incorrecta</span>';
    const err = rec.error ? `<p><b>Motivo del error:</b> ${ET(rec.error.type)} — ${CX.ERROR_TYPES[rec.error.type] ? CX.ERROR_TYPES[rec.error.type].desc : ''}${rec.error.secondary ? ` (opción asociada a: ${ET(rec.error.secondary).toLowerCase()})` : ''}${rec.detail && rec.detail.hits != null ? ` Aciertos ${rec.detail.hits}/${rec.detail.targets}, falsas alarmas ${rec.detail.falseAlarms}.` : ''}</p>` : '';
    return `<article class="review-item ${rec.correct ? 'is-ok' : 'is-bad'}" id="rv-${idx}"><header><span class="rv-n">#${idx + 1}</span><span class="tag">Nivel ${rec.level}</span>${status}<span class="muted small">${U.fmtTime(rec.rt)} · recomendado ${item.timeRec} s</span><span class="muted small id">${U.escape(item.id)}</span></header>
      ${body}
      <div class="rv-answers"><div><span>Tu respuesta</span><b>${answerText(item, rec.value)}</b></div><div><span>Respuesta correcta</span><b>${correctText(item)}</b></div></div>
      ${unconf}${err}
      <div class="explain"><h4>Explicación paso a paso</h4>${item.explanation}</div>
      <div class="strategy"><h4>Estrategia</h4><p>${item.strategy}</p></div></article>`;
  };

  R.reviewHtml = function (s, filter) {
    let h = ''; let k = 0;
    s.moduleIds.forEach((id) => {
      const m = s.modules[id], def = CX.modules[id];
      if (def.kind !== 'adaptive' || !m.records || !m.records.length) return;
      const recs = m.records.filter((r) => filter !== 'errors' || !r.correct);
      if (!recs.length) return;
      h += `<section class="rsec"><h2 style="--mc:${def.color}">${def.name}</h2>`;
      recs.forEach((r) => {
        let item;
        try { item = def.rebuild(r.ref); } catch (e) { item = null; }
        if (!item) { h += `<p class="muted">No se pudo reconstruir el ítem ${U.escape(r.itemId)} (versión distinta de la aplicación).</p>`; return; }
        h += R.reviewItemHtml(item, r, k++);
      });
      const disc = (m.discarded || []);
      if (disc.length && filter !== 'errors') h += `<p class="small muted">Ejercicios descartados por interrupción (no puntúan): ${disc.map((d) => `${U.escape(d.itemId || '?')} — ${U.escape(d.reason)}`).join('; ')}.</p>`;
      h += '</section>';
    });
    if (s.modules.processing && s.modules.processing.status === 'closed') h += `<section class="rsec"><h2>Velocidad de procesamiento</h2><p class="muted">Los ensayos de velocidad no se revisan uno a uno (son estímulos simples). Consulta el desglose por bloque en el informe.</p></section>`;
    return h || '<p>No hay ejercicios que mostrar con este filtro.</p>';
  };
})(typeof window !== 'undefined' ? window : globalThis);
