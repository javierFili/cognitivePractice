/* COGNITIVE X — Resolución de problemas y pensamiento computacional (banco: assets/js/banks/computational.bank.js). */
(function (root) {
  'use strict';
  const CX = root.CX;
  CX.base.bankModule({
    id: 'computational', bank: 'computational', name: 'Resolución de problemas y pensamiento computacional', short: 'Computacional', color: '#34d399',
    description: 'Trazado de pseudocódigo, bucles y condiciones, depuración, descomposición, enumeración sistemática y optimización.',
    instructions: '<p>El pseudocódigo se explica en cada ejercicio; no hace falta saber programar. <code>x ← 3</code> significa "guardar 3 en x". Usa papel para hacer tablas de seguimiento.</p>',
    itemsPerSession: 8, includeInIndex: true,
  });
})(typeof window !== 'undefined' ? window : globalThis);
