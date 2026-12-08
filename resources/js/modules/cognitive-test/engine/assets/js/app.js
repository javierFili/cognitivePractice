/* COGNITIVE X — Aplicación: enrutado, pantallas, administración de la evaluación, dashboard. */
(function (root) {
  'use strict';
  const CX = root.CX, U = CX.util, E = CX.engine, ST = CX.storage, CH = CX.charts, SC = CX.scoring;
  const $ = (sel, el) => (el || document).querySelector(sel);
  const app = () => $('#app');
  CX.ui = { confirm: (msg) => root.confirm(msg) };

  let session = null;        // sesión activa
  let current = null;        // controlador de la vista en curso (para limpiar temporizadores)
  const cleanup = () => { if (current && current.destroy) current.destroy(); current = null; };
  const save = () => { if (session && session.status === 'active') { if (!ST.saveActive(session)) toast(ST.lastError || 'No se pudo guardar el progreso.', 'bad'); } };

  function toast(msg, kind) {
    const t = document.createElement('div'); t.className = 'toast ' + (kind || ''); t.textContent = msg;
    document.body.appendChild(t); setTimeout(() => t.classList.add('on'), 10); setTimeout(() => { t.classList.remove('on'); setTimeout(() => t.remove(), 400); }, 3800);
  }
  CX.ui.toast = toast;

  /* ---------------- Enrutado ---------------- */
  function go(hash) { if (location.hash === hash) route(); else location.hash = hash; }
  function route() {
    cleanup();
    const [, view, arg] = (location.hash || '#/home').split('/');
    document.querySelectorAll('.nav a').forEach((a) => a.classList.toggle('active', a.getAttribute('href') === '#/' + view));
    window.scrollTo(0, 0);
    switch (view) {
      case 'setup': return viewSetup();
      case 'run': return viewRun();
      case 'report': return viewReport(arg);
      case 'review': return viewReview(arg);
      case 'dashboard': return viewDashboard();
      case 'method': return viewMethod();
      default: return viewHome();
    }
  }

  /* ---------------- Inicio ---------------- */
  /** Aviso persistente si se detectaron datos locales dañados (conservados en una copia de respaldo). */
  function storageAlertHtml() {
    const probs = Object.keys(ST.problems).map((k) => ST.problems[k]);
    const backups = ST.listBackups();
    if (!probs.length && !backups.length) return '';
    return `<div class="card storage-alert"><h3>Datos locales dañados conservados</h3>
      ${probs.map((p) => `<p class="small">${U.escape(p.reason)}. ${p.backupKey ? 'El contenido original se ha guardado en una copia de respaldo y no se ha borrado.' : '<b>No se pudo crear la copia de respaldo: el guardado está bloqueado para no perder datos.</b>'}</p>`).join('')}
      ${backups.length ? `<p class="small">Copias de respaldo: ${backups.map((b) => `<a href="#" data-bk="${U.escape(b)}">${U.escape(b)}</a>`).join(' · ')} (clic para descargar).</p>` : ''}</div>`;
  }
  function bindBackups() {
    app().querySelectorAll('[data-bk]').forEach((a) => { a.onclick = (e) => { e.preventDefault(); download(a.dataset.bk + '.json', ST.readBackup(a.dataset.bk) || ''); }; });
  }
  function download(name, text) {
    const blob = new Blob([text], { type: 'application/json' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name; document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 1000);
  }

  function viewHome() {
    const hist = ST.loadHistory(); const last = hist[hist.length - 1];
    const act = session && (session.status === 'active' || session.status === 'finished');
    const done = act ? session.moduleIds.filter((id) => session.modules[id].status === 'closed').length : 0;
    app().innerHTML = `<section class="hero">
      <div class="eyebrow">Plataforma de evaluación cognitiva · experimental</div>
      <h1>Mide tu rendimiento cognitivo<br><span class="grad">sin adornos.</span></h1>
      <p class="lead">12 módulos adaptativos —razonamiento lógico, abstracto, matemático y verbal; inteligencia espacial 2D y 3D; memoria de trabajo y visual; atención; velocidad de procesamiento; pensamiento crítico y computacional— más una evaluación independiente de creatividad. Informe detallado de fortalezas, debilidades y tipos de error.</p>
      <div class="hero-actions">
        ${act ? `<button class="btn primary big" id="resume">Continuar evaluación (${done}/${session.moduleIds.length} módulos)</button><button class="btn ghost" id="discard">Descartar evaluación en curso</button>`
          : `<button class="btn primary big" id="start">${hist.length ? 'Nueva evaluación (forma ' + E.nextForm(hist) + ')' : 'Comenzar evaluación'}</button>`}
        ${hist.length ? '<a class="btn ghost" href="#/dashboard">Ver historial</a>' : ''}
      </div>
      <div class="notice small"><b>Importante:</b> los resultados son índices experimentales de rendimiento en esta prueba. No es un test de CI baremado ni una herramienta diagnóstica. <a href="#/method">Ver metodología y limitaciones</a>.</div>
    </section>
    ${storageAlertHtml()}
    <section class="features">
      ${CX.moduleOrder.filter((id) => !CX.modules[id].hidden).map((id) => `<div class="feat" style="--mc:${CX.modules[id].color}"><h3>${CX.modules[id].name}</h3><p>${CX.modules[id].description}</p></div>`).join('')}
    </section>
    ${last ? `<section class="card last"><h2>Última evaluación</h2><p>${U.fmtDate(last.createdAt)} · Índice global experimental: <b>${last.results.global.value ?? '—'}</b>${last.results.global.complete ? '' : ' (parcial)'} · <a href="#/report/${last.id}">Abrir informe</a></p></section>` : ''}`;
    const st = $('#start'); if (st) st.onclick = () => go('#/setup');
    const rs = $('#resume'); if (rs) rs.onclick = () => go('#/run');
    bindBackups();
    const dc = $('#discard'); if (dc) dc.onclick = () => { if (CX.ui.confirm('¿Descartar la evaluación en curso? Se perderán sus respuestas.')) { ST.clearActive(); session = null; viewHome(); } };
  }

  /* ---------------- Perfil e instrucciones ---------------- */
  function viewSetup() {
    if (session && session.status === 'active') return go('#/run');
    const hist = ST.loadHistory(); const prefs = ST.loadPrefs(); const p = prefs.profile || {};
    const form = E.nextForm(hist);
    const now = new Date();
    const mods = CX.moduleOrder.filter((id) => !CX.modules[id].hidden);
    app().innerHTML = `<section class="setup"><h1>Antes de empezar</h1>
      <div class="two-col">
      <form id="profile" class="card" autocomplete="off"><h2>Perfil del participante</h2>
        <p class="small muted">Solo se registran datos útiles para interpretar el resultado. No se piden nombre, correo ni datos identificativos. Todo se guarda únicamente en este navegador.</p>
        <label>Edad <input type="number" name="age" min="10" max="110" required value="${U.escape(p.age || '')}"></label>
        <label>Idioma principal <input name="language" required placeholder="p. ej. español" value="${U.escape(p.language || '')}"></label>
        <label>Nivel educativo <select name="education" required>${['', 'Primaria', 'Secundaria', 'Bachillerato / FP', 'Grado universitario', 'Máster', 'Doctorado', 'Prefiero no indicarlo'].map((o) => `<option ${p.education === o ? 'selected' : ''} value="${o}">${o || 'Selecciona…'}</option>`).join('')}</select></label>
        <label>Idiomas que dominas <input name="languages" placeholder="p. ej. español, inglés" value="${U.escape(p.languages || '')}"></label>
        <label>Experiencia con pruebas similares <select name="experience" required>${[['', 'Selecciona…'], ['ninguna', 'Ninguna'], ['alguna', 'Alguna (he hecho 1-3 tests)'], ['mucha', 'Mucha (practico o he hecho muchos)']].map(([v, t]) => `<option value="${v}" ${p.experience === v ? 'selected' : ''}>${t}</option>`).join('')}</select></label>
        <label>Fecha y hora de evaluación <input name="datetime" value="${now.toLocaleString('es')}" readonly></label>
        <fieldset><legend>Módulos a realizar</legend><p class="small muted">Para obtener un índice global completo hacen falta al menos ${SC.MIN_MODULES_FOR_GLOBAL} módulos. Recomendado: todos.</p>
          ${mods.map((id) => `<label class="check"><input type="checkbox" name="mod" value="${id}" checked> ${CX.modules[id].name}${CX.modules[id].includeInIndex ? '' : ' <small>(fuera del índice)</small>'}</label>`).join('')}</fieldset>
        <label class="check strong"><input type="checkbox" name="ack" required> He leído las instrucciones y realizaré la prueba sin ayuda externa.</label>
        <button class="btn primary big" type="submit">Iniciar evaluación · Forma ${form}</button>
      </form>
      <div class="card instructions"><h2>Instrucciones</h2>
        <ul>
          <li><b>Duración aproximada:</b> 90-120 minutos para la evaluación completa. Puedes pausar entre módulos; el progreso se guarda automáticamente y puedes continuar más tarde en este navegador.</li>
          <li><b>Interrupciones:</b> si sales de un ejercicio que ya has visto (pausa, recarga, cambio de pantalla, pestaña oculta más de 1 minuto o equipo suspendido), ese ejercicio no puntúa y se sustituye por otro equivalente. Queda registrado en el informe.</li>
          <li><b>Calculadora:</b> no permitida en ningún módulo.</li>
          <li><b>Papel y lápiz:</b> permitidos para razonamiento lógico, matemático, espacial y computacional. <b>Prohibidos</b> en memoria de trabajo y memoria visual (anotar invalida la medida).</li>
          <li><b>Condiciones:</b> lugar tranquilo, sin interrupciones, buena iluminación, descansado. Usa el mismo dispositivo en futuras evaluaciones para que los tiempos sean comparables (preferible ordenador con teclado).</li>
          <li><b>Honestidad:</b> responde por ti mismo, sin buscar respuestas ni pedir ayuda. Un resultado inflado no te sirve para saber qué entrenar.</li>
          <li><b>Sin ayuda externa:</b> no uses buscadores, IA, otras personas ni capturas de pantalla.</li>
          <li><b>Tiempo:</b> cada ejercicio tiene un tiempo recomendado y un límite (el doble). Salvo en velocidad de procesamiento, ir rápido <b>no</b> da puntos: prioriza acertar.</li>
          <li><b>Respuestas definitivas:</b> no se muestran soluciones durante la prueba y, una vez confirmada, una respuesta no puede cambiarse. Al cerrar un módulo sus respuestas quedan bloqueadas.</li>
          <li><b>Dificultad adaptativa:</b> cada módulo empieza en nivel básico y sube tras 2 aciertos seguidos o baja tras 2 errores seguidos. Es normal fallar ejercicios: la prueba busca tu límite.</li>
        </ul></div></div></section>`;
    $('#profile').onsubmit = (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const profile = { age: +fd.get('age'), language: fd.get('language').trim(), education: fd.get('education'), languages: fd.get('languages').trim(), experience: fd.get('experience'), datetime: Date.now() };
      const modules = fd.getAll('mod');
      if (!modules.length) { toast('Selecciona al menos un módulo.', 'bad'); return; }
      if (session && session.status === 'active') return go('#/run'); // doble envío del formulario
      ST.savePrefs(Object.assign(prefs, { profile }));
      session = E.createSession({ profile, modules, history: ST.loadHistory() });
      save(); go('#/run');
    };
  }

  /* ---------------- Ejecución ---------------- */
  function progressBar() {
    const ids = session.moduleIds;
    return `<div class="run-progress">${ids.map((id) => { const st = session.modules[id].status; return `<i class="${st}" style="--mc:${CX.modules[id].color}" title="${CX.modules[id].name}"></i>`; }).join('')}</div>`;
  }

  function viewRun() {
    if (session && session.status === 'finished') return finishSession(); // terminada pero aún no guardada
    if (!session || session.status !== 'active') return go('#/home');
    const id = E.nextPendingModule(session);
    if (!id) return finishSession();
    const m = session.modules[id], def = CX.modules[id];
    if (m.status === 'pending') return moduleIntro(id);
    if (def.kind === 'adaptive') {
      // Volver a un ejercicio ya visto (tras pausar, navegar a otra vista o cerrar) → se sustituye por otro equivalente.
      if (E.pendingSeen(session, id)) { E.discardPending(session, id, 'salida del ejercicio'); save(); return interruptedNotice(id, 'Saliste del ejercicio después de verlo.'); }
      return runAdaptive(id);
    }
    if (def.kind === 'trials') return runTrials(id);
    if (def.kind === 'creativity') return runCreativity(id);
  }

  /** Pantalla intermedia tras descartar un ítem interrumpido: el nuevo ítem no empieza hasta que la persona vuelve. */
  function interruptedNotice(id, why) {
    app().innerHTML = `${progressBar()}<section class="card interrupt-card"><h2>Ejercicio sustituido</h2><p>${U.escape(why)} Para que nadie pueda seguir pensando fuera del reloj (ni anotar el material de memoria), ese ejercicio no puntúa y se sustituye por otro equivalente del mismo nivel.</p><p class="muted small">Queda registrado en el informe como ejercicio descartado.</p><div class="hero-actions"><button class="btn primary big" id="cont">Continuar</button></div></section>`;
    $('#cont').onclick = () => { $('#cont').disabled = true; viewRun(); };
  }

  function moduleIntro(id) {
    const def = CX.modules[id];
    const idx = session.moduleIds.indexOf(id) + 1;
    const count = def.kind === 'adaptive' ? `${def.itemsPerSession} ejercicios` : def.kind === 'trials' ? `${def.BLOCKS.length} bloques de ${def.trialsPerBlock} ensayos` : `${def.tasksFor(session.form).length} tareas de 3 minutos`;
    app().innerHTML = `${progressBar()}<section class="card module-intro" style="--mc:${def.color}"><div class="eyebrow">Módulo ${idx} de ${session.moduleIds.length} · ${count}</div><h1>${def.name}</h1><p class="lead">${def.description}</p>${def.instructions}
      ${def.noPaper ? '<div class="notice warn">En este módulo no se permite papel ni ningún otro apoyo externo.</div>' : ''}
      <div class="hero-actions"><button class="btn primary big" id="go">Comenzar módulo</button><button class="btn ghost" id="pause">Pausar y salir</button></div></section>`;
    $('#go').onclick = () => { $('#go').disabled = true; E.startModule(session, id); save(); viewRun(); };
    $('#pause').onclick = () => { save(); go('#/home'); };
  }

  function runAdaptive(id) {
    const def = CX.modules[id], m = session.modules[id];
    let item;
    try { item = E.currentItem(session, id); } catch (e) { console.error(e); app().innerHTML = `<div class="card bad">Error al generar el ejercicio: ${U.escape(e.message)}</div>`; return; }
    if (!item) { return moduleDone(id); }
    save();
    const progressHtml = `${progressBar()}<div class="item-meta"><span class="mod-pill" style="--mc:${def.color}">${def.short}</span><span>Ejercicio ${m.step + 1} de ${def.itemsPerSession}</span><button class="btn ghost small" id="pause-item" title="Guarda y sale. El tiempo de este ejercicio se conserva.">Pausar</button></div>`;
    current = CX.itemView.render(app(), item, {
      previewDone: m.pending.previewDone, startElapsed: m.pending.elapsed,
      progressHtml,
      onPreviewStart: () => { E.markPreviewStarted(session, id); save(); },
      onShown: () => {
        E.markPreviewDone(session, id); E.markShown(session, id); save();
        const pb = $('#pause-item'); if (pb) pb.onclick = () => {
          if (!CX.ui.confirm('Si pausas ahora, este ejercicio no puntuará y se sustituirá por otro equivalente al volver (ya lo has visto). ¿Pausar?')) return;
          E.suspend(session, id); E.discardPending(session, id, 'pausa'); save(); cleanup(); go('#/home');
        };
      },
      onSubmit: (resp) => {
        try { E.submit(session, id, resp); } catch (e) { console.warn(e.message); return; }
        save();
        cleanup();
        if (session.modules[id].status === 'closed') moduleDone(id); else runAdaptive(id);
      },
      onInterrupt: (reason) => {
        E.discardPending(session, id, reason); session.interruptions++; save(); cleanup();
        interruptedNotice(id, 'El ejercicio se interrumpió (' + reason + ').');
      },
    });
    // Pausa antes de ver el ejercicio (pantalla previa de memoria): el ítem se conserva. Si ya se mostró, onShown
    // instaló el manejador que avisa y lo descarta; no se sobrescribe.
    const pb = $('#pause-item'); if (pb && !pb.onclick) pb.onclick = () => { save(); cleanup(); go('#/home'); };
  }

  function moduleDone(id) {
    const def = CX.modules[id];
    const next = E.nextPendingModule(session);
    save();
    app().innerHTML = `${progressBar()}<section class="card center module-done"><div class="check-icon">✓</div><h2>${def.name}: bloque cerrado</h2>
      <p>Las respuestas de este módulo han quedado registradas y ya no pueden modificarse. Los resultados se mostrarán al final de la evaluación.</p>
      ${next ? `<p class="muted">Siguiente: <b>${CX.modules[next].name}</b>. Si notas cansancio, pausa ahora: el progreso está guardado.</p><div class="hero-actions"><button class="btn primary big" id="next">Continuar</button><button class="btn ghost" id="pause">Pausar y salir</button></div>`
        : `<div class="hero-actions"><button class="btn primary big" id="next">Ver resultados</button></div>`}</section>`;
    $('#next').onclick = () => { $('#next').disabled = true; viewRun(); };
    const p = $('#pause'); if (p) p.onclick = () => go('#/home');
  }

  /* ----- Velocidad de procesamiento ----- */
  function runTrials(id) {
    const def = CX.modules[id], m = session.modules[id];
    // Si se abandonó un bloque a medias (recarga, navegación), se reinicia con ensayos nuevos y se registra.
    if (E.restartIfInterrupted(session, id)) { save(); setTimeout(() => toast('El bloque interrumpido se reinicia con ensayos nuevos.'), 100); }
    const blocks = E.trialBlocks(session, id);
    const bi = m.blockIdx; const block = blocks[bi];
    let alive = true; let keyH = null;
    current = { destroy() { alive = false; if (keyH) document.removeEventListener('keydown', keyH); } };
    const intro = () => {
      app().innerHTML = `${progressBar()}<section class="card trials-intro"><div class="eyebrow">${def.name} · Bloque ${bi + 1} de ${blocks.length}</div><h2>${block.title}</h2><p class="lead">${block.instruction}</p>
        <div class="keys"><div><kbd>F</kbd><span>${block.left}</span></div><div><kbd>J</kbd><span>${block.right}</span></div></div>
        <p class="muted">Primero 4 ensayos de práctica con corrección (no puntúan); después 16 ensayos cronometrados sin corrección.</p>
        <div class="hero-actions"><button class="btn primary big" id="go">Empezar práctica</button></div></section>`;
      $('#go').onclick = () => runSet(block.practice, true, () => {
        app().innerHTML = `${progressBar()}<section class="card center"><h2>Fin de la práctica</h2><p>Ahora empiezan los 16 ensayos que puntúan. Recuerda: rápido pero sin errores.</p><button class="btn primary big" id="go2">Empezar</button></section>`;
        $('#go2').onclick = () => { $('#go2').disabled = true; E.startTrialBlock(session, id, bi); save(); runSet(block.trials, false, (results) => { E.submitTrialBlock(session, id, bi, results); save(); if (session.modules[id].status === 'closed') moduleDone(id); else runTrials(id); }); };
      });
    };
    function runSet(trials, practice, done) {
      const results = []; let i = 0;
      app().innerHTML = `${progressBar()}<section class="card trial-stage"><div class="trial-top"><span>${practice ? 'Práctica' : block.title}</span><span id="tcount"></span></div><div class="trial-box" id="tbox"></div><div class="trial-feedback" id="tfb"></div>
        <div class="trial-buttons"><button class="btn big" data-k="L"><kbd>F</kbd> ${block.left}</button><button class="btn big" data-k="R"><kbd>J</kbd> ${block.right}</button></div></section>`;
      const box = $('#tbox'), fb = $('#tfb'), cnt = $('#tcount');
      let t0 = 0, waiting = false, to = null;
      const answer = (k, timedOut) => {
        if (!waiting || !alive) return; waiting = false; clearTimeout(to);
        const rt = performance.now() - t0; const tr = trials[i];
        const correct = !timedOut && k === tr.answer;
        results.push({ correct, rt: timedOut ? def.trialTimeoutMs : Math.round(rt), timedOut: !!timedOut, answer: tr.answer, given: k || null });
        box.innerHTML = '';
        if (practice) { fb.textContent = timedOut ? 'Demasiado lento' : correct ? 'Correcto' : 'Incorrecto'; fb.className = 'trial-feedback ' + (correct ? 'ok' : 'bad'); }
        i++;
        setTimeout(() => { fb.textContent = ''; fb.className = 'trial-feedback'; next(); }, practice ? 700 : 350);
      };
      const next = () => {
        if (!alive) return;
        if (i >= trials.length) return done(results);
        cnt.textContent = `${i + 1} / ${trials.length}`;
        box.innerHTML = '<span class="fix">+</span>';
        setTimeout(() => {
          if (!alive) return;
          box.innerHTML = trials[i].html; t0 = performance.now(); waiting = true;
          to = setTimeout(() => answer(null, true), def.trialTimeoutMs);
        }, 300);
      };
      keyH = (e) => { const k = e.key.toLowerCase(); if (k === 'f') answer('L'); else if (k === 'j') answer('R'); };
      document.addEventListener('keydown', keyH);
      app().querySelectorAll('[data-k]').forEach((b) => { b.onclick = () => answer(b.dataset.k); });
      next();
    }
    intro();
  }

  /* ----- Creatividad ----- */
  function runCreativity(id) {
    const def = CX.modules[id], m = session.modules[id];
    const ti = m.taskIdx; const task = def.tasksFor(session.form)[ti]; const st = m.tasks[ti];
    const limit = task.seconds * 1000;
    const intro = () => {
      app().innerHTML = `${progressBar()}<section class="card"><div class="eyebrow">${def.name} · Tarea ${ti + 1} de ${m.tasks.length}</div><h2>${task.kind === 'aut' ? 'Usos alternativos' : 'Soluciones alternativas'}</h2>
        <p class="lead">${task.kind === 'aut' ? `Escribe todos los usos <b>distintos de los habituales</b> que se te ocurran para <b>${task.object}</b>.` : task.problem}</p>
        <p>Tienes ${task.seconds / 60} minutos. Una idea por línea. Busca ideas variadas (de categorías diferentes) y poco obvias.</p>
        <button class="btn primary big" id="go">${st.elapsed ? 'Continuar' : 'Empezar'}</button></section>`;
      $('#go').onclick = work;
    };
    const work = () => {
      app().innerHTML = `${progressBar()}<section class="card"><div id="timer"></div><p class="lead">${task.kind === 'aut' ? `Usos alternativos de <b>${task.object}</b>` : task.problem}</p>
        <textarea id="ideas" rows="12" placeholder="Una idea por línea…">${U.escape((st.draft || []).join('\n'))}</textarea><div class="item-actions"><span class="muted small" id="nideas"></span><button class="btn primary" id="fin">Terminar tarea</button></div></section>`;
      const ta = $('#ideas'); ta.focus();
      const lines = () => ta.value.split('\n').map((l) => l.trim()).filter(Boolean);
      const upd = () => { $('#nideas').textContent = lines().length + ' ideas'; st.draft = lines(); };
      ta.oninput = upd; upd();
      const startAt = performance.now() - (st.elapsed || 0);
      const iv = setInterval(() => { st.elapsed = performance.now() - startAt; save(); }, 5000);
      const finish = () => { timer.stop(); clearInterval(iv); E.submitCreativityTask(session, id, ti, lines(), Math.min(limit, performance.now() - startAt)); save(); cleanup(); if (session.modules[id].status === 'closed') moduleDone(id); else runCreativity(id); };
      const timer = new CX.Timer({ el: $('#timer'), recMs: limit, limitMs: limit, startElapsed: st.elapsed || 0, onExpire: finish });
      current = { destroy() { timer.stop(); clearInterval(iv); } };
      $('#fin').onclick = () => { if (performance.now() - startAt < limit - 5000 && !CX.ui.confirm('Aún queda tiempo. ¿Terminar la tarea?')) return; finish(); };
    };
    intro();
  }

  /**
   * Cierre de la evaluación. Solo se borra la sesión activa si la evaluación quedó guardada y verificada en el
   * historial; si no (p. ej. almacenamiento lleno), se conserva y se ofrece descargarla.
   */
  let finishing = false;
  function finishSession() {
    if (finishing || !session) return; finishing = true;
    try {
      if (session.status !== 'finished') E.finalize(session);
      if (ST.commitFinished(session)) { const id = session.id; session = null; go('#/report/' + id); return; }
      const s = session;
      app().innerHTML = `<section class="card storage-alert"><h2>No se pudo guardar la evaluación</h2><p>${U.escape(ST.lastError || 'Error desconocido.')}</p>
        <p>Tus respuestas <b>no se han perdido</b>: la evaluación sigue guardada como sesión en curso. Descárgala ahora como copia de seguridad, libera espacio (Dashboard → exportar y eliminar evaluaciones antiguas) y vuelve a intentarlo.</p>
        <div class="hero-actions"><button class="btn primary" id="dl">Descargar evaluación (JSON)</button><button class="btn" id="retry">Reintentar guardado</button><a class="btn ghost" href="#/dashboard">Ir al dashboard</a></div></section>`;
      $('#dl').onclick = () => download('cognitivex-evaluacion-' + s.id + '.json', JSON.stringify({ format: 'cognitivex-export', version: 1, schema: E.SCHEMA_VERSION, exportedAt: Date.now(), history: [s] }, null, 1));
      $('#retry').onclick = () => { finishing = false; finishSession(); };
    } finally { finishing = false; }
  }

  /* ---------------- Informe y revisión ---------------- */
  const findSession = (id) => ST.loadHistory().find((s) => s.id === id);
  function viewReport(id) {
    const s = findSession(id);
    if (!s) { app().innerHTML = '<div class="card">Informe no encontrado.</div>'; return; }
    let html;
    try { html = CX.report.render(s, ST.loadHistory()); }
    catch (e) { console.error(e); app().innerHTML = `<div class="card storage-alert"><h2>No se pudo generar el informe</h2><p>Los datos de esta evaluación no tienen el formato esperado (${U.escape(e.message)}). No se han modificado. Puedes exportarlos desde el Dashboard.</p></div>`; return; }
    app().innerHTML = `<div class="report">${html}</div>`;
    app().querySelectorAll('[data-act]').forEach((b) => { b.onclick = () => { const a = b.dataset.act; if (a === 'print') window.print(); if (a === 'review') go('#/review/' + id); if (a === 'dashboard') go('#/dashboard'); }; });
  }
  function viewReview(id) {
    const s = findSession(id);
    if (!s) { app().innerHTML = '<div class="card">Sesión no encontrada.</div>'; return; }
    let filter = 'all';
    const draw = () => {
      let body; try { body = CX.report.reviewHtml(s, filter); } catch (e) { console.error(e); body = `<div class="card storage-alert">No se pudo reconstruir la revisión (${U.escape(e.message)}).</div>`; }
      app().innerHTML = `<div class="report"><header class="report-head"><div><div class="eyebrow">Revisión de respuestas · ${U.fmtDate(s.createdAt)}</div><h1>Revisión</h1></div>
        <div class="report-actions no-print"><button class="btn ${filter === 'all' ? 'primary' : ''}" data-f="all">Todas</button><button class="btn ${filter === 'errors' ? 'primary' : ''}" data-f="errors">Solo errores</button><a class="btn ghost" href="#/report/${id}">Volver al informe</a><button class="btn ghost" id="pr">Imprimir</button></div></header>${body}</div>`;
      app().querySelectorAll('[data-f]').forEach((b) => { b.onclick = () => { filter = b.dataset.f; draw(); }; });
      $('#pr').onclick = () => window.print();
    };
    draw();
  }

  /* ---------------- Dashboard ---------------- */
  function viewDashboard() {
    const hist = ST.loadHistory().filter((s) => s.results);
    const ids = CX.moduleOrder.filter((id) => CX.modules[id].includeInIndex);
    let h = `<section><header class="report-head"><div><div class="eyebrow">Historial local</div><h1>Dashboard</h1></div><div class="report-actions"><button class="btn" id="exp">Exportar JSON</button><label class="btn">Importar JSON<input type="file" id="imp" accept="application/json,.json" hidden></label>${hist.length ? '<button class="btn ghost" id="wipe">Borrar historial</button>' : ''}</div></header>`;
    h += storageAlertHtml();
    if (!hist.length) { app().innerHTML = h + '<div class="card"><p>Aún no hay evaluaciones completadas en este navegador.</p><a class="btn primary" href="#/setup">Comenzar evaluación</a></div></section>'; bindData(); return; }
    const labels = hist.map((s) => '#' + s.seq + ' ' + new Date(s.createdAt).toLocaleDateString('es', { day: '2-digit', month: 'short' }));
    const last = hist[hist.length - 1], first = hist[0], prev = hist[hist.length - 2];
    h += `<div class="two-col"><div class="card"><h3>Evolución del índice global experimental</h3>${CH.line(labels, [{ name: 'Índice global', color: '#22d3ee', values: hist.map((s) => s.results.global.value), width: 3 }])}<p class="small muted">Puntos de sesiones con índice parcial incluidos. Cambios de menos de ~10 puntos en el índice global no son interpretables.</p></div>
      <div class="card center"><h3>Perfil: última vs. primera</h3>${CH.radar(ids.filter((id) => last.results.modules[id]).map((id) => CX.modules[id].short), [{ values: ids.filter((id) => last.results.modules[id]).map((id) => last.results.modules[id].score), color: '#22d3ee' }].concat(hist.length > 1 ? [{ values: ids.filter((id) => last.results.modules[id]).map((id) => (first.results.modules[id] ? first.results.modules[id].score : null)), color: '#a78bfa', fillOpacity: 0, dashed: true }] : []), 320)}${hist.length > 1 ? '<p class="small muted">Cian: última · Violeta discontinuo: primera</p>' : ''}</div></div>`;
    h += `<div class="card"><h3>Evolución por capacidad</h3>${CH.line(labels, ids.filter((id) => hist.some((s) => s.results.modules[id])).map((id) => ({ name: CX.modules[id].short, color: CX.modules[id].color, values: hist.map((s) => (s.results.modules[id] ? s.results.modules[id].score : null)) })), { height: 280 })}
      <div class="legend">${ids.map((id) => `<span><i style="background:${CX.modules[id].color}"></i>${CX.modules[id].short}</span>`).join('')}</div></div>`;
    h += `<div class="two-col"><div class="card"><h3>Precisión por capacidad (última sesión)</h3>${CH.hbars(ids.filter((id) => last.results.modules[id]).map((id) => ({ label: CX.modules[id].short, value: last.results.modules[id].accuracy * 100, text: U.fmtPct(last.results.modules[id].accuracy), color: CX.modules[id].color })), { unit: '%', width: 520, labelWidth: 120 })}</div>
      <div class="card"><h3>Tiempo de resolución por sesión</h3>${CH.vbars(hist.map((s, i) => ({ label: labels[i], bars: [{ value: (s.results.analysis ? s.results.analysis.totalTime : 0) / 60000, color: '#7c3aed', name: 'min' }] })), { unit: '′', max: Math.max(10, ...hist.map((s) => (s.results.analysis ? s.results.analysis.totalTime : 0) / 60000)) * 1.1, width: 480 })}
      <p class="small muted">Minutos de trabajo efectivo (suma de tiempos por ejercicio).</p></div></div>`;
    if (prev) {
      const c = CX.analytics.compare(prev, last);
      h += `<div class="two-col"><div class="card"><h3>Áreas que mejoraron (vs. sesión anterior, por encima del umbral de error)</h3>${c.improved.length ? '<ul>' + c.improved.map((id) => { const d = c.deltas.find((x) => x.id === id); return `<li>${CX.modules[id].short}: ${d.before} → ${d.after}</li>`; }).join('') + '</ul>' : '<p>Ninguna.</p>'}</div>
        <div class="card"><h3>Áreas que empeoraron</h3>${c.worsened.length ? '<ul>' + c.worsened.map((id) => { const d = c.deltas.find((x) => x.id === id); return `<li>${CX.modules[id].short}: ${d.before} → ${d.after}</li>`; }).join('') + '</ul>' : '<p>Ninguna.</p>'}</div></div>
        <div class="notice small">La práctica y la familiaridad con los ejercicios pueden mejorar los resultados sin representar un aumento de la inteligencia general.</div>`;
    }
    h += `<div class="card"><h3>Evaluaciones</h3><table class="tbl"><tr><th>#</th><th>Fecha</th><th>Forma</th><th>Módulos</th><th>Índice</th><th>Precisión</th><th>Tiempo</th><th></th></tr>${hist.slice().reverse().map((s) => `<tr><td>${s.seq}</td><td>${U.fmtDate(s.createdAt)}</td><td>${s.form}</td><td>${s.results.global.n}/${s.results.global.total}</td><td><b>${s.results.global.value ?? '—'}</b>${s.results.global.complete ? '' : ' <small>parcial</small>'}</td><td>${s.results.analysis ? U.fmtPct(s.results.analysis.totalCorrect / Math.max(1, s.results.analysis.totalItems)) : '—'}</td><td>${s.results.analysis ? U.fmtTime(s.results.analysis.totalTime) : '—'}</td><td><a href="#/report/${s.id}">Informe</a> · <a href="#/review/${s.id}">Revisión</a> · <a href="#" data-del="${s.id}">Eliminar</a></td></tr>`).join('')}</table></div></section>`;
    app().innerHTML = h;
    bindData(); bindBackups();
    app().querySelectorAll('[data-del]').forEach((a) => { a.onclick = (e) => { e.preventDefault(); if (CX.ui.confirm('¿Eliminar esta evaluación del historial?')) { ST.removeFromHistory(a.dataset.del); viewDashboard(); } }; });
  }
  function bindData() {
    const ex = $('#exp'); if (ex) ex.onclick = () => download('cognitivex-' + new Date().toISOString().slice(0, 10) + '.json', JSON.stringify(ST.exportData(), null, 1));
    const im = $('#imp'); if (im) im.onchange = () => {
      const f = im.files[0]; if (!f) return;
      const r = new FileReader(); r.onload = () => {
        let obj; try { obj = JSON.parse(r.result); } catch (e) { toast('El archivo no es JSON válido.', 'bad'); return; }
        const out = ST.importData(obj);
        toast(`Importadas ${out.added} evaluaciones; ${out.skipped} ya existían.${out.errors.length ? ' ' + out.errors[0] : ''}`, out.errors.length ? 'bad' : 'ok');
        viewDashboard();
      }; r.readAsText(f);
    };
    const w = $('#wipe'); if (w) w.onclick = () => { if (CX.ui.confirm('¿Borrar TODO el historial de este navegador? Exporta antes si quieres conservarlo.')) { ST.saveHistory([]); viewDashboard(); } };
  }

  /* ---------------- Metodología ---------------- */
  function viewMethod() {
    const inv = CX.inventory();
    app().innerHTML = `<section class="report"><header class="report-head"><div><div class="eyebrow">Transparencia</div><h1>Metodología y limitaciones</h1></div></header>
      <div class="card"><h2>Sistema de puntuación</h2><ol>
        <li><b>Corrección:</b> cada respuesta es correcta o incorrecta; omisiones y tiempo agotado cuentan como incorrectas (si se agota el tiempo, lo marcado sin confirmar no puntúa). En secuencias y rejillas se registra un crédito parcial solo informativo.</li>
        <li><b>Dificultad adaptativa:</b> todos los módulos empiezan en el nivel 1; 2 aciertos consecutivos → sube; 2 errores consecutivos → baja. Número fijo de ítems (8; matemático 9). La regla es idéntica en todas las sesiones.</li>
        <li><b>Estimación por módulo:</b> modelo logístico con dificultades nominales por nivel (N1 = −2,0; N2 = −0,7; N3 = +0,7; N4 = +2,0) y parámetro de azar fijo (1/nº de opciones en opción múltiple; 0 en respuesta abierta). Estimación EAP con prior normal (media 0, DE ${SC.PRIOR_SD}). Escala normalizada por módulo: 0 = el θ de fallar todo, 100 = el θ de acertar todo con el recorrido adaptativo, calculados con los mismos parámetros de azar de los ítems presentados (así el techo no depende del formato de respuesta). Se muestra ± 1 error típico.</li>
        <li><b>El tiempo no puntúa</b> salvo en velocidad de procesamiento. Allí: precisión corregida por azar = (aciertos − 50 %)/50 %; velocidad = posición de la mediana de TR de los aciertos entre dos anclas por bloque (p. ej. 450 ms → 1, 1500 ms → 0); bloque = 50 % precisión + 50 % velocidad × precisión. Las anclas son decisiones de diseño, no normas.</li>
        <li><b>Índice global experimental:</b> media simple de los módulos completados (excluida creatividad). Se considera completo con ≥ ${SC.MIN_MODULES_FOR_GLOBAL} módulos. Se muestra también el índice sin velocidad de procesamiento.</li>
        <li><b>Puntuación bruta:</b> suma de pesos de los ítems acertados (N1 = 1 … N4 = 4) sobre la suma de pesos de los ítems presentados. Se muestra como dato descriptivo; no es comparable entre personas porque depende del recorrido adaptativo.</li></ol>
        <h2>Limitaciones psicométricas</h2><ul>
        <li>No hay baremos: no existen datos de una muestra representativa. Por eso no se dan percentiles ni CI.</li>
        <li>Las dificultades por nivel son nominales (juicio de diseño), no calibradas con datos reales; dos ítems del mismo nivel pueden diferir en dificultad.</li>
        <li>Fiabilidad no estimada empíricamente; con 8-9 ítems por módulo el error de medida es considerable.</li>
        <li>Validez no establecida: no se ha comparado con pruebas de referencia.</li>
        <li>Los módulos verbal y crítico dependen del dominio del español; los problemas con pseudocódigo pueden favorecer a quien programa (se registra la carga de conocimiento de cada ítem).</li>
        <li>Velocidad de procesamiento depende del dispositivo (latencia de teclado/pantalla, frecuencia de refresco).</li>
        <li>Atención sostenida: las tareas duran minutos, no las decenas de minutos de una prueba de vigilancia clínica.</li>
        <li>Creatividad: puntuación automática por palabras clave, muy aproximada.</li></ul></div>
      <div class="card"><h2>Inventario de ejercicios</h2>${inv.html}</div>
      <div class="card"><h2>Cómo interpretar los resultados</h2>${CX.report.interpretationHtml()}</div></section>`;
  }

  /** Inventario: ítems redactados por área/forma/nivel y generadores con sus subtipos. */
  CX.inventory = function () {
    const rows = []; let total = 0;
    Object.keys(CX.banks).forEach((k) => {
      const b = CX.banks[k]; total += b.length;
      const cnt = (f, l) => b.filter((x) => x.form === f && x.level === l).length;
      rows.push(`<tr><td>${CX.modules[k] ? CX.modules[k].name : k}</td><td>${b.length}</td>${['A', 'B'].map((f) => `<td>${[1, 2, 3, 4].map((l) => cnt(f, l)).join(' / ')}</td>`).join('')}</tr>`);
    });
    const gens = CX.moduleOrder.concat(['_mathSeries']).filter((id) => CX.modules[id] && CX.modules[id].generators).map((id) => `<tr><td>${CX.modules[id].name}</td><td>${Object.keys(CX.modules[id].generators).map((g) => `${g} (N${CX.modules[id].generators[g].levels.join(',')})`).join(' · ')}</td></tr>`);
    return { total, html: `<p>Ítems redactados y verificados: <b>${total}</b> (formas paralelas A y B). Además, los módulos visuales, de memoria y de atención usan <b>generadores con semilla</b>: cada ítem se construye y se corrige por cálculo (respuesta única comprobada por código), por lo que las formas no se agotan y nunca se repite un estímulo dentro de una sesión.</p>
      <table class="tbl"><tr><th>Área (banco)</th><th>Total</th><th>Forma A (N1/N2/N3/N4)</th><th>Forma B (N1/N2/N3/N4)</th></tr>${rows.join('')}</table>
      <table class="tbl"><tr><th>Módulo generativo</th><th>Subtipos (niveles)</th></tr>${gens.join('')}</table><p class="small muted">Inventario completo con enunciados en docs/INVENTORY.md.</p>` };
  };

  /* ---------------- Arranque ---------------- */
  function boot() {
    const s = ST.loadActive();
    if (s && s.status === 'active') {
      session = s;
      const id = s.moduleIds.find((x) => s.modules[x].status === 'active');
      if (id) { const r = E.resume(session, id, 'recarga o cierre de la página'); if (r === 'rerolled') setTimeout(() => toast('El ejercicio que estaba en pantalla al cerrar o recargar se ha sustituido por otro equivalente (no puntúa).'), 300); }
      save();
    }
    if (!ST.persistent) setTimeout(() => toast('LocalStorage no disponible: el progreso no se guardará al cerrar la página.', 'bad'), 500);
    document.addEventListener('visibilitychange', () => { if (document.hidden && session && session.status === 'active') { session.focusLosses = (session.focusLosses || 0) + 1; save(); } });
    window.addEventListener('beforeunload', () => save());
    window.addEventListener('hashchange', route);
    route();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})(typeof window !== 'undefined' ? window : globalThis);
