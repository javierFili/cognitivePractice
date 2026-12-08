/* COGNITIVE X — Presentación interactiva de un ítem: fase de memorización (si existe), respuesta, temporizador.
 * No muestra la corrección: la retroalimentación solo existe en la revisión final. */
(function (root) {
  'use strict';
  const CX = root.CX, U = CX.util;
  const V = CX.itemView = {};
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

  /**
   * opts: { previewDone, startElapsed, onPreviewStart, onShown, onSubmit(resp), onInterrupt(reason), progressHtml }
   * resp = { value, omitted, timedOut, rt, itemId }
   *
   * Interrupciones: si la pestaña permanece oculta más de V.HIDDEN_LIMIT_MS, si se oculta durante la presentación de
   * un ítem de memoria, o si el reloj de pared avanza más de V.HIDDEN_LIMIT_MS entre dos comprobaciones (suspensión del
   * equipo), se llama a onInterrupt(motivo) y el ítem deja de aceptar respuestas.
   */
  V.HIDDEN_LIMIT_MS = 60000;
  /** Tras mostrar un ítem se ignoran clics y teclas durante este tiempo: un doble clic o un Enter repetido en el ítem
   *  anterior no debe seleccionar ni confirmar nada en el siguiente (auditoría: doble clic respondía el ítem siguiente). */
  V.INPUT_GUARD_MS = 350;
  V.render = function (host, item, opts) {
    let destroyed = false, timer = null, submitted = false, phase = 'intro', hiddenAt = null, lastWall = Date.now();
    const keyHandlers = [];
    let readyAt = 0;
    const guarded = () => performance.now() < readyAt;
    const onKey = (e) => { if (guarded()) { e.preventDefault(); return; } keyHandlers.forEach((h) => h(e)); };
    document.addEventListener('keydown', onKey);
    const interrupt = (reason) => {
      if (destroyed || submitted) return;
      submitted = true; destroyed = true; timer && timer.stop();
      opts.onInterrupt && opts.onInterrupt(reason);
    };
    const onVis = () => {
      if (phase === 'intro') return;
      if (document.hidden) { hiddenAt = Date.now(); if (phase === 'preview') interrupt('pestaña oculta durante la presentación'); return; }
      if (hiddenAt && Date.now() - hiddenAt > V.HIDDEN_LIMIT_MS) interrupt('pestaña oculta más de ' + Math.round(V.HIDDEN_LIMIT_MS / 1000) + ' s');
      hiddenAt = null;
    };
    document.addEventListener('visibilitychange', onVis);
    // Suspensión del equipo: los temporizadores se detienen y performance.now() puede no avanzar; el reloj de pared sí.
    const wall = setInterval(() => {
      const now = Date.now();
      if (phase !== 'intro' && !document.hidden && now - lastWall > V.HIDDEN_LIMIT_MS) interrupt('equipo suspendido o pestaña congelada');
      lastWall = now;
    }, 1000);
    const ctl = { destroy() { destroyed = true; timer && timer.stop(); clearInterval(wall); document.removeEventListener('keydown', onKey); document.removeEventListener('visibilitychange', onVis); } };

    async function runPreview() {
      const p = item.preview;
      host.innerHTML = `<div class="item-card preview-card">${opts.progressHtml || ''}<p class="preview-intro">${p.intro}</p><button class="btn primary" id="pv-go">Comenzar presentación</button><p class="muted small">Los estímulos se mostrarán una sola vez.</p></div>`;
      await new Promise((res) => { host.querySelector('#pv-go').onclick = res; keyHandlers.push((e) => { if (e.key === 'Enter') res(); }); });
      keyHandlers.length = 0;
      opts.onPreviewStart && opts.onPreviewStart();
      phase = 'preview'; lastWall = Date.now();
      host.innerHTML = `<div class="item-card preview-card"><div class="preview-stage" id="pv-stage"></div><div class="preview-dots">${p.frames.map(() => '<i></i>').join('')}</div></div>`;
      const stage = host.querySelector('#pv-stage'); const dots = host.querySelectorAll('.preview-dots i');
      await sleep(600);
      for (let i = 0; i < p.frames.length; i++) {
        if (destroyed) return;
        stage.innerHTML = p.frames[i]; stage.classList.add('on'); dots[i] && dots[i].classList.add('on');
        await sleep(p.frameMs);
        stage.classList.remove('on'); stage.innerHTML = '';
        await sleep(p.gapMs);
      }
      await sleep(400);
    }

    function responseUI() {
      if (destroyed) return;
      const lim = (item.timeLimit || item.timeRec * 2) * 1000;
      let value = null;
      const t = item.type;
      let inputHtml = '';
      if (t === 'choice') {
        const cls = item.layout === 'visual-8' ? 'opts grid8' : item.layout === 'visual' ? 'opts gridv' : item.layout === 'list' ? 'opts list' : 'opts text';
        inputHtml = `<div class="${cls}" role="radiogroup">` + item.options.map((o, i) => `<button class="opt" role="radio" aria-checked="false" data-i="${i}"><span class="opt-key">${String.fromCharCode(65 + i)}</span><span class="opt-body">${o}</span></button>`).join('') + '</div>';
      } else if (t === 'numeric' || t === 'text' || t === 'sequence') {
        inputHtml = `<div class="answer-row"><input id="ans" class="answer-input ${t}" autocomplete="off" autocorrect="off" spellcheck="false" ${t === 'sequence' ? 'inputmode="text"' : ''} placeholder="${t === 'numeric' ? 'Escribe un número' : t === 'sequence' ? 'Escribe la secuencia' : 'Tu respuesta'}">${item.unit ? `<span class="unit">${U.escape(item.unit)}</span>` : ''}</div>${t === 'numeric' ? '<p class="muted small">Admite decimales (coma o punto), negativos y fracciones como 3/8. <span id="numprev" class="numprev" aria-live="polite"></span></p>' : ''}`;
      } else if (t === 'grid') {
        const g = item.grid;
        inputHtml = `<div class="rgrid ${g.compact ? 'compact' : ''}" style="--cols:${g.cols}">` + U.range(g.rows * g.cols).map((i) => `<button class="rcell" data-i="${i}">${g.cells ? g.cells[i] || '' : ''}<b class="ord"></b></button>`).join('') + '</div>' +
          (g.mode !== 'single' ? `<div class="grid-tools"><span id="gcount" class="muted small"></span><button class="btn ghost small" id="gclear">Borrar selección</button></div>` : '');
      }
      host.innerHTML = `<div class="item-card">
        ${opts.progressHtml || ''}
        <div id="timer"></div>
        <div class="prompt">${item.prompt}</div>
        ${item.stimulus ? `<div class="stimulus">${item.stimulus}</div>` : ''}
        <div class="response">${inputHtml}</div>
        <div class="item-actions"><button class="btn ghost" id="skip">Omitir</button><button class="btn primary" id="confirm" disabled>Confirmar respuesta</button></div>
        <p class="muted small keys-hint">${t === 'choice' ? 'Teclas: A, B, C… para elegir · Enter para confirmar.' : t === 'grid' ? 'Toca las casillas. Enter para confirmar.' : 'Enter para confirmar.'} Una vez confirmada, la respuesta no puede cambiarse.</p>
      </div>`;
      readyAt = performance.now() + V.INPUT_GUARD_MS;
      host.querySelector('.item-card').addEventListener('click', (e) => { if (guarded()) { e.stopPropagation(); e.preventDefault(); } }, true);
      const btn = host.querySelector('#confirm');
      const setValue = (v) => { value = v; btn.disabled = v == null || v === '' || (Array.isArray(v) && (v.length === 0 || (item.grid && item.grid.need && item.grid.mode === 'ordered' && v.length !== item.grid.need))); };
      if (t === 'choice') {
        const optEls = host.querySelectorAll('.opt');
        const pick = (i) => { optEls.forEach((o) => { o.classList.toggle('sel', +o.dataset.i === i); o.setAttribute('aria-checked', +o.dataset.i === i); }); setValue(i); };
        optEls.forEach((o) => { o.onclick = () => pick(+o.dataset.i); });
        keyHandlers.push((e) => { if (e.target.tagName === 'INPUT') return; const k = e.key.toUpperCase(); const i = k.charCodeAt(0) - 65; if (k.length === 1 && i >= 0 && i < item.options.length) pick(i); });
      } else if (t === 'grid') {
        const cells = host.querySelectorAll('.rcell'); const g = item.grid; let sel = [];
        const paint = () => {
          cells.forEach((c) => { const i = +c.dataset.i; const k = sel.indexOf(i); c.classList.toggle('sel', k >= 0); c.querySelector('.ord').textContent = g.mode === 'ordered' && k >= 0 ? k + 1 : ''; });
          const gc = host.querySelector('#gcount'); if (gc) gc.textContent = `${sel.length} seleccionada(s)` + (g.need ? ` de ${g.need}` : '');
          setValue(sel.length ? sel.slice() : null);
        };
        cells.forEach((c) => { c.onclick = () => {
          const i = +c.dataset.i;
          if (g.mode === 'single') sel = sel[0] === i ? [] : [i];
          else if (sel.includes(i)) sel = g.mode === 'ordered' ? sel.slice(0, sel.indexOf(i)) : sel.filter((x) => x !== i);
          else if (!g.need || sel.length < g.need || g.mode === 'multi' && !g.need) sel.push(i);
          paint();
        }; });
        const clr = host.querySelector('#gclear'); if (clr) clr.onclick = () => { sel = []; paint(); };
        paint();
      } else {
        const inp = host.querySelector('#ans'); inp.focus();
        const np = host.querySelector('#numprev');
        inp.oninput = () => {
          setValue(inp.value.trim());
          if (np) {
            const v = inp.value.trim(); const x = v ? U.parseNumber(v) : NaN;
            np.textContent = !v ? '' : isNaN(x) ? 'No se reconoce como número.' : 'Se leerá como ' + String(Math.round(x * 1e6) / 1e6).replace('.', ',') + '.';
            np.className = 'numprev' + (v && isNaN(x) ? ' bad' : '');
          }
        };
      }
      const submit = (extra) => {
        if (submitted || destroyed) return; submitted = true; timer && timer.stop();
        btn.disabled = true;
        opts.onSubmit(Object.assign({ value, rt: timer ? Math.round(timer.elapsed()) : null, itemId: item.id }, extra || {}));
      };
      btn.onclick = () => submit();
      keyHandlers.push((e) => { if (e.key === 'Enter' && !btn.disabled) { e.preventDefault(); submit(); } });
      host.querySelector('#skip').onclick = () => {
        if (submitted) return;
        if (CX.ui.confirm('¿Omitir este ejercicio? Contará como no resuelto y no podrás volver a él.')) { value = null; submit({ omitted: true }); }
      };
      phase = 'response'; lastWall = Date.now();
      opts.onShown && opts.onShown();
      timer = new CX.Timer({ el: host.querySelector('#timer'), recMs: item.timeRec * 1000, limitMs: lim, startElapsed: opts.startElapsed || 0, onExpire: () => submit({ timedOut: true }) });
    }

    (async () => {
      if (item.preview && !opts.previewDone) await runPreview();
      if (!destroyed) responseUI();
    })();
    return ctl;
  };
})(typeof window !== 'undefined' ? window : globalThis);
