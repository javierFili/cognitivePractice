/* COGNITIVE X — Razonamiento matemático: problemas del banco + series numéricas generadas (1 de cada 3 ítems). */
(function (root) {
  'use strict';
  const CX = root.CX, U = CX.util;

  function series(level, rng) {
    const kinds = { 1: ['arith', 'geom2'], 2: ['geom', 'quad', 'alt'], 3: ['interleave', 'fib', 'diffGeom'], 4: ['affine', 'quadMix', 'opsCycle'] }[level];
    const kind = rng.pick(kinds);
    let t = [], rule = '';
    const N = 7;
    if (kind === 'arith') { const a = rng.int(2, 30), d = rng.pick([3, 4, 6, 7, 8, 9, 11, 12, -3, -4, -6, -7]); t = U.range(N).map((i) => a + 50 * (d < 0) + d * i); rule = `se suma ${d} cada vez`; }
    if (kind === 'geom2') { const a = rng.int(2, 5); t = U.range(N - 1).map((i) => a * Math.pow(2, i)); rule = 'cada término es el doble del anterior'; }
    if (kind === 'geom') { const a = rng.int(1, 3), r = 3; t = U.range(N - 1).map((i) => a * Math.pow(r, i)); rule = 'cada término se multiplica por 3'; }
    if (kind === 'quad') { const a = rng.int(1, 10), d0 = rng.int(1, 4), dd = rng.int(2, 3); let v = a, d = d0; t = [v]; for (let i = 1; i < N; i++) { v += d; t.push(v); d += dd; } rule = `las diferencias aumentan de ${dd} en ${dd} (${d0}, ${d0 + dd}, ${d0 + 2 * dd}, …)`; }
    if (kind === 'alt') { const a = rng.int(10, 30), p = rng.int(5, 9), q = rng.int(2, 4); let v = a; t = [v]; for (let i = 1; i < N; i++) { v += i % 2 ? p : -q; t.push(v); } rule = `se alterna +${p} y −${q}`; }
    if (kind === 'interleave') { const a = rng.int(1, 9), d1 = rng.int(3, 6), b = rng.int(20, 40), d2 = -rng.int(2, 5); t = U.range(N + 1).map((i) => (i % 2 === 0 ? a + d1 * (i / 2) : b + d2 * ((i - 1) / 2))); rule = `dos series intercaladas: posiciones impares ${a}, ${a + d1}, … (+${d1}); posiciones pares ${b}, ${b + d2}, … (${d2})`; }
    if (kind === 'fib') { const a = rng.int(1, 5), b = rng.int(2, 7); t = [a, b]; while (t.length < N) t.push(t[t.length - 1] + t[t.length - 2]); rule = 'cada término es la suma de los dos anteriores'; }
    if (kind === 'diffGeom') { const a = rng.int(1, 10), d0 = rng.int(1, 3); let v = a, d = d0; t = [v]; for (let i = 1; i < N; i++) { v += d; t.push(v); d *= 2; } rule = `las diferencias se duplican (${d0}, ${2 * d0}, ${4 * d0}, …)`; }
    if (kind === 'affine') { const k = rng.pick([1, -1, 3]); /* a = 1, k = −1 daría la serie constante 1, 1, 1… */ const a = rng.int(k === -1 ? 2 : 1, 4); let v = a; t = [v]; for (let i = 1; i < N - 1; i++) { v = 2 * v + k; t.push(v); } rule = `cada término es el doble del anterior ${k > 0 ? 'más' : 'menos'} ${Math.abs(k)}`; }
    if (kind === 'quadMix') { const k = rng.int(1, 5); t = U.range(N).map((i) => (i + 1) * (i + 1) + (i % 2 ? k : -k)); rule = `n² alternando −${k} y +${k} (n = 1, 2, 3, …)`; }
    if (kind === 'opsCycle') { const a = rng.int(2, 6), p = rng.int(2, 5), q = rng.int(1, 4); let v = a; t = [v]; for (let i = 1; i < N; i++) { const op = (i - 1) % 3; v = op === 0 ? v * 2 : op === 1 ? v + p : v - q; t.push(v); } rule = `ciclo de operaciones: ×2, +${p}, −${q}, ×2, +${p}, −${q}…`; }
    const shown = t.slice(0, t.length - 1), ans = t[t.length - 1];
    if (!Number.isFinite(ans)) return null;
    return {
      type: 'numeric', answer: ans, tolerance: 0, defaultError: 'razonamiento', timeRec: [0, 40, 60, 90, 120][level],
      prompt: `<p>¿Qué número continúa la serie? (Aplica la regla más simple que explique <b>todos</b> los términos.)</p><p class="series">${shown.join(' , ')} , <b>?</b></p>`,
      explanation: `<p>Regla: ${rule}. Serie completa: ${t.join(', ')}. Respuesta: <b>${ans}</b>.</p>`,
      strategy: 'Calcula las diferencias entre términos consecutivos; si no son constantes, calcula las diferencias de las diferencias, los cocientes, o separa posiciones pares e impares.',
      tags: ['series-numericas', kind], skill: 'Inducción de reglas numéricas', signature: 'ser:' + t.join(','),
    };
  }

  const seriesGen = CX.base.generativeModule({ id: '_mathSeries', prefix: 'SER', name: 'Series', hidden: true, generators: { series: { levels: [1, 2, 3, 4], make: series } } });
  // No es un módulo independiente: se quita del orden visible.
  CX.moduleOrder.splice(CX.moduleOrder.indexOf('_mathSeries'), 1);

  CX.base.bankModule({
    id: 'mathematical', bank: 'mathematical', name: 'Razonamiento matemático', short: 'Matemático', color: '#fbbf24',
    description: 'Series numéricas, porcentajes, proporciones, álgebra, edades, probabilidad, combinatoria y problemas de varios pasos.',
    instructions: '<p><b>Sin calculadora.</b> Puedes usar papel y lápiz. Las respuestas numéricas admiten decimales con coma o punto y fracciones (por ejemplo <code>3/8</code>). Respeta el formato que pida cada enunciado.</p>',
    itemsPerSession: 9, includeInIndex: true,
    mix: Object.assign(seriesGen, { every: 3, offset: 0 }),
  });
})(typeof window !== 'undefined' ? window : globalThis);
