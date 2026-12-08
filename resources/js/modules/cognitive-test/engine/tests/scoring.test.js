'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
// Los objetos creados dentro del contexto vm tienen otros prototipos: se comparan por su forma JSON.
const same = (a, b, msg) => assert.equal(JSON.stringify(a), JSON.stringify(b), msg);
const { load } = require('./_load.js');
const CX = load();
const SC = CX.scoring, U = CX.util;

test('parseNumber: decimales con coma/punto, fracciones, negativos, inválidos', () => {
  assert.equal(U.parseNumber('3,5'), 3.5); assert.equal(U.parseNumber(' 3/8 '), 0.375); assert.equal(U.parseNumber('-4'), -4);
  assert.ok(isNaN(U.parseNumber('abc'))); assert.ok(isNaN(U.parseNumber('1/0'))); assert.ok(isNaN(U.parseNumber('')));
});

test('corrección por tipo de ítem', () => {
  assert.ok(SC.scoreResponse({ type: 'choice', answer: 2, options: [1, 2, 3, 4] }, { value: 2 }).correct);
  assert.ok(!SC.scoreResponse({ type: 'choice', answer: 2, options: [1, 2, 3, 4] }, { value: 1 }).correct);
  const p = { type: 'numeric', answer: 13 / 28, tolerance: 0.001 };
  assert.ok(SC.scoreResponse(p, { value: '13/28' }).correct); assert.ok(SC.scoreResponse(p, { value: '0,464' }).correct); assert.ok(!SC.scoreResponse(p, { value: '0.47' }).correct);
  const seq = { type: 'sequence', answer: '58273' };
  assert.ok(SC.scoreResponse(seq, { value: '5 8 2-7 3' }).correct);
  const pr = SC.scoreResponse(seq, { value: '58237' }); assert.ok(!pr.correct); assert.equal(pr.partial, 0.6);
  const g = { type: 'grid', answer: [1, 5, 9], grid: { mode: 'multi', rows: 4, cols: 4 } };
  assert.ok(SC.scoreResponse(g, { value: [9, 1, 5] }).correct);
  const gp = SC.scoreResponse(g, { value: [1, 5, 2] }); assert.ok(!gp.correct); same(gp.detail, { hits: 2, falseAlarms: 1, targets: 3 });
  const go = { type: 'grid', answer: [3, 1, 2], grid: { mode: 'ordered', rows: 4, cols: 4 } };
  assert.ok(SC.scoreResponse(go, { value: [3, 1, 2] }).correct); assert.ok(!SC.scoreResponse(go, { value: [1, 3, 2] }).correct);
  assert.ok(SC.scoreResponse(g, { value: [] }).omitted); assert.ok(SC.scoreResponse(p, { value: '', omitted: true }).omitted);
});

test('clasificación de errores con criterios observables', () => {
  const it = { type: 'choice', answer: 0, options: ['a', 'b', 'c', 'd'], distractorErrors: { 1: 'calculo', 2: 'atencion', 3: 'conceptual' }, timeRec: 60 };
  const cl = (resp) => SC.classifyError(it, resp, SC.scoreResponse(it, resp));
  assert.equal(cl({ value: 1, rt: 40000 }).type, 'calculo');
  assert.equal(cl({ value: 3, rt: 40000 }).type, 'conceptual');
  const pre = cl({ value: 2, rt: 5000 }); assert.equal(pre.type, 'precipitacion'); assert.equal(pre.secondary, 'atencion');
  assert.equal(cl({ value: null, timedOut: true, rt: 120000 }).type, 'tiempo');
  assert.equal(cl({ value: null, omitted: true, rt: 3000 }).type, 'omision');
  assert.equal(cl({ value: 0, rt: 1000 }), null);
  const seq = { type: 'sequence', answer: '123456', defaultError: 'memoria', timeRec: 20, preview: {} };
  assert.equal(SC.classifyError(seq, { value: '123465', rt: 1000 }, SC.scoreResponse(seq, { value: '123465' })).type, 'incompleta');
  assert.equal(SC.classifyError(seq, { value: '9', rt: 1000 }, SC.scoreResponse(seq, { value: '9' })).type, 'memoria', 'sin precipitación en ítems con presentación');
  const num = { type: 'numeric', answer: 5, defaultError: 'calculo', timeRec: 60 };
  assert.equal(SC.classifyError(num, { value: 'cinco', rt: 30000 }, SC.scoreResponse(num, { value: 'cinco' })).type, 'interpretacion');
});

test('EAP: monotonía, simetría y límites', () => {
  const mk = (levels, oks, guess = 0) => levels.map((l, i) => ({ level: l, correct: !!oks[i], guess }));
  const all = SC.estimateTheta(mk([1, 1, 2, 2, 3, 3, 4, 4], [1, 1, 1, 1, 1, 1, 1, 1]));
  const none = SC.estimateTheta(mk([1, 1, 1, 1, 1, 1, 1, 1], [0, 0, 0, 0, 0, 0, 0, 0]));
  const mid = SC.estimateTheta(mk([1, 1, 2, 2, 3, 3, 2, 2], [1, 1, 1, 1, 0, 0, 1, 0]));
  assert.ok(all.theta > mid.theta && mid.theta > none.theta);
  assert.ok(SC.thetaToScore(all.theta) >= 90, 'rendimiento perfecto (abierta) ≥ 90: ' + SC.thetaToScore(all.theta));
  assert.ok(SC.thetaToScore(none.theta) <= 10);
  // el azar en opción múltiple reduce la información de un acierto
  const ch = SC.estimateTheta(mk([1, 1, 2, 2, 3, 3, 4, 4], [1, 1, 1, 1, 1, 1, 1, 1], 0.25));
  assert.ok(ch.theta < all.theta);
  // simetría del modelo sin azar alrededor de 0 con dificultades simétricas
  const a = SC.estimateTheta(mk([2, 3], [1, 0])), b = SC.estimateTheta(mk([2, 3], [0, 1]));
  assert.ok(Math.abs(a.theta - b.theta) < 1e-9);
  assert.ok(Math.abs(SC.estimateTheta([]).theta) < 1e-9);
  assert.equal(SC.thetaToScore(-10), 0); assert.equal(SC.thetaToScore(10), 100);
});

test('resumen de módulo: conteos, nivel máximo, punto de quiebre e inversiones', () => {
  const recs = [
    { level: 1, correct: true, rt: 10000, timeRec: 60 }, { level: 1, correct: false, rt: 5000, timeRec: 60, error: { type: 'atencion' } },
    { level: 2, correct: true, rt: 20000, timeRec: 60 }, { level: 3, correct: true, rt: 30000, timeRec: 90 },
    { level: 3, correct: false, omitted: true, rt: 1000, timeRec: 90, error: { type: 'omision' } }, { level: 3, correct: false, timedOut: true, omitted: true, rt: 180000, timeRec: 90, error: { type: 'tiempo' } },
  ];
  const m = SC.moduleSummary(recs);
  assert.equal(m.n, 6); assert.equal(m.correct, 3); assert.equal(m.omitted, 1); assert.equal(m.timeouts, 1); assert.equal(m.errors, 1);
  assert.equal(m.maxLevelCorrect, 3); assert.equal(m.breakLevel, 3); assert.equal(m.inversions, 1);
  assert.equal(m.raw, 1 + 2 + 3); assert.equal(m.rawMax, 1 + 1 + 2 + 3 + 3 + 3);
  same(m.errorTypes, { atencion: 1, omision: 1, tiempo: 1 });
});

test('velocidad de procesamiento: precisión corregida por azar y velocidad por anclas', () => {
  const block = (accN, rt) => ({ level: 1, title: 't', anchors: [500, 1500], results: Array.from({ length: 16 }, (_, i) => ({ correct: i < accN, rt, timedOut: false })) });
  const perfectFast = SC.processingSummary([block(16, 500)]); assert.equal(perfectFast.score, 100);
  const chance = SC.processingSummary([block(8, 500)]); assert.equal(chance.score, 0, 'acertar al 50 % = azar = 0');
  const slow = SC.processingSummary([block(16, 1500)]); assert.equal(slow.score, 50);
  const mid = SC.processingSummary([block(16, 1000)]); assert.equal(mid.score, 75);
  assert.equal(mid.speedIndex, 50); assert.equal(mid.accuracyIndex, 100);
});

test('índice global = media de módulos incluidos; creatividad excluida', () => {
  const g = SC.globalIndex({ logical: { score: 40 }, abstract: { score: 60 }, creativity: { score: 100 } });
  assert.equal(g.value, 50); assert.equal(g.n, 2); assert.ok(!g.complete);
  assert.equal(SC.globalIndex({}).value, null);
  assert.equal(SC.band(10).key, 'muy-bajo'); assert.equal(SC.band(80).key, 'muy-alto');
});

test('creatividad: fluidez, duplicados, flexibilidad y originalidad', () => {
  const def = CX.modules.creativity; const task = def.TASKS.A[0];
  const r = def.scoreTask(task, ['construir una pared', 'construir una pared', 'x', 'usarlo como instrumento de percusión', 'molde para hacer galletas en el horno', '']);
  assert.equal(r.total, 5); assert.equal(r.fluency, 3);
  assert.equal(r.details.find((d) => d.text === 'x').status, 'demasiado-breve');
  assert.ok(r.flexibility >= 3); assert.equal(r.originality, 2);
});

test('parseNumber: signo menos tipográfico y unidades finales', () => {
  assert.equal(U.parseNumber('−4'), -4); assert.equal(U.parseNumber('-4 %'), -4); assert.equal(U.parseNumber('12 €'), 12);
  assert.equal(U.parseNumber('60 km'), 60); assert.equal(U.parseNumber('13,75 L'), 13.75); assert.equal(U.parseNumber('+3'), 3);
  assert.ok(isNaN(U.parseNumber('km')));
});
