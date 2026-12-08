# Fase 3 — Learning Plan & Adaptive Engine

Fecha: 2026-12-04 · Estado: ✅

## Entregado

- Diagnóstico inicial (17 ítems) que combina el prior externo con lo observado: `(prior·2 + observado·n)/(2+n)`, acotado a 0,1–0,9.
- Programa de 90 días versionado: fases, días de entrenamiento/descanso/evaluación, reconstrucción desde hoy
  conservando el pasado, reprogramación solo a días de descanso libres, objetivos semanales y de programa.
- Motor `adaptive-v1`: dominio por habilidad, bandas, dificultad recomendada con histéresis (nunca cambia con
  una sola respuesta), registro de decisiones con evidencia y regla aplicada.
- Repasos espaciados, recomendaciones y colas deterministas (`SeededRandom`).
- Evaluaciones semanales en 4 formas equivalentes por fase y de día 30/60/90 con comparación; los ítems de
  evaluación se excluyen de la práctica y de la biblioteca.
- Páginas: Inicio, Mi programa, Biblioteca, Mi progreso (gráficas ECharts con vista de tabla), Decisiones, Evaluaciones.

## Pruebas

Matemática adaptativa (unitarias), programa y evaluaciones, aislamiento de evaluaciones.
