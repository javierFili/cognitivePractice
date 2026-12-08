/* COGNITIVE X — Razonamiento abstracto: matrices 3×3 por reglas, secuencias visuales y analogías visuales.
 * Las opciones de las matrices se construyen como un árbol equilibrado (2^3 combinaciones de valores), de modo que
 * ninguna característica superficial (p. ej. "el valor más frecuente entre las opciones") delata la respuesta. */
(function (root) {
  'use strict';
  const CX = root.CX, S = CX.svg, B = CX.base, U = CX.util;

  const SHAPES = ['triangle', 'square', 'pentagon', 'hexagon', 'circle', 'diamond']; // índices 0-3 ordenados por nº de lados
  const FILLS = ['empty', 'striped', 'solid'];
  // Radios (px en celda de 84). Auditoría: con [10, 13, 16] y una reducción ×0,85 para 3-4 elementos, una figura «grande»
  // agrupada (13,6) medía casi lo mismo que una «mediana» sola (13): el atributo tamaño no era legible. Ahora los
  // tamaños difieren ≥ 33 % y no dependen del número de elementos (separación mínima entre centros: 35 px > 2·16).
  const SIZES = [8, 12, 16];
  const ATTR_NAMES = { shape: 'forma', count: 'número de elementos', fill: 'relleno', size: 'tamaño', rot: 'orientación' };
  const FILL_NAMES = ['vacío', 'rayado', 'sólido'];
  const describe = (attr, v) => attr === 'shape' ? S.SHAPE_NAMES[SHAPES[v]] : attr === 'fill' ? FILL_NAMES[v] : attr === 'size' ? ['pequeño', 'mediano', 'grande'][v] : attr === 'rot' ? (v * 90) + '°' : String(v);

  const LAYOUT = {
    1: [[0, 0]], 2: [[-0.23, 0], [0.23, 0]], 3: [[0, -0.2], [-0.22, 0.18], [0.22, 0.18]], 4: [[-0.21, -0.21], [0.21, -0.21], [-0.21, 0.21], [0.21, 0.21]],
  };
  /** Dibuja una celda: f = {shape, count, fill, size, rot} */
  function cell(f, size) {
    size = size || 84;
    const pts = LAYOUT[f.count] || LAYOUT[1];
    const r = SIZES[f.size] * (size / 84);
    let s = S.defs();
    for (const [dx, dy] of pts) s += S.shape(SHAPES[f.shape], size / 2 + dx * size, size / 2 + dy * size, r, FILLS[f.fill], (f.rot || 0) * 90);
    return S.wrap(size, size, s);
  }
  const keyOf = (f) => [f.shape, f.count, f.fill, f.size, f.rot || 0].join('-');

  /* --------- reglas por atributo --------- */
  const RANGE = { shape: [0, 5], count: [1, 4], fill: [0, 2], size: [0, 2], rot: [0, 3] };
  function makeRule(attr, type, rng) {
    const [lo, hi] = RANGE[attr];
    if (type === 'const') { // constante en cada fila, distinta entre filas
      const vals = rng.sample(U.range(hi - lo + 1).map((i) => i + lo), 3);
      return { attr, type, rows: vals.map((v) => [v, v, v]), text: `${ATTR_NAMES[attr]}: constante dentro de cada fila (${vals.map((v) => describe(attr, v)).join(', ')}).` };
    }
    if (type === 'prog') {
      const top = attr === 'shape' ? 3 : hi, bot = attr === 'shape' ? 0 : lo;
      const d = rng.pick([1, -1]);
      const rows = U.range(3).map(() => { const start = d > 0 ? rng.int(bot, top - 2) : rng.int(bot + 2, top); return [start, start + d, start + 2 * d]; });
      const what = attr === 'shape' ? `el número de lados ${d > 0 ? 'aumenta' : 'disminuye'} en 1` : attr === 'rot' ? `gira ${d > 0 ? '90° en sentido horario' : '90° en sentido antihorario'}` : `${d > 0 ? 'aumenta' : 'disminuye'} un paso`;
      return { attr, type, d, rows, text: `${ATTR_NAMES[attr]}: progresión en cada fila (de izquierda a derecha ${what}).` };
    }
    if (type === 'dist3') { // cuadrado latino: cada fila y cada columna contienen los tres valores
      const vals = rng.sample(U.range(hi - lo + 1).map((i) => i + lo), 3); const sh = rng.pick([1, 2]);
      const rows = U.range(3).map((r) => U.range(3).map((c) => vals[(c + r * sh) % 3]));
      return { attr, type, rows, vals, text: `${ATTR_NAMES[attr]}: los tres valores (${vals.map((v) => describe(attr, v)).join(', ')}) aparecen una vez en cada fila y en cada columna.` };
    }
    if (type === 'arith') { // solo count: tercera = primera + segunda
      const rows = U.range(3).map(() => { const a = rng.int(1, 2), b = rng.int(1, 4 - a); return [a, b, a + b]; });
      return { attr, type, rows, text: 'número de elementos: en cada fila, el tercero es la suma de los dos primeros.' };
    }
    if (type === 'fixed') { const v = rng.int(lo, hi); return { attr, type, rows: [[v, v, v], [v, v, v], [v, v, v]], text: null }; }
    return null;
  }

  function altValue(rule, correct, rng) {
    const [lo, hi] = RANGE[rule.attr];
    const cands = [];
    if (rule.type === 'prog') { cands.push(correct + rule.d, correct - rule.d, correct - 2 * rule.d); }
    if (rule.type === 'dist3') cands.push(...rule.vals);
    if (rule.type === 'arith') cands.push(correct + 1, correct - 1, Math.abs(rule.rows[2][0] - rule.rows[2][1]));
    if (rule.type === 'const') cands.push(...rule.rows.map((r) => r[0]));
    cands.push(...U.range(hi - lo + 1).map((i) => i + lo));
    const ok = cands.filter((v) => v !== correct && v >= lo && v <= hi && !(rule.attr === 'rot' && false));
    return ok.length ? (rng.chance(0.75) ? ok[0] : rng.pick(ok)) : null;
  }

  function matrixItem(level, rng) {
    // Selección de reglas según el nivel
    const plan = [];
    if (level === 1) plan.push(rng.pick([['count', 'prog'], ['shape', 'const'], ['fill', 'prog'], ['size', 'prog']]));
    if (level === 2) plan.push(rng.pick([['count', 'prog'], ['shape', 'dist3']]), rng.pick([['fill', 'dist3'], ['size', 'prog']]));
    if (level === 3) plan.push(['shape', 'dist3'], rng.pick([['count', 'prog'], ['count', 'dist3']]), rng.pick([['fill', 'dist3'], ['size', 'dist3']]));
    if (level === 4) {
      if (rng.chance(0.5)) plan.push(['shape', 'prog'], ['count', 'arith'], ['fill', 'dist3'], ['size', 'dist3']);
      else plan.push(['rot', 'prog'], ['count', 'dist3'], ['fill', 'dist3'], ['size', 'prog']);
    }
    const used = new Set(plan.map((p) => p[0]));
    const rules = plan.map(([a, t]) => makeRule(a, t, rng));
    if (used.has('rot')) rules.push({ attr: 'shape', type: 'fixed', rows: [[0, 0, 0], [0, 0, 0], [0, 0, 0]], text: null }); // triángulo
    for (const a of ['shape', 'count', 'fill', 'size']) if (!used.has(a) && !rules.some((r) => r.attr === a)) rules.push(makeRule(a, 'fixed', rng));
    // No mezclar círculo con reglas de orientación
    const grid = U.range(3).map((r) => U.range(3).map((c) => { const f = { rot: 0 }; rules.forEach((ru) => { f[ru.attr] = ru.rows[r][c]; }); return f; }));
    const answer = grid[2][2];
    // árbol equilibrado de 3 atributos (preferir los que varían)
    const varying = rules.filter((r) => r.type !== 'fixed');
    const fixed = rules.filter((r) => r.type === 'fixed' && r.attr !== 'shape' || (r.type === 'fixed' && !used.has('rot')));
    const tree = rng.shuffle(varying).slice(0, 3);
    while (tree.length < 3) { const f = fixed.find((r) => !tree.includes(r)); if (!f) break; tree.push(f); }
    const alts = tree.map((r) => altValue(r, answer[r.attr], rng));
    if (alts.some((a) => a == null)) return null;
    const opts = [];
    for (let mask = 0; mask < 8; mask++) {
      const f = Object.assign({}, answer);
      tree.forEach((r, i) => { if (mask & (1 << i)) f[r.attr] = alts[i]; });
      const wrongAttrs = tree.filter((_, i) => mask & (1 << i)).map((r) => r.attr);
      opts.push({ html: cell(f, 84), key: keyOf(f), error: mask === 0 ? '' : (wrongAttrs.length > 1 ? 'razonamiento' : 'atencion'), note: wrongAttrs.length ? 'Falla: ' + wrongAttrs.map((a) => ATTR_NAMES[a]).join(', ') : '' });
    }
    if (new Set(opts.map((o) => o.key)).size !== 8) return null;
    // Ninguna celda del enunciado debe coincidir con la respuesta salvo que la regla lo implique, eso es válido; continuar.
    const ch = B.choice(rng, opts);
    let m = '<div class="matrix3">';
    for (let r = 0; r < 3; r++) for (let c = 0; c < 3; c++) m += `<div class="mcell">${r === 2 && c === 2 ? '<span class="qmark">?</span>' : cell(grid[r][c], 84)}</div>`;
    m += '</div>';
    const ruleTexts = rules.filter((r) => r.text).map((r) => `<li>${r.text}</li>`).join('');
    const fixedTexts = rules.filter((r) => r.type === 'fixed').map((r) => ATTR_NAMES[r.attr]).join(', ');
    return Object.assign({
      type: 'choice', layout: 'visual-8', timeRec: [0, 45, 75, 120, 180][level],
      prompt: '<p>Observa las filas de la matriz. ¿Qué figura completa la casilla vacía?</p>',
      stimulus: m,
      explanation: `<p>Reglas que actúan en cada fila (y que también se cumplen por columnas):</p><ul>${ruleTexts}</ul>${fixedTexts ? `<p>Sin cambios: ${fixedTexts}.</p>` : ''}<p>Aplicándolas a la tercera fila, la casilla vacía debe ser: ${rules.map((r) => ATTR_NAMES[r.attr] + ' = ' + describe(r.attr, answer[r.attr])).join('; ')}.</p><p>Cada alternativa incorrecta acierta en algunos atributos y falla en al menos uno; por eso hay que verificar <b>todas</b> las reglas, no solo la más evidente.</p>`,
      strategy: 'Analiza un atributo cada vez (forma, número, relleno, tamaño, orientación) y escribe su regla por filas; compruébala en la segunda fila antes de aplicarla a la tercera. Construye la respuesta antes de mirar las opciones.',
      tags: ['matrices', 'reglas-' + rules.filter((r) => r.type !== 'fixed').length], skill: 'Inducción de reglas sobre varios atributos simultáneos',
      signature: 'mx:' + grid.flat().map(keyOf).join('|'),
    }, ch);
  }

  function sequenceItem(level, rng) {
    // 5 términos y el 6.º se pregunta. Reglas cíclicas o progresivas sobre 1-3 atributos.
    const n = 5;
    const attrs = level === 1 ? ['rot'] : level === 2 ? ['rot', 'count'] : ['rot', 'count', 'fill'];
    const shape = rng.pick([0, 5]); // triángulo o rombo (orientación perceptible)
    const rotStep = shape === 5 ? 1 : rng.pick([1, 3]); // rombo: girar 90 es igual que 0 → usar paso de 45°
    const seq = [];
    const startCount = rng.int(1, 2);
    const fillCycle = rng.shuffle([0, 1, 2]);
    const rot0 = rng.int(0, 7) * 45;
    const countPattern = level >= 3 ? [1, 2, 3, 2, 1, 2, 3, 2] : null; // vaivén
    for (let i = 0; i <= n; i++) {
      seq.push({
        shape, size: 1, rot: 0,
        _rotDeg: (rot0 + (shape === 5 ? i * 45 * rotStep : i * 90 * rotStep)) % 360,
        count: attrs.includes('count') ? (countPattern ? countPattern[(i + startCount) % 4 + 0] : ((startCount - 1 + i) % 4) + 1) : 1,
        fill: attrs.includes('fill') ? fillCycle[i % 3] : 1,
      });
    }
    const draw = (f) => {
      const pts = LAYOUT[f.count]; const r = SIZES[1] * (f.count >= 3 ? 0.85 : 1); let s = S.defs();
      for (const [dx, dy] of pts) s += S.shape(SHAPES[f.shape], 42 + dx * 84, 42 + dy * 84, r, FILLS[f.fill], f._rotDeg);
      // marcador de orientación: punto en el vértice "superior" antes de girar
      return S.wrap(84, 84, s + `<g transform="translate(42 42) rotate(${f._rotDeg})"><circle cx="0" cy="-34" r="4" fill="${S.COLORS.accent}"/></g>`);
    };
    const ans = seq[n];
    const variants = [];
    const rotAlt = Object.assign({}, ans, { _rotDeg: (ans._rotDeg + (shape === 5 ? 45 : 90)) % 360 });
    const rotAlt2 = Object.assign({}, ans, { _rotDeg: (ans._rotDeg + 180) % 360 });
    const rotAlt3 = Object.assign({}, ans, { _rotDeg: seq[n - 1]._rotDeg });
    const rotAlt4 = Object.assign({}, ans, { _rotDeg: (ans._rotDeg + 360 - (shape === 5 ? 90 : 90)) % 360 });
    variants.push(rotAlt, rotAlt2, rotAlt3, rotAlt4);
    if (attrs.includes('count')) variants.push(Object.assign({}, ans, { count: ans.count === 4 ? 3 : ans.count + 1 }), Object.assign({}, rotAlt, { count: ans.count === 1 ? 2 : ans.count - 1 }));
    if (attrs.includes('fill')) variants.push(Object.assign({}, ans, { fill: (ans.fill + 1) % 3 }), Object.assign({}, rotAlt2, { fill: (ans.fill + 2) % 3 }));
    const k = (f) => [f.count, f.fill, f._rotDeg].join('-');
    const seen = new Set([k(ans)]); const ds = [];
    for (const v of rng.shuffle(variants)) { if (!seen.has(k(v))) { seen.add(k(v)); ds.push(v); } if (ds.length === 4) break; }
    if (ds.length < 3) return null;
    const opts = [{ html: draw(ans), error: '' }].concat(ds.map((d) => ({ html: draw(d), error: 'atencion' })));
    const ch = B.choice(rng, opts);
    const stim = '<div class="seq-row">' + seq.slice(0, n).map((f) => `<div class="mcell">${draw(f)}</div>`).join('') + '<div class="mcell"><span class="qmark">?</span></div></div>';
    const rules = [`orientación: gira ${shape === 5 ? '45° en sentido horario' : rotStep === 3 ? '90° en sentido antihorario' : '90° en sentido horario'} en cada paso (sigue el punto cian)`];
    if (attrs.includes('count')) rules.push(countPattern ? 'número de elementos: sube y baja en vaivén (1, 2, 3, 2, 1, …)' : 'número de elementos: aumenta de uno en uno y vuelve a 1 tras 4');
    if (attrs.includes('fill')) rules.push('relleno: ciclo de tres estados que se repite');
    return Object.assign({
      type: 'choice', layout: 'visual', timeRec: [0, 40, 60, 90, 120][level], prompt: '<p>¿Qué figura continúa la secuencia?</p>', stimulus: stim,
      explanation: `<p>Reglas simultáneas:</p><ul>${rules.map((r) => `<li>${r}</li>`).join('')}</ul><p>Aplicadas al sexto término dan la opción correcta; las alternativas fallan en al menos una regla.</p>`,
      strategy: 'Sigue un solo elemento o marcador a lo largo de la secuencia y anota cómo cambia; después repite con el siguiente atributo.',
      tags: ['secuencias-visuales'], skill: 'Detección de reglas de cambio en secuencias visuales', signature: 'seq:' + seq.map(k).join('|'),
    }, ch);
  }

  function analogyItem(level, rng) {
    const changeable = level === 2 ? 2 : 3;
    const A = { shape: rng.int(0, 5), count: rng.int(1, 2), fill: rng.int(0, 1), size: rng.int(0, 1), rot: 0 };
    const attrs = rng.sample(['count', 'fill', 'size'], Math.min(changeable, 3));
    const Bf = Object.assign({}, A);
    const deltas = {};
    attrs.forEach((a) => { const [lo, hi] = RANGE[a]; const d = A[a] < hi ? 1 : -1; deltas[a] = d; Bf[a] = A[a] + d; if (a === 'count' && level === 4 && A.count === 1) { deltas[a] = 2; Bf[a] = 3; } });
    // C comparte con A los atributos que cambian (evita ambigüedad absoluto/relativo) y difiere en la forma (y tamaño si no cambia)
    const C = Object.assign({}, A, { shape: (A.shape + rng.int(1, 5)) % 6 });
    const D = Object.assign({}, C); attrs.forEach((a) => { D[a] = Bf[a]; });
    const ds = [];
    const push = (f, err) => { if (keyOf(f) !== keyOf(D) && !ds.some((x) => keyOf(x.f) === keyOf(f))) ds.push({ f, err }); };
    attrs.forEach((a) => { const f = Object.assign({}, D); f[a] = C[a]; push(f, 'atencion'); });
    push(Object.assign({}, Bf), 'interpretacion'); // copia B (mantiene la forma de A)
    push(Object.assign({}, D, { shape: A.shape === D.shape ? (D.shape + 1) % 6 : A.shape }), 'interpretacion');
    if (ds.length < 3) return null;
    const opts = [{ html: cell(D), error: '' }].concat(rng.sample(ds, Math.min(level === 4 ? 4 : 3, ds.length)).map((d) => ({ html: cell(d.f), error: d.err })));
    const ch = B.choice(rng, opts);
    const stim = `<div class="analogy"><div class="mcell">${cell(A)}</div><span class="op">es a</span><div class="mcell">${cell(Bf)}</div><span class="op">como</span><div class="mcell">${cell(C)}</div><span class="op">es a</span><div class="mcell"><span class="qmark">?</span></div></div>`;
    return Object.assign({
      type: 'choice', layout: 'visual', timeRec: [0, 30, 45, 60, 90][level], prompt: '<p>Completa la analogía visual: aplica a la tercera figura la misma transformación que convierte la primera en la segunda.</p>', stimulus: stim,
      explanation: `<p>De la 1.ª a la 2.ª figura cambian: ${attrs.map((a) => `${ATTR_NAMES[a]} (${describe(a, A[a])} → ${describe(a, Bf[a])})`).join('; ')}. La forma se conserva. Aplicando lo mismo a la 3.ª figura (${S.SHAPE_NAMES[SHAPES[C.shape]]}) se obtiene la respuesta. Las alternativas omiten uno de los cambios o copian la forma equivocada.</p>`,
      strategy: 'Enumera todas las diferencias entre las dos primeras figuras (no solo la más visible) y aplícalas una por una a la tercera.',
      tags: ['analogias-visuales'], skill: 'Abstracción de transformaciones', signature: 'an:' + [A, Bf, C].map(keyOf).join('|'),
    }, ch);
  }

  B.generativeModule({
    id: 'abstract', prefix: 'ABS', name: 'Razonamiento abstracto', short: 'Abstracto', color: '#a78bfa',
    description: 'Matrices de figuras con varias reglas simultáneas, secuencias visuales y analogías visuales.',
    instructions: '<p>Cada ejercicio contiene una o varias <b>reglas</b> que afectan a forma, número, relleno, tamaño u orientación. En las matrices hay 8 opciones construidas para que no se pueda acertar por eliminación: hay que deducir la figura completa.</p>',
    itemsPerSession: 8, includeInIndex: true,
    generators: {
      matrix: { levels: [1, 2, 3, 4], make: matrixItem },
      sequence: { levels: [1, 2, 3], make: sequenceItem },
      analogy: { levels: [2, 3, 4], make: analogyItem },
    },
  });
  CX.abstractRender = { cell };
})(typeof window !== 'undefined' ? window : globalThis);
