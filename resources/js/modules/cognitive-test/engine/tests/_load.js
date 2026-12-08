/* Carga los scripts clásicos de la app en un contexto aislado de Node (sin DOM) para las pruebas. */
'use strict';
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const ROOT = path.join(__dirname, '..');
// Mismo orden que index.html (sin los scripts de interfaz que dependen del DOM).
const CORE = [
  'assets/js/core.js', 'assets/js/render/svg.js', 'assets/js/assessments/_base.js',
  'assets/js/banks/logical.bank.js', 'assets/js/banks/mathematical.bank.js', 'assets/js/banks/verbal.bank.js',
  'assets/js/banks/critical.bank.js', 'assets/js/banks/computational.bank.js',
  'assets/js/assessments/logical.js', 'assets/js/assessments/abstract.js', 'assets/js/assessments/mathematical.js',
  'assets/js/assessments/verbal.js', 'assets/js/assessments/spatial2d.js', 'assets/js/assessments/spatial3d.js',
  'assets/js/assessments/memory.js', 'assets/js/assessments/visualmemory.js', 'assets/js/assessments/attention.js',
  'assets/js/assessments/processing.js', 'assets/js/assessments/critical.js', 'assets/js/assessments/computational.js',
  'assets/js/assessments/creativity.js',
  'assets/js/scoring.js', 'assets/js/state.js', 'assets/js/analytics.js', 'assets/js/training.js', 'assets/js/storage.js',
];
/** Almacén falso compatible con la API de localStorage. failKeys: claves cuya escritura lanza QuotaExceededError. */
function fakeStorage(init, failKeys) {
  const data = Object.assign({}, init || {});
  const fail = failKeys || new Set();
  return {
    data, fail,
    getItem: (k) => (Object.prototype.hasOwnProperty.call(data, k) ? data[k] : null),
    setItem: (k, v) => { if (fail.has(k) || fail.has('*')) { const e = new Error('quota'); e.name = 'QuotaExceededError'; throw e; } data[k] = String(v); },
    removeItem: (k) => { delete data[k]; },
    key: (i) => Object.keys(data)[i] || null,
    get length() { return Object.keys(data).length; },
  };
}
function load(files, extra) {
  const ctx = { console, Math, Date, JSON, Set, Map, Array, Object, String, Number, Uint32Array, Error, parseFloat, parseInt, isNaN };
  if (extra) Object.assign(ctx, extra);
  ctx.globalThis = ctx;
  vm.createContext(ctx);
  for (const f of (files || CORE)) {
    const p = path.join(ROOT, f);
    if (!fs.existsSync(p)) continue;
    vm.runInContext(fs.readFileSync(p, 'utf8'), ctx, { filename: f });
  }
  return ctx.CX;
}
module.exports = { load, fakeStorage, ROOT, CORE };
