/* COGNITIVE X — utilidades SVG: figuras 2D, poliominós, proyección isométrica y vóxeles. */
(function (root) {
  'use strict';
  const CX = root.CX;
  const S = CX.svg = {};

  S.COLORS = {
    line: '#cfd8ff', dim: '#56607e', fill: '#7c8cff', accent: '#22d3ee', violet: '#a78bfa',
    top: '#8ea2ff', left: '#4f5fd6', right: '#3241a8', bg: 'transparent',
  };
  S.PALETTE6 = ['#38bdf8', '#f472b6', '#facc15', '#4ade80', '#fb923c', '#c084fc'];

  S.wrap = (w, h, inner, cls) =>
    `<svg class="${cls || 'cx-svg'}" viewBox="0 0 ${w} ${h}" width="${w}" height="${h}" xmlns="http://www.w3.org/2000/svg" role="img">${inner}</svg>`;

  /* ---------- Formas básicas centradas en (cx, cy) con radio r ---------- */
  function polyPts(cx, cy, r, n, rot) {
    const pts = [];
    for (let i = 0; i < n; i++) {
      const a = (rot + (360 / n) * i - 90) * Math.PI / 180;
      pts.push([cx + r * Math.cos(a), cy + r * Math.sin(a)]);
    }
    return pts.map((p) => p[0].toFixed(2) + ',' + p[1].toFixed(2)).join(' ');
  }
  S.SHAPES = ['circle', 'square', 'triangle', 'diamond', 'pentagon', 'hexagon'];
  S.SHAPE_NAMES = { circle: 'círculo', square: 'cuadrado', triangle: 'triángulo', diamond: 'rombo', pentagon: 'pentágono', hexagon: 'hexágono' };
  /** fill: 'empty' | 'striped' | 'solid' | 'dotted' */
  S.shape = function (kind, cx, cy, r, fill, rot, color) {
    color = color || S.COLORS.line;
    rot = rot || 0;
    let f = 'none';
    if (fill === 'solid') f = color;
    else if (fill === 'striped') f = 'url(#cx-stripes)';
    else if (fill === 'dotted') f = 'url(#cx-dots)';
    const common = `fill="${f}" stroke="${color}" stroke-width="2.2" stroke-linejoin="round"`;
    switch (kind) {
      case 'circle': return `<circle cx="${cx}" cy="${cy}" r="${r * 0.9}" ${common}/>`;
      case 'square': return `<polygon points="${polyPts(cx, cy, r * 1.05, 4, 45 + rot)}" ${common}/>`;
      case 'triangle': return `<polygon points="${polyPts(cx, cy + r * 0.15, r * 1.1, 3, rot)}" ${common}/>`;
      case 'diamond': return `<polygon points="${polyPts(cx, cy, r * 1.05, 4, rot)}" ${common}/>`;
      case 'pentagon': return `<polygon points="${polyPts(cx, cy, r, 5, rot)}" ${common}/>`;
      case 'hexagon': return `<polygon points="${polyPts(cx, cy, r, 6, rot)}" ${common}/>`;
      default: return '';
    }
  };
  /** Definiciones de patrones (rayado/punteado). Se incluyen una vez por SVG. */
  S.defs = (color) => {
    color = color || S.COLORS.line;
    return `<defs><pattern id="cx-stripes" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><line x1="0" y1="0" x2="0" y2="6" stroke="${color}" stroke-width="2"/></pattern>` +
      `<pattern id="cx-dots" width="6" height="6" patternUnits="userSpaceOnUse"><circle cx="3" cy="3" r="1.3" fill="${color}"/></pattern></defs>`;
  };

  /** Flecha (asimétrica) centrada, apuntando hacia arriba antes de rotar. */
  S.arrow = (cx, cy, r, rot, color) =>
    `<g transform="translate(${cx} ${cy}) rotate(${rot})"><path d="M0 ${-r} L${r * 0.7} ${-r * 0.1} L${r * 0.25} ${-r * 0.1} L${r * 0.25} ${r} L${-r * 0.25} ${r} L${-r * 0.25} ${-r * 0.1} L${-r * 0.7} ${-r * 0.1} Z" fill="${color || S.COLORS.line}"/></g>`;

  /* ---------- Poliominós ---------- */
  S.polyo = {
    norm(cells) {
      const minX = Math.min(...cells.map((c) => c[0])), minY = Math.min(...cells.map((c) => c[1]));
      return cells.map((c) => [c[0] - minX, c[1] - minY]).sort((a, b) => a[0] - b[0] || a[1] - b[1]);
    },
    key(cells) { return S.polyo.norm(cells).map((c) => c.join(',')).join(';'); },
    rot90(cells) { return cells.map(([x, y]) => [-y, x]); }, // horario en pantalla (y hacia abajo)
    mirror(cells) { return cells.map(([x, y]) => [-x, y]); }, // espejo horizontal
    rotations(cells) {
      const out = [cells]; let c = cells;
      for (let i = 0; i < 3; i++) { c = S.polyo.rot90(c); out.push(c); }
      return out;
    },
    /** Verdadero si la pieza no coincide con su imagen especular bajo ninguna rotación (quiral). */
    isChiral(cells) {
      const keys = new Set(S.polyo.rotations(cells).map(S.polyo.key));
      return !S.polyo.rotations(S.polyo.mirror(cells)).some((r) => keys.has(S.polyo.key(r)));
    },
    /** Sin simetría rotacional (las 4 rotaciones son distintas). */
    noRotSym(cells) { return new Set(S.polyo.rotations(cells).map(S.polyo.key)).size === 4; },
    random(rng, n) {
      const cells = [[0, 0]]; const has = (x, y) => cells.some((c) => c[0] === x && c[1] === y);
      while (cells.length < n) {
        const [x, y] = rng.pick(cells); const [dx, dy] = rng.pick([[1, 0], [-1, 0], [0, 1], [0, -1]]);
        if (!has(x + dx, y + dy)) cells.push([x + dx, y + dy]);
      }
      return S.polyo.norm(cells);
    },
    /** Dibuja el poliominó centrado en una caja size×size, con rotación arbitraria en grados. */
    draw(cells, size, rotDeg, color) {
      const c = S.polyo.norm(cells);
      const w = Math.max(...c.map((p) => p[0])) + 1, h = Math.max(...c.map((p) => p[1])) + 1;
      const unit = (size * 0.62) / Math.max(w, h, 3);
      const ox = -w * unit / 2, oy = -h * unit / 2;
      const rects = c.map(([x, y]) => `<rect x="${(ox + x * unit).toFixed(1)}" y="${(oy + y * unit).toFixed(1)}" width="${unit.toFixed(1)}" height="${unit.toFixed(1)}" fill="${color || S.COLORS.fill}" stroke="#0b0f1e" stroke-width="1.5"/>`).join('');
      // marcador de esquina para que la orientación no dependa de la silueta únicamente
      return S.wrap(size, size, `<g transform="translate(${size / 2} ${size / 2}) rotate(${rotDeg || 0})">${rects}</g>`);
    },
  };

  /* ---------- Rejillas de celdas (para simetrías, perforaciones, memoria) ---------- */
  S.gridPattern = function (n, filled, size, opts) {
    opts = opts || {};
    const cell = size / n; let s = '';
    for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) {
      const on = filled.has ? filled.has(y * n + x) : filled.includes(y * n + x);
      s += `<rect x="${x * cell + 1}" y="${y * cell + 1}" width="${cell - 2}" height="${cell - 2}" rx="2" fill="${on ? (opts.on || S.COLORS.fill) : 'rgba(255,255,255,0.04)'}" stroke="${S.COLORS.dim}" stroke-width="0.8"/>`;
      if (on && opts.holes) s = s.replace(/fill="[^"]*"([^>]*)\/>$/, `fill="rgba(255,255,255,0.04)"$1/>`) + `<circle cx="${x * cell + cell / 2}" cy="${y * cell + cell / 2}" r="${cell * 0.28}" fill="${S.COLORS.accent}"/>`;
    }
    if (opts.axis === 'v') s += `<line x1="${size / 2}" y1="0" x2="${size / 2}" y2="${size}" stroke="${S.COLORS.accent}" stroke-dasharray="5 4" stroke-width="2"/>`;
    if (opts.axis === 'h') s += `<line x1="0" y1="${size / 2}" x2="${size}" y2="${size / 2}" stroke="${S.COLORS.accent}" stroke-dasharray="5 4" stroke-width="2"/>`;
    if (opts.axis === 'd') s += `<line x1="0" y1="0" x2="${size}" y2="${size}" stroke="${S.COLORS.accent}" stroke-dasharray="5 4" stroke-width="2"/>`;
    return S.wrap(size, size, s);
  };

  /* ---------- Proyección isométrica ----------
   * Observador en dirección (1,1,1) mirando al origen; z hacia arriba.
   * Vector "derecha" de la cámara = (-1, 1, 0): +y aparece a la derecha, +x a la izquierda (vista no especular).
   * Caras visibles: +x (izquierda), +y (derecha), +z (arriba). */
  const C30 = Math.cos(Math.PI / 6), S30 = 0.5;
  S.iso = {
    project(p, scale) { return [(p[1] - p[0]) * C30 * scale, ((p[0] + p[1]) * S30 - p[2]) * scale]; },
    /** Polígonos (en 3D) de las tres caras visibles del cubo unitario con esquina mínima (x,y,z). */
    cubeFaces(x, y, z) {
      return {
        top: [[x, y, z + 1], [x + 1, y, z + 1], [x + 1, y + 1, z + 1], [x, y + 1, z + 1]],
        px: [[x + 1, y, z], [x + 1, y + 1, z], [x + 1, y + 1, z + 1], [x + 1, y, z + 1]],
        py: [[x, y + 1, z], [x + 1, y + 1, z], [x + 1, y + 1, z + 1], [x, y + 1, z + 1]],
      };
    },
    /**
     * Renderiza un conjunto de vóxeles [[x,y,z],...] con algoritmo del pintor (orden x+y+z),
     * devolviendo { svg, w, h }. Las caras ocultas por vecinos inmediatos se omiten.
     */
    voxels(vox, size, opts) {
      opts = opts || {};
      const set = new Set(vox.map((v) => v.join(',')));
      const has = (x, y, z) => set.has(x + ',' + y + ',' + z);
      const sorted = vox.slice().sort((a, b) => (a[0] + a[1] + a[2]) - (b[0] + b[1] + b[2]) || a[2] - b[2]);
      // límites
      const pts = [];
      vox.forEach(([x, y, z]) => { for (const dx of [0, 1]) for (const dy of [0, 1]) for (const dz of [0, 1]) pts.push(S.iso.project([x + dx, y + dy, z + dz], 1)); });
      if (opts.floor) { const [fx, fy] = opts.floor; [[0, 0, 0], [fx, 0, 0], [0, fy, 0], [fx, fy, 0]].forEach((p) => pts.push(S.iso.project(p, 1))); }
      const minX = Math.min(...pts.map((p) => p[0])), maxX = Math.max(...pts.map((p) => p[0]));
      const minY = Math.min(...pts.map((p) => p[1])), maxY = Math.max(...pts.map((p) => p[1]));
      const scale = (size * 0.86) / Math.max(maxX - minX, maxY - minY, 2.2);
      const offX = size / 2 - ((minX + maxX) / 2) * scale, offY = size / 2 - ((minY + maxY) / 2) * scale;
      const P = (p) => { const q = S.iso.project(p, scale); return (q[0] + offX).toFixed(1) + ',' + (q[1] + offY).toFixed(1); };
      const col = opts.colors || { top: S.COLORS.top, px: S.COLORS.left, py: S.COLORS.right };
      let s = '';
      if (opts.floor) {
        const [fx, fy] = opts.floor;
        for (let i = 0; i < fx; i++) for (let j = 0; j < fy; j++)
          s += `<polygon points="${[[i, j, 0], [i + 1, j, 0], [i + 1, j + 1, 0], [i, j + 1, 0]].map(P).join(' ')}" fill="rgba(124,140,255,0.06)" stroke="${S.COLORS.dim}" stroke-width="0.8"/>`;
      }
      for (const [x, y, z] of sorted) {
        const f = S.iso.cubeFaces(x, y, z);
        const vcol = opts.voxelColor ? opts.voxelColor(x, y, z) : null;
        if (!has(x, y, z + 1)) s += `<polygon points="${f.top.map(P).join(' ')}" fill="${vcol ? vcol.top : col.top}" stroke="#0b0f1e" stroke-width="1.4" stroke-linejoin="round"/>`;
        if (!has(x + 1, y, z)) s += `<polygon points="${f.px.map(P).join(' ')}" fill="${vcol ? vcol.px : col.px}" stroke="#0b0f1e" stroke-width="1.4" stroke-linejoin="round"/>`;
        if (!has(x, y + 1, z)) s += `<polygon points="${f.py.map(P).join(' ')}" fill="${vcol ? vcol.py : col.py}" stroke="#0b0f1e" stroke-width="1.4" stroke-linejoin="round"/>`;
      }
      if (opts.overlay) s += opts.overlay(P, scale);
      return S.wrap(size, size, s);
    },
    /**
     * Visibilidad exacta en la retícula triangular isométrica.
     * Cada cara visible de un cubo se divide en 2 triángulos de la retícula; se toma el cubo más cercano
     * (mayor x+y+z) que cubre cada triángulo. Devuelve el conjunto de índices de vóxeles visibles
     * y una firma de la imagen (para comparar si dos vistas son idénticas).
     */
    visibility(vox) {
      // Muestreo en baricentros: proyectamos centros de los 2 triángulos de cada cara.
      const cells = new Map(); // clave de punto proyectado -> {depth, idx, face}
      vox.forEach(([x, y, z], idx) => {
        const f = S.iso.cubeFaces(x, y, z);
        for (const face of ['top', 'px', 'py']) {
          const q = f[face];
          const tris = [[q[0], q[1], q[2]], [q[0], q[2], q[3]]];
          for (const t of tris) {
            const c = [(t[0][0] + t[1][0] + t[2][0]) / 3, (t[0][1] + t[1][1] + t[2][1]) / 3, (t[0][2] + t[1][2] + t[2][2]) / 3];
            const p = S.iso.project(c, 6);
            const key = Math.round(p[0] / C30) + ':' + Math.round(p[1]);
            const depth = c[0] + c[1] + c[2];
            const cur = cells.get(key);
            if (!cur || depth > cur.depth + 1e-9) cells.set(key, { depth, idx, face });
          }
        }
      });
      const visible = new Set();
      const sig = [];
      for (const [k, v] of cells) { visible.add(v.idx); sig.push(k + v.face); }
      sig.sort();
      return { visible, signature: sig.join('|') };
    },
  };

  /* ---------- Vóxeles: rotaciones del cubo (24) y forma canónica ---------- */
  S.vox = {
    rotations() {
      if (S.vox._rots) return S.vox._rots;
      const mats = [];
      const perms = [[0, 1, 2], [0, 2, 1], [1, 0, 2], [1, 2, 0], [2, 0, 1], [2, 1, 0]];
      for (const p of perms) for (const sx of [1, -1]) for (const sy of [1, -1]) for (const sz of [1, -1]) {
        const m = [[0, 0, 0], [0, 0, 0], [0, 0, 0]]; const sg = [sx, sy, sz];
        for (let r = 0; r < 3; r++) m[r][p[r]] = sg[r];
        const det = m[0][0] * (m[1][1] * m[2][2] - m[1][2] * m[2][1]) - m[0][1] * (m[1][0] * m[2][2] - m[1][2] * m[2][0]) + m[0][2] * (m[1][0] * m[2][1] - m[1][1] * m[2][0]);
        if (det === 1) mats.push(m);
      }
      S.vox._rots = mats; return mats;
    },
    apply(m, v) { return [0, 1, 2].map((r) => m[r][0] * v[0] + m[r][1] * v[1] + m[r][2] * v[2]); },
    norm(vox) {
      const mn = [0, 1, 2].map((i) => Math.min(...vox.map((v) => v[i])));
      return vox.map((v) => [v[0] - mn[0], v[1] - mn[1], v[2] - mn[2]]).sort((a, b) => a[0] - b[0] || a[1] - b[1] || a[2] - b[2]);
    },
    key(vox) { return S.vox.norm(vox).map((v) => v.join(',')).join(';'); },
    rotate(vox, m) { return S.vox.norm(vox.map((v) => S.vox.apply(m, v))); },
    mirror(vox) { return S.vox.norm(vox.map(([x, y, z]) => [-x, y, z])); },
    allRotKeys(vox) { return new Set(S.vox.rotations().map((m) => S.vox.key(vox.map((v) => S.vox.apply(m, v))))); },
    isChiral(vox) { return !S.vox.allRotKeys(vox).has(S.vox.key(S.vox.mirror(vox))); },
    /** Policubo conectado aleatorio tipo Shepard-Metzler (brazos rectos). */
    randomArm(rng, nSegments) {
      const dirs = [[1, 0, 0], [-1, 0, 0], [0, 1, 0], [0, -1, 0], [0, 0, 1], [0, 0, -1]];
      for (let attempt = 0; attempt < 200; attempt++) {
        const cells = [[0, 0, 0]]; let cur = [0, 0, 0]; let prev = null; let ok = true;
        for (let s = 0; s < nSegments; s++) {
          const choices = dirs.filter((d) => !prev || (d[0] * prev[0] + d[1] * prev[1] + d[2] * prev[2]) === 0);
          const d = rng.pick(choices); const len = rng.int(1, 3);
          for (let k = 0; k < len; k++) {
            cur = [cur[0] + d[0], cur[1] + d[1], cur[2] + d[2]];
            if (cells.some((c) => c[0] === cur[0] && c[1] === cur[1] && c[2] === cur[2])) { ok = false; break; }
            cells.push(cur);
          }
          if (!ok) break; prev = d;
        }
        if (ok) return S.vox.norm(cells);
      }
      return null;
    },
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = S;
})(typeof window !== 'undefined' ? window : globalThis);
