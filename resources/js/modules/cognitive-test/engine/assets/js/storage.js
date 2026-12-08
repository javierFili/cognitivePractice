/* COGNITIVE X — Persistencia en LocalStorage, exportación e importación JSON.
 *
 * Garantías (auditoría 2026-12):
 *  - Datos corruptos o de una versión más nueva: NUNCA se sobrescriben sin copia. Antes de escribir sobre una clave
 *    cuyo contenido no se pudo leer, se guarda el contenido original en una clave de respaldo; si el respaldo falla,
 *    la escritura se bloquea.
 *  - Las evaluaciones terminadas son inmutables: addToHistory no reemplaza una sesión existente con el mismo id.
 *  - Una evaluación solo se borra de la sesión activa cuando se ha comprobado que está guardada en el historial.
 *  - La importación valida cada sesión en profundidad y no renumera las sesiones existentes. */
(function (root) {
  'use strict';
  const CX = root.CX;
  const ST = CX.storage = {};
  ST.KEYS = { active: 'cognitivex.v1.active', history: 'cognitivex.v1.history', prefs: 'cognitivex.v1.prefs' };
  ST.BACKUP_PREFIX = 'cognitivex.backup.';

  // Almacenamiento en memoria si LocalStorage no está disponible (p. ej. navegación privada estricta o pruebas en Node)
  const mem = {};
  const memStore = { getItem: (k) => (k in mem ? mem[k] : null), setItem: (k, v) => { mem[k] = String(v); }, removeItem: (k) => { delete mem[k]; }, key: (i) => Object.keys(mem)[i] || null, get length() { return Object.keys(mem).length; } };
  const ls = (() => {
    try { const t = root.localStorage; const k = '__cx_test__'; t.setItem(k, '1'); t.removeItem(k); return t; }
    catch (e) { return null; }
  })();
  const store = ls || memStore;
  ST.persistent = !!ls;

  /** Problemas detectados al leer: { [clave]: { reason, backupKey, at, blocked } } */
  ST.problems = {};
  ST.lastError = null;

  const errMsg = (e) => (e && (e.name === 'QuotaExceededError' || e.code === 22) ? 'Espacio de almacenamiento local agotado. Exporta y elimina evaluaciones antiguas.' : String(e && e.message || e));

  /** Copia el contenido bruto de una clave problemática a una clave de respaldo (una sola vez por contenido). */
  function backupRaw(k, raw, reason) {
    if (ST.problems[k] && ST.problems[k].raw === raw) return ST.problems[k];
    // ¿ya existe un respaldo idéntico (de una carga anterior de la página)?
    const prev = ST.listBackups().find((b) => ST.readBackup(b) === raw);
    if (prev) return (ST.problems[k] = { reason, backupKey: prev, at: Date.now(), blocked: false, raw });
    const bk = ST.BACKUP_PREFIX + k.replace(/^cognitivex\./, '') + '.' + Date.now();
    const p = { reason, backupKey: bk, at: Date.now(), blocked: false, raw };
    try { store.setItem(bk, raw); }
    catch (e) { p.backupKey = null; p.blocked = true; ST.lastError = 'No se pudo respaldar el contenido dañado de ' + k + ': ' + errMsg(e); }
    ST.problems[k] = p;
    return p;
  }

  /** Lee y valida. validate(obj) → { ok, value, reason }. */
  function read(k, def, validate) {
    let raw;
    try { raw = store.getItem(k); } catch (e) { ST.lastError = errMsg(e); return def; }
    if (raw == null || raw === '') return def;
    let obj;
    try { obj = JSON.parse(raw); } catch (e) { backupRaw(k, raw, 'JSON no válido'); return def; }
    if (!validate) return obj;
    const v = validate(obj);
    if (!v.ok) { backupRaw(k, raw, v.reason); return v.value !== undefined ? v.value : def; }
    return v.value;
  }

  const write = (k, v) => {
    const p = ST.problems[k];
    if (p && p.blocked) { ST.lastError = 'Escritura bloqueada: el contenido anterior de esta clave estaba dañado y no se pudo respaldar. Exporta lo que puedas y libera espacio.'; return false; }
    try { store.setItem(k, JSON.stringify(v)); return true; }
    catch (e) { ST.lastError = errMsg(e); return false; }
  };

  /* ---------- Validación de esquema ---------- */
  const isObj = (x) => x && typeof x === 'object' && !Array.isArray(x);
  const finite = (x) => typeof x === 'number' && isFinite(x);
  /** Validación profunda de una sesión terminada. Devuelve null si es válida o el motivo del rechazo. */
  ST.validateSession = function (s) {
    if (!isObj(s)) return 'no es un objeto';
    if (typeof s.id !== 'string' || !s.id) return 'sin identificador';
    const maxSchema = CX.engine ? CX.engine.SCHEMA_VERSION : 1;
    if (s.schema != null && (!finite(s.schema) || s.schema > maxSchema)) return 'creada con una versión más nueva de la app (esquema ' + s.schema + ')';
    if (!finite(s.createdAt)) return 'fecha de creación no válida';
    if (s.form !== 'A' && s.form !== 'B') return 'forma no válida';
    if (!Array.isArray(s.moduleIds) || !s.moduleIds.length || !s.moduleIds.every((x) => typeof x === 'string')) return 'lista de módulos no válida';
    if (!isObj(s.modules)) return 'módulos no válidos';
    if (s.status !== 'finished') return 'la evaluación no está terminada';
    if (!isObj(s.results) || !isObj(s.results.modules) || !isObj(s.results.global)) return 'faltan los resultados';
    for (const id of s.moduleIds) {
      const m = s.modules[id];
      if (!isObj(m)) return 'falta el módulo ' + id;
      const r = s.results.modules[id];
      if (m.status !== 'closed') { if (r) return 'resultado de un módulo no cerrado (' + id + ')'; continue; }
      if (!isObj(r)) return 'falta el resultado de ' + id;
      if (r.score != null && (!finite(r.score) || r.score < 0 || r.score > 100)) return 'puntuación fuera de rango en ' + id;
      if (CX.modules[id] && CX.modules[id].kind === 'adaptive') {
        if (!Array.isArray(m.records) || !m.records.length) return 'sin respuestas registradas en ' + id;
        for (const rec of m.records) {
          if (!isObj(rec) || !(rec.level >= 1 && rec.level <= 4) || typeof rec.correct !== 'boolean' || !isObj(rec.ref)) return 'registro de respuesta no válido en ' + id;
        }
        if (r.n !== m.records.length) return 'el resumen de ' + id + ' no coincide con sus respuestas';
      }
    }
    const g = s.results.global;
    if (g.value != null && (!finite(g.value) || g.value < 0 || g.value > 100)) return 'índice global fuera de rango';
    return null;
  };

  function validateHistory(h) {
    if (!Array.isArray(h)) return { ok: false, reason: 'el historial no es una lista', value: [] };
    const good = [], bad = [];
    h.forEach((s) => { const why = ST.validateSession(s); (why ? bad : good).push(s); });
    // ids duplicados: se conserva la primera aparición (orden de guardado)
    const seen = new Set(); const uniq = [];
    good.forEach((s) => { if (seen.has(s.id)) bad.push(s); else { seen.add(s.id); uniq.push(s); } });
    if (bad.length) return { ok: false, reason: bad.length + ' evaluación(es) dañada(s), duplicada(s) o de una versión más nueva', value: uniq };
    return { ok: true, value: uniq };
  }
  function validateActive(s) {
    if (!isObj(s) || typeof s.id !== 'string' || !Array.isArray(s.moduleIds) || !isObj(s.modules) || s.moduleIds.some((id) => !isObj(s.modules[id]))) return { ok: false, reason: 'sesión activa con estructura no válida', value: null };
    const maxSchema = CX.engine ? CX.engine.SCHEMA_VERSION : 1;
    if (s.schema != null && s.schema > maxSchema) return { ok: false, reason: 'sesión creada con una versión más nueva de la app', value: null };
    return { ok: true, value: s };
  }

  /* ---------- API ---------- */
  ST.loadActive = () => read(ST.KEYS.active, null, validateActive);
  ST.saveActive = (s) => {
    if (!s || s.status !== 'active') return false; // una sesión terminada nunca vuelve a la clave activa
    if (CX.engine) CX.engine.checkpoint(s);
    return write(ST.KEYS.active, s);
  };
  ST.clearActive = () => { try { store.removeItem(ST.KEYS.active); } catch (e) { /* nada que hacer */ } };
  ST.loadHistory = () => read(ST.KEYS.history, [], validateHistory);
  ST.saveHistory = (h) => write(ST.KEYS.history, h);

  /**
   * Añade una evaluación terminada. Nunca reemplaza otra existente con el mismo id:
   *  - si ya existe y es idéntica → true (idempotente);
   *  - si ya existe y difiere → false (las evaluaciones terminadas son inmutables).
   */
  ST.addToHistory = (s) => {
    const why = ST.validateSession(s);
    if (why) { ST.lastError = 'La evaluación no se puede guardar: ' + why + '.'; return false; }
    const h = ST.loadHistory();
    const ex = h.find((x) => x.id === s.id);
    if (ex) {
      if (JSON.stringify(ex) === JSON.stringify(s)) return true;
      ST.lastError = 'Ya existe una evaluación terminada con este identificador; las evaluaciones terminadas no se modifican.'; return false;
    }
    h.push(s); h.sort((a, b) => a.createdAt - b.createdAt);
    return ST.saveHistory(h);
  };

  /**
   * Cierre transaccional: guarda en el historial, comprueba releyendo y solo entonces borra la sesión activa.
   * Si algo falla, la sesión activa queda intacta y se devuelve false (ST.lastError explica el motivo).
   */
  ST.commitFinished = (s) => {
    if (!ST.addToHistory(s)) return false;
    const back = ST.loadHistory().find((x) => x.id === s.id);
    if (!back || JSON.stringify(back) !== JSON.stringify(s)) { ST.lastError = 'La evaluación no se pudo verificar tras guardarla.'; return false; }
    ST.clearActive();
    return true;
  };

  ST.removeFromHistory = (id) => ST.saveHistory(ST.loadHistory().filter((x) => x.id !== id));
  ST.loadPrefs = () => read(ST.KEYS.prefs, {}, (p) => (isObj(p) ? { ok: true, value: p } : { ok: false, reason: 'preferencias no válidas', value: {} }));
  ST.savePrefs = (p) => write(ST.KEYS.prefs, p);

  /** Claves de respaldo existentes (datos dañados conservados). */
  ST.listBackups = () => {
    const out = [];
    try { for (let i = 0; i < store.length; i++) { const k = store.key(i); if (k && k.indexOf(ST.BACKUP_PREFIX) === 0) out.push(k); } } catch (e) { /* nada */ }
    return out.sort();
  };
  ST.readBackup = (k) => { try { return store.getItem(k); } catch (e) { return null; } };
  ST.removeBackup = (k) => { if (k.indexOf(ST.BACKUP_PREFIX) === 0) try { store.removeItem(k); } catch (e) { /* nada */ } };

  ST.exportData = () => ({ format: 'cognitivex-export', version: 1, schema: CX.engine ? CX.engine.SCHEMA_VERSION : 1, appVersion: CX.VERSION, exportedAt: Date.now(), history: ST.loadHistory() });

  /** Valida y fusiona un JSON exportado. Devuelve { added, skipped, errors }. No modifica las sesiones existentes. */
  ST.importData = function (obj) {
    const out = { added: 0, skipped: 0, errors: [] };
    if (!isObj(obj) || obj.format !== 'cognitivex-export' || !Array.isArray(obj.history)) { out.errors.push('El archivo no es una exportación válida de COGNITIVE X.'); return out; }
    if (ST.problems[ST.KEYS.history] && ST.problems[ST.KEYS.history].blocked) { out.errors.push('El historial local está dañado y no se pudo respaldar; no se importa nada para no perder datos.'); return out; }
    const h = ST.loadHistory(); const ids = new Set(h.map((x) => x.id));
    let maxSeq = h.reduce((a, s) => Math.max(a, s.seq || 0), 0);
    const seqs = new Set(h.map((s) => s.seq));
    const incoming = obj.history.slice().sort((a, b) => ((a && a.createdAt) || 0) - ((b && b.createdAt) || 0));
    for (const s0 of incoming) {
      const why = ST.validateSession(s0);
      if (why) { out.errors.push('Sesión omitida (' + why + ').'); continue; }
      if (ids.has(s0.id)) { out.skipped++; continue; }
      const s = JSON.parse(JSON.stringify(s0));
      // Solo se asigna número a las sesiones importadas que no tienen uno libre; las existentes no se tocan.
      if (!finite(s.seq) || seqs.has(s.seq)) { s.seq = ++maxSeq; } else maxSeq = Math.max(maxSeq, s.seq);
      seqs.add(s.seq);
      h.push(s); ids.add(s.id); out.added++;
    }
    if (!out.added) return out;
    h.sort((a, b) => a.createdAt - b.createdAt);
    if (!ST.saveHistory(h)) { out.errors.push(ST.lastError); out.added = 0; }
    return out;
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = ST;
})(typeof window !== 'undefined' ? window : globalThis);
