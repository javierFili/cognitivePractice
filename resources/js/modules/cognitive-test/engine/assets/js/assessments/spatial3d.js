/* COGNITIVE X — Inteligencia espacial tridimensional (ítems gráficos generados y verificados por cálculo). */
(function (root) {
  'use strict';
  const CX = root.CX, S = CX.svg, B = CX.base, U = CX.util;

  /* =============== Estructuras de columnas (particiones planas) ===============
   * h[x][y] no crece al acercarse al observador (x, y mayores = más cerca), así todas las caras superiores
   * son visibles y la estructura queda completamente determinada por el dibujo (sin ambigüedad). */
  function planePartition(rng, nx, ny, maxH, minTotal, maxTotal) {
    for (let t = 0; t < 500; t++) {
      const raw = U.range(nx).map(() => U.range(ny).map(() => rng.int(0, maxH)));
      const h = U.range(nx).map(() => U.range(ny).map(() => 0));
      for (let x = nx - 1; x >= 0; x--) for (let y = ny - 1; y >= 0; y--) {
        h[x][y] = Math.max(raw[x][y], x + 1 < nx ? h[x + 1][y] : 0, y + 1 < ny ? h[x][y + 1] : 0);
      }
      const total = U.sum(h.flat());
      if (h[0][0] < 1 || total < minTotal || total > maxTotal) continue;
      // Exigir que la última fila y columna no estén vacías (para que el tamaño de la base sea el declarado)
      if (h[nx - 1].every((v) => v === 0) || h.every((row) => row[ny - 1] === 0)) continue;
      return h;
    }
    return null;
  }
  const toVox = (h) => { const v = []; h.forEach((row, x) => row.forEach((hh, y) => { for (let z = 0; z < hh; z++) v.push([x, y, z]); })); return v; };
  const heightTable = (h) => '<table class="mini-table">' + h.map((row) => '<tr>' + row.map((v) => `<td>${v}</td>`).join('') + '</tr>').join('') + '</table>';

  function arrowsOverlay(nx, ny, hmax) {
    // Flechas A (mira hacia -x, sobre la cara +x) y B (mira hacia -y)
    return (P) => {
      const a0 = P([nx + 1.6, ny / 2, hmax / 2]).split(',').map(Number), a1 = P([nx + 0.4, ny / 2, hmax / 2]).split(',').map(Number);
      const b0 = P([nx / 2, ny + 1.6, hmax / 2]).split(',').map(Number), b1 = P([nx / 2, ny + 0.4, hmax / 2]).split(',').map(Number);
      const arr = (p, q, lab) => `<line x1="${p[0]}" y1="${p[1]}" x2="${q[0]}" y2="${q[1]}" stroke="${S.COLORS.accent}" stroke-width="2.5" marker-end="url(#cx-arrowhead)"/><text x="${p[0]}" y="${p[1] - 6}" fill="${S.COLORS.accent}" font-size="15" font-weight="700" text-anchor="middle">${lab}</text>`;
      return `<defs><marker id="cx-arrowhead" markerWidth="8" markerHeight="8" refX="6" refY="4" orient="auto"><path d="M0,0 L8,4 L0,8 z" fill="${S.COLORS.accent}"/></marker></defs>` + arr(a0, a1, 'A') + arr(b0, b1, 'B');
    };
  }

  /* ------ Silueta 2D para vistas ------ */
  function silhouetteSvg(cols, size, maxH) {
    const n = cols.length, H = Math.max(maxH, 1);
    const cell = Math.min((size * 0.8) / n, (size * 0.8) / H);
    const ox = (size - n * cell) / 2, oy = (size + H * cell) / 2;
    let s = `<line x1="${ox - 6}" y1="${oy}" x2="${ox + n * cell + 6}" y2="${oy}" stroke="${S.COLORS.dim}" stroke-width="2"/>`;
    cols.forEach((hh, i) => { for (let z = 0; z < hh; z++) s += `<rect x="${ox + i * cell}" y="${oy - (z + 1) * cell}" width="${cell}" height="${cell}" fill="${S.COLORS.fill}" stroke="#0b0f1e" stroke-width="1.5"/>`; });
    return S.wrap(size, size, s);
  }
  function topViewSvg(h, size) {
    const nx = h.length, ny = h[0].length; const cell = (size * 0.7) / Math.max(nx, ny);
    const ox = (size - ny * cell) / 2, oy = (size - nx * cell) / 2;
    let s = '';
    for (let x = 0; x < nx; x++) for (let y = 0; y < ny; y++) {
      const v = h[x][y];
      s += `<rect x="${ox + y * cell}" y="${oy + x * cell}" width="${cell}" height="${cell}" fill="${v ? 'rgba(124,140,255,0.25)' : 'transparent'}" stroke="${S.COLORS.dim}"/>`;
      if (v) s += `<text x="${ox + y * cell + cell / 2}" y="${oy + x * cell + cell / 2 + 6}" text-anchor="middle" font-size="${Math.round(cell * 0.45)}" fill="${S.COLORS.line}" font-weight="600">${v}</text>`;
    }
    // A abajo, B a la derecha
    s += `<text x="${size / 2}" y="${size - 4}" text-anchor="middle" fill="${S.COLORS.accent}" font-size="13" font-weight="700">A ↑</text>`;
    s += `<text x="${size - 4}" y="${size / 2 + 5}" text-anchor="end" fill="${S.COLORS.accent}" font-size="13" font-weight="700">←B</text>`;
    return S.wrap(size, size, s);
  }

  /* =============== Desarrollos (redes) de cubo =============== */
  // Los 11 hexominós que pliegan en cubo (obtenidos enumerando los 35 hexominós libres y plegándolos; ver tests).
  const NETS = [[[0,3],[1,0],[1,1],[1,2],[1,3],[2,3]],[[0,2],[1,0],[1,1],[1,2],[1,3],[2,3]],[[0,1],[1,0],[1,1],[1,2],[1,3],[2,3]],
    [[0,0],[1,0],[1,1],[1,2],[1,3],[2,3]],[[0,1],[1,0],[1,1],[1,2],[1,3],[2,1]],[[0,2],[1,0],[1,1],[1,2],[1,3],[2,1]],
    [[0,1],[1,1],[2,0],[2,1],[2,2],[3,2]],[[0,0],[0,1],[0,2],[1,2],[1,3],[1,4]],[[0,1],[1,0],[1,1],[1,2],[2,2],[2,3]],
    [[0,0],[1,0],[1,1],[1,2],[2,2],[2,3]],[[0,0],[0,1],[1,1],[1,2],[2,2],[2,3]]];
  const vadd = (a, b) => [a[0] + b[0], a[1] + b[1], a[2] + b[2]];
  const vneg = (a) => [-a[0], -a[1], -a[2]];
  const vkey = (a) => a.join(',');
  /** Pliega la red: devuelve por celda {n,u,v} (normal exterior y ejes locales del dibujo). */
  function foldNet(cells) {
    const idx = (x, y) => cells.findIndex((c) => c[0] === x && c[1] === y);
    const frames = new Array(cells.length).fill(null);
    frames[0] = { n: [0, 0, 1], u: [1, 0, 0], v: [0, -1, 0] };
    const queue = [0];
    while (queue.length) {
      const i = queue.shift(); const [x, y] = cells[i]; const f = frames[i];
      const steps = [
        [1, 0, { n: f.u, u: vneg(f.n), v: f.v }], [-1, 0, { n: vneg(f.u), u: f.n, v: f.v }],
        [0, 1, { n: f.v, u: f.u, v: vneg(f.n) }], [0, -1, { n: vneg(f.v), u: f.u, v: f.n }],
      ];
      for (const [dx, dy, nf] of steps) {
        const j = idx(x + dx, y + dy);
        if (j >= 0 && !frames[j]) { frames[j] = nf; queue.push(j); }
      }
    }
    return frames;
  }
  CX.spatial3d = { foldNet, NETS, planePartition, toVox };

  // Símbolos con simetría de orden 4 (la orientación no importa) y letras asimétricas (importa).
  const SYM = {
    dot: (c) => `<circle cx="0" cy="0" r="0.26" fill="${c}"/>`,
    ring: (c) => `<circle cx="0" cy="0" r="0.26" fill="none" stroke="${c}" stroke-width="0.09"/>`,
    sq: (c) => `<rect x="-0.22" y="-0.22" width="0.44" height="0.44" fill="${c}"/>`,
    plus: (c) => `<path d="M-0.08 -0.3 H0.08 V-0.08 H0.3 V0.08 H0.08 V0.3 H-0.08 V0.08 H-0.3 V-0.08 H-0.08 Z" fill="${c}"/>`,
    cross: (c) => `<path d="M-0.08 -0.3 H0.08 V-0.08 H0.3 V0.08 H0.08 V0.3 H-0.08 V0.08 H-0.3 V-0.08 H-0.08 Z" fill="${c}" transform="rotate(45)"/>`,
    four: (c) => `<g fill="${c}"><circle cx="-0.17" cy="-0.17" r="0.08"/><circle cx="0.17" cy="-0.17" r="0.08"/><circle cx="-0.17" cy="0.17" r="0.08"/><circle cx="0.17" cy="0.17" r="0.08"/></g>`,
  };
  const SYM_KEYS = Object.keys(SYM);
  const SYM_NAMES = { dot: 'círculo relleno', ring: 'anillo', sq: 'cuadrado', plus: 'cruz', cross: 'aspa', four: 'cuatro puntos' };
  const LETTERS = ['F', 'G', 'J', 'L', 'P', 'R'];
  const glyph = (label, color) => SYM[label] ? SYM[label](color) : `<text x="0" y="0.2" font-size="0.62" font-weight="800" text-anchor="middle" fill="${color}" font-family="Inter, Arial, sans-serif">${label}</text>`;

  function netSvg(cells, labels, size) {
    const w = Math.max(...cells.map((c) => c[0])) + 1, h = Math.max(...cells.map((c) => c[1])) + 1;
    const cell = (size * 0.9) / Math.max(w, h);
    const ox = (size - w * cell) / 2, oy = (size - h * cell) / 2;
    let s = '';
    cells.forEach(([x, y], i) => {
      s += `<rect x="${ox + x * cell}" y="${oy + y * cell}" width="${cell}" height="${cell}" fill="#1a2140" stroke="${S.COLORS.line}" stroke-width="1.5"/>`;
      s += `<g transform="translate(${ox + x * cell + cell / 2} ${oy + y * cell + cell / 2}) scale(${cell})">${glyph(labels[i], S.PALETTE6[i % 6])}</g>`;
    });
    return S.wrap(size, size, s);
  }
  /**
   * Dibuja un cubo isométrico mostrando tres caras. faces = [{label,color,U,V}] para normales +x, +y, +z (en ese orden).
   * U,V = ejes 3D del dibujo de la cara (vectores unitarios contenidos en la cara).
   */
  function cubeSvg(faces, size) {
    const sc = size * 0.36, off = [size / 2, size / 2];
    const pr = (p) => { const q = S.iso.project(p, sc); return [q[0] + off[0], q[1] + off[1]]; };
    const normals = [[1, 0, 0], [0, 1, 0], [0, 0, 1]];
    const shades = ['#2a3466', '#222a55', '#343f7a'];
    let s = '';
    faces.forEach((f, k) => {
      const n = normals[k]; const c = n.map((x) => x * 0.5);
      // esquinas de la cara
      const a = [0, 1, 2].filter((i) => n[i] === 0);
      const corners = [[-0.5, -0.5], [0.5, -0.5], [0.5, 0.5], [-0.5, 0.5]].map(([p, q]) => { const v = c.slice(); v[a[0]] = p; v[a[1]] = q; return pr(v); });
      s += `<polygon points="${corners.map((p) => p.map((x) => x.toFixed(1)).join(',')).join(' ')}" fill="${shades[k]}" stroke="${S.COLORS.line}" stroke-width="1.5" stroke-linejoin="round"/>`;
      const o = pr(c); const lu = S.iso.project(f.U, sc), lv = S.iso.project(f.V, sc);
      s += `<g transform="matrix(${lu[0].toFixed(3)} ${lu[1].toFixed(3)} ${lv[0].toFixed(3)} ${lv[1].toFixed(3)} ${o[0].toFixed(2)} ${o[1].toFixed(2)})">${glyph(f.label, f.color)}</g>`;
    });
    return S.wrap(size, size, s);
  }
  /** Todas las vistas válidas del cubo plegado: para cada rotación propia R, la cara que queda en +x, +y, +z. */
  function validViews(frames, labels) {
    return S.vox.rotations().map((R) => {
      const out = [];
      for (const target of [[1, 0, 0], [0, 1, 0], [0, 0, 1]]) {
        const i = frames.findIndex((f) => vkey(S.vox.apply(R, f.n)) === vkey(target));
        out.push({ face: i, label: labels[i], U: S.vox.apply(R, frames[i].u), V: S.vox.apply(R, frames[i].v) });
      }
      return out;
    });
  }
  const viewKey = (view, orient) => view.map((f) => f.label + (orient ? '@' + vkey(f.U) : '')).join('|');

  /* =============== Generadores =============== */
  const gens = {};

  gens.count = {
    levels: [1, 2],
    make(level, rng) {
      const [nx, ny, mh, lo, hi] = level === 1 ? [2, 3, 2, 5, 9] : [3, 3, 3, 10, 18];
      const h = planePartition(rng, nx, ny, mh, lo, hi); if (!h) return null;
      const vox = toVox(h); const total = vox.length;
      const vis = S.iso.visibility(vox).visible.size;
      if (level === 2 && vis === total) return null; // nivel 2 exige inferir cubos ocultos
      return {
        type: 'numeric', answer: total, tolerance: 0, unit: 'cubos', timeRec: level === 1 ? 40 : 60,
        prompt: `<p>La estructura está formada por cubos idénticos apoyados sobre una base. <b>No hay huecos</b>: todo cubo descansa sobre el suelo o sobre otro cubo.</p><p>¿Cuántos cubos tiene la estructura en total (incluidos los que no se ven)?</p>`,
        stimulus: S.iso.voxels(vox, 260, { floor: [nx, ny] }),
        explanation: `<p>Contar por columnas evita omisiones. Altura de cada columna vista desde arriba:</p>${heightTable(h)}<p>Total = ${h.flat().filter((x) => x).join(' + ')} = <b>${total}</b>. En el dibujo se ven ${vis} cubos; ${total - vis} quedan ocultos debajo de otros.</p>`,
        strategy: 'Recorre la base celda a celda y anota la altura de cada columna (la cara superior visible indica la altura). Suma las alturas; no cuentes caras sueltas.',
        tags: ['conteo-cubos', 'cubos-ocultos'], skill: 'Inferir la estructura 3D completa a partir de una vista parcial',
        defaultError: 'atencion', signature: 'count:' + JSON.stringify(h),
      };
    },
  };

  gens.hidden = {
    levels: [3, 4],
    make(level, rng) {
      const [nx, ny, mh, lo, hi] = level === 3 ? [3, 3, 3, 12, 20] : [4, 4, 4, 22, 34];
      const h = planePartition(rng, nx, ny, mh, lo, hi); if (!h) return null;
      const vox = toVox(h); const total = vox.length;
      const vis = S.iso.visibility(vox).visible.size;
      const hidden = total - vis;
      if (hidden < 2) return null;
      return {
        type: 'numeric', answer: hidden, tolerance: 0, unit: 'cubos', timeRec: level === 3 ? 90 : 120,
        prompt: `<p>Estructura de cubos idénticos sin huecos (cada cubo descansa sobre el suelo o sobre otro cubo).</p><p>¿Cuántos cubos <b>no son visibles</b> en este dibujo (no se ve ninguna parte de ellos)?</p>`,
        stimulus: S.iso.voxels(vox, 280, { floor: [nx, ny] }),
        explanation: `<p>1) Alturas por columna (vista superior):</p>${heightTable(h)}<p>2) Total de cubos = ${total}.</p><p>3) Cubos con al menos una cara o parte de cara visible = ${vis}.</p><p>4) Ocultos = ${total} − ${vis} = <b>${hidden}</b>.</p>`,
        strategy: 'Calcula primero el total por columnas; después cuenta los cubos visibles capa a capa (de arriba abajo) y resta. Contar directamente los ocultos suele producir omisiones.',
        tags: ['cubos-ocultos'], skill: 'Inferir elementos no visibles de una estructura tridimensional', defaultError: 'razonamiento',
        signature: 'hidden:' + JSON.stringify(h),
      };
    },
  };

  gens.views = {
    levels: [2, 3, 4],
    make(level, rng) {
      const [nx, ny, mh, lo, hi] = level === 2 ? [3, 3, 3, 8, 16] : level === 3 ? [3, 4, 3, 12, 24] : [4, 4, 4, 18, 32];
      const h = planePartition(rng, nx, ny, mh, lo, hi); if (!h) return null;
      const vox = toVox(h); const maxH = Math.max(...h.flat());
      const viewA = U.range(ny).map((y) => Math.max(...U.range(nx).map((x) => h[x][y])));             // mirando hacia -x: +y a la derecha
      const viewB = U.range(nx).map((i) => { const x = nx - 1 - i; return Math.max(...h[x]); });     // mirando hacia -y: x decreciente a la derecha
      const kind = level === 4 ? 'top' : rng.pick(['A', 'B']);
      let opts;
      if (kind === 'top') {
        const tr = U.range(ny).map((y) => U.range(nx).map((x) => h[x][y]));          // transpuesta (espejo diagonal)
        const r180 = h.map((row) => row.slice().reverse()).reverse();
        const pert = U.deepClone(h); const cx = rng.int(0, nx - 1), cy = rng.int(0, ny - 1);
        pert[cx][cy] = pert[cx][cy] > 1 ? pert[cx][cy] - 1 : pert[cx][cy] + 1;
        const mirror = h.map((row) => row.slice().reverse());
        const cands = [h, tr, r180, mirror, pert];
        const keys = cands.map((c) => JSON.stringify(c));
        const uniq = []; const seen = new Set();
        cands.forEach((c, i) => { if (!seen.has(keys[i])) { seen.add(keys[i]); uniq.push({ m: c, i }); } });
        if (uniq.length < 4 || uniq[0].i !== 0) return null;
        const errs = ['', 'razonamiento', 'razonamiento', 'razonamiento', 'atencion'];
        opts = uniq.slice(0, 4).map((u) => ({ html: topViewSvg(u.m, 150), error: errs[u.i] }));
      } else {
        const target = kind === 'A' ? viewA : viewB, other = kind === 'A' ? viewB : viewA;
        const pert = target.slice(); const k = rng.int(0, pert.length - 1); pert[k] = pert[k] > 1 ? pert[k] - 1 : pert[k] + 1;
        const cands = [target, other, target.slice().reverse(), pert, other.slice().reverse()];
        const seen = new Set(); const uniq = [];
        cands.forEach((c, i) => { const key = c.join(','); if (!seen.has(key)) { seen.add(key); uniq.push({ c, i }); } });
        if (uniq.length < 4 || uniq[0].i !== 0) return null;
        const errs = ['', 'interpretacion', 'razonamiento', 'atencion', 'interpretacion'];
        opts = uniq.slice(0, 4).map((u) => ({ html: silhouetteSvg(u.c, 140, Math.max(maxH, ...u.c)), error: errs[u.i] }));
      }
      const ch = B.choice(rng, opts);
      const q = kind === 'top'
        ? '¿Cuál es la <b>vista superior</b>? Cada número indica cuántos cubos hay en esa columna. En la vista superior, la flecha A queda abajo y la B a la derecha.'
        : `¿Qué silueta ve un observador que mira la estructura <b>en la dirección de la flecha ${kind}</b> (horizontalmente)?`;
      return Object.assign({
        type: 'choice', layout: 'visual', timeRec: level === 2 ? 60 : level === 3 ? 90 : 120,
        prompt: `<p>Estructura de cubos sin huecos. ${q}</p>`,
        stimulus: S.iso.voxels(vox, 280, { floor: [nx, ny], overlay: arrowsOverlay(nx, ny, maxH) }),
        explanation: `<p>Alturas de las columnas (filas = profundidad desde A; columnas = de izquierda a derecha vistas desde A):</p>${heightTable(h)}` +
          (kind === 'top' ? '<p>La vista superior reproduce exactamente esta tabla con A abajo y B a la derecha. Las alternativas son la tabla transpuesta (intercambia A y B), girada 180°, reflejada o con una columna alterada.</p>'
            : `<p>Desde ${kind}, cada columna de la silueta es la <b>altura máxima</b> de la fila de cubos alineada en esa dirección: ${(kind === 'A' ? viewA : viewB).join(', ')} (de izquierda a derecha). Las alternativas muestran la vista desde la otra flecha, la silueta reflejada o una altura alterada.</p>`),
        strategy: 'Fija la posición del observador y decide qué queda a su izquierda y a su derecha antes de mirar las opciones. Una vista ortogonal muestra la altura máxima de cada fila alineada con la mirada.',
        tags: ['vistas', kind === 'top' ? 'vista-superior' : 'vista-lateral'], skill: 'Traducir una representación 3D a proyecciones ortogonales',
        signature: 'views:' + kind + JSON.stringify(h),
      }, ch);
    },
  };

  gens.painted = {
    levels: [2, 3, 4],
    make(level, rng) {
      let dims, paintedFaces, desc;
      const all = ['+x', '-x', '+y', '-y', '+z', '-z'];
      if (level === 2) { const n = rng.int(3, 5); dims = [n, n, n]; paintedFaces = all; desc = `Un cubo de ${n}×${n}×${n} se pinta por completo por fuera y luego se corta en ${n * n * n} cubitos iguales.`; }
      else if (level === 3) {
        dims = [rng.int(2, 4), rng.int(3, 5), rng.int(3, 6)]; if (new Set(dims).size < 2) dims[2]++;
        paintedFaces = all; desc = `El prisma del dibujo (${dims[0]} × ${dims[1]} × ${dims[2]} cubitos) se pinta por completo por fuera y luego se separa en sus ${dims[0] * dims[1] * dims[2]} cubitos.`;
      } else {
        dims = [rng.int(3, 4), rng.int(3, 5), rng.int(3, 5)];
        const variant = rng.pick(['sinBase', 'laterales', 'dosCaras']);
        const tot = dims[0] * dims[1] * dims[2];
        if (variant === 'sinBase') { paintedFaces = ['+x', '-x', '+y', '-y', '+z']; desc = `El prisma del dibujo (${tot} cubitos), apoyado en el suelo, se pinta por fuera <b>excepto la base</b> (la cara que toca el suelo). Luego se separa en cubitos.`; }
        else if (variant === 'laterales') { paintedFaces = ['+x', '-x', '+y', '-y']; desc = `El prisma del dibujo (${tot} cubitos) se pinta solo en sus <b>cuatro caras laterales</b>: ni la base ni la tapa superior. Luego se separa en cubitos.`; }
        else { paintedFaces = ['+z', '+y']; desc = `Del prisma del dibujo (${tot} cubitos) se pintan <b>solo dos caras</b>: la tapa superior y la cara visible de la derecha (ambas en naranja). Luego se separa en cubitos.`; }
      }
      // conteo por enumeración exhaustiva
      const [X, Y, Z] = dims; const counts = [0, 0, 0, 0, 0, 0, 0];
      for (let x = 0; x < X; x++) for (let y = 0; y < Y; y++) for (let z = 0; z < Z; z++) {
        let k = 0;
        if (x === X - 1 && paintedFaces.includes('+x')) k++; if (x === 0 && paintedFaces.includes('-x')) k++;
        if (y === Y - 1 && paintedFaces.includes('+y')) k++; if (y === 0 && paintedFaces.includes('-y')) k++;
        if (z === Z - 1 && paintedFaces.includes('+z')) k++; if (z === 0 && paintedFaces.includes('-z')) k++;
        counts[k]++;
      }
      const possible = [0, 1, 2, 3].filter((j) => counts[j] > 0);
      const pool = level === 2 ? possible.filter((x) => x !== 3) : possible.filter((x) => counts[x] > 1);
      if (!pool.length) return null;
      const k = rng.pick(pool);
      const ask = k === 0 ? '<b>ninguna</b> cara pintada' : `<b>exactamente ${k}</b> cara${k > 1 ? 's' : ''} pintada${k > 1 ? 's' : ''}`;
      const vox = []; for (let x = 0; x < X; x++) for (let y = 0; y < Y; y++) for (let z = 0; z < Z; z++) vox.push([x, y, z]);
      const PAINT = { top: '#fdba74', px: '#ea8a3a', py: '#c2671f' }, RAW = { top: '#5b6487', px: '#3c4466', py: '#2c3352' };
      const voxelColor = (x, y, z) => ({
        top: (paintedFaces.includes('+z') ? PAINT : RAW).top, px: (paintedFaces.includes('+x') ? PAINT : RAW).px, py: (paintedFaces.includes('+y') ? PAINT : RAW).py,
      });
      return {
        type: 'numeric', answer: counts[k], tolerance: 0, unit: 'cubitos', timeRec: [0, 0, 75, 110, 150][level],
        prompt: `<p>${desc}</p><p>¿Cuántos cubitos tienen ${ask}?</p>`,
        stimulus: S.iso.voxels(vox, 240, { voxelColor }),
        explanation: `<p>Dimensiones: ${X} × ${Y} × ${Z}. Distribución completa (obtenida contando cada cubito según cuántas caras exteriores pintadas toca):</p><ul>${[0, 1, 2, 3].map((j) => `<li>${j} caras pintadas: ${counts[j]}</li>`).join('')}</ul><p>Comprobación: ${counts.slice(0, 4).join(' + ')} = ${X * Y * Z}. Respuesta: <b>${counts[k]}</b>.</p>` +
          (level <= 3 ? `<p>Con todas las caras pintadas (a×b×c): 3 caras = 8 esquinas; 2 caras = 4·[(a−2)+(b−2)+(c−2)]; 1 cara = 2·[(a−2)(b−2)+(a−2)(c−2)+(b−2)(c−2)]; 0 caras = (a−2)(b−2)(c−2).</p>` : '<p>Si no todas las caras están pintadas, las fórmulas estándar no sirven: hay que contar capa por capa cuántas caras pintadas toca cada cubito (las aristas y esquinas que dan a caras sin pintar cuentan menos).</p>'),
        strategy: 'Clasifica los cubitos por su posición (vértice, arista, cara, interior) y comprueba que la suma de todas las clases da el total.',
        tags: ['cubos-pintados', 'subdivision'], skill: 'Razonar sobre la estructura interna de un sólido subdividido', defaultError: 'razonamiento',
        signature: 'painted:' + dims.join('x') + paintedFaces.join('') + k,
      };
    },
  };

  gens.netOpposite = {
    levels: [1, 2],
    make(level, rng) {
      const net = rng.pick(NETS); let cells = net.map((c) => c.slice());
      const rot = rng.int(0, 3); for (let i = 0; i < rot; i++) cells = cells.map(([x, y]) => [-y, x]);
      if (rng.chance(0.5)) cells = cells.map(([x, y]) => [-x, y]);
      cells = S.polyo.norm(cells); cells = rng.shuffle(cells);
      const labels = rng.shuffle(SYM_KEYS);
      const frames = foldNet(cells);
      const ref = rng.int(0, 5);
      const opp = frames.findIndex((f) => vkey(f.n) === vkey(vneg(frames[ref].n)));
      const others = U.range(6).filter((i) => i !== ref && i !== opp);
      const opts = [{ html: `<span class="sym-opt">${S.wrap(48, 48, `<g transform="translate(24 24) scale(40)">${glyph(labels[opp], S.PALETTE6[opp % 6])}</g>`)}<span>${SYM_NAMES[labels[opp]]}</span></span>`, error: '' }]
        .concat(rng.sample(others, 3).map((i) => ({ html: `<span class="sym-opt">${S.wrap(48, 48, `<g transform="translate(24 24) scale(40)">${glyph(labels[i], S.PALETTE6[i % 6])}</g>`)}<span>${SYM_NAMES[labels[i]]}</span></span>`, error: 'razonamiento' })));
      const ch = B.choice(rng, opts);
      return Object.assign({
        type: 'choice', layout: 'visual', timeRec: level === 1 ? 45 : 60,
        prompt: `<p>Se pliega este desarrollo para formar un cubo (los símbolos quedan por fuera). ¿Qué símbolo queda en la cara <b>opuesta</b> al <b>${SYM_NAMES[labels[ref]]}</b>?</p>`,
        stimulus: netSvg(cells, labels, 260),
        explanation: `<p>En un desarrollo, dos casillas son opuestas en el cubo si quedan separadas por exactamente una casilla en línea recta, o si el plegado las enfrenta. Al plegar, la cara opuesta al ${SYM_NAMES[labels[ref]]} es el <b>${SYM_NAMES[labels[opp]]}</b>; las otras cuatro caras son adyacentes a él.</p>`,
        strategy: 'Elige una cara como base y pliega mentalmente las vecinas hacia arriba una a una; marca cuál queda como "tapa". En una tira de tres casillas en línea, la primera y la tercera son opuestas.',
        tags: ['desarrollo-cubo', 'caras-opuestas'], skill: 'Plegado mental de desarrollos', signature: 'netO:' + JSON.stringify(cells) + labels.join() + ref,
      }, ch);
    },
  };

  gens.netCube = {
    levels: [3, 4],
    make(level, rng) {
      const net = rng.pick(NETS); let cells = net.map((c) => c.slice());
      const rot = rng.int(0, 3); for (let i = 0; i < rot; i++) cells = cells.map(([x, y]) => [-y, x]);
      if (rng.chance(0.5)) cells = cells.map(([x, y]) => [-x, y]);
      cells = rng.shuffle(S.polyo.norm(cells));
      const asym = level === 4;
      const labels = asym ? rng.shuffle(LETTERS) : rng.shuffle(SYM_KEYS);
      const frames = foldNet(cells);
      const views = validViews(frames, labels);
      const validKeys = new Set(views.map((v) => viewKey(v, asym)));
      const correct = rng.pick(views);
      const color = (i) => S.PALETTE6[i % 6];
      const draw = (view) => cubeSvg(view.map((f) => ({ label: f.label, color: color(f.face), U: f.U, V: f.V })), 150);
      const distractors = [];
      const addD = (view, error) => {
        const k = viewKey(view, asym);
        if (validKeys.has(k) || distractors.some((d) => viewKey(d.view, asym) === k)) return;
        distractors.push({ view, error });
      };
      for (let t = 0; t < 60 && distractors.length < 3; t++) {
        const base = rng.pick(views).map((f) => Object.assign({}, f));
        const mode = rng.pick(asym ? ['rot', 'rot', 'swap', 'opp'] : ['swap', 'opp', 'opp']);
        if (mode === 'swap') { // intercambia dos caras (imagen especular de la disposición)
          const [a, b] = rng.sample([0, 1, 2], 2);
          const fa = base[a], fb = base[b];
          base[a] = { face: fb.face, label: fb.label, U: fa.U, V: fa.V }; base[b] = { face: fa.face, label: fa.label, U: fb.U, V: fb.V };
          addD(base, 'razonamiento');
        } else if (mode === 'opp') { // muestra una cara junto a su opuesta
          const a = rng.int(0, 2); const oppFace = frames.findIndex((f) => vkey(f.n) === vkey(vneg(frames[base[(a + 1) % 3].face].n)));
          base[a] = { face: oppFace, label: labels[oppFace], U: base[a].U, V: base[a].V };
          addD(base, 'conceptual');
        } else { // gira el dibujo de una cara 90° o 180°
          const a = rng.int(0, 2); const f = base[a];
          base[a] = rng.chance(0.5) ? Object.assign({}, f, { U: f.V, V: vneg(f.U) }) : Object.assign({}, f, { U: vneg(f.U), V: vneg(f.V) });
          addD(base, 'atencion');
        }
      }
      if (distractors.length < 3) return null;
      const opts = [{ html: draw(correct), error: '' }].concat(distractors.map((d) => ({ html: draw(d.view), error: d.error })));
      if (!B.distinct(opts.map((o) => o.html))) return null;
      const ch = B.choice(rng, opts);
      return Object.assign({
        type: 'choice', layout: 'visual', timeRec: level === 3 ? 90 : 150,
        prompt: `<p>Este desarrollo se pliega para formar un cubo con los dibujos hacia fuera. ¿Cuál de los cubos puede obtenerse${asym ? ' (fíjate también en la <b>orientación</b> de cada letra)' : ''}?</p>`,
        stimulus: netSvg(cells, labels, 270),
        explanation: `<p>Al plegar, la cara vista arriba es <b>${correct[2].label}</b>, a la izquierda <b>${correct[0].label}</b> y a la derecha <b>${correct[1].label}</b>, que comparten un vértice en el cubo. Comprobaciones para descartar alternativas:</p><ul><li>Dos caras opuestas (separadas por una casilla en línea en el desarrollo) nunca pueden verse a la vez.</li><li>El sentido de giro alrededor del vértice común (orden horario arriba → derecha → izquierda) debe coincidir con el del desarrollo; intercambiar dos caras produce la imagen especular, que no es construible.</li>${asym ? '<li>La orientación de cada letra queda fijada por la arista que comparte con sus vecinas: el lado de la letra que toca una cara vecina en el desarrollo también la toca en el cubo.</li>' : ''}</ul>`,
        strategy: 'Descarta primero las opciones con caras opuestas. Después, para una esquina concreta, recorre las tres caras en sentido horario en el desarrollo y compáralo con el cubo. Con letras, sigue una arista compartida para fijar su orientación.',
        tags: ['desarrollo-cubo', asym ? 'orientacion' : 'quiralidad'], skill: 'Transformar figuras 2D en 3D (plegado con control de orientación)',
        signature: 'netC:' + JSON.stringify(cells) + labels.join(),
      }, ch);
    },
  };

  gens.rotation = {
    levels: [2, 3, 4],
    make(level, rng) {
      const segs = level === 2 ? 3 : level === 3 ? 4 : 5;
      const obj = S.vox.randomArm(rng, segs);
      if (!obj || obj.length < 5 || obj.length > 11 || !S.vox.isChiral(obj)) return null;
      const rots = S.vox.rotations();
      const allVisible = (v) => S.iso.visibility(v).visible.size === v.length;
      if (!allVisible(obj)) return null;
      const sigs = new Set([S.iso.visibility(obj).signature]);
      const pickView = (base) => {
        for (let t = 0; t < 40; t++) {
          const v = S.vox.rotate(base, rng.pick(rots));
          if (!allVisible(v)) continue; const sg = S.iso.visibility(v).signature;
          if (sigs.has(sg)) continue; sigs.add(sg); return v;
        }
        return null;
      };
      const correct = pickView(obj); if (!correct) return null;
      const mir = S.vox.mirror(obj);
      const ds = [];
      const nMirror = level === 4 ? 2 : 3;
      for (let i = 0; i < nMirror; i++) { const v = pickView(mir); if (!v) return null; ds.push({ v, error: 'razonamiento' }); }
      if (level >= 3) {
        // objeto distinto: mueve el cubo final a otra posición adyacente válida
        const keysObj = S.vox.allRotKeys(obj), keysMir = S.vox.allRotKeys(mir);
        let other = null;
        for (let t = 0; t < 60 && !other; t++) {
          const c = obj.slice(0, -1); const anchor = rng.pick(c);
          const d = rng.pick([[1, 0, 0], [-1, 0, 0], [0, 1, 0], [0, -1, 0], [0, 0, 1], [0, 0, -1]]);
          const nc = vadd(anchor, d);
          if (c.some((x) => vkey(x) === vkey(nc))) continue;
          const cand = S.vox.norm(c.concat([nc])); const k = S.vox.key(cand);
          if (keysObj.has(k) || keysMir.has(k)) continue;
          other = cand;
        }
        if (!other) return null;
        const v = pickView(other); if (!v) return null; ds.push({ v, error: 'atencion' });
      }
      const opts = [{ html: S.iso.voxels(correct, 150), error: '' }].concat(ds.map((d) => ({ html: S.iso.voxels(d.v, 150), error: d.error })));
      const ch = B.choice(rng, opts);
      return Object.assign({
        type: 'choice', layout: 'visual', timeRec: [0, 0, 60, 90, 120][level],
        prompt: `<p>¿Cuál de las opciones es <b>el mismo objeto</b> que el modelo, solo que girado en el espacio? Las demás son su imagen especular${level >= 3 ? ' o un objeto diferente' : ''}.</p>`,
        stimulus: S.iso.voxels(obj, 240),
        explanation: `<p>El objeto es quiral: su imagen en un espejo no puede obtenerse girándolo. La opción correcta conserva la secuencia de brazos y el sentido de giro entre ellos. Para comprobarlo, sigue el objeto desde un extremo: longitud del primer brazo → dirección del giro → longitud del siguiente brazo… En las imágenes especulares uno de los giros va en sentido contrario${level >= 3 ? '; el objeto diferente tiene un cubo desplazado a otra posición.' : '.'}</p>`,
        strategy: 'Identifica un rasgo asimétrico (el brazo más largo y hacia dónde gira el siguiente) y verifica si el giro es a izquierda o derecha manteniendo esa referencia. No compares siluetas: compara la secuencia de giros.',
        tags: ['rotacion-mental', 'quiralidad'], skill: 'Rotación mental de objetos tridimensionales', signature: 'rot:' + S.vox.key(obj),
      }, ch);
    },
  };

  B.generativeModule({
    id: 'spatial3d', prefix: 'S3D', name: 'Inteligencia espacial 3D', short: 'Espacial 3D', color: '#22d3ee',
    description: 'Rotación mental de objetos, desarrollos de cubos, vistas ortogonales, cubos ocultos y cubos pintados.',
    instructions: '<p>Ejercicios gráficos en perspectiva isométrica. Todas las estructuras de cubos son <b>macizas</b> (sin huecos ni cubos flotando). Puedes usar papel y lápiz para anotar, pero no objetos físicos para construir los modelos.</p>',
    itemsPerSession: 8, includeInIndex: true, measuresSpeed: false,
    generators: gens,
  });
})(typeof window !== 'undefined' ? window : globalThis);
