'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const { load } = require('./_load.js');
const CX = load();
const ERR = new Set(['conceptual', 'calculo', 'interpretacion', 'atencion', 'razonamiento', 'memoria']);
const BANKS = ['logical', 'mathematical', 'verbal', 'critical', 'computational'];

test('hay 5 bancos con 24 ítems cada uno (120 en total)', () => {
  let total = 0;
  for (const b of BANKS) { assert.ok(Array.isArray(CX.banks[b]), b); assert.equal(CX.banks[b].length, 24, b); total += CX.banks[b].length; }
  assert.equal(total, 120);
});

test('identificadores únicos en todos los bancos', () => {
  const ids = BANKS.flatMap((b) => CX.banks[b].map((x) => x.id));
  assert.equal(new Set(ids).size, ids.length);
});

test('sin ítems duplicados (enunciado + opciones normalizados)', () => {
  const ps = BANKS.flatMap((b) => CX.banks[b].map((x) => CX.util.normText((x.prompt + '|' + (x.options || []).join('|')).replace(/<[^>]+>/g, ' '))));
  assert.equal(new Set(ps).size, ps.length);
});

for (const b of BANKS) {
  test(`banco ${b}: estructura y respuestas válidas`, () => {
    const bank = CX.banks[b];
    for (const f of ['A', 'B']) for (let l = 1; l <= 4; l++) assert.equal(bank.filter((x) => x.form === f && x.level === l).length, 3, `${b} ${f}${l}`);
    for (const it of bank) {
      const ctx = it.id;
      for (const k of ['id', 'form', 'level', 'type', 'prompt', 'explanation', 'strategy', 'timeRec', 'tags', 'skill', 'knowledgeLoad']) assert.ok(it[k] != null && it[k] !== '', `${ctx} sin ${k}`);
      assert.ok(['choice', 'numeric', 'text'].includes(it.type), ctx);
      assert.ok(it.timeRec >= 20 && it.timeRec <= 400, ctx + ' timeRec');
      assert.ok(['bajo', 'medio', 'alto'].includes(it.knowledgeLoad), ctx);
      if (it.type === 'choice') {
        assert.ok(it.options.length >= 4 && it.options.length <= 5, ctx + ' nº opciones');
        assert.equal(new Set(it.options.map(CX.util.normText)).size, it.options.length, ctx + ' opciones repetidas');
        assert.ok(Number.isInteger(it.answer) && it.answer >= 0 && it.answer < it.options.length, ctx + ' answer');
        it.options.forEach((_, i) => { if (i !== it.answer) assert.ok(ERR.has(it.distractorErrors[i]), `${ctx} distractor ${i}`); });
        assert.ok(!it.options.some((o) => /todas las anteriores|ninguna de las anteriores/i.test(o)), ctx);
      } else {
        assert.ok(ERR.has(it.defaultError), ctx + ' defaultError');
        if (it.type === 'numeric') assert.ok(Number.isFinite(it.answer), ctx);
      }
      if (it.form === 'B') {
        const eq = bank.find((x) => x.id === it.equivalentOf);
        assert.ok(eq && eq.form === 'A' && eq.level === it.level, ctx + ' equivalentOf');
      }
    }
  });
}

test('la preparación barajada conserva la respuesta correcta', () => {
  for (const b of BANKS) for (const raw of CX.banks[b]) {
    if (raw.type !== 'choice') continue;
    for (const seed of [1, 99, 12345]) {
      const it = CX.base.prepareBankItem(raw, seed, b);
      assert.equal(it.options[it.answer], raw.options[raw.answer], raw.id);
      assert.equal(Object.keys(it.distractorErrors).length, raw.options.length - 1);
    }
  }
});

test('las respuestas numéricas clave pasan por el propio corrector', () => {
  for (const b of BANKS) for (const it of CX.banks[b]) {
    if (it.type !== 'numeric') continue;
    assert.ok(CX.scoring.scoreResponse(it, { value: String(it.answer) }).correct, it.id);
    assert.ok(!CX.scoring.scoreResponse(it, { value: String(it.answer + Math.max(1, (it.tolerance || 0) * 3)) }).correct, it.id + ' tolerancia demasiado amplia');
  }
});
