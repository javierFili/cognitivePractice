/* COGNITIVE X — Razonamiento lógico (banco redactado: assets/js/banks/logical.bank.js). */
(function (root) {
  'use strict';
  const CX = root.CX;
  CX.base.bankModule({
    id: 'logical', bank: 'logical', name: 'Razonamiento lógico', short: 'Lógico', color: '#60a5fa',
    description: 'Silogismos, deducciones, condicionales, problemas de verdad y mentira, contradicciones y restricciones.',
    instructions: '<p>Razona solo con la información dada, aunque contradiga lo que sabes del mundo. "Algunos" significa "al menos uno". Puedes usar papel y lápiz para hacer tablas o diagramas.</p>',
    itemsPerSession: 8, includeInIndex: true,
  });
})(typeof window !== 'undefined' ? window : globalThis);
