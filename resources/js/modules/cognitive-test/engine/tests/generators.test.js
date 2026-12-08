'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
// Los objetos creados dentro del contexto vm tienen otros prototipos: se comparan por su forma JSON.
const same = (a, b, msg) => assert.equal(JSON.stringify(a), JSON.stringify(b), msg);
const { load } = require('./_load.js');
const CX = load();
const S = CX.svg;
const GEN = Object.keys(CX.modules).filter((id) => CX.modules[id].generators);
const SEEDS = Array.from({ length: 40 }, (_, i) => 1000 + i * 7919);

function checkItem(it, tag) {
  assert.ok(it.prompt && it.explanation && it.strategy, tag + ' textos');
  assert.ok(it.timeRec > 0, tag);
  if (it.type === 'choice') {
    assert.ok(Number.isInteger(it.answer) && it.answer >= 0 && it.answer < it.options.length, tag + ' answer');
    assert.equal(new Set(it.options).size, it.options.length, tag + ' opciones idénticas');
    it.options.forEach((_, i) => { if (i !== it.answer) assert.ok(it.distractorErrors[i], tag + ' distractor sin tipo'); });
  } else if (it.type === 'numeric') assert.ok(Number.isFinite(it.answer), tag);
  else if (it.type === 'sequence') assert.ok(/^[0-9A-Z]+$/.test(it.answer), tag);
  else if (it.type === 'grid') { assert.ok(Array.isArray(it.answer) && it.answer.length >= 1, tag); assert.ok(it.answer.every((i) => i >= 0 && i < it.grid.rows * it.grid.cols), tag); }
  else assert.fail('tipo desconocido ' + it.type);
  // la respuesta clave se corrige como correcta
  const v = it.type === 'grid' ? it.answer.slice() : it.type === 'choice' ? it.answer : String(it.answer);
  assert.ok(CX.scoring.scoreResponse(it, { value: v }).correct, tag + ' clave no reconocida');
}

for (const id of GEN) {
  const m = CX.modules[id];
  for (const sub of Object.keys(m.generators)) for (const lv of m.generators[sub].levels) {
    test(`${id}/${sub} nivel ${lv}: ítems válidos, deterministas y variados`, () => {
      let built = 0; const sigs = new Set();
      for (const seed of SEEDS) {
        const it = m.build(sub, lv, seed); if (!it) continue; built++;
        checkItem(it, `${id}/${sub}/${lv}/${seed}`);
        const again = m.rebuild(it.ref);
        assert.equal(JSON.stringify(again), JSON.stringify(it), 'no determinista');
        sigs.add(it.signature);
      }
      assert.ok(built >= 8, `pocos ítems válidos (${built}/40)`);
      assert.ok(sigs.size >= Math.min(built, 5), 'poca variedad');
    });
  }
  if (CX.modules[id].kind === 'adaptive' && !id.startsWith('_')) test(`${id}: makeItem siempre produce un ítem en todos los niveles`, () => {
    for (let lv = 1; lv <= 4; lv++) for (let s = 0; s < 15; s++) checkItem(m.makeItem({ level: lv, form: 'A', seed: s * 31 + lv, usedIds: [], usedSigs: [], step: s }), id);
  });
}

test('desarrollos de cubo: exactamente 11 de los 35 hexominós pliegan en cubo', () => {
  const P = S.polyo; let cur = [[[0, 0]]];
  for (let n = 2; n <= 6; n++) { const next = new Map(); for (const c of cur) for (const [x, y] of c) for (const [dx, dy] of [[1, 0], [-1, 0], [0, 1], [0, -1]]) { if (c.some((p) => p[0] === x + dx && p[1] === y + dy)) continue; const cc = P.norm(c.concat([[x + dx, y + dy]])); next.set(P.key(cc), cc); } cur = [...next.values()]; }
  const free = new Map(); for (const c of cur) { const k = [...P.rotations(c), ...P.rotations(P.mirror(c))].map(P.key).sort()[0]; free.set(k, c); }
  assert.equal(free.size, 35);
  const folds = (c) => { const f = CX.spatial3d.foldNet(c); return f.every(Boolean) && new Set(f.map((x) => x.n.join())).size === 6; };
  assert.equal([...free.values()].filter(folds).length, 11);
  CX.spatial3d.NETS.forEach((n) => assert.ok(folds(n)));
});

test('plegado: marcos ortonormales y orientación coherente (u × v = −n) en todas las caras', () => {
  const cross = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
  for (const net of CX.spatial3d.NETS) for (const f of CX.spatial3d.foldNet(net)) same(cross(f.u, f.v).map((x) => x + 0), f.n.map((x) => -x + 0));
});

test('24 rotaciones propias distintas; los policubos quirales no coinciden con su imagen especular', () => {
  const R = S.vox.rotations(); assert.equal(R.length, 24);
  assert.equal(new Set(R.map((m) => JSON.stringify(m))).size, 24);
  const L = [[0, 0, 0], [1, 0, 0], [2, 0, 0], [2, 1, 0], [2, 1, 1]]; // quiral
  assert.ok(S.vox.isChiral(L));
  assert.ok(!S.vox.isChiral([[0, 0, 0], [1, 0, 0], [1, 1, 0]])); // aquiral
});

test('cubos ocultos: la visibilidad por retícula triangular coincide con un rasterizado independiente', () => {
  // Rasterizado por píxeles con algoritmo del pintor sobre los polígonos proyectados
  const inPoly = (p, poly) => { let c = false; for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) { const [xi, yi] = poly[i], [xj, yj] = poly[j]; if ((yi > p[1]) !== (yj > p[1]) && p[0] < ((xj - xi) * (p[1] - yi)) / (yj - yi) + xi) c = !c; } return c; };
  const rng = CX.rng(5);
  for (let t = 0; t < 12; t++) {
    const h = CX.spatial3d.planePartition(rng, 3, 3, 3, 8, 20); if (!h) continue;
    const vox = CX.spatial3d.toVox(h);
    const polys = []; vox.forEach((v, idx) => { const f = S.iso.cubeFaces(...v); ['top', 'px', 'py'].forEach((k) => polys.push({ idx, d: v[0] + v[1] + v[2], pts: f[k].map((p) => S.iso.project(p, 40)) })); });
    polys.sort((a, b) => a.d - b.d);
    const xs = polys.flatMap((p) => p.pts.map((q) => q[0])), ys = polys.flatMap((p) => p.pts.map((q) => q[1]));
    const owner = new Map();
    for (let x = Math.min(...xs); x <= Math.max(...xs); x += 1.3) for (let y = Math.min(...ys); y <= Math.max(...ys); y += 1.3) {
      let o = null; for (const p of polys) if (inPoly([x, y], p.pts)) o = p.idx;
      if (o != null) owner.set(o, (owner.get(o) || 0) + 1);
    }
    const rasterVisible = [...owner.entries()].filter(([, n]) => n > 30).length; // > ~1/10 de un triángulo
    assert.equal(S.iso.visibility(vox).visible.size, rasterVisible);
  }
});

test('cubo pintado: fórmulas clásicas coinciden con la enumeración del generador', () => {
  for (let s = 0; s < 30; s++) {
    const it = CX.modules.spatial3d.build('painted', 2, 500 + s); if (!it) continue;
    const n = +/de (\d)×/.exec(it.prompt)[1]; const k = /ninguna/.test(it.prompt) ? 0 : +/exactamente (\d)/.exec(it.prompt)[1];
    const expected = [Math.pow(n - 2, 3), 6 * Math.pow(n - 2, 2), 12 * (n - 2), 8][k];
    assert.equal(it.answer, expected);
  }
});

test('memoria: la respuesta coincide con el material presentado', () => {
  const m = CX.modules.workingMemory;
  for (let s = 0; s < 30; s++) {
    const f = m.build('forward', 3, s); const shown = f.preview.frames.map((x) => x.replace(/<[^>]+>/g, '')).join('');
    assert.equal(f.answer, shown);
    const b = m.build('backward', 3, s); assert.equal(b.answer, b.preview.frames.map((x) => x.replace(/<[^>]+>/g, '')).reverse().join(''));
    const ln = m.build('letterNumber', 3, s); const it = ln.preview.frames.map((x) => x.replace(/<[^>]+>/g, ''));
    assert.equal(ln.answer, it.filter((c) => /\d/.test(c)).sort().join('') + it.filter((c) => /[A-Z]/.test(c)).sort().join(''));
  }
});

test('atención: el recuento clave coincide con los símbolos del estímulo', () => {
  for (let s = 0; s < 30; s++) {
    const it = CX.modules.attention.build('count', 2, s);
    const chars = [...it.stimulus.matchAll(/<span>([^<]*)<\/span>/g)].map((x) => x[1]);
    assert.equal(chars.filter((c) => c === 'b').length, it.answer);
  }
});

test('series numéricas: respuesta entera y serie coherente', () => {
  for (let lv = 1; lv <= 4; lv++) for (let s = 0; s < 30; s++) { const it = CX.modules._mathSeries.build('series', lv, s); if (it) assert.ok(Number.isInteger(it.answer)); }
});

test('velocidad de procesamiento: bloques equilibrados (50 % cada respuesta)', () => {
  const blocks = CX.modules.processing.makeBlocks(42);
  assert.equal(blocks.length, 4);
  for (const b of blocks) { assert.equal(b.trials.length, 16); assert.equal(b.trials.filter((t) => t.answer === 'L').length, 8); }
  // en el bloque 4 la respuesta correcta coincide con la regla
  for (const t of blocks[3].trials) { const d = +/<span>(\d)<\/span>/.exec(t.html)[1]; const left = t.rule === 'parity' ? d % 2 === 0 : d < 5; assert.equal(left ? 'L' : 'R', t.answer); }
});
