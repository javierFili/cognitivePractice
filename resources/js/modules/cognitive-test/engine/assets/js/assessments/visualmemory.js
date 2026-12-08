/* COGNITIVE X — Memoria visual: posiciones, secuencias espaciales (tipo Corsi), detección de cambios,
 * reconocimiento de patrones y secuencias de figuras. */
(function (root) {
  'use strict';
  const CX = root.CX, S = CX.svg, B = CX.base, U = CX.util;

  /** HTML de una rejilla de presentación (no interactiva). lit: Set de índices iluminados; content: array opcional de HTML por celda */
  function gridHtml(rows, cols, lit, content, cls) {
    let s = `<div class="vgrid ${cls || ''}" style="--cols:${cols}">`;
    for (let i = 0; i < rows * cols; i++) s += `<div class="vcell ${lit && lit.has(i) ? 'lit' : ''}">${content && content[i] ? content[i] : ''}</div>`;
    return s + '</div>';
  }
  const shapeIcon = (kind, color, fill) => S.wrap(40, 40, S.defs(color) + S.shape(kind, 20, 20, 13, fill || 'solid', 0, color));
  const COLORS = ['#38bdf8', '#f472b6', '#facc15', '#4ade80', '#fb923c', '#c084fc'];
  const KINDS = ['circle', 'square', 'triangle', 'diamond', 'hexagon'];

  const gens = {};
  gens.positions = {
    levels: [1, 2, 3, 4],
    make(level, rng) {
      const [n, k, ms] = [null, [4, 4, 2500], [5, 6, 3000], [5, 8, 3000], [6, 10, 3500]][level];
      const cells = rng.sample(U.range(n * n), k);
      return {
        type: 'grid', grid: { rows: n, cols: n, mode: 'multi', need: k }, answer: cells.slice().sort((a, b) => a - b), defaultError: 'memoria',
        preview: { intro: `Memoriza las ${k} casillas iluminadas.`, frames: [gridHtml(n, n, new Set(cells))], frameMs: ms, gapMs: 600 },
        prompt: `<p>Marca las <b>${k}</b> casillas que estaban iluminadas (el orden no importa).</p>`, timeRec: 20 + k * 2,
        explanation: `<p>Casillas iluminadas:</p>${gridHtml(n, n, new Set(cells), null, 'small')}`,
        strategy: 'Agrupa las casillas en formas reconocibles (una "L", una diagonal, un par en la misma fila) en lugar de memorizarlas por separado.',
        tags: ['posiciones'], skill: 'Memoria de configuraciones espaciales', signature: 'pos:' + n + ':' + cells.join(','),
      };
    },
  };
  gens.corsi = {
    levels: [2, 3, 4],
    make(level, rng) {
      const n = 4, k = [0, 0, 5, 6, 7][level];
      const seq = []; while (seq.length < k) { const c = rng.int(0, n * n - 1); if (!seq.includes(c)) seq.push(c); }
      return {
        type: 'grid', grid: { rows: n, cols: n, mode: 'ordered', need: k }, answer: seq, defaultError: 'memoria',
        preview: { intro: `Se iluminarán ${k} casillas, una tras otra. Memoriza el orden.`, frames: seq.map((c) => gridHtml(n, n, new Set([c]))), frameMs: 800, gapMs: 250 },
        prompt: `<p>Toca las ${k} casillas <b>en el mismo orden</b> en que se iluminaron.</p>`, timeRec: 25 + k * 2,
        explanation: `<p>Orden correcto (fila, columna desde 1): ${seq.map((c) => `(${Math.floor(c / n) + 1},${c % n + 1})`).join(' → ')}.</p>`,
        strategy: 'Convierte el recorrido en una trayectoria (un trazo) y repásala mentalmente como un dibujo con movimiento.',
        tags: ['secuencia-espacial'], skill: 'Memoria secuencial visoespacial', signature: 'corsi:' + seq.join(','),
      };
    },
  };
  gens.change = {
    levels: [1, 2, 3, 4],
    make(level, rng) {
      const [rows, cols, k, ms] = [null, [3, 3, 4, 2500], [3, 4, 6, 2500], [4, 4, 8, 2500], [4, 5, 10, 2000]][level];
      const pos = rng.sample(U.range(rows * cols), k);
      const objs = pos.map(() => ({ kind: rng.pick(KINDS), color: rng.pick(COLORS) }));
      const before = new Array(rows * cols).fill(''); pos.forEach((p, i) => { before[p] = shapeIcon(objs[i].kind, objs[i].color); });
      const ci = rng.int(0, k - 1); const changed = Object.assign({}, objs[ci]);
      const mode = level >= 3 ? rng.pick(['color', 'kind']) : 'kind';
      if (mode === 'color') changed.color = rng.pick(COLORS.filter((c) => c !== changed.color)); else changed.kind = rng.pick(KINDS.filter((x) => x !== changed.kind));
      const after = before.slice(); after[pos[ci]] = shapeIcon(changed.kind, changed.color);
      return {
        type: 'grid', grid: { rows, cols, mode: 'single', need: 1, cells: after }, answer: [pos[ci]], defaultError: 'memoria',
        preview: { intro: 'Memoriza las figuras y sus colores.', frames: [gridHtml(rows, cols, null, before)], frameMs: ms, gapMs: 900 },
        prompt: `<p>Una de las figuras ha cambiado de ${level >= 3 ? 'forma o de color' : 'forma'}. Tócala.</p>`, timeRec: 20,
        explanation: `<p>Cambió la figura de la fila ${Math.floor(pos[ci] / cols) + 1}, columna ${pos[ci] % cols + 1}: ${mode === 'color' ? 'mismo tipo, distinto color' : `antes ${S.SHAPE_NAMES[objs[ci].kind]}, después ${S.SHAPE_NAMES[changed.kind]}`}.</p><div class="pair">${gridHtml(rows, cols, null, before, 'small')}${gridHtml(rows, cols, null, after, 'small')}</div>`,
        strategy: 'Codifica la escena por zonas (arriba-izquierda, centro…) y nombra mentalmente pares forma-color en cada zona.',
        tags: ['deteccion-cambios'], skill: 'Memoria visual a corto plazo (detección de cambios)', signature: 'chg:' + pos.join(',') + objs.map((o) => o.kind + o.color).join(''),
      };
    },
  };
  gens.recognition = {
    levels: [2, 3, 4],
    make(level, rng) {
      const n = level === 4 ? 5 : 4; const k = [0, 0, 6, 7, 9][level];
      const base = new Set(rng.sample(U.range(n * n), k));
      const variants = [];
      const mut = (s, moves) => { const m = new Set(s); for (let i = 0; i < moves; i++) { const on = rng.pick([...m]); const off = rng.pick(U.range(n * n).filter((x) => !m.has(x))); m.delete(on); m.add(off); } return m; };
      const keyS = (s) => [...s].sort((a, b) => a - b).join(',');
      const seen = new Set([keyS(base)]);
      for (let t = 0; t < 50 && variants.length < 3; t++) { const v = mut(base, level === 4 ? 1 : rng.int(1, 2)); if (!seen.has(keyS(v))) { seen.add(keyS(v)); variants.push(v); } }
      if (variants.length < 3) return null;
      const opts = [{ html: S.gridPattern(n, base, 120), error: '' }].concat(variants.map((v) => ({ html: S.gridPattern(n, v, 120), error: 'memoria' })));
      const ch = B.choice(rng, opts);
      return Object.assign({
        type: 'choice', layout: 'visual', defaultError: 'memoria',
        preview: { intro: 'Memoriza este patrón.', frames: [S.gridPattern(n, base, 200)], frameMs: level === 4 ? 3000 : 3500, gapMs: 1500 },
        prompt: '<p>¿Cuál era el patrón que viste?</p>', timeRec: 25,
        explanation: `<p>El patrón original era:</p>${S.gridPattern(n, base, 120)}<p>Los distractores difieren en ${level === 4 ? 'una sola casilla desplazada' : 'una o dos casillas desplazadas'}.</p>`,
        strategy: 'Codifica el patrón como formas parciales (filas completas, diagonales, huecos) y fíjate en las casillas aisladas, que son las más fáciles de alterar.',
        tags: ['reconocimiento-patrones'], skill: 'Reconocimiento de patrones visuales', signature: 'rec:' + keyS(base),
      }, ch);
    },
  };
  gens.figureSeq = {
    levels: [1, 2, 3],
    make(level, rng) {
      const k = [0, 4, 5, 6][level];
      const seq = U.range(k).map(() => ({ kind: rng.pick(KINDS), color: rng.pick(COLORS) }));
      for (let i = 1; i < k; i++) if (seq[i].kind === seq[i - 1].kind && seq[i].color === seq[i - 1].color) return null;
      const row = (s) => `<div class="figrow">${s.map((o) => shapeIcon(o.kind, o.color)).join('')}</div>`;
      const sw = seq.slice(); const p = rng.int(0, k - 2); [sw[p], sw[p + 1]] = [sw[p + 1], sw[p]];
      const rep = seq.slice(); const q = rng.int(0, k - 1); rep[q] = { kind: rng.pick(KINDS.filter((x) => x !== seq[q].kind)), color: seq[q].color };
      const col = seq.slice(); const r = rng.int(0, k - 1); col[r] = { kind: seq[r].kind, color: rng.pick(COLORS.filter((x) => x !== seq[r].color)) };
      const opts = [{ html: row(seq), error: '' }, { html: row(sw), error: 'memoria' }, { html: row(rep), error: 'memoria' }, { html: row(col), error: 'atencion' }];
      if (!B.distinct(opts.map((o) => o.html))) return null;
      const ch = B.choice(rng, opts);
      return Object.assign({
        type: 'choice', layout: 'list', defaultError: 'memoria',
        preview: { intro: `Aparecerán ${k} figuras de una en una. Memoriza la secuencia (forma y color).`, frames: seq.map((o) => `<div class="flash">${S.wrap(120, 120, S.shape(o.kind, 60, 60, 40, 'solid', 0, o.color))}</div>`), frameMs: 1000, gapMs: 300 },
        prompt: '<p>¿Cuál es la secuencia que se presentó, en el orden correcto?</p>', timeRec: 25,
        explanation: `<p>Secuencia correcta:</p>${row(seq)}<p>Los distractores intercambian dos posiciones contiguas, cambian una forma o cambian un color.</p>`,
        strategy: 'Nombra cada figura en voz interna con forma y color ("círculo azul, rombo rosa…"): convertir lo visual en verbal ayuda a retener el orden.',
        tags: ['secuencia-figuras'], skill: 'Memoria de secuencias visuales', signature: 'fs:' + seq.map((o) => o.kind + o.color).join(''),
      }, ch);
    },
  };

  B.generativeModule({
    id: 'visualMemory', prefix: 'VM', name: 'Memoria visual', short: 'Mem. visual', color: '#c084fc',
    description: 'Posiciones, secuencias espaciales, detección de cambios, reconocimiento de patrones y secuencias de figuras.',
    instructions: '<p>Cada estímulo se muestra durante unos segundos y desaparece. <b>No uses papel ni hagas capturas de pantalla.</b> Mantén la vista en la pantalla durante la presentación.</p>',
    itemsPerSession: 8, includeInIndex: true, noPaper: true,
    generators: gens,
  });
  CX.vm = { gridHtml };
})(typeof window !== 'undefined' ? window : globalThis);
