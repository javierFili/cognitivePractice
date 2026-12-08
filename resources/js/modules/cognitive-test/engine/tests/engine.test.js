'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
// Los objetos creados dentro del contexto vm tienen otros prototipos: se comparan por su forma JSON.
const same = (a, b, msg) => assert.equal(JSON.stringify(a), JSON.stringify(b), msg);
const { load } = require('./_load.js');
const CX = load();
const E = CX.engine, SC = CX.scoring;

function answerFor(it, ok) {
  if (it.type === 'choice') return ok ? it.answer : (it.answer + 1) % it.options.length;
  if (it.type === 'grid') return ok ? it.answer.slice() : [(it.answer[0] + 1) % (it.grid.rows * it.grid.cols)];
  return ok ? String(it.answer) : '987654';
}

test('escalera adaptativa: sube tras 2 aciertos, baja tras 2 errores, límites 1-4', () => {
  const s = E.createSession({ seed: 7, modules: ['logical'] }); E.startModule(s, 'logical');
  const pattern = [1, 1, 1, 1, 0, 0, 1, 0]; const levels = [];
  for (const ok of pattern) { const it = E.currentItem(s, 'logical'); levels.push(s.modules.logical.pending.level); E.submit(s, 'logical', { value: answerFor(it, ok), rt: 30000 }); }
  same(levels, [1, 1, 2, 2, 3, 3, 2, 2]);
  assert.equal(s.modules.logical.status, 'closed');
});

test('nunca baja de 1 ni sube de 4', () => {
  const s = E.createSession({ seed: 3, modules: ['abstract', 'spatial2d'] });
  E.startModule(s, 'abstract'); for (let i = 0; i < 8; i++) { const it = E.currentItem(s, 'abstract'); assert.ok(s.modules.abstract.level >= 1); E.submit(s, 'abstract', { value: answerFor(it, false), rt: 1000 }); }
  assert.ok(s.modules.abstract.records.every((r) => r.level === 1));
  E.startModule(s, 'spatial2d'); for (let i = 0; i < 8; i++) { const it = E.currentItem(s, 'spatial2d'); E.submit(s, 'spatial2d', { value: answerFor(it, true), rt: 1000 }); }
  same(s.modules.spatial2d.records.map((r) => r.level), [1, 1, 2, 2, 3, 3, 4, 4]);
});

test('no se repiten ítems ni estímulos dentro de una sesión', () => {
  for (const seed of [1, 2, 3, 4, 5]) {
    const s = E.createSession({ seed });
    for (const id of s.moduleIds) {
      if (CX.modules[id].kind !== 'adaptive') continue;
      E.startModule(s, id); let it;
      while ((it = E.currentItem(s, id))) E.submit(s, id, { value: answerFor(it, seed % 2 === 0), rt: 5000 });
      const m = s.modules[id];
      assert.equal(new Set(m.usedIds).size, m.usedIds.length, id + ' ids repetidos');
      assert.equal(new Set(m.usedSigs).size, m.usedSigs.length, id + ' estímulos repetidos');
    }
  }
});

test('bloque cerrado: no admite más respuestas', () => {
  const s = E.createSession({ seed: 9, modules: ['verbal'] }); E.startModule(s, 'verbal');
  let it; while ((it = E.currentItem(s, 'verbal'))) E.submit(s, 'verbal', { value: 0, rt: 2000 });
  assert.equal(s.modules.verbal.status, 'closed');
  assert.throws(() => E.submit(s, 'verbal', { value: 0 }));
  assert.throws(() => E.startModule(s, 'verbal'));
  assert.ok(Object.isFrozen(s.modules.verbal.records));
});

test('reanudación: tras serializar, se reconstruye exactamente el mismo ítem pendiente', () => {
  const s = E.createSession({ seed: 11, modules: ['spatial3d', 'mathematical'] });
  for (const id of s.moduleIds) {
    E.startModule(s, id);
    for (let k = 0; k < 3; k++) {
      const it = E.currentItem(s, id);
      const copy = JSON.parse(JSON.stringify(s)); copy.id = 'otra-' + k + id; // fuerza reconstrucción sin caché
      const it2 = E.currentItem(copy, id);
      assert.equal(JSON.stringify(it2.options || it2.answer), JSON.stringify(it.options || it.answer));
      assert.equal(it2.answer.toString(), it.answer.toString());
      E.submit(s, id, { value: answerFor(it, true), rt: 4000 });
    }
  }
});

test('reanudación de un ítem de memoria ya visto: se sustituye por otro equivalente', () => {
  const s = E.createSession({ seed: 13, modules: ['workingMemory'] }); E.startModule(s, 'workingMemory');
  const it = E.currentItem(s, 'workingMemory'); const lvl = s.modules.workingMemory.pending.level;
  E.markPreviewStarted(s, 'workingMemory');
  const copy = JSON.parse(JSON.stringify(s)); copy.id = 'x';
  assert.equal(E.resume(copy, 'workingMemory'), 'rerolled');
  const it2 = E.currentItem(copy, 'workingMemory');
  assert.notEqual(it2.signature, it.signature);
  assert.equal(copy.modules.workingMemory.pending.level, lvl);
});

test('formas paralelas: la 1.ª sesión usa A y la siguiente a una A usa B (ítems de banco)', () => {
  const a = E.createSession({ seed: 1, history: [] }); const b = E.createSession({ seed: 1, history: [{ id: 'h1', seq: 1, form: 'A', createdAt: 1 }] });
  assert.equal(a.form, 'A'); assert.equal(b.form, 'B');
  E.startModule(b, 'critical'); let it; const forms = [];
  while ((it = E.currentItem(b, 'critical'))) { forms.push(CX.banks.critical.find((x) => x.id === it.id).form); E.submit(b, 'critical', { value: 0, rt: 3000 }); }
  assert.ok(forms.every((f) => f === 'B'), 'con 12 ítems B disponibles nunca debe recurrir a la forma A: ' + forms.join());
});

test('el tiempo no penaliza fuera de velocidad: misma corrección con TR distintos', () => {
  const s1 = E.createSession({ seed: 21, modules: ['logical'] }), s2 = E.createSession({ seed: 21, modules: ['logical'] });
  [s1, s2].forEach((s, k) => { E.startModule(s, 'logical'); let it; let i = 0; while ((it = E.currentItem(s, 'logical'))) E.submit(s, 'logical', { value: answerFor(it, i++ % 3 !== 0), rt: k ? 100000 : 30000 }); });
  assert.equal(s1.modules.logical.summary.score, s2.modules.logical.summary.score);
});

test('sesión completa: finaliza, analiza, genera plan de 30/60/90 días y compara', () => {
  const run = (seed, p, hist) => {
    const s = E.createSession({ seed, history: hist, profile: { language: 'español', experience: 'alguna' } });
    for (const id of s.moduleIds) {
      const def = CX.modules[id]; E.startModule(s, id);
      if (def.kind === 'adaptive') { let it; let i = 0; while ((it = E.currentItem(s, id))) E.submit(s, id, { value: answerFor(it, (i++ * 7 + seed) % 10 < p * 10), rt: 8000 }); }
      else if (def.kind === 'trials') E.trialBlocks(s, id).forEach((b, i) => E.submitTrialBlock(s, id, i, b.trials.map((t, j) => ({ correct: j % 10 < p * 10, rt: 700 + j * 10, timedOut: false }))));
      else s.modules[id].tasks.forEach((t, i) => E.submitCreativityTask(s, id, i, ['usarlo para construir un muro', 'como pisapapeles de oficina', 'pintarlo para decorar'], 180000));
    }
    return E.finalize(s);
  };
  const s1 = run(5, 0.5, []); const s2 = run(6, 0.8, [s1]);
  for (const s of [s1, s2]) {
    assert.ok(s.results.global.complete); assert.equal(s.results.global.n, 12);
    assert.ok(s.results.global.value >= 0 && s.results.global.value <= 100);
    assert.equal(s.results.modules.creativity.score, null, 'creatividad fuera del índice');
    const plan = CX.training.build(s); same(plan.plans.map((p) => p.days), [30, 60, 90]);
    plan.plans.forEach((p) => p.items.forEach((it) => { for (const k of ['skill', 'exercises', 'frequency', 'duration', 'objective', 'indicator']) assert.ok(it[k], k); }));
  }
  assert.equal(s2.form, 'B');
  const c = CX.analytics.compare(s1, s2);
  assert.equal(c.deltas.length, 12); assert.ok(c.globalAfter > c.globalBefore);
});
