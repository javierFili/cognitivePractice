/* COGNITIVE X — Razonamiento verbal (banco: assets/js/banks/verbal.bank.js). */
(function (root) {
  'use strict';
  const CX = root.CX;
  CX.base.bankModule({
    id: 'verbal', bank: 'verbal', name: 'Razonamiento verbal', short: 'Verbal', color: '#f9a8d4',
    description: 'Analogías, comprensión e inferencia, relaciones semánticas, argumentos e interpretación de textos (en español).',
    instructions: '<p>Lee con atención qué pide cada pregunta: "se deduce necesariamente" no es lo mismo que "es compatible con el texto". El módulo está en español: si no es tu idioma principal, el resultado reflejará también tu dominio del idioma.</p>',
    itemsPerSession: 8, includeInIndex: true, languageSensitive: true,
  });
})(typeof window !== 'undefined' ? window : globalThis);
