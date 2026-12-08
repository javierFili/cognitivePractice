/* COGNITIVE X — Gráficos SVG propios (sin dependencias, funcionan sin conexión e imprimen nítidos). */
(function (root) {
  'use strict';
  const CX = root.CX, U = CX.util;
  const C = CX.charts = {};
  const GRID = 'rgba(160,170,220,0.16)', TXT = '#9aa3c7';

  C.radar = function (labels, series, size) {
    size = size || 380; const cx = size / 2, cy = size / 2 + 4, R = size * 0.34, n = labels.length;
    if (n < 3) return '<p class="muted">Se necesitan al menos 3 módulos para el gráfico radar.</p>';
    const ang = (i) => -Math.PI / 2 + (2 * Math.PI * i) / n;
    const pt = (i, v) => [cx + R * (v / 100) * Math.cos(ang(i)), cy + R * (v / 100) * Math.sin(ang(i))];
    let s = '';
    [25, 50, 75, 100].forEach((v) => { s += `<polygon points="${U.range(n).map((i) => pt(i, v).join(',')).join(' ')}" fill="none" stroke="${GRID}"/>`; s += `<text x="${cx + 3}" y="${cy - R * v / 100 + 10}" fill="${TXT}" font-size="9">${v}</text>`; });
    U.range(n).forEach((i) => {
      const [x, y] = pt(i, 100); s += `<line x1="${cx}" y1="${cy}" x2="${x}" y2="${y}" stroke="${GRID}"/>`;
      const [lx, ly] = pt(i, 122); const anchor = Math.abs(lx - cx) < 8 ? 'middle' : lx > cx ? 'start' : 'end';
      s += `<text x="${lx}" y="${ly + 4}" fill="#cfd6f5" font-size="11" text-anchor="${anchor}">${U.escape(labels[i])}</text>`;
    });
    series.forEach((se) => {
      const pts = se.values.map((v, i) => pt(i, v == null ? 0 : v));
      // Sin dato ≠ 0: si falta algún valor no se dibuja el polígono (que lo situaría en el centro), solo los puntos.
      if (!se.values.some((v) => v == null)) s += `<polygon points="${pts.map((p) => p.join(',')).join(' ')}" fill="${se.color}" fill-opacity="${se.fillOpacity == null ? 0.18 : se.fillOpacity}" stroke="${se.color}" stroke-width="2" ${se.dashed ? 'stroke-dasharray="5 4"' : ''}/>`;
      pts.forEach((p, i) => { if (se.values[i] != null) s += `<circle cx="${p[0]}" cy="${p[1]}" r="3" fill="${se.color}"><title>${U.escape(labels[i])}: ${se.values[i]}</title></circle>`; });
    });
    return `<svg class="chart" viewBox="-60 0 ${size + 120} ${size + 10}" role="img" aria-label="Gráfico radar">${s}</svg>`;
  };

  C.line = function (xLabels, series, opts) {
    opts = opts || {}; const W = opts.width || 640, H = opts.height || 240, P = { l: 36, r: 16, t: 14, b: 34 };
    const min = opts.min != null ? opts.min : 0, max = opts.max != null ? opts.max : 100;
    const n = xLabels.length; if (!n) return '<p class="muted">Sin datos.</p>';
    const x = (i) => P.l + (n === 1 ? (W - P.l - P.r) / 2 : (i * (W - P.l - P.r)) / (n - 1));
    const y = (v) => P.t + (1 - (v - min) / (max - min)) * (H - P.t - P.b);
    let s = '';
    for (let k = 0; k <= 4; k++) { const v = min + (k * (max - min)) / 4; s += `<line x1="${P.l}" x2="${W - P.r}" y1="${y(v)}" y2="${y(v)}" stroke="${GRID}"/><text x="${P.l - 6}" y="${y(v) + 4}" fill="${TXT}" font-size="10" text-anchor="end">${Math.round(v)}${opts.unit || ''}</text>`; }
    xLabels.forEach((l, i) => { s += `<text x="${x(i)}" y="${H - 12}" fill="${TXT}" font-size="10" text-anchor="middle">${U.escape(l)}</text>`; });
    series.forEach((se) => {
      const pts = se.values.map((v, i) => (v == null ? null : [x(i), y(v)])).filter(Boolean);
      if (pts.length > 1) s += `<polyline points="${pts.map((p) => p.join(',')).join(' ')}" fill="none" stroke="${se.color}" stroke-width="${se.width || 2}" stroke-linejoin="round"/>`;
      se.values.forEach((v, i) => { if (v != null) s += `<circle cx="${x(i)}" cy="${y(v)}" r="${se.width ? 4.5 : 3.5}" fill="${se.color}"><title>${U.escape(se.name)} — ${U.escape(xLabels[i])}: ${Math.round(v)}${opts.unit || ''}</title></circle>`; });
    });
    return `<svg class="chart" viewBox="0 0 ${W} ${H}" role="img">${s}</svg>`;
  };

  /** Barras horizontales: items = [{label, value (0-max), color, text, low, high}] */
  C.hbars = function (items, opts) {
    opts = opts || {}; const max = opts.max || 100; const W = opts.width || 640, rowH = 30, P = { l: opts.labelWidth || 170, r: 70 };
    const H = items.length * rowH + 20; let s = '';
    [0, 25, 50, 75, 100].filter((v) => v <= max).forEach((v) => { const xx = P.l + (v / max) * (W - P.l - P.r); s += `<line x1="${xx}" x2="${xx}" y1="4" y2="${H - 14}" stroke="${GRID}"/><text x="${xx}" y="${H - 2}" fill="${TXT}" font-size="9" text-anchor="middle">${v}${opts.unit || ''}</text>`; });
    items.forEach((it, i) => {
      const yy = 8 + i * rowH; const w = Math.max(0, ((it.value || 0) / max) * (W - P.l - P.r));
      s += `<text x="${P.l - 8}" y="${yy + 15}" fill="#cfd6f5" font-size="12" text-anchor="end">${U.escape(it.label)}</text>`;
      s += `<rect x="${P.l}" y="${yy + 3}" width="${w}" height="16" rx="4" fill="${it.color || '#7c8cff'}"/>`;
      if (it.low != null && it.high != null) { const a = P.l + (it.low / max) * (W - P.l - P.r), b = P.l + (it.high / max) * (W - P.l - P.r); s += `<line x1="${a}" x2="${b}" y1="${yy + 11}" y2="${yy + 11}" stroke="#fff" stroke-opacity="0.7" stroke-width="1.5"/><line x1="${a}" x2="${a}" y1="${yy + 6}" y2="${yy + 16}" stroke="#fff" stroke-opacity="0.7"/><line x1="${b}" x2="${b}" y1="${yy + 6}" y2="${yy + 16}" stroke="#fff" stroke-opacity="0.7"/>`; }
      s += `<text x="${P.l + w + 8}" y="${yy + 15}" fill="#e7ebff" font-size="12" font-weight="600">${U.escape(it.text != null ? it.text : Math.round(it.value))}</text>`;
    });
    return `<svg class="chart" viewBox="0 0 ${W} ${H}" role="img">${s}</svg>`;
  };

  /** Barras verticales agrupadas (p. ej. precisión por nivel, antes/después). groups = [{label, bars:[{value,color,name}]}] */
  C.vbars = function (groups, opts) {
    opts = opts || {}; const W = opts.width || 420, H = opts.height || 200, P = { l: 34, r: 8, t: 10, b: 30 }, max = opts.max || 100;
    const gw = (W - P.l - P.r) / Math.max(1, groups.length); let s = '';
    for (let k = 0; k <= 4; k++) { const v = (k * max) / 4; const yy = P.t + (1 - v / max) * (H - P.t - P.b); s += `<line x1="${P.l}" x2="${W - P.r}" y1="${yy}" y2="${yy}" stroke="${GRID}"/><text x="${P.l - 5}" y="${yy + 4}" fill="${TXT}" font-size="9" text-anchor="end">${Math.round(v)}${opts.unit || ''}</text>`; }
    groups.forEach((g, i) => {
      const nb = g.bars.length; const bw = Math.min(26, (gw * 0.7) / nb);
      g.bars.forEach((b, j) => {
        const x0 = P.l + i * gw + (gw - nb * bw) / 2 + j * bw; const h = b.value == null ? 0 : (b.value / max) * (H - P.t - P.b);
        if (b.value == null) s += `<text x="${x0 + bw / 2}" y="${H - P.b - 4}" fill="${TXT}" font-size="9" text-anchor="middle">—</text>`;
        else s += `<rect x="${x0 + 1}" y="${H - P.b - h}" width="${bw - 2}" height="${h}" rx="3" fill="${b.color}"><title>${U.escape(g.label)} ${U.escape(b.name || '')}: ${Math.round(b.value)}${opts.unit || ''}</title></rect>`;
      });
      s += `<text x="${P.l + i * gw + gw / 2}" y="${H - 10}" fill="${TXT}" font-size="10" text-anchor="middle">${U.escape(g.label)}</text>`;
    });
    return `<svg class="chart" viewBox="0 0 ${W} ${H}" role="img">${s}</svg>`;
  };

  C.gauge = function (value, label) {
    const v = value == null ? 0 : value; const R = 70, cx = 90, cy = 88;
    const a0 = Math.PI, a1 = Math.PI + (Math.PI * v) / 100;
    const p = (a) => [cx + R * Math.cos(a), cy + R * Math.sin(a)];
    const [x0, y0] = p(a0), [x1, y1] = p(a1), [xe, ye] = p(2 * Math.PI);
    return `<svg class="gauge" viewBox="0 0 180 110" role="img"><defs><linearGradient id="gg" x1="0" x2="1"><stop offset="0" stop-color="#7c3aed"/><stop offset="0.5" stop-color="#3b82f6"/><stop offset="1" stop-color="#22d3ee"/></linearGradient></defs>` +
      `<path d="M${x0} ${y0} A${R} ${R} 0 0 1 ${xe} ${ye}" stroke="rgba(255,255,255,0.08)" stroke-width="14" fill="none" stroke-linecap="round"/>` +
      (value == null ? '' : `<path d="M${x0} ${y0} A${R} ${R} 0 0 1 ${x1} ${y1}" stroke="url(#gg)" stroke-width="14" fill="none" stroke-linecap="round"/>`) +
      `<text x="${cx}" y="${cy - 8}" text-anchor="middle" font-size="34" font-weight="700" fill="#f1f4ff">${value == null ? '—' : value}</text><text x="${cx}" y="${cy + 14}" text-anchor="middle" font-size="10" fill="${TXT}">${U.escape(label || '/ 100')}</text></svg>`;
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = C;
})(typeof window !== 'undefined' ? window : globalThis);
