'use strict';
/* Pruebas de regresión de la auditoría (2026-12). Cada defecto reproducido tiene aquí su prueba (ID del AUDIT_REPORT). */
const test = require('node:test');
const assert = require('node:assert/strict');
const { load, fakeStorage, CORE } = require('./_load.js');
const same = (a, b, msg) => assert.equal(JSON.stringify(a), JSON.stringify(b), msg);
const WITH_REPORT = CORE.concat(['assets/js/components/charts.js', 'assets/js/report.js']);

function fresh(init, failKeys) { const ls = fakeStorage(init, failKeys); const CX = load(WITH_REPORT, { localStorage: ls }); return { CX, ls }; }
function answerFor(it, ok) {
  if (it.type === 'choice') return ok ? it.answer : (it.answer + 1) % it.options.length;
  if (it.type === 'grid') return ok ? it.answer.slice() : [(it.answer[0] + 1) % (it.grid.rows * it.grid.cols)];
  return ok ? String(it.answer) : '987654';
}
function runModule(CX, s, id, pattern) {
  const E = CX.engine; E.startModule(s, id); let it, i = 0;
  while ((it = E.currentItem(s, id))) { const p = pattern(i++, it); E.submit(s, id, p); }
}
function finishedSession(CX, opts) {
  const E = CX.engine; const s = E.createSession(Object.assign({ seed: 5, modules: ['verbal', 'logical'] }, opts || {}));
  s.moduleIds.forEach((id) => runModule(CX, s, id, (i, it) => ({ value: answerFor(it, i % 3 !== 2), rt: 20000 })));
  return E.finalize(s);
}

/* ---------------- CRÍTICOS: almacenamiento ---------------- */
test('C1 · cuota agotada al cerrar: la evaluación NO se pierde (la sesión activa se conserva)', () => {
  const { CX, ls } = fresh({}, new Set(['cognitivex.v1.history']));
  const ST = CX.storage; const s = finishedSession(CX);
  ls.data['cognitivex.v1.active'] = JSON.stringify(Object.assign({}, s, { status: 'active' }));
  assert.equal(ST.commitFinished(s), false);
  assert.ok(ls.data['cognitivex.v1.active'], 'la sesión activa debe seguir guardada');
  assert.match(ST.lastError, /agotado/);
  ls.fail.clear();
  assert.equal(ST.commitFinished(s), true, 'reintento tras liberar espacio');
  assert.equal(ls.data['cognitivex.v1.active'], undefined);
  assert.equal(ST.loadHistory()[0].id, s.id);
});

test('C2 · historial con JSON corrupto: se respalda el original y nunca se sobrescribe sin copia', () => {
  const raw = '[{"id":"old1","results":{}},{"id":"old2"';
  const { CX, ls } = fresh({ 'cognitivex.v1.history': raw });
  const ST = CX.storage;
  same(ST.loadHistory(), []);
  const backups = ST.listBackups();
  assert.equal(backups.length, 1); assert.equal(ls.data[backups[0]], raw, 'copia literal del contenido dañado');
  ST.loadHistory(); assert.equal(ST.listBackups().length, 1, 'no se duplican respaldos');
  assert.ok(ST.commitFinished(finishedSession(CX)));
  assert.equal(ls.data[backups[0]], raw, 'el respaldo sobrevive al siguiente guardado');
});

test('C2b · si el respaldo del contenido dañado falla, el guardado queda bloqueado', () => {
  const { CX, ls } = fresh({ 'cognitivex.v1.history': '{roto' });
  ls.fail.add('*'); // nada se puede escribir (ni el respaldo)
  const ST = CX.storage; ST.loadHistory();
  assert.ok(ST.problems['cognitivex.v1.history'].blocked);
  ls.fail.clear();
  assert.equal(ST.addToHistory(finishedSession(CX)), false, 'no se escribe sobre datos dañados sin copia');
  assert.equal(ls.data['cognitivex.v1.history'], '{roto');
});

test('C2c · historial con entradas inválidas, duplicadas o de una versión más nueva: se respaldan y se muestran solo las válidas', () => {
  const { CX: CX0 } = fresh({}); const good = finishedSession(CX0);
  const newer = Object.assign(JSON.parse(JSON.stringify(good)), { id: 'nuevo', schema: 99 });
  const raw = JSON.stringify([good, { id: 'x' }, good, newer]);
  const { CX } = fresh({ 'cognitivex.v1.history': raw });
  const h = CX.storage.loadHistory();
  same(h.map((s) => s.id), [good.id]);
  assert.equal(CX.storage.readBackup(CX.storage.listBackups()[0]), raw);
});

test('sesión activa corrupta: se respalda y no rompe el arranque', () => {
  const { CX } = fresh({ 'cognitivex.v1.active': '{"id":' });
  assert.equal(CX.storage.loadActive(), null);
  assert.equal(CX.storage.listBackups().length, 1);
  const { CX: CX2 } = fresh({ 'cognitivex.v1.active': JSON.stringify({ id: 'a', moduleIds: ['logical'], modules: {} }) });
  assert.equal(CX2.storage.loadActive(), null, 'estructura incoherente rechazada');
});

test('almacenamiento vacío y preferencias inválidas', () => {
  const { CX } = fresh({ 'cognitivex.v1.prefs': '[1,2]' });
  same(CX.storage.loadHistory(), []); assert.equal(CX.storage.loadActive(), null); same(CX.storage.loadPrefs(), {});
});

/* ---------------- ALTOS ---------------- */
test('H1 · tiempo agotado con opción marcada sin confirmar: NO puntúa; se conserva como dato', () => {
  const { CX } = fresh(); const E = CX.engine;
  const s = E.createSession({ seed: 2, modules: ['verbal'] });
  runModule(CX, s, 'verbal', (i, it) => ({ value: it.answer, timedOut: true, rt: 1e9 }));
  const m = s.modules.verbal, sm = m.summary;
  assert.equal(sm.correct, 0); assert.equal(sm.timeouts, 8); assert.equal(sm.errors, 0); assert.equal(sm.omitted, 0);
  assert.equal(sm.score, 0);
  m.records.forEach((r) => { assert.equal(r.value, null); assert.notEqual(r.unconfirmedValue, null); assert.equal(r.error.type, 'tiempo'); assert.ok(r.rt <= r.timeRec * 2000); });
});

test('H2 · techo y suelo idénticos con cualquier formato de respuesta (normalización por módulo)', () => {
  const { CX } = fresh(); const SC = CX.scoring; const L = [1, 1, 2, 2, 3, 3, 4, 4];
  for (const g of [0, 0.2, 0.25, 1 / 8]) {
    assert.equal(SC.moduleSummary(L.map((l) => ({ level: l, guess: g, correct: true, rt: 1 }))).score, 100, 'todo correcto, azar ' + g);
    assert.equal(SC.moduleSummary(L.map(() => ({ level: 1, guess: g, correct: false, rt: 1 }))).score, 0, 'todo incorrecto, azar ' + g);
  }
  // mixto (matemático: 9 ítems, numérico y opción múltiple)
  const mixed = [0, 0.25, 0.25, 0, 0.25, 0.25, 0, 0.25, 0.25];
  assert.equal(SC.moduleSummary(mixed.map((g, i) => ({ level: SC.canonicalLevel(i), guess: g, correct: true, rt: 1 }))).score, 100);
});

test('H3 · pausar/recargar con un ítem ya visto: se descarta, se registra y se sustituye por otro no usado', () => {
  const { CX } = fresh(); const E = CX.engine;
  for (const id of ['logical', 'spatial3d', 'mathematical']) {
    const s = E.createSession({ seed: 3, modules: [id] }); E.startModule(s, id);
    const a = E.currentItem(s, id); E.markShown(s, id); E.suspend(s, id);
    const js = JSON.parse(JSON.stringify(s));
    assert.equal(E.resume(js, id), 'rerolled');
    const b = E.currentItem(js, id);
    assert.notEqual(a.id, b.id, id);
    assert.ok(js.modules[id].usedIds.includes(a.id)); assert.ok(js.modules[id].usedSigs.includes(a.signature));
    assert.equal(js.modules[id].discarded.length, 1); assert.equal(js.modules[id].discarded[0].itemId, a.id);
    assert.equal(js.modules[id].records.length, 0, 'el descartado no puntúa');
    assert.equal(js.modules[id].pending.level, 1, 'mismo nivel');
  }
});

test('H3b · un ítem no visto (pantalla de presentación sin empezar) se conserva al reanudar', () => {
  const { CX } = fresh(); const E = CX.engine;
  const s = E.createSession({ seed: 8, modules: ['workingMemory'] }); E.startModule(s, 'workingMemory');
  const a = E.currentItem(s, 'workingMemory');
  assert.equal(E.resume(s, 'workingMemory'), 'resumed'); assert.equal(E.currentItem(s, 'workingMemory').id, a.id);
});

test('H3c · descartes repetidos: nunca se repite un ítem y el banco no se agota en una sesión', () => {
  const { CX } = fresh(); const E = CX.engine;
  for (const id of ['logical', 'verbal', 'critical', 'computational', 'mathematical', 'abstract', 'visualMemory']) {
    const s = E.createSession({ seed: 13, modules: [id] }); E.startModule(s, id);
    const seen = new Set();
    for (let k = 0; k < 6; k++) { const it = E.currentItem(s, id); assert.ok(!seen.has(it.id), id + ' repetido tras descarte'); seen.add(it.id); E.markShown(s, id); E.discardPending(s, id, 'prueba'); }
    let it; while ((it = E.currentItem(s, id))) { assert.ok(!seen.has(it.id), id); seen.add(it.id); E.submit(s, id, { value: answerFor(it, true), rt: 5000 }); }
    assert.equal(s.modules[id].status, 'closed'); assert.equal(s.modules[id].discarded.length, 6);
  }
});

test('H4 · la sustitución de un ítem de memoria añade el descartado a los usados', () => {
  const { CX } = fresh(); const E = CX.engine;
  const s = E.createSession({ seed: 4, modules: ['workingMemory'] }); E.startModule(s, 'workingMemory');
  const a = E.currentItem(s, 'workingMemory'); E.markPreviewStarted(s, 'workingMemory');
  E.resume(s, 'workingMemory');
  assert.ok(s.modules.workingMemory.usedSigs.includes(a.signature));
});

/* ---------------- MEDIOS ---------------- */
test('M1 · número de sesión = máximo + 1 y forma alternativa a la última', () => {
  const { CX } = fresh(); const E = CX.engine;
  const s = E.createSession({ history: [{ id: 'a', seq: 1, form: 'A', createdAt: 1 }, { id: 'c', seq: 3, form: 'A', createdAt: 3 }], modules: ['verbal'] });
  assert.equal(s.seq, 4); assert.equal(s.form, 'B');
  assert.equal(E.nextForm([{ form: 'B', createdAt: 5 }, { form: 'A', createdAt: 9 }]), 'B');
  assert.equal(E.nextForm([]), 'A');
});

test('M2 · una evaluación terminada es inmutable: no se reemplaza al volver a guardar', () => {
  const { CX } = fresh(); const ST = CX.storage; const s = finishedSession(CX);
  assert.ok(ST.addToHistory(s)); assert.ok(ST.addToHistory(JSON.parse(JSON.stringify(s))), 'idempotente si es idéntica');
  const t = JSON.parse(JSON.stringify(s)); t.results.global.value = 0;
  assert.equal(ST.addToHistory(t), false);
  assert.equal(ST.loadHistory()[0].results.global.value, s.results.global.value);
  assert.equal(ST.loadHistory().length, 1);
});

test('M3 · finalize es idempotente y saveActive no reescribe una sesión terminada', () => {
  const { CX } = fresh(); const s = finishedSession(CX); const a = JSON.stringify(s.results);
  s.profile.experience = 'mucha'; CX.engine.finalize(s);
  assert.equal(JSON.stringify(s.results), a);
  assert.equal(CX.storage.saveActive(s), false);
});

test('M4/M5 · importar: no renumera, valida en profundidad y asigna número solo si hace falta', () => {
  const { CX } = fresh(); const ST = CX.storage;
  const a = finishedSession(CX, { seed: 1 }); a.seq = 7; assert.ok(ST.addToHistory(a));
  ST.importData({ format: 'cognitivex-export', history: [] });
  assert.equal(ST.loadHistory()[0].seq, 7);
  const { CX: CX2 } = fresh(); const b = finishedSession(CX2, { seed: 2 }); b.seq = 7; b.createdAt = a.createdAt + 1000;
  const r = ST.importData({ format: 'cognitivex-export', history: [b] });
  same(r, { added: 1, skipped: 0, errors: [] });
  same(ST.loadHistory().map((s) => s.seq), [7, 8]);
  const bad = [
    { id: 'x', results: {}, modules: {}, moduleIds: ['logical'] },
    Object.assign(JSON.parse(JSON.stringify(b)), { id: 'y', status: 'active' }),
    (() => { const z = JSON.parse(JSON.stringify(b)); z.id = 'z'; z.results.modules.verbal.score = 400; return z; })(),
    (() => { const z = JSON.parse(JSON.stringify(b)); z.id = 'w'; z.modules.verbal.records[0].level = 9; return z; })(),
    (() => { const z = JSON.parse(JSON.stringify(b)); z.id = 'v'; z.schema = 99; return z; })(),
    null, 42, 'texto',
  ];
  const r2 = ST.importData({ format: 'cognitivex-export', history: bad });
  assert.equal(r2.added, 0); assert.equal(r2.errors.length, bad.length);
  assert.equal(ST.loadHistory().length, 2);
  for (const junk of [null, [], 'x', { format: 'otro' }, { format: 'cognitivex-export', history: {} }]) assert.ok(ST.importData(junk).errors.length);
});

test('M6 · TR negativo, no numérico o enorme: se recorta a [0, límite]', () => {
  const { CX } = fresh(); const E = CX.engine;
  const s = E.createSession({ seed: 2, modules: ['verbal'] }); E.startModule(s, 'verbal');
  for (const rt of [-5000, NaN, 1e12, 'abc']) { const it = E.currentItem(s, 'verbal'); const r = E.submit(s, 'verbal', { value: it.answer, rt }); assert.ok(r.rt >= 0 && r.rt <= it.timeRec * 2000, String(rt) + ' → ' + r.rt); }
});

test('doble envío: una respuesta destinada a otro ítem se rechaza; un bloque cerrado no admite respuestas', () => {
  const { CX } = fresh(); const E = CX.engine;
  const s = E.createSession({ seed: 2, modules: ['verbal'] }); E.startModule(s, 'verbal');
  const it = E.currentItem(s, 'verbal'); E.submit(s, 'verbal', { value: it.answer, rt: 1000, itemId: it.id });
  assert.throws(() => E.submit(s, 'verbal', { value: it.answer, rt: 1000, itemId: it.id }), /No hay ítem en curso/);
  E.currentItem(s, 'verbal'); // la interfaz ya muestra el siguiente ítem: un envío tardío del anterior se rechaza
  assert.throws(() => E.submit(s, 'verbal', { value: it.answer, rt: 1000, itemId: it.id }), /no corresponde/);
  assert.equal(s.modules.verbal.records.length, 1);
  let x; while ((x = E.currentItem(s, 'verbal'))) E.submit(s, 'verbal', { value: 0, rt: 1000 });
  assert.throws(() => E.submit(s, 'verbal', { value: 0 }));
  assert.throws(() => E.submitTrialBlock(s, 'verbal', 0, []));
});

test('velocidad: reiniciar un bloque a medias genera ensayos nuevos y lo registra; bloques fuera de orden rechazados', () => {
  const { CX } = fresh(); const E = CX.engine;
  const s = E.createSession({ seed: 6, modules: ['processing'] }); E.startModule(s, 'processing');
  const b0 = E.trialBlocks(s, 'processing')[0].trials.map((t) => t.html).join();
  assert.equal(E.restartIfInterrupted(s, 'processing'), false, 'sin empezar no hay reinicio');
  E.startTrialBlock(s, 'processing', 0);
  assert.equal(E.restartIfInterrupted(s, 'processing'), true);
  assert.notEqual(E.trialBlocks(s, 'processing')[0].trials.map((t) => t.html).join(), b0);
  assert.equal(s.modules.processing.blockRestarts.length, 1);
  assert.throws(() => E.submitTrialBlock(s, 'processing', 2, []), /fuera de orden/);
});

test('M7 · series numéricas: ninguna degenerada ni ambigua (solucionador independiente)', () => {
  const { CX } = fresh(); const g = CX.modules._mathSeries; const eq = (a, b) => Math.abs(a - b) < 1e-9;
  function predictions(x) {
    const P = new Set(); const n = x.length;
    for (let d = 1; d <= 3; d++) { const rows = [x.slice()]; for (let k = 0; k < d; k++) { const r = rows[rows.length - 1]; rows.push(r.slice(1).map((v, i) => v - r[i])); } const last = rows[d]; if (last.length >= 2 && last.every((v) => eq(v, last[0]))) { let nx = last[0]; for (let k = d - 1; k >= 0; k--) nx = rows[k][rows[k].length - 1] + nx; P.add(nx); } }
    if (x.every((v) => v !== 0)) { const r = x[1] / x[0]; if (x.every((v, i) => i === 0 || eq(v / x[i - 1], r))) P.add(x[n - 1] * r); }
    for (let p = -3; p <= 3; p++) for (let q = -20; q <= 20; q++) if (x.every((v, i) => i === 0 || eq(v, p * x[i - 1] + q))) P.add(p * x[n - 1] + q);
    for (let p = -3; p <= 3; p++) for (let q = -3; q <= 3; q++) if (x.every((v, i) => i < 2 || eq(v, p * x[i - 1] + q * x[i - 2]))) P.add(p * x[n - 1] + q * x[n - 2]);
    const dif = x.slice(1).map((v, i) => v - x[i]);
    for (const per of [2, 3]) if (dif.length >= per + 2 && dif.every((v, i) => i < per || eq(v, dif[i - per]))) P.add(x[n - 1] + dif[dif.length - per]);
    return P;
  }
  for (let L = 1; L <= 4; L++) for (let seed = 1; seed <= 1500; seed++) {
    const it = g.build('series', L, seed); if (!it) continue;
    const x = it.prompt.match(/class="series">([^<]*)/)[1].split(',').map((t) => +t.trim()).filter((v) => !isNaN(v));
    assert.ok(new Set(x).size > 2, 'degenerada: ' + x);
    const P = predictions(x);
    assert.ok(P.size <= 1, `ambigua (${it.tags[1]}): ${x} → ${[...P]}`);
    if (P.size) assert.ok(P.has(it.answer), `clave ${it.answer} distinta de la regla simple ${[...P]} en ${x}`);
  }
});

/* ---------------- Puntuación: escenarios controlados ---------------- */
test('escenario controlado: 10 ítems, 8 correctos, 1 incorrecto, 1 omitido', () => {
  const { CX } = fresh(); const SC = CX.scoring;
  const levels = [1, 1, 2, 2, 3, 3, 4, 4, 4, 4];
  const recs = levels.map((l, i) => ({ level: l, guess: 0.25, timeRec: 60, rt: 30000, correct: i < 8, omitted: i === 9, timedOut: false,
    error: i === 8 ? { type: 'razonamiento' } : i === 9 ? { type: 'omision' } : null }));
  const m = SC.moduleSummary(recs);
  assert.equal(m.n, 10); assert.equal(m.correct, 8); assert.equal(m.errors, 1); assert.equal(m.omitted, 1); assert.equal(m.timeouts, 0);
  assert.equal(m.accuracy, 0.8);
  assert.equal(m.raw, 1 + 1 + 2 + 2 + 3 + 3 + 4 + 4); assert.equal(m.rawMax, 1 + 1 + 2 + 2 + 3 + 3 + 4 * 4);
  same(m.errorTypes, { razonamiento: 1, omision: 1 });
  same([1, 2, 3, 4].map((l) => [m.byLevel[l].correct, m.byLevel[l].n]), [[2, 2], [2, 2], [2, 2], [2, 4]]);
  assert.equal(m.breakLevel, null); assert.equal(m.maxLevelCorrect, 4);
  assert.ok(m.score > 70 && m.score < 100, 'score ' + m.score);
  assert.ok(m.scoreLow <= m.score && m.score <= m.scoreHigh);
  // el omitido y el incorrecto pesan igual en la estimación
  const swap = recs.map((r, i) => (i === 9 ? Object.assign({}, r, { omitted: false }) : r));
  assert.equal(SC.moduleSummary(swap).score, m.score);
});

test('invariantes en 300 módulos simulados: n = aciertos + errores + omisiones + tiempo; 0 ≤ puntuación ≤ 100; monotonía', () => {
  const { CX } = fresh(); const E = CX.engine; const SC = CX.scoring;
  const ids = ['logical', 'abstract', 'mathematical', 'verbal', 'spatial2d', 'spatial3d', 'workingMemory', 'visualMemory', 'attention', 'critical', 'computational'];
  let k = 0;
  for (let seed = 1; seed <= 28; seed++) for (const id of ids) {
    const s = E.createSession({ seed: seed * 101, modules: [id] });
    const pr = (seed % 7) / 7;
    runModule(CX, s, id, (i, it) => { const u = ((seed * 31 + i * 17) % 100) / 100; if (u < 0.08) return { value: null, omitted: true, rt: 1000 }; if (u < 0.14) return { value: answerFor(it, true), timedOut: true, rt: 1e9 }; return { value: answerFor(it, u > pr), rt: 2000 + i * 500 }; });
    const m = s.modules[id].summary; k++;
    assert.equal(m.correct + m.errors + m.omitted + m.timeouts, m.n, id);
    assert.ok(m.errors >= 0 && m.score >= 0 && m.score <= 100 && m.scoreLow <= m.score && m.score <= m.scoreHigh, id + JSON.stringify(m));
  }
  assert.ok(k >= 300);
  // monotonía: convertir un error en acierto (mismo recorrido) nunca baja la puntuación
  const L = [1, 1, 2, 2, 3, 3, 4, 4];
  for (let mask = 0; mask < 256; mask++) {
    const recs = L.map((l, i) => ({ level: l, guess: 0.25, correct: !!(mask & (1 << i)), rt: 1 }));
    for (let i = 0; i < 8; i++) if (!recs[i].correct) { const up = recs.map((r, j) => (j === i ? Object.assign({}, r, { correct: true }) : r)); assert.ok(SC.moduleSummary(up).score >= SC.moduleSummary(recs).score); }
  }
});

test('velocidad de procesamiento: extremos y precisión al azar', () => {
  const { CX } = fresh(); const SC = CX.scoring; const anchors = [450, 1500];
  const block = (c, rt, to) => ({ level: 1, title: 'b', anchors, results: Array.from({ length: 16 }, (_, i) => ({ correct: i < c, rt, timedOut: !!to && i >= c })) });
  assert.equal(SC.processingSummary([block(16, 400)]).score, 100);
  assert.equal(SC.processingSummary([block(0, 400)]).score, 0);
  assert.equal(SC.processingSummary([block(8, 400)]).score, 0, 'azar');
  assert.equal(SC.processingSummary([block(0, 4000, true)]).score, 0, 'todo caducado');
  const p = SC.processingSummary([block(12, 900, true)]); assert.equal(p.correct + p.errors + p.timeouts, p.n);
});

test('índice global: media de módulos incluidos, sin creatividad; índice sin velocidad por separado; parcial < 8 módulos', () => {
  const { CX } = fresh(); const SC = CX.scoring;
  const g = SC.globalIndex({ logical: { score: 40 }, abstract: { score: 60 }, processing: { score: 100 }, creativity: { score: 100 } });
  assert.equal(g.value, 67); assert.equal(g.valueNoSpeed, 50); assert.equal(g.complete, false);
  assert.equal(SC.globalIndex({}).value, null);
});

/* ---------------- Informe = datos ---------------- */
test('informe: las cifras mostradas coinciden con el resumen calculado; sin CI, percentiles ni diagnósticos', () => {
  const { CX } = fresh(); const s = finishedSession(CX, { modules: ['verbal', 'logical', 'abstract'] });
  const html = CX.report.render(s, [s]);
  for (const id of s.moduleIds) {
    const m = s.results.modules[id];
    assert.ok(html.includes(`<b>${m.score}</b><span>/100 ± ${m.seScore}`), id + ' puntuación');
    assert.ok(html.includes(`${m.correct}/${m.n} (`), id + ' aciertos');
    assert.ok(html.includes(`${m.errors} · ${m.omitted} · ${m.timeouts}`), id + ' desglose');
  }
  assert.ok(html.includes(`${s.results.analysis.totalCorrect} / ${s.results.analysis.totalItems}`));
  const plain = html.replace(/<[^>]+>/g, ' ');
  assert.ok(!/\bCI\s*(de|=|:)?\s*\d/.test(plain), 'no debe aparecer ninguna cifra de CI');
  assert.ok(!/percentil\s*\d|\d+\s*º?\s*percentil/i.test(plain), 'no debe aparecer ningún percentil');
  assert.ok(!/(tienes|padeces|presentas)\s+(un|una)?\s*(trastorno|TDAH|deterioro|dislexia)/i.test(plain), 'sin lenguaje diagnóstico');
  // revisión: tantas entradas como respuestas
  const rv = CX.report.reviewHtml(s, 'all');
  assert.equal((rv.match(/class="review-item /g) || []).length, s.moduleIds.reduce((a, id) => a + s.modules[id].records.length, 0));
});

test('gráficos: barras proporcionales al valor y radar sin polígono cuando falta un dato', () => {
  const { CX } = fresh(); const CH = CX.charts;
  const svg = CH.hbars([{ label: 'a', value: 25 }, { label: 'b', value: 100 }], { width: 500, labelWidth: 100 });
  const w = [...svg.matchAll(/<rect [^>]*width="([\d.]+)"/g)].map((m) => +m[1]);
  assert.equal(w.length, 2); assert.ok(Math.abs(w[1] / w[0] - 4) < 1e-6, 'proporción 4:1 → ' + w);
  const r = CH.radar(['a', 'b', 'c'], [{ values: [10, null, 30], color: '#fff' }]);
  assert.ok(!r.includes('fill="#fff"') || !/<polygon[^>]*stroke="#fff"/.test(r));
});

/* ---------------- Bancos ---------------- */
test('explicaciones de ítems con opciones barajadas: no se refieren a opciones por su posición', () => {
  const { CX } = fresh(); const bad = [];
  for (const k of Object.keys(CX.banks)) for (const it of CX.banks[k]) {
    if (it.type !== 'choice' || it.fixedOrder) continue;
    if (/(primera|segunda|tercera|cuarta|quinta|última)\s+opci[oó]n|\bopci[oó]n\s+[A-E]\b|La (primera|segunda|tercera|cuarta) (es|confunde|aplica|contradice)/i.test(it.explanation)) bad.push(it.id);
  }
  same(bad, []);
});

test('ítems desactivados (disabled) no se administran pero se pueden reconstruir para revisar', () => {
  const { CX } = fresh(); const E = CX.engine; const bank = CX.banks.logical;
  const target = bank.find((x) => x.form === 'A' && x.level === 1);
  target.disabled = true;
  try {
    for (let seed = 1; seed <= 40; seed++) {
      const s = E.createSession({ seed, modules: ['logical'] }); E.startModule(s, 'logical');
      let it; while ((it = E.currentItem(s, 'logical'))) { assert.notEqual(it.id, target.id); E.submit(s, 'logical', { value: it.answer, rt: 5000 }); }
    }
    assert.ok(CX.modules.logical.rebuild({ kind: 'bank', id: target.id, seed: 1, level: 1 }));
  } finally { delete target.disabled; }
});

test('atención (comparación N4): sin caracteres dependientes de la fuente (l minúscula)', () => {
  const { CX } = fresh(); const g = CX.modules.attention.generators.compare;
  for (let seed = 1; seed <= 200; seed++) { const it = g.make(4, CX.rng(seed)); assert.ok(!/<td>[^<]*l[^<]*<\/td>/.test(it.stimulus), 'contiene l: ' + seed); }
});

test('desarrollos de cubo: comprobación geométrica independiente (vértices compartidos coinciden en 3D)', () => {
  // Cada celda (x, y) del desarrollo se convierte en una cara con centro n/2 y ejes u (dirección +x) y v (dirección +y).
  // Sus esquinas de rejilla (x±½, y±½) van a n/2 ± u/2 ± v/2. Si el plegado es correcto, todo vértice de la rejilla
  // compartido por varias celdas cae en el mismo punto 3D, y en total hay exactamente las 8 esquinas del cubo.
  const { CX } = fresh(); const { foldNet, NETS } = CX.spatial3d;
  const key = (v) => v.map((x) => Math.round(x * 2) / 2 + 0).join(',');
  for (const net of NETS) {
    const frames = foldNet(net); const vertex = new Map(); const corners = new Set();
    net.forEach((c, i) => {
      const f = frames[i];
      for (const a of [-1, 1]) for (const b of [-1, 1]) {
        const p3 = [0, 1, 2].map((k) => f.n[k] / 2 + a * f.u[k] / 2 + b * f.v[k] / 2);
        const gk = (2 * c[0] + a) + ':' + (2 * c[1] + b);
        if (vertex.has(gk)) assert.equal(vertex.get(gk), key(p3), `desarrollo ${JSON.stringify(net)}: vértice ${gk} no coincide`);
        else vertex.set(gk, key(p3));
        corners.add(key(p3));
        assert.ok(p3.every((x) => Math.abs(Math.abs(x) - 0.5) < 1e-9), 'esquina fuera del cubo');
      }
    });
    assert.equal(corners.size, 8, 'ocho esquinas'); assert.equal(new Set(frames.map((f) => key(f.n))).size, 6, 'seis caras distintas');
  }
});

test('cubos desde desarrollo (N3-N4): verificación independiente leyendo los SVG — exactamente una opción obtenible', () => {
  // Se lee del SVG del desarrollo la posición y etiqueta de cada casilla, y de cada opción la etiqueta y orientación de
  // las tres caras visibles (+x, +y, +z). Se pliega el desarrollo y se prueban las 24 rotaciones propias (generadas
  // aquí como matrices de permutación con signo y determinante +1, sin usar las del generador).
  const { CX } = fresh(); const S = CX.svg; const { foldNet } = CX.spatial3d; const g = CX.modules.spatial3d.generators.netCube;
  const SYMS = { dot: '<circle cx="0" cy="0" r="0.26" fill=', ring: 'fill="none" stroke=', sq: '<rect x="-0.22"', cross: 'rotate(45)', plus: '<path d="M-0.08', four: '<g fill=' };
  const labelOf = (inner) => { const t = inner.match(/<text[^>]*>([^<]+)<\/text>/); if (t) return t[1]; for (const k of ['cross', 'ring', 'dot', 'sq', 'plus', 'four']) if (inner.includes(SYMS[k])) return k; return '?'; };
  const rots = []; const perms = [[0, 1, 2], [0, 2, 1], [1, 0, 2], [1, 2, 0], [2, 0, 1], [2, 1, 0]];
  for (const p of perms) for (let sgn = 0; sgn < 8; sgn++) {
    const M = [0, 1, 2].map((r) => [0, 1, 2].map((c) => (c === p[r] ? ((sgn >> r) & 1 ? -1 : 1) : 0)));
    const det = M[0][0] * (M[1][1] * M[2][2] - M[1][2] * M[2][1]) - M[0][1] * (M[1][0] * M[2][2] - M[1][2] * M[2][0]) + M[0][2] * (M[1][0] * M[2][1] - M[1][1] * M[2][0]);
    if (det === 1) rots.push(M);
  }
  assert.equal(rots.length, 24);
  const mul = (M, v) => M.map((row) => row[0] * v[0] + row[1] * v[1] + row[2] * v[2]);
  const k3 = (v) => v.map((x) => x + 0).join(',');
  let items = 0;
  for (const L of [3, 4]) for (let seed = 1; seed <= 150; seed++) {
    const it = g.make(L, CX.rng(seed)); if (!it) continue; items++;
    const asym = L === 4;
    // desarrollo
    const cellSize = +it.stimulus.match(/<rect x="[^"]+" y="[^"]+" width="([^"]+)"/)[1];
    const rects = [...it.stimulus.matchAll(/<rect x="([^"]+)" y="([^"]+)" width="[^"]+" height="[^"]+" fill="#1a2140"[^>]*\/><g transform="translate\([^)]*\) scale\([^)]*\)">(.*?)<\/g>(?=<rect|<\/svg>)/g)];
    assert.equal(rects.length, 6, 'seis casillas en el desarrollo');
    const x0 = Math.min(...rects.map((m) => +m[1])), y0 = Math.min(...rects.map((m) => +m[2]));
    const cells = rects.map((m) => [Math.round((+m[1] - x0) / cellSize), Math.round((+m[2] - y0) / cellSize)]);
    const labels = rects.map((m) => labelOf(m[3]));
    const frames = foldNet(cells);
    // vistas obtenibles
    const valid = new Set(rots.map((R) => [[1, 0, 0], [0, 1, 0], [0, 0, 1]].map((t) => {
      const i = frames.findIndex((f) => k3(mul(R, f.n)) === k3(t));
      return labels[i] + (asym ? '@' + k3(mul(R, frames[i].u)) : '');
    }).join('|')));
    // opciones
    const sc = 150 * 0.36; const normals = [[1, 0, 0], [0, 1, 0], [0, 0, 1]];
    const readOpt = (html) => [...html.matchAll(/<g transform="matrix\(([^)]+)\)">(.*?)<\/g>(?=<polygon|<\/svg>)/g)].map((m, k) => {
      const [a, b] = m[1].split(' ').map(Number);
      const cand = [0, 1, 2].filter((i) => normals[k][i] === 0).flatMap((i) => [1, -1].map((sg) => { const e = [0, 0, 0]; e[i] = sg; return e; }));
      const U = cand.find((e) => { const q = S.iso.project(e, sc); return Math.abs(q[0] - a) < 0.01 && Math.abs(q[1] - b) < 0.01; });
      assert.ok(U, 'orientación legible');
      return labelOf(m[2]) + (asym ? '@' + k3(U) : '');
    }).join('|');
    const keys = it.options.map(readOpt);
    keys.forEach((kk) => assert.equal(kk.split('|').length, 3));
    const ok = keys.map((kk) => valid.has(kk));
    assert.equal(ok.filter(Boolean).length, 1, `N${L} semilla ${seed}: opciones obtenibles ${ok}`);
    assert.ok(ok[it.answer], `N${L} semilla ${seed}: la clave no es la opción obtenible`);
  }
  assert.ok(items > 200, 'ítems comprobados: ' + items);
});

test('espacial 2D (rotación y simetría): verificación independiente leyendo los SVG — una sola opción válida', () => {
  const { CX } = fresh(); const g = CX.modules.spatial2d.generators;
  // Rotación: celdas de cada dibujo (antes de su rotate()), comparadas por clases de giro de 90° calculadas aquí.
  const cellsOf = (svg) => { const r = [...svg.matchAll(/<rect x="([-\d.]+)" y="([-\d.]+)" width="([\d.]+)"/g)].map((m) => [+m[1], +m[2], +m[3]]); const u = r[0][2]; const x0 = Math.min(...r.map((q) => q[0])), y0 = Math.min(...r.map((q) => q[1])); return r.map((q) => [Math.round((q[0] - x0) / u), Math.round((q[1] - y0) / u)]); };
  const norm = (c) => { const mx = Math.min(...c.map((p) => p[0])), my = Math.min(...c.map((p) => p[1])); return c.map(([x, y]) => [x - mx, y - my]).sort((a, b) => a[0] - b[0] || a[1] - b[1]).map((p) => p.join(':')).join(' '); };
  const rotClass = (c) => { const out = new Set(); let q = c; for (let k = 0; k < 4; k++) { out.add(norm(q)); q = q.map(([x, y]) => [-y, x]); } return out; };
  let nRot = 0;
  for (const L of g.rotation.levels) for (let seed = 1; seed <= 120; seed++) {
    const it = g.rotation.make(L, CX.rng(seed)); if (!it) continue; nRot++;
    const model = rotClass(cellsOf(it.stimulus));
    const ok = it.options.map((o) => model.has(norm(cellsOf(o))));
    assert.equal(ok.filter(Boolean).length, 1, `rotación N${L} s${seed}: ${ok}`); assert.ok(ok[it.answer]);
  }
  // Simetría: casillas rellenas; válida = contiene la mitad dada, no añade casillas en ella y es simétrica respecto al eje.
  const EMPTY = 'rgba(255,255,255,0.04)';
  const filled = (svg) => [...svg.matchAll(/<rect [^>]*fill="([^"]+)"/g)].map((m, i) => (m[1] !== EMPTY ? i : -1)).filter((i) => i >= 0);
  let nSym = 0;
  for (const L of g.symmetry.levels) for (let seed = 1; seed <= 150; seed++) {
    const it = g.symmetry.make(L, CX.rng(seed)); if (!it) continue; nSym++;
    const axis = /x1="0" y1="0" x2="(\d+)" y2="\1"/.test(it.stimulus) ? 'd' : /y1="0" x2="[\d.]+" y2="\d+"/.test(it.stimulus) && /x1="([\d.]+)" y1="0" x2="\1"/.test(it.stimulus) ? 'v' : 'h';
    const given = filled(it.stimulus); const N = Math.round(Math.sqrt((it.stimulus.match(/<rect /g) || []).length));
    const refl = (i) => { const r = Math.floor(i / N), c = i % N; return axis === 'v' ? r * N + (N - 1 - c) : axis === 'h' ? (N - 1 - r) * N + c : c * N + r; };
    const valid = it.options.map((o) => { const f = new Set(filled(o)); const sym = [...f].every((i) => f.has(refl(i))); const keeps = given.every((i) => f.has(i)); const minimal = [...f].every((i) => given.includes(i) || given.includes(refl(i))); return sym && keeps && minimal; });
    assert.equal(valid.filter(Boolean).length, 1, `simetría N${L} s${seed} eje ${axis}: ${valid}`); assert.ok(valid[it.answer]);
  }
  assert.ok(nRot > 300 && nSym > 300, `${nRot} rotaciones, ${nSym} simetrías`);
});
