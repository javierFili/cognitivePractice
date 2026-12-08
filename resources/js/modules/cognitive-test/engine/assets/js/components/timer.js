/* COGNITIVE X — Temporizador por ítem: tiempo recomendado (aviso visual) y límite duro (2 × recomendado). */
(function (root) {
  'use strict';
  const CX = root.CX;
  CX.Timer = class Timer {
    /** opts: { el, recMs, limitMs, startElapsed, onExpire } */
    constructor(opts) {
      this.o = opts; this.start = performance.now() - (opts.startElapsed || 0); this.done = false;
      this.render(); this.iv = setInterval(() => this.tick(), 200);
    }
    elapsed() { return performance.now() - this.start; }
    tick() {
      if (this.done) return;
      const e = this.elapsed(); this.render();
      if (this.o.limitMs && e >= this.o.limitMs) { this.stop(); this.o.onExpire && this.o.onExpire(); }
    }
    render() {
      if (!this.o.el) return;
      const e = this.elapsed(), rec = this.o.recMs, lim = this.o.limitMs;
      const frac = lim ? Math.min(1, e / lim) : 0;
      const over = rec && e > rec;
      const left = lim ? Math.max(0, Math.ceil((lim - e) / 1000)) : null;
      const sec = Math.floor(e / 1000);
      this.o.el.className = 'timer' + (over ? ' over' : '') + (lim && lim - e < 15000 ? ' critical' : '');
      this.o.el.innerHTML = `<div class="timer-bar"><span style="width:${(frac * 100).toFixed(1)}%"></span>${rec && lim ? `<i style="left:${(rec / lim * 100).toFixed(1)}%" title="Tiempo recomendado"></i>` : ''}</div>` +
        `<div class="timer-text"><span>${Math.floor(sec / 60)}:${String(sec % 60).padStart(2, '0')}</span>${left != null ? `<small>${over ? 'Superado el tiempo recomendado · ' : ''}quedan ${left} s</small>` : ''}</div>`;
    }
    stop() { this.done = true; clearInterval(this.iv); }
  };
})(typeof window !== 'undefined' ? window : globalThis);
