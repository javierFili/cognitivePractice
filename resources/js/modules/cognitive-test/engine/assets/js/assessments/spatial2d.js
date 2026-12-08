/* COGNITIVE X — Inteligencia espacial 2D: rotación vs. reflexión, simetrías, plegado y perforado de papel,
 * superposición de transparencias y composición de transformaciones. Todo se calcula y verifica por código. */
(function (root) {
  'use strict';
  const CX = root.CX, S = CX.svg, B = CX.base, U = CX.util, P = S.polyo;

  function chiralPiece(rng, n) {
    for (let t = 0; t < 200; t++) { const c = P.random(rng, n); if (P.isChiral(c) && P.noRotSym(c)) return c; }
    return null;
  }

  /* ---------- Rotación mental 2D ---------- */
  function rotationItem(level, rng) {
    const n = [0, 5, 6, 7, 8][level];
    const piece = chiralPiece(rng, n); if (!piece) return null;
    const step = level <= 2 ? 90 : level === 3 ? 45 : 30;
    const all = U.range(360 / step).map((i) => i * step);
    const a0 = rng.pick(all.filter((a) => a !== 0));
    const angles = [a0].concat(rng.sample(all.filter((a) => a !== a0), 3));
    const mir = P.mirror(piece);
    const opts = [{ html: P.draw(piece, 140, angles[0]), error: '' }];
    const nMir = level === 4 ? 2 : 3;
    for (let i = 1; i <= nMir; i++) opts.push({ html: P.draw(mir, 140, angles[i]), error: 'razonamiento', note: 'Imagen especular girada' });
    if (level === 4) {
      // pieza distinta: mueve una celda del extremo
      let other = null;
      for (let t = 0; t < 100 && !other; t++) {
        const c = piece.slice(); const rm = c.splice(rng.int(0, c.length - 1), 1)[0];
        const [x, y] = rng.pick(c); const [dx, dy] = rng.pick([[1, 0], [-1, 0], [0, 1], [0, -1]]);
        if (c.some((q) => q[0] === x + dx && q[1] === y + dy) || (x + dx === rm[0] && y + dy === rm[1])) continue;
        const cand = c.concat([[x + dx, y + dy]]);
        // conectividad
        const seen = new Set(['0']); const st = [0];
        while (st.length) { const i = st.pop(); cand.forEach((q, j) => { if (!seen.has(String(j)) && Math.abs(q[0] - cand[i][0]) + Math.abs(q[1] - cand[i][1]) === 1) { seen.add(String(j)); st.push(j); } }); }
        if (seen.size !== cand.length) continue;
        const keys = new Set([...P.rotations(piece), ...P.rotations(mir)].map(P.key));
        if (!keys.has(P.key(cand))) other = cand;
      }
      if (!other) return null;
      opts.push({ html: P.draw(other, 140, angles[3]), error: 'atencion', note: 'Figura diferente' });
    }
    const ch = B.choice(rng, opts);
    return Object.assign({
      type: 'choice', layout: 'visual', timeRec: [0, 30, 45, 60, 90][level],
      prompt: '<p>¿Cuál de las opciones es <b>la misma figura</b> que el modelo, solo <b>girada</b> dentro del plano (sin darle la vuelta)?</p>',
      stimulus: P.draw(piece, 200, 0),
      explanation: `<p>La figura correcta es el modelo girado ${angles[0]}° en sentido horario. ${level === 4 ? 'Dos opciones son la imagen especular (habría que voltear la pieza) y una es una pieza con una celda cambiada de lugar.' : 'Las demás son su imagen especular girada: ninguna rotación las hace coincidir con el modelo.'}</p>`,
      strategy: 'Localiza un rasgo asimétrico (p. ej. la "pata" que sobresale) y comprueba hacia qué lado queda respecto a otro rasgo al girar. Si para hacerlo coincidir necesitarías "darle la vuelta", es la imagen especular.',
      tags: ['rotacion-2d', 'quiralidad'], skill: 'Rotación mental en el plano', signature: 'r2:' + P.key(piece),
    }, ch);
  }

  /* ---------- Simetría ---------- */
  function symmetryItem(level, rng) {
    const n = level === 1 ? 4 : 6;
    const axis = level === 1 ? 'v' : level === 2 ? rng.pick(['v', 'h']) : 'd';
    const refl = (i) => { const r = Math.floor(i / n), c = i % n; if (axis === 'v') return r * n + (n - 1 - c); if (axis === 'h') return (n - 1 - r) * n + c; return c * n + r; };
    const inHalf = (i) => { const r = Math.floor(i / n), c = i % n; return axis === 'v' ? c < n / 2 : axis === 'h' ? r < n / 2 : c > r; };
    const half = U.range(n * n).filter(inHalf);
    const k = level === 1 ? 4 : level === 2 ? 6 : 7;
    const chosen = rng.sample(half, k);
    const full = new Set(chosen.concat(chosen.map(refl)));
    const translate = new Set(chosen.concat(chosen.map((i) => { const r = Math.floor(i / n), c = i % n; return axis === 'v' ? r * n + c + n / 2 : axis === 'h' ? (r + n / 2) * n + c : (r + 2) * n + c; }).filter((x) => x >= 0 && x < n * n)));
    // reflejo respecto a otro eje (error de eje)
    const otherRefl = (i) => { const r = Math.floor(i / n), c = i % n; if (axis === 'v') return (n - 1 - r) * n + (n - 1 - c); if (axis === 'h') return (n - 1 - r) * n + (n - 1 - c); return (n - 1 - c) * n + (n - 1 - r); };
    const wrongAxis = new Set(chosen.concat(chosen.map(otherRefl)));
    const offOne = new Set(full); const mirrored = chosen.map(refl).filter((x) => !chosen.includes(x));
    const drop = rng.pick(mirrored); offOne.delete(drop);
    const nb = [drop - 1, drop + 1, drop - n, drop + n].filter((x) => x >= 0 && x < n * n && !full.has(x) && !inHalf(x));
    if (nb.length) offOne.add(rng.pick(nb)); else return null;
    const sets = [full, translate, wrongAxis, offOne];
    const keys = sets.map((s) => [...s].sort((a, b) => a - b).join(','));
    if (new Set(keys).size !== 4) return null;
    const errs = ['', 'conceptual', 'razonamiento', 'atencion'];
    const opts = sets.map((s, i) => ({ html: S.gridPattern(n, s, 130, { axis }), error: errs[i] }));
    const ch = B.choice(rng, opts);
    const axisName = { v: 'vertical', h: 'horizontal', d: 'diagonal' }[axis];
    return Object.assign({
      type: 'choice', layout: 'visual', timeRec: [0, 30, 45, 75, 90][level],
      prompt: `<p>Completa la figura para que sea <b>simétrica respecto al eje ${axisName}</b> (línea discontinua). ¿Qué opción es el resultado correcto?</p>`,
      stimulus: S.gridPattern(n, new Set(chosen), 200, { axis }),
      explanation: `<p>En una simetría axial, cada celda se refleja a la <b>misma distancia</b> del eje, al otro lado y sobre la perpendicular al eje. Las alternativas son: una copia desplazada (traslación, no reflexión), una reflexión respecto a otro eje o centro, y una reflexión con una celda mal colocada.</p>`,
      strategy: 'Refleja celda por celda midiendo la distancia al eje; no copies el dibujo "en bloque". Con eje diagonal, la fila y la columna de cada celda se intercambian.',
      tags: ['simetria'], skill: 'Simetría axial', signature: 'sym:' + axis + keys[0],
    }, ch);
  }

  /* ---------- Plegado y perforado de papel ---------- */
  function paperItem(level, rng) {
    const n = 4; // retícula 4×4 de posiciones de agujero
    const folds = level === 3 ? [rng.pick(['L', 'T'])] : rng.pick([['L', 'T'], ['T', 'L'], ['L', 'L2']]);
    // Estado: región visible del papel tras los pliegues. 'L' = mitad izquierda sobre la derecha; 'T' = mitad superior sobre la inferior;
    // 'L2' = tras L, la mitad izquierda de lo que queda (columna 2) sobre la columna 3.
    let cols = [0, 1, 2, 3], rows = [0, 1, 2, 3];
    const reflections = [];
    for (const f of folds) {
      if (f === 'L') { reflections.push((r, c) => [r, 3 - c]); cols = [2, 3]; }
      if (f === 'T') { reflections.push((r, c) => [3 - r, c]); rows = [2, 3]; }
      if (f === 'L2') { reflections.push((r, c) => [r, c === 2 ? 3 : c === 3 ? 2 : c]); cols = [3]; }
    }
    const pr = rng.pick(rows), pc = rng.pick(cols);
    // Desplegar: aplicar reflexiones en orden inverso, acumulando agujeros
    let holes = [[pr, pc]];
    for (let i = reflections.length - 1; i >= 0; i--) holes = holes.concat(holes.map(([r, c]) => reflections[i](r, c)));
    const toSet = (hs) => new Set(hs.map(([r, c]) => r * n + c));
    const correct = toSet(holes);
    const lastOnly = toSet([[pr, pc], reflections[reflections.length - 1](pr, pc)]);
    const wrongAxis = toSet(holes.map(([r, c]) => [3 - r, 3 - c]).concat([[pr, pc]]));
    const shifted = toSet(holes.map(([r, c]) => [r, (c + 1) % 4]));
    const noUnfold = toSet([[pr, pc]]);
    const sets = [correct, lastOnly, wrongAxis, shifted, noUnfold];
    const seen = new Set(); const uniq = [];
    const errs = ['', 'razonamiento', 'razonamiento', 'atencion', 'conceptual'];
    sets.forEach((s, i) => { const k = [...s].sort().join(','); if (!seen.has(k)) { seen.add(k); uniq.push({ s, e: errs[i] }); } });
    if (uniq.length < 4) return null;
    const opts = uniq.slice(0, 4).map((u) => ({ html: S.gridPattern(n, u.s, 120, { holes: true }), error: u.e }));
    const ch = B.choice(rng, opts);
    // Dibujo de los pasos
    const step = (vcols, vrows, foldLine, punch) => {
      const sz = 120, cell = 24, ox = 12, oy = 12;
      let s = `<rect x="${ox + vcols[0] * cell}" y="${oy + vrows[0] * cell}" width="${vcols.length * cell}" height="${vrows.length * cell}" fill="#1f2750" stroke="${S.COLORS.line}" stroke-width="1.5"/>`;
      if (foldLine === 'L' || foldLine === 'L2') { const x = ox + (foldLine === 'L' ? 2 : 3) * cell; s += `<line x1="${x}" y1="${oy + vrows[0] * cell - 6}" x2="${x}" y2="${oy + (vrows[vrows.length - 1] + 1) * cell + 6}" stroke="${S.COLORS.accent}" stroke-dasharray="4 3" stroke-width="2"/><path d="M${x - 22} ${oy + vrows[0] * cell + 8} q 22 -18 40 0" fill="none" stroke="${S.COLORS.violet}" stroke-width="2" marker-end="url(#pf-ah)"/>`; }
      if (foldLine === 'T') { const y = oy + 2 * cell; s += `<line x1="${ox + vcols[0] * cell - 6}" y1="${y}" x2="${ox + (vcols[vcols.length - 1] + 1) * cell + 6}" y2="${y}" stroke="${S.COLORS.accent}" stroke-dasharray="4 3" stroke-width="2"/><path d="M${ox + vcols[0] * cell + 8} ${y - 22} q -18 22 0 40" fill="none" stroke="${S.COLORS.violet}" stroke-width="2" marker-end="url(#pf-ah)"/>`; }
      if (punch) s += `<circle cx="${ox + punch[1] * cell + cell / 2}" cy="${oy + punch[0] * cell + cell / 2}" r="6" fill="${S.COLORS.accent}"/>`;
      return S.wrap(sz, sz, `<defs><marker id="pf-ah" markerWidth="7" markerHeight="7" refX="5" refY="3.5" orient="auto"><path d="M0,0 L7,3.5 L0,7 z" fill="${S.COLORS.violet}"/></marker></defs>` + s);
    };
    let c2 = [0, 1, 2, 3], r2 = [0, 1, 2, 3]; const frames = [];
    for (const f of folds) { frames.push(step(c2, r2, f, null)); if (f === 'L') c2 = [2, 3]; if (f === 'T') r2 = [2, 3]; if (f === 'L2') c2 = [3]; }
    frames.push(step(c2, r2, null, [pr, pc]));
    const stim = '<div class="seq-row">' + frames.map((f, i) => `<div class="mcell step"><small>${i < folds.length ? 'Pliegue ' + (i + 1) : 'Perforación'}</small>${f}</div>`).join('') + '</div>';
    return Object.assign({
      type: 'choice', layout: 'visual', timeRec: level === 3 ? 75 : 120,
      prompt: `<p>Una hoja cuadrada se pliega como indican las flechas (la parte izquierda o superior se dobla sobre la otra, siguiendo la línea discontinua). Con el papel plegado se hace un agujero que atraviesa todas las capas. ¿Cómo queda la hoja al desplegarla?</p>`,
      stimulus: stim,
      explanation: `<p>Se despliega en orden inverso: cada pliegue refleja todos los agujeros existentes respecto a su línea de pliegue, duplicándolos. Con ${folds.length} pliegue(s) hay ${correct.size} agujeros. Las alternativas olvidan un pliegue, reflejan respecto al eje equivocado, desplazan los agujeros o no despliegan.</p>`,
      strategy: 'Despliega paso a paso empezando por el último pliegue. En cada paso, refleja todos los agujeros que ya tienes respecto a esa línea (como un espejo).',
      tags: ['plegado-papel', 'simetria'], skill: 'Visualización de transformaciones secuenciales', signature: 'pf:' + folds.join() + pr + pc,
    }, ch);
  }

  /* ---------- Superposición de transparencias ---------- */
  function overlayItem(level, rng) {
    const n = 4;
    const A = new Set(rng.sample(U.range(16), 5)), Bs = new Set(rng.sample(U.range(16), 5));
    const inter = [...A].filter((x) => Bs.has(x));
    if (inter.length < 1 || inter.length > 3) return null;
    const union = new Set([...A, ...Bs]); const xor = new Set([...union].filter((x) => !(A.has(x) && Bs.has(x))));
    const andS = new Set(inter);
    const rule = level === 2 ? 'union' : 'xor';
    const correct = rule === 'union' ? union : xor;
    const other = rule === 'union' ? xor : union;
    const bFlip = new Set([...Bs].map((i) => Math.floor(i / n) * n + (n - 1 - (i % n))));
    const flipped = rule === 'union' ? new Set([...A, ...bFlip]) : new Set([...new Set([...A, ...bFlip])].filter((x) => !(A.has(x) && bFlip.has(x))));
    const sets = [correct, other, andS, flipped];
    const keys = sets.map((s) => [...s].sort((a, b) => a - b).join(','));
    if (new Set(keys).size !== 4) return null;
    const opts = sets.map((s, i) => ({ html: S.gridPattern(n, s, 120), error: ['', 'interpretacion', 'interpretacion', 'atencion'][i] }));
    const ch = B.choice(rng, opts);
    const ruleText = rule === 'union' ? 'Las dos transparencias se colocan una encima de la otra, sin girarlas. ¿Qué se ve?' : 'Las dos transparencias se superponen sin girarlas. Donde <b>coinciden</b> dos casillas coloreadas, se <b>anulan</b> (quedan vacías). ¿Cuál es el resultado?';
    return Object.assign({
      type: 'choice', layout: 'visual', timeRec: level === 2 ? 45 : 75,
      prompt: `<p>${ruleText}</p>`,
      stimulus: `<div class="analogy"><div class="mcell">${S.gridPattern(n, A, 120)}</div><span class="op">+</span><div class="mcell">${S.gridPattern(n, Bs, 120)}</div></div>`,
      explanation: `<p>Las casillas coloreadas en ambas son ${inter.length}. ${rule === 'union' ? 'Al superponer se ve toda casilla coloreada en al menos una transparencia.' : 'Esas casillas comunes se anulan; el resto de casillas coloreadas se mantiene.'} Las alternativas aplican la regla contraria, muestran solo las coincidencias o reflejan la segunda transparencia.</p>`,
      strategy: 'Recorre la cuadrícula casilla a casilla comparando ambas transparencias en la misma posición; marca primero las coincidencias.',
      tags: ['superposicion'], skill: 'Integración visual de figuras superpuestas', signature: 'ov:' + keys[0] + rule,
    }, ch);
  }

  /* ---------- Composición de transformaciones ---------- */
  function transformItem(level, rng) {
    const piece = chiralPiece(rng, level === 3 ? 6 : 7); if (!piece) return null;
    const ops = {
      R: { f: P.rot90, t: 'girar 90° en sentido horario' },
      L: { f: (c) => P.rot90(P.rot90(P.rot90(c))), t: 'girar 90° en sentido antihorario' },
      H: { f: P.mirror, t: 'reflejar horizontalmente (izquierda ↔ derecha)' },
      V: { f: (c) => c.map(([x, y]) => [x, -y]), t: 'reflejar verticalmente (arriba ↔ abajo)' },
      T: { f: (c) => P.rot90(P.rot90(c)), t: 'girar 180°' },
    };
    const seqLen = level === 3 ? 2 : 3;
    let seq;
    for (let t = 0; t < 30; t++) { seq = U.range(seqLen).map(() => rng.pick(Object.keys(ops))); if (new Set(seq).size === seqLen) break; }
    const apply = (c, s) => s.reduce((acc, o) => ops[o].f(acc), c);
    const correct = apply(piece, seq);
    const cands = [
      { c: correct, e: '' },
      { c: apply(piece, seq.slice().reverse()), e: 'razonamiento' },
      { c: apply(piece, seq.slice(0, -1)), e: 'atencion' },
      { c: apply(piece, seq.map((o) => ({ R: 'L', L: 'R', H: 'V', V: 'H', T: 'T' }[o]))), e: 'conceptual' },
      { c: P.mirror(correct), e: 'razonamiento' },
      { c: apply(piece, seq.slice(1)), e: 'atencion' },
    ];
    const seen = new Set(); const uniq = [];
    cands.forEach((x) => { const k = P.key(x.c); if (!seen.has(k)) { seen.add(k); uniq.push(x); } });
    if (uniq.length < 4 || uniq[0].c !== correct) return null;
    const opts = uniq.slice(0, 4).map((x) => ({ html: P.draw(x.c, 130, 0), error: x.e }));
    const ch = B.choice(rng, opts);
    return Object.assign({
      type: 'choice', layout: 'visual', timeRec: level === 3 ? 75 : 120,
      prompt: `<p>Aplica al modelo, <b>en este orden</b>:</p><ol>${seq.map((o) => `<li>${ops[o].t}</li>`).join('')}</ol><p>¿Qué figura se obtiene?</p>`,
      stimulus: P.draw(piece, 180, 0),
      explanation: `<p>Aplicando las operaciones en orden (${seq.map((o) => ops[o].t).join(' → ')}) se obtiene la opción correcta. El orden importa: un giro seguido de una reflexión no equivale en general a la reflexión seguida del giro. Las alternativas corresponden a orden inverso, a omitir un paso, a confundir el sentido o eje, o a la imagen especular del resultado.</p>`,
      strategy: 'Sigue una sola celda distintiva (un extremo) a través de cada operación y anota su posición tras cada paso; luego comprueba un segundo extremo.',
      tags: ['transformaciones', 'orientacion'], skill: 'Composición de transformaciones geométricas', signature: 'tf:' + P.key(piece) + seq.join(''),
    }, ch);
  }

  B.generativeModule({
    id: 'spatial2d', prefix: 'S2D', name: 'Inteligencia espacial 2D', short: 'Espacial 2D', color: '#38bdf8',
    description: 'Rotación frente a reflexión, simetrías, plegado de papel, transparencias superpuestas y composición de transformaciones.',
    instructions: '<p>Ejercicios gráficos en el plano. "Girar" significa rotar la figura sin levantarla de la mesa; "reflejar" o "dar la vuelta" produce su imagen especular. Resuelve mentalmente: puedes usar papel para anotar, pero no recortar ni plegar papel real.</p>',
    itemsPerSession: 8, includeInIndex: true,
    generators: {
      rotation: { levels: [1, 2, 3, 4], make: rotationItem },
      symmetry: { levels: [1, 2, 3], make: symmetryItem },
      overlay: { levels: [2, 3], make: overlayItem },
      paper: { levels: [3, 4], make: paperItem },
      transform: { levels: [3, 4], make: transformItem },
    },
  });
})(typeof window !== 'undefined' ? window : globalThis);
