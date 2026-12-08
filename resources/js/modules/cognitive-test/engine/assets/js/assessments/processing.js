/* COGNITIVE X — Velocidad de procesamiento: bloques de ensayos cronometrados (comparación y clasificación).
 * Precisión y velocidad se miden y se informan por separado. */
(function (root) {
  'use strict';
  const CX = root.CX, S = CX.svg, U = CX.util;

  const CONS = 'BCDFGHJKLMNPRSTVWXZ'.split('');
  const CONF = [['O', '0'], ['I', '1'], ['S', '5'], ['B', '8'], ['Z', '2'], ['G', '6']];
  const shapeSvg = (k) => S.wrap(70, 70, S.shape(k, 35, 35, 24, 'solid', 0, '#cfd8ff'));

  function blockTrials(level, rng, n) {
    const out = [];
    const answers = rng.shuffle(U.range(n).map((i) => (i % 2 === 0 ? 'L' : 'R')));
    for (let i = 0; i < n; i++) {
      const same = answers[i] === 'L';
      if (level === 1) {
        const ks = ['circle', 'square', 'triangle', 'diamond', 'pentagon', 'hexagon'];
        const a = rng.pick(ks); const b = same ? a : rng.pick(ks.filter((x) => x !== a));
        out.push({ html: `<div class="pair-stim">${shapeSvg(a)}${shapeSvg(b)}</div>`, answer: answers[i] });
      } else if (level === 2 || level === 3) {
        const len = level === 2 ? 4 : 6;
        let a;
        if (level === 2) a = U.range(len).map(() => rng.pick(CONS));
        else a = U.range(len).map(() => { const p = rng.pick(CONF); return rng.pick(p); });
        let b = a.slice();
        if (!same) {
          const p = rng.int(0, len - 1);
          if (level === 3) { const pair = CONF.find((x) => x.includes(a[p])); b[p] = pair[0] === a[p] ? pair[1] : pair[0]; }
          else b[p] = rng.pick(CONS.filter((x) => x !== a[p]));
        }
        out.push({ html: `<div class="pair-stim mono"><span>${a.join('')}</span><span>${b.join('')}</span></div>`, answer: answers[i] });
      } else {
        // Clasificación con cambio de regla según el color del marco
        const rule = rng.pick(['parity', 'magnitude']);
        let d;
        for (let t = 0; t < 50; t++) {
          d = rng.pick([1, 2, 3, 4, 6, 7, 8, 9]);
          const left = rule === 'parity' ? d % 2 === 0 : d < 5;
          if ((left ? 'L' : 'R') === answers[i]) break;
        }
        out.push({ html: `<div class="class-stim ${rule}"><span>${d}</span></div>`, answer: answers[i], rule });
      }
    }
    return out;
  }

  const BLOCKS = [
    { level: 1, title: 'Comparación de figuras', instruction: '¿Las dos figuras son <b>iguales</b> (F / botón izquierdo) o <b>diferentes</b> (J / botón derecho)?', left: 'Iguales', right: 'Diferentes', anchors: [450, 1500] },
    { level: 2, title: 'Comparación de cadenas', instruction: '¿Las dos cadenas de letras son <b>idénticas</b> (F) o <b>distintas</b> (J)?', left: 'Idénticas', right: 'Distintas', anchors: [650, 2200] },
    { level: 3, title: 'Comparación de caracteres confundibles', instruction: '¿Son <b>idénticas</b> (F) o <b>distintas</b> (J)? Atención a pares como O/0, I/1, S/5, B/8, Z/2, G/6.', left: 'Idénticas', right: 'Distintas', anchors: [850, 3000] },
    { level: 4, title: 'Clasificación con cambio de regla', instruction: 'Marco <b class="cyan">cian</b>: ¿el número es <b>par</b> (F) o <b>impar</b> (J)? Marco <b class="violet">violeta</b>: ¿es <b>menor que 5</b> (F) o <b>mayor que 5</b> (J)?', left: 'Par / Menor', right: 'Impar / Mayor', anchors: [650, 2200] },
  ];

  CX.registerModule({
    id: 'processing', name: 'Velocidad de procesamiento', short: 'Velocidad', color: '#facc15', kind: 'trials', source: 'generated',
    description: 'Comparación rápida de figuras y cadenas, y clasificación con cambio de regla. Se miden precisión y tiempo de reacción por separado.',
    instructions: '<p>4 bloques de 16 ensayos cronometrados (más 4 de práctica por bloque, que no puntúan). Usa las teclas <b>F</b> (izquierda) y <b>J</b> (derecha), o los botones en pantalla. Responde lo más <b>rápido</b> que puedas <b>sin cometer errores</b>. Cada ensayo caduca a los 4 segundos.</p><p>Realiza este módulo con el mismo dispositivo y método de respuesta en cada sesión: el tiempo de reacción depende del hardware (teclado frente a pantalla táctil).</p>',
    includeInIndex: true, measuresSpeed: true, trialsPerBlock: 16, practicePerBlock: 4, trialTimeoutMs: 4000,
    BLOCKS,
    makeBlocks(seed) {
      const rng = CX.rng(seed);
      return BLOCKS.map((b) => Object.assign({}, b, { practice: blockTrials(b.level, rng, 4), trials: blockTrials(b.level, rng, 16) }));
    },
  });
})(typeof window !== 'undefined' ? window : globalThis);
