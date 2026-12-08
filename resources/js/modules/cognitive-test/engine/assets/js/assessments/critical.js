/* COGNITIVE X — Pensamiento crítico (banco: assets/js/banks/critical.bank.js). */
(function (root) {
  'use strict';
  const CX = root.CX;
  CX.base.bankModule({
    id: 'critical', bank: 'critical', name: 'Pensamiento crítico', short: 'Crítico', color: '#fb923c',
    description: 'Falacias, evaluación de argumentos y evidencias, sesgos, hechos frente a opiniones y conclusiones inválidas.',
    instructions: '<p>Evalúa la <b>estructura</b> de los argumentos y la <b>calidad</b> de la evidencia, no si estás de acuerdo con la conclusión.</p>',
    itemsPerSession: 8, includeInIndex: true, languageSensitive: true,
  });
})(typeof window !== 'undefined' ? window : globalThis);
