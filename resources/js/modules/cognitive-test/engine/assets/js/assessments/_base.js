/* COGNITIVE X — fábricas de módulos: módulos basados en banco y módulos generativos (con semilla). */
(function (root) {
  'use strict';
  const CX = root.CX;
  const B = CX.base = {};

  /**
   * Construye un ítem de opción múltiple a partir de opciones donde la primera es la correcta.
   * Las opciones se barajan con el rng del ítem (determinista → reproducible en la revisión).
   * opts: [{html, error?, note?}]; devuelve { options, answer, distractorErrors, optionNotes }.
   */
  B.choice = function (rng, opts) {
    const order = rng.shuffle(opts.map((_, i) => i));
    const options = order.map((i) => opts[i].html);
    const answer = order.indexOf(0);
    const distractorErrors = {}; const optionNotes = {};
    order.forEach((orig, pos) => {
      if (orig !== 0) distractorErrors[pos] = opts[orig].error || 'razonamiento';
      if (opts[orig].note) optionNotes[pos] = opts[orig].note;
    });
    return { options, answer, distractorErrors, optionNotes };
  };

  /** Comprueba que todas las opciones (HTML) son distintas. */
  B.distinct = (arr) => new Set(arr).size === arr.length;

  /**
   * Módulo generativo. def.generators = { clave: { levels: [1..4], make(level, rng, seed) -> item | null } }
   * Cada ítem debe incluir `signature` (para no repetir estímulos en una sesión).
   */
  B.generativeModule = function (def) {
    def.kind = def.kind || 'adaptive';
    def.source = 'generated';
    def.makeItem = function (ctx) {
      const subs = Object.keys(def.generators).filter((k) => def.generators[k].levels.includes(ctx.level));
      // Rotación de subtipos para variar formatos: prioriza el subtipo menos usado en la sesión.
      const usage = ctx.subUsage || {};
      const baseRng = CX.rng(ctx.seed);
      const ordered = baseRng.shuffle(subs).sort((a, b) => (usage[a] || 0) - (usage[b] || 0));
      for (let attempt = 0; attempt < 40; attempt++) {
        const sub = ordered[attempt % ordered.length];
        const seed = (ctx.seed + attempt * 7919) >>> 0;
        const item = def.build(sub, ctx.level, seed);
        if (!item) continue;
        if (ctx.usedSigs && ctx.usedSigs.includes(item.signature)) continue;
        return item;
      }
      throw new Error('No se pudo generar un ítem para ' + def.id);
    };
    def.build = function (sub, level, seed) {
      const g = def.generators[sub];
      const rng = CX.rng(seed);
      const item = g.make(level, rng, seed);
      if (!item) return null;
      item.area = def.id; item.level = level; item.form = '*';
      item.ref = { kind: 'gen', sub, level, seed };
      item.id = item.id || (def.prefix + '-' + sub + '-' + level + '-' + seed.toString(36));
      item.signature = item.signature || item.id;
      item.tags = item.tags || [sub];
      item.knowledgeLoad = item.knowledgeLoad || 'bajo';
      return item;
    };
    def.rebuild = (ref) => def.build(ref.sub, ref.level, ref.seed);
    return CX.registerModule(def);
  };

  /**
   * Módulo de banco (ítems redactados). Si def.mix está definido, alterna con un generador:
   * def.mix = { every: 3, offset: 0, module: generativeDef }  → los pasos step % every === offset usan el generador.
   */
  B.bankModule = function (def) {
    def.kind = 'adaptive';
    def.source = def.mix ? 'mixed' : 'bank';
    const bank = () => (CX.banks[def.bank] || []);
    // Ítems con `disabled: true` (dudosos en auditoría) no se administran, pero se conservan para revisar sesiones antiguas.
    const activeBank = () => bank().filter((x) => !x.disabled);
    def.makeItem = function (ctx) {
      if (def.mix && ctx.step % def.mix.every === def.mix.offset) {
        const it = def.mix.makeItem(ctx);
        it.area = def.id; it.ref.mixed = true;
        return it;
      }
      return B.pickFromBank(activeBank(), ctx, def.id);
    };
    def.rebuild = function (ref) {
      if (ref.kind === 'gen') { const it = def.mix.rebuild(ref); it.area = def.id; return it; }
      return B.prepareBankItem(bank().find((x) => x.id === ref.id), ref.seed, def.id);
    };
    return CX.registerModule(def);
  };

  /**
   * Selecciona un ítem no usado: misma forma y nivel → misma forma nivel vecino → otra forma (marcado).
   * El orden de prioridad es determinista para la semilla dada.
   */
  B.pickFromBank = function (bank, ctx, areaId) {
    const used = new Set(ctx.usedIds || []);
    const rng = CX.rng(ctx.seed);
    const levelsByDistance = [ctx.level, ctx.level - 1, ctx.level + 1, ctx.level - 2, ctx.level + 2, ctx.level - 3, ctx.level + 3].filter((l) => l >= 1 && l <= 4);
    const forms = [ctx.form, ctx.form === 'A' ? 'B' : 'A'];
    for (const form of forms) {
      for (const lv of levelsByDistance) {
        const pool = bank.filter((x) => x.form === form && x.level === lv && !used.has(x.id));
        if (pool.length) {
          const raw = rng.pick(pool);
          const item = B.prepareBankItem(raw, ctx.seed, areaId);
          item.ref.fallback = (form !== ctx.form) || (lv !== ctx.level);
          return item;
        }
      }
    }
    throw new Error('Banco agotado para ' + areaId);
  };

  /** Copia un ítem del banco y baraja sus opciones (salvo fixedOrder), remapeando respuesta y errores. */
  B.prepareBankItem = function (raw, seed, areaId) {
    if (!raw) return null;
    const item = CX.util.deepClone(raw);
    item.area = areaId; item.source = 'bank';
    item.ref = { kind: 'bank', id: raw.id, seed, level: raw.level };
    item.signature = raw.id;
    if (item.type === 'choice' && !item.fixedOrder) {
      const rng = CX.rng((seed ^ CX.hashString(raw.id)) >>> 0);
      const order = rng.shuffle(item.options.map((_, i) => i));
      item.options = order.map((i) => raw.options[i]);
      item.answer = order.indexOf(raw.answer);
      const de = {};
      order.forEach((orig, pos) => { if (orig !== raw.answer) de[pos] = (raw.distractorErrors || {})[orig] || 'razonamiento'; });
      item.distractorErrors = de;
    }
    return item;
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = B;
})(typeof window !== 'undefined' ? window : globalThis);
