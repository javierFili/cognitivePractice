/* COGNITIVE X — Memoria de trabajo: amplitud directa e inversa, letras y números, actualización,
 * manipulación mental secuencial y retención de instrucciones múltiples. */
(function (root) {
  'use strict';
  const CX = root.CX, B = CX.base, U = CX.util;

  const LETTERS = 'BCDFGHJKLMNPRSTVXZ'.split(''); // sin vocales (evita formar palabras) ni letras confundibles con cifras
  const big = (t) => `<div class="flash">${t}</div>`;
  const digitsNoRepeatAdj = (rng, n) => { const out = []; while (out.length < n) { const d = rng.int(0, 9); if (out.length && (d === out[out.length - 1] || Math.abs(d - out[out.length - 1]) === 1 && rng.chance(0.6))) continue; out.push(d); } return out; };

  function seqItem(o) {
    return Object.assign({
      type: 'sequence', defaultError: 'memoria', layout: 'sequence',
      strategy: 'Agrupa los elementos en bloques de 3 (como un número de teléfono) y repítelos mentalmente mientras aparecen. Para el orden inverso, consolida primero el bloque final.',
    }, o);
  }

  const gens = {};
  gens.forward = {
    levels: [1, 2, 3, 4],
    make(level, rng) {
      const n = [0, 5, 7, 8, 9][level]; const d = digitsNoRepeatAdj(rng, n);
      return seqItem({
        preview: { intro: `Memoriza ${n} cifras en orden.`, frames: d.map((x) => big(x)), frameMs: 900, gapMs: 250 },
        prompt: '<p>Escribe las cifras <b>en el mismo orden</b> en que aparecieron.</p>', answer: d.join(''), timeRec: 10 + n * 2,
        explanation: `<p>Secuencia presentada: <b>${d.join(' ')}</b>.</p>`, tags: ['amplitud-directa'], skill: 'Retención de secuencias numéricas', signature: 'fw:' + d.join(''),
      });
    },
  };
  gens.backward = {
    levels: [1, 2, 3, 4],
    make(level, rng) {
      const n = [0, 4, 5, 6, 7][level]; const d = digitsNoRepeatAdj(rng, n);
      return seqItem({
        preview: { intro: `Memoriza ${n} cifras. Tendrás que escribirlas al revés.`, frames: d.map((x) => big(x)), frameMs: 900, gapMs: 250 },
        prompt: '<p>Escribe las cifras <b>en orden inverso</b> (de la última a la primera).</p>', answer: d.slice().reverse().join(''), timeRec: 12 + n * 3,
        explanation: `<p>Presentada: ${d.join(' ')} → inversa: <b>${d.slice().reverse().join(' ')}</b>.</p>`, tags: ['amplitud-inversa', 'manipulacion'], skill: 'Manipulación de información en memoria', signature: 'bw:' + d.join(''),
      });
    },
  };
  gens.letterNumber = {
    levels: [2, 3, 4],
    make(level, rng) {
      const n = [0, 0, 5, 6, 8][level];
      const nd = Math.ceil(n / 2), nl = n - nd;
      const ds = rng.sample(U.range(9).map((x) => x + 1), nd), ls = rng.sample(LETTERS, nl);
      const mix = rng.shuffle(ds.map(String).concat(ls));
      const ans = ds.slice().sort((a, b) => a - b).join('') + ls.slice().sort().join('');
      return seqItem({
        preview: { intro: `Memoriza ${n} elementos (letras y números).`, frames: mix.map((x) => big(x)), frameMs: 1000, gapMs: 250 },
        prompt: '<p>Escribe primero los <b>números en orden ascendente</b> y después las <b>letras en orden alfabético</b>.</p>', answer: ans, timeRec: 20 + n * 4,
        explanation: `<p>Presentado: ${mix.join(' ')}. Números ordenados: ${ds.slice().sort((a, b) => a - b).join(' ')}; letras ordenadas: ${ls.slice().sort().join(' ')}. Respuesta: <b>${ans}</b>.</p>`,
        tags: ['letras-numeros', 'manipulacion'], skill: 'Reordenamiento mental de información', signature: 'ln:' + mix.join(''),
      });
    },
  };
  gens.running = {
    levels: [3, 4],
    make(level, rng) {
      const k = level === 3 ? 4 : 5; const len = rng.int(k + 4, k + 7); const d = digitsNoRepeatAdj(rng, len);
      const ans = d.slice(-k).join('');
      return seqItem({
        preview: { intro: `Aparecerá una lista de cifras de longitud desconocida. Mantén siempre en mente las ${k} últimas.`, frames: d.map((x) => big(x)), frameMs: 800, gapMs: 200 },
        prompt: `<p>Escribe las <b>${k} últimas cifras</b> en el orden en que aparecieron.</p>`, answer: ans, timeRec: 25,
        explanation: `<p>Lista completa (${len} cifras): ${d.join(' ')}. Últimas ${k}: <b>${d.slice(-k).join(' ')}</b>.</p>`,
        strategy: 'Actualiza un "buffer" de tamaño fijo: con cada cifra nueva, descarta mentalmente la más antigua y repite el bloque actualizado.',
        tags: ['actualizacion'], skill: 'Actualización de la memoria de trabajo', signature: 'run:' + d.join(''),
      });
    },
  };
  gens.mentalOps = {
    levels: [2, 3, 4],
    make(level, rng) {
      const nOps = [0, 0, 4, 6, 7][level];
      let v = rng.int(3, 12); const start = v; const steps = [];
      for (let i = 0; i < nOps; i++) {
        const choices = ['+', '−', '×'];
        if (v % 2 === 0 && v !== 0) choices.push('÷');
        let op = rng.pick(choices), x;
        if (op === '+') x = rng.int(2, 9);
        if (op === '−') { x = rng.int(2, 9); if (v - x < 0) { op = '+'; } }
        if (op === '×') { x = rng.int(2, level === 4 ? 4 : 3); if (v * x > 99) { op = '−'; x = rng.int(2, Math.min(9, v)); } }
        if (op === '÷') x = 2;
        v = op === '+' ? v + x : op === '−' ? v - x : op === '×' ? v * x : v / x;
        steps.push(op + ' ' + x);
      }
      if (!Number.isInteger(v) || v < 0) return null;
      let acc = start; const trace = [String(start)];
      steps.forEach((s) => { const [op, xs] = s.split(' '); const x = +xs; acc = op === '+' ? acc + x : op === '−' ? acc - x : op === '×' ? acc * x : acc / x; trace.push(`${s} = ${acc}`); });
      return {
        type: 'numeric', defaultError: 'calculo', answer: v, tolerance: 0, layout: 'numeric',
        preview: { intro: 'Empieza con el primer número y aplica mentalmente cada operación que aparezca. No escribas nada hasta el final.', frames: [big(start)].concat(steps.map((s) => big(s))), frameMs: 1800, gapMs: 300 },
        prompt: '<p>¿Cuál es el <b>resultado final</b>?</p>', timeRec: 20,
        explanation: `<p>Traza: ${trace.join(' → ')}. Resultado: <b>${v}</b>.</p>`,
        strategy: 'Mantén un único valor actualizado y repítelo en voz interna tras cada operación; no intentes recordar la lista de operaciones.',
        tags: ['calculo-mental', 'actualizacion'], skill: 'Manipulación mental secuencial', signature: 'ops:' + start + steps.join(''),
      };
    },
  };
  gens.instructions = {
    levels: [3, 4],
    make(level, rng) {
      const a = rng.int(2, 6), b = rng.int(2, 3), c = rng.int(1, 4), t = rng.int(15, 25), dd = rng.int(3, 9);
      const rules = [
        { t: `Si el número es <b>par</b>: divídelo entre 2 y súmale ${a}.`, f: (n) => (n % 2 === 0 ? n / 2 + a : null) },
        { t: `Si es <b>impar</b>: multiplícalo por ${b} y réstale ${c}.`, f: (n) => (n % 2 !== 0 ? n * b - c : null) },
      ];
      const post = level === 4 ? { t: `Después, si el resultado es <b>mayor que ${t}</b>, réstale ${dd}; si no, súmale 1.`, f: (r) => (r > t ? r - dd : r + 1) } : null;
      const n = rng.int(7, 19);
      let r = rules[0].f(n); if (r === null) r = rules[1].f(n);
      const first = r; if (post) r = post.f(r);
      const text = rules.map((x) => `<li>${x.t}</li>`).join('') + (post ? `<li>${post.t}</li>` : '');
      return {
        type: 'numeric', defaultError: 'memoria', answer: r, tolerance: 0, layout: 'numeric',
        preview: { intro: 'Memoriza estas reglas. Desaparecerán antes de que veas el número al que debes aplicarlas.', frames: [`<ul class="rules">${text}</ul>`], frameMs: level === 3 ? 9000 : 12000, gapMs: 1500 },
        prompt: `<p>Aplica las reglas memorizadas al número <b class="big-inline">${n}</b>. ¿Qué resultado obtienes?</p>`, timeRec: 30,
        explanation: `<p>Reglas:</p><ul>${text}</ul><p>${n} es ${n % 2 === 0 ? 'par' : 'impar'} → ${first}${post ? ` → regla final → <b>${r}</b>` : ` (<b>${r}</b>)`}.</p>`,
        strategy: 'Resume cada regla en una etiqueta corta ("par: mitad +a; impar: ×b −c") y repásala hasta que desaparezca. Comprueba primero qué condición cumple el número.',
        tags: ['instrucciones-multiples'], skill: 'Retención y aplicación de instrucciones múltiples', signature: 'ins:' + [a, b, c, t, dd, n].join(','),
      };
    },
  };

  B.generativeModule({
    id: 'workingMemory', prefix: 'WM', name: 'Memoria de trabajo', short: 'Mem. trabajo', color: '#818cf8',
    description: 'Retención y manipulación de secuencias: amplitud directa e inversa, letras y números, actualización, cálculo mental secuencial e instrucciones múltiples.',
    instructions: '<p>Los estímulos aparecen <b>una sola vez</b> y desaparecen. <b>No uses papel ni lápiz</b> en este módulo: anotar invalida la medición. Responde solo cuando aparezca la casilla de respuesta. Puedes escribir las secuencias con o sin espacios.</p>',
    itemsPerSession: 8, includeInIndex: true, noPaper: true,
    generators: gens,
  });
})(typeof window !== 'undefined' ? window : globalThis);
