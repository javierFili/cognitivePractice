/* COGNITIVE X — Atención y concentración: conteo de símbolos, búsqueda visual del elemento distinto,
 * detección de discrepancias entre listas y cancelación de objetivos con regla compuesta. */
(function (root) {
  'use strict';
  const CX = root.CX, S = CX.svg, B = CX.base, U = CX.util;

  const charGrid = (chars, cols, cls) => `<div class="cgrid ${cls || ''}" style="--cols:${cols}">${chars.map((c) => `<span>${U.escape(c)}</span>`).join('')}</div>`;

  const halfCircle = (side) => {
    const rot = { L: 0, T: 90, R: 180, B: 270 }[side];
    return S.wrap(26, 26, `<g transform="rotate(${rot} 13 13)"><circle cx="13" cy="13" r="10" fill="none" stroke="#cfd8ff" stroke-width="1.8"/><path d="M13 3 A10 10 0 0 0 13 23 Z" fill="#cfd8ff"/></g>`);
  };
  const gens = {};
  gens.count = {
    levels: [1, 2, 3, 4],
    make(level, rng) {
      const conf = [null,
        { set: ['★', '◆', '●', '▲'], target: '★', n: 48, cols: 8, desc: 'estrellas ★' },
        { set: ['b', 'd', 'p', 'q'], target: 'b', n: 70, cols: 10, desc: 'letras <b>b</b>' },
        { set: ['L', 'R', 'T', 'B'], target: 'L', n: 90, cols: 10, desc: 'círculos con la mitad <b>izquierda</b> rellena', svg: true },
        { set: ['E3F', 'E3E', 'F3E', 'E8F', 'EF3', 'E3F'], target: 'E3F', n: 64, cols: 8, desc: 'códigos <b>E3F</b> exactos' },
      ][level];
      const items = U.range(conf.n).map(() => rng.pick(conf.set));
      const count = items.filter((x) => x === conf.target).length;
      return {
        type: 'numeric', answer: count, tolerance: 0, defaultError: 'atencion', timeRec: [0, 40, 60, 75, 90][level],
        prompt: `<p>Cuenta cuántas ${conf.desc} hay en el recuadro.</p>`,
        stimulus: conf.svg ? `<div class="cgrid" style="--cols:${conf.cols}">${items.map((c) => `<span>${halfCircle(c)}</span>`).join('')}</div>` : charGrid(items, conf.cols, level === 4 ? 'codes' : ''),
        explanation: `<p>Hay <b>${count}</b>. Los distractores son muy similares${conf.svg ? ' (mitad derecha, superior o inferior rellena)' : ' (' + conf.set.filter((x, i, a) => x !== conf.target && a.indexOf(x) === i).join(', ') + ')'}; el error típico es contar de más o de menos al cambiar de fila.</p>`,
        strategy: 'Recorre fila por fila con el dedo o el cursor, cuenta por filas y suma al final; si te pierdes, recuenta solo la fila en curso.',
        tags: ['busqueda-visual', 'conteo'], skill: 'Atención selectiva y sostenida durante el recuento', signature: 'cnt:' + items.join(''),
      };
    },
  };
  gens.odd = {
    levels: [1, 2, 3, 4],
    make(level, rng) {
      const [rows, cols] = [null, [5, 6], [6, 8], [7, 9], [8, 10]][level];
      const n = rows * cols; const odd = rng.int(0, n - 1);
      const kind = rng.pick(['triangle', 'pentagon']);
      const base = rng.pick([0, 90, 180]);
      const delta = [0, 60, 25, 14, 8][level];
      const mk = (rot, mark) => S.wrap(32, 32, S.shape(kind, 16, 16, 11, 'empty', rot, '#cfd8ff') + (mark ? '' : ''));
      const cells = U.range(n).map((i) => mk(i === odd ? base + delta : base));
      return {
        type: 'grid', grid: { rows, cols, mode: 'single', need: 1, cells, compact: true }, answer: [odd], defaultError: 'atencion', timeRec: [0, 25, 40, 60, 75][level],
        prompt: '<p>Todas las figuras son iguales excepto <b>una</b>, que está ligeramente girada. Tócala.</p>',
        explanation: `<p>La figura distinta está en la fila ${Math.floor(odd / cols) + 1}, columna ${odd % cols + 1}, girada ${delta}° respecto a las demás.</p>`,
        strategy: 'Haz un barrido sistemático (filas en zigzag) en lugar de mirar al azar; compara cada figura con la vecina, no con el recuerdo del modelo.',
        tags: ['busqueda-visual', 'discriminacion'], skill: 'Búsqueda visual y discriminación fina', signature: 'odd:' + [kind, base, odd, level].join(','),
      };
    },
  };
  gens.compare = {
    levels: [2, 3, 4],
    make(level, rng) {
      const [rows, len] = [null, null, [6, 5], [8, 7], [10, 9]][level];
      // Sin 'l' minúscula: según la fuente, I/l pueden ser idénticas y el ítem no tendría respuesta (auditoría).
      const alpha = level === 4 ? 'O0QDI1S5B8Z2'.split('') : 'ABCDEFGHJKLMNPRSTUVWXYZ23456789'.split('');
      const conf = { O: '0', 0: 'O', Q: 'O', D: '0', I: '1', 1: 'I', S: '5', 5: 'S', B: '8', 8: 'B', Z: '2', 2: 'Z' };
      const left = U.range(rows).map(() => U.range(len).map(() => rng.pick(alpha)).join(''));
      const nDiff = rng.int(1, Math.floor(rows / 2));
      const diffRows = new Set(rng.sample(U.range(rows), nDiff));
      const right = left.map((s, i) => {
        if (!diffRows.has(i)) return s;
        const p = rng.int(0, len - 1); const c = s[p];
        let r = conf[c] && level >= 3 ? conf[c] : rng.pick(alpha.filter((x) => x !== c));
        if (r === c) r = rng.pick(alpha.filter((x) => x !== c));
        return s.slice(0, p) + r + s.slice(p + 1);
      });
      const table = '<table class="codes-table"><tr><th>Original</th><th>Copia</th></tr>' + left.map((s, i) => `<tr><td>${U.escape(s)}</td><td>${U.escape(right[i])}</td></tr>`).join('') + '</table>';
      return {
        type: 'numeric', answer: nDiff, tolerance: 0, defaultError: 'atencion', timeRec: [0, 0, 45, 75, 110][level],
        prompt: '<p>Compara cada fila del original con su copia. ¿En cuántas filas hay <b>alguna diferencia</b>?</p>',
        stimulus: table,
        explanation: `<p>Filas con diferencias: ${[...diffRows].sort((a, b) => a - b).map((i) => `fila ${i + 1} (${U.escape(left[i])} / ${U.escape(right[i])})`).join('; ')}. Total: <b>${nDiff}</b>.</p>`,
        strategy: 'Compara en bloques de 3 caracteres, de izquierda a derecha, y presta especial atención a pares confundibles (O/0, I/1, S/5, B/8, Z/2).',
        tags: ['deteccion-errores', 'discriminacion'], skill: 'Detección de errores y discriminación de caracteres', signature: 'cmp:' + left.join('') + right.join(''),
      };
    },
  };
  gens.cancel = {
    levels: [2, 3, 4],
    make(level, rng) {
      const arrows = ['↑', '→', '↓', '←'];
      const [rows, cols] = [null, null, [5, 8], [6, 8], [6, 9]][level];
      const n = rows * cols;
      const seq = U.range(n).map(() => rng.pick(arrows));
      let rule, targets;
      if (level === 2) { rule = 'todas las flechas que apuntan hacia <b>arriba ↑</b>'; targets = U.range(n).filter((i) => seq[i] === '↑'); }
      else if (level === 3) { rule = 'las flechas <b>↑</b> que están <b>inmediatamente a la derecha</b> de una flecha <b>→</b> (en la misma fila)'; targets = U.range(n).filter((i) => seq[i] === '↑' && i % cols > 0 && seq[i - 1] === '→'); }
      else { rule = 'las flechas <b>↓</b> cuya vecina de la izquierda <b>y</b> cuya vecina de la derecha (misma fila) apuntan en direcciones <b>distintas entre sí</b> y ninguna es ↓'; targets = U.range(n).filter((i) => seq[i] === '↓' && i % cols > 0 && i % cols < cols - 1 && seq[i - 1] !== seq[i + 1] && seq[i - 1] !== '↓' && seq[i + 1] !== '↓'); }
      if (targets.length < 2 || targets.length > 9) return null;
      return {
        type: 'grid', grid: { rows, cols, mode: 'multi', need: null, cells: seq.map((a) => `<span class="arrow">${a}</span>`), compact: true },
        answer: targets, defaultError: 'atencion', timeRec: [0, 0, 45, 75, 110][level],
        prompt: `<p>Marca ${rule}. No se indica cuántas hay: marca todas y solo esas. Luego confirma.</p>`,
        explanation: `<p>Hay <b>${targets.length}</b> objetivos: posiciones ${targets.map((i) => `(${Math.floor(i / cols) + 1},${i % cols + 1})`).join(', ')}. Se puntúa como correcto solo si se marcan todos los objetivos sin falsas alarmas; el informe registra aciertos y falsas alarmas por separado.</p>`,
        strategy: 'Busca primero el elemento más raro de la regla (p. ej. la flecha objetivo) y después comprueba la condición de sus vecinas; no al revés.',
        tags: ['cancelacion', 'atencion-sostenida'], skill: 'Atención selectiva con regla compuesta', signature: 'can:' + seq.join(''),
      };
    },
  };

  B.generativeModule({
    id: 'attention', prefix: 'ATT', name: 'Atención y concentración', short: 'Atención', color: '#f472b6',
    description: 'Búsqueda visual, detección de símbolos, discriminación fina, detección de errores y cancelación con reglas compuestas.',
    instructions: '<p>Ejercicios de precisión visual. Lo que se puntúa es la <b>exactitud</b>; el tiempo se registra pero no penaliza mientras no superes el límite. Trabaja de forma sistemática.</p>',
    itemsPerSession: 8, includeInIndex: true,
    generators: gens,
  });
})(typeof window !== 'undefined' ? window : globalThis);
