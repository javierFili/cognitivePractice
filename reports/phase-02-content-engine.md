# Fase 2 — Content & Exercise Engine

Fecha: 2026-12-04 · Estado: ✅

## Entregado

- Catálogo: 6 dominios, 24 habilidades, 67 temas (`database/content/catalog.json`).
- Banco: 416 ejercicios escritos + 95 procedurales, importados con `content:import --strict` y versionados.
- 20 tipos de ejercicio, cada uno con evaluador PHP (`EvaluatorRegistry`) y componente Vue accesible.
- `ExerciseDefinitionValidator`: estructura → contenido (sin HTML/scripts) → autoevaluación de la clave y
  distractores → explicación y pasos.
- Normalizador de respuestas (texto sin acentos, números, listas).
- Sesiones de 5/10/15/30 minutos por bloques; intentos inmutables e idempotentes con eventos de servidor
  (mostrado, pista, solución, saltar, pausa, reanudar, envío); historial.

## Pruebas

Integridad del banco completo, evaluadores, normalizador, servicio de sesiones, endpoints HTTP sin fuga de claves.
