'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
// Los objetos creados dentro del contexto vm tienen otros prototipos: se comparan por su forma JSON.
const same = (a, b, msg) => assert.equal(JSON.stringify(a), JSON.stringify(b), msg);
const { load } = require('./_load.js');
const CX = load();
const ST = CX.storage, E = CX.engine;

test('guardar y recuperar la sesión activa y el historial', () => {
  const s = E.createSession({ seed: 1, modules: ['logical'] });
  E.startModule(s, 'logical'); E.currentItem(s, 'logical');
  assert.ok(ST.saveActive(s)); const back = ST.loadActive();
  assert.equal(back.id, s.id); same(back.modules.logical.pending.ref, s.modules.logical.pending.ref);
  ST.clearActive(); assert.equal(ST.loadActive(), null);
});

test('exportar / importar JSON: ida y vuelta, duplicados omitidos, archivo inválido rechazado', () => {
  ST.saveHistory([]);
  const s = E.createSession({ seed: 2, modules: ['verbal'] }); E.startModule(s, 'verbal');
  let it; while ((it = E.currentItem(s, 'verbal'))) E.submit(s, 'verbal', { value: 0, rt: 1000 });
  E.finalize(s); ST.addToHistory(s);
  const dump = JSON.parse(JSON.stringify(ST.exportData()));
  assert.equal(dump.format, 'cognitivex-export'); assert.equal(dump.history.length, 1);
  ST.saveHistory([]);
  same(ST.importData(dump), { added: 1, skipped: 0, errors: [] });
  assert.equal(ST.importData(dump).skipped, 1);
  assert.equal(ST.loadHistory().length, 1);
  assert.ok(ST.importData({ foo: 1 }).errors.length);
  assert.ok(ST.importData({ format: 'cognitivex-export', history: [{ id: 3 }] }).errors.length);
  // la revisión se puede reconstruir desde los datos importados
  const imp = ST.loadHistory()[0];
  imp.modules.verbal.records.forEach((r) => assert.ok(CX.modules.verbal.rebuild(r.ref)));
});
