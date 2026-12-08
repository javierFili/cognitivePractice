/* COGNITIVE X — núcleo: espacio de nombres, utilidades, RNG con semilla y registro de módulos.
 * Scripts clásicos (no ES modules) para que la app funcione abriendo index.html con file://. */
(function (root) {
  'use strict';
  const CX = root.CX || (root.CX = {});
  CX.VERSION = '1.1.0'; // 1.1.0: correcciones de la auditoría 2026-12 (escala de puntuación v2, almacenamiento seguro, interrupciones)
  CX.banks = CX.banks || {};
  CX.modules = CX.modules || {};
  CX.moduleOrder = CX.moduleOrder || [];

  /* ---------- RNG determinista (mulberry32) ---------- */
  function mulberry32(seed) {
    let a = seed >>> 0;
    return function () {
      a = (a + 0x6D2B79F5) >>> 0;
      let t = a;
      t = Math.imul(t ^ (t >>> 15), t | 1);
      t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }
  function hashString(s) {
    let h = 2166136261 >>> 0;
    for (let i = 0; i < s.length; i++) { h ^= s.charCodeAt(i); h = Math.imul(h, 16777619); }
    return h >>> 0;
  }
  function makeRng(seed) {
    const r = mulberry32(typeof seed === 'string' ? hashString(seed) : seed);
    const api = {
      next: r,
      int(min, max) { return min + Math.floor(r() * (max - min + 1)); },
      pick(arr) { return arr[Math.floor(r() * arr.length)]; },
      shuffle(arr) {
        const a = arr.slice();
        for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(r() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; }
        return a;
      },
      sample(arr, k) { return api.shuffle(arr).slice(0, k); },
      chance(p) { return r() < p; },
    };
    return api;
  }
  CX.rng = makeRng;
  CX.hashString = hashString;
  CX.newSeed = function () {
    if (root.crypto && root.crypto.getRandomValues) { const a = new Uint32Array(1); root.crypto.getRandomValues(a); return a[0]; }
    return Math.floor(Math.random() * 4294967296);
  };

  /* ---------- Utilidades ---------- */
  const U = CX.util = {};
  U.escape = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  U.clamp = (x, a, b) => Math.max(a, Math.min(b, x));
  U.round = (x, d = 0) => { const k = Math.pow(10, d); return Math.round(x * k) / k; };
  U.sum = (a) => a.reduce((s, x) => s + x, 0);
  U.mean = (a) => (a.length ? U.sum(a) / a.length : null);
  U.median = (a) => {
    if (!a.length) return null;
    const s = a.slice().sort((x, y) => x - y); const m = s.length >> 1;
    return s.length % 2 ? s[m] : (s[m - 1] + s[m]) / 2;
  };
  U.sd = (a) => {
    if (a.length < 2) return null;
    const m = U.mean(a); return Math.sqrt(U.sum(a.map((x) => (x - m) * (x - m))) / (a.length - 1));
  };
  U.range = (n) => Array.from({ length: n }, (_, i) => i);
  U.uid = () => Date.now().toString(36) + '-' + CX.newSeed().toString(36);
  /** Normaliza texto: minúsculas, sin tildes, espacios colapsados. */
  U.normText = (s) => String(s == null ? '' : s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ').trim();
  /** Normaliza secuencias: elimina separadores, mayúsculas. "3, 8 - 1" -> "381" */
  U.normSeq = (s) => String(s == null ? '' : s).toUpperCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^0-9A-Z]/g, '');
  /** Interpreta números escritos por el usuario: "3/8", "0,375", "-2", "1 1/2" no. Devuelve NaN si no es válido. */
  U.parseNumber = (s) => {
    if (typeof s === 'number') return s;
    let t = String(s == null ? '' : s).trim().replace(/[\u2212\u2013\u2014]/g, '-');
    t = t.replace(/\s*(%|€|\$|°|[a-zA-ZáéíóúñÁÉÍÓÚÑ]+\.?)$/, ''); // unidad final opcional: "12 €", "-4 %", "60 km"
    t = t.replace(/\s+/g, '').replace(/^\+/, '').replace(',', '.');
    if (!t) return NaN;
    const frac = /^(-?\d+(?:\.\d+)?)\/(-?\d+(?:\.\d+)?)$/.exec(t);
    if (frac) { const d = parseFloat(frac[2]); return d === 0 ? NaN : parseFloat(frac[1]) / d; }
    if (!/^-?\d*\.?\d+$/.test(t)) return NaN;
    return parseFloat(t);
  };
  U.fmtTime = (ms) => {
    if (ms == null || isNaN(ms)) return '—';
    const s = Math.round(ms / 1000);
    if (s < 60) return s + ' s';
    const m = Math.floor(s / 60), r = s % 60;
    if (m < 60) return m + ' min ' + (r ? r + ' s' : '');
    return Math.floor(m / 60) + ' h ' + (m % 60) + ' min';
  };
  U.fmtPct = (x) => (x == null || isNaN(x) ? '—' : Math.round(x * 100) + ' %');
  U.fmtDate = (ts) => {
    if (!ts) return '—';
    const d = new Date(ts);
    return d.toLocaleDateString('es', { year: 'numeric', month: 'short', day: 'numeric' }) + ' ' + d.toLocaleTimeString('es', { hour: '2-digit', minute: '2-digit' });
  };
  U.deepClone = (o) => JSON.parse(JSON.stringify(o));

  /* ---------- Registro de módulos ---------- */
  /**
   * Un módulo define:
   *  id, name, short, color, description, instructions (HTML), kind ('adaptive' | 'trials' | 'creativity'),
   *  itemsPerSession, includeInIndex, measuresSpeed,
   *  makeItem(ctx) -> item  (adaptive): ctx = { level, form, seed, usedIds, usedSigs, step }
   *  rebuild(ref) -> item   reconstruye un ítem a partir de su referencia guardada (para la revisión).
   */
  CX.registerModule = function (def) {
    CX.modules[def.id] = def;
    if (!CX.moduleOrder.includes(def.id)) CX.moduleOrder.push(def.id);
    return def;
  };

  /** Etiquetas de tipos de error (sección 10 de la especificación). */
  CX.ERROR_TYPES = {
    conceptual: { label: 'Error conceptual', desc: 'Se aplicó una regla o concepto incorrecto.' },
    calculo: { label: 'Error de cálculo', desc: 'El planteamiento era viable pero una operación falló.' },
    interpretacion: { label: 'Error de interpretación', desc: 'Se entendió mal lo que pedía el enunciado o un dato.' },
    atencion: { label: 'Error de atención', desc: 'Se pasó por alto un detalle visible (símbolo, orientación, palabra clave).' },
    precipitacion: { label: 'Error por precipitación', desc: 'Respuesta incorrecta emitida en menos del 25 % del tiempo recomendado.' },
    tiempo: { label: 'Error por falta de tiempo', desc: 'Se agotó el tiempo límite del ejercicio.' },
    razonamiento: { label: 'Error de razonamiento', desc: 'Inferencia inválida o cadena lógica incompleta.' },
    incompleta: { label: 'Respuesta incompleta', desc: 'Respuesta parcialmente correcta (p. ej. parte de una secuencia).' },
    omision: { label: 'Omisión', desc: 'El ejercicio se omitió voluntariamente.' },
    memoria: { label: 'Fallo de retención', desc: 'La información presentada no se recuperó correctamente.' },
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = CX;
})(typeof window !== 'undefined' ? window : globalThis);
