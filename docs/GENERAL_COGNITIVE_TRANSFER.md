# Transferencia cognitiva y separación evaluación / entrenamiento

Fecha: 2026-12-08 · Estado: **aprobado e implementado en 1.2.0** (2026-12-08). Ver «Notas de implementación» al final · Versión objetivo: 1.2.0 (motor `adaptive-v2.1`)

> La métrica de transferencia es un **indicador interno** de la capacidad de aplicar una habilidad a problemas nuevos
> **dentro de la plataforma**. No es una medida clínica ni una medida de inteligencia general. La evidencia científica
> sobre transferencia lejana del entrenamiento cognitivo es limitada; la plataforma lo dice en cada informe
> (`ASSESSMENT_STRATEGY.md` §7).

## 1. Qué hay ya y qué falta

| Pieza existente (v1.1.0)                                                                          | Valoración                                                                                                    |
| ------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| I6 **retención**: precisión en repasos ≥ 7 días, con ejercicios distintos                         | ✅ Se conserva                                                                                                |
| I7 **transferencia**: primer intento en ítems nuevos de otra **familia o contexto**               | ⚠️ El «contexto» solo tiene 3 valores (`abstract`, `everyday`, `programming`) y 416 de 700 ítems no lo tienen |
| Peso 0,5 para los ítems repetidos; sus aciertos no cuentan para I3, I6 ni I7                      | ✅ Distingue conocido de nuevo, pero no se muestra como métrica propia                                        |
| Detector de memorización (brecha repetido/nuevo ≥ 0,25, rapidez sospechosa, explicación, I7 bajo) | ✅ Base de la métrica de familiaridad                                                                         |
| `self_explanation` («explica en una frase») con rúbrica                                           | ⚠️ Se registra, pero no hay indicador de explicación                                                          |
| Repasos de verificación a 7/21/45 días                                                            | ✅ Base de la retención diferida                                                                              |
| Evaluaciones: transferencia lejana con formatos no entrenados (`ASSESSMENT_STRATEGY.md` §4)       | ✅ Se conserva                                                                                                |

**Falta:**

1. Una dimensión de **formato** de la tarea, independiente del tema y del contexto.
2. Un **perfil de transferencia** con las cinco componentes pedidas, por separado.
3. **Sondas de transferencia** programadas: un ejercicio de formato distinto tras practicar uno.
4. Una conexión explícita y **limitada** entre la Evaluación Cognitiva y el motor.
5. Un **control de contaminación** entre el test y el banco.

## 2. Formato de la tarea

Se añade `exercises.format` (obligatorio en el contenido nuevo; el antiguo se rellena con un mapeo por tipo y tema,
revisable):

`sequence` · `matrix` · `scenario` (deducción a partir de una situación) · `constraints` (rejilla o restricciones) ·
`table` · `chart` · `text` (comprensión) · `argument` · `code` · `calculation` · `estimation` · `diagram` ·
`simulation` · `plan` · `case` · `recall` · `explanation`

Ejemplo del encargo: practicar razonamiento lógico con `sequence` y luego enfrentarse a `scenario`, `constraints` o
`case` de la misma habilidad.

Cada familia guarda sus formatos. Una **habilidad está «transferida»** cuando se acierta en al menos dos formatos
distintos del practicado, en primer intento.

## 3. Perfil de transferencia (por habilidad)

Se calcula en `TransferProfileCalculator` (`App\Domain\Adaptive`). Se guarda en `user_skill_states.indicators`
(json ya existente), sin tabla nueva para el estado.

| Componente           | Definición                                                                                      | Mínimo válido | Relación con I1–I7           |
| -------------------- | ----------------------------------------------------------------------------------------------- | ------------- | ---------------------------- |
| **T1 Conocidos**     | Precisión en ítems ya vistos o en formatos practicados ≥ 5 veces                                | 5             | Nuevo (hoy implícito)        |
| **T2 Nuevos**        | Precisión en el **primer intento** de ítems nunca vistos, del **mismo formato**                 | 5             | Nuevo                        |
| **T3 Retención**     | Precisión en ítems nuevos respondidos ≥ 7 días después de la última práctica del tema (7/21/45) | 3             | = I6                         |
| **T4 Explicación**   | Media de la rúbrica de las explicaciones (0–2 → 0–1) en ítems acertados                         | 3             | Nuevo                        |
| **T5 Otro contexto** | Precisión en el primer intento de ítems de **otro formato o contexto** de la misma habilidad    | 3             | = I7 ampliado con el formato |

Indicadores derivados (son los que se muestran):

- **Brecha de familiaridad** = T1 − T2. Si es ≥ 0,25, indica que la mejora viene de la familiaridad y no del
  aprendizaje. Activa la regla A4 existente.
- **Brecha de transferencia** = T2 − T5. Una brecha alta indica que la habilidad está ligada al formato practicado.
- Las cinco componentes se muestran **siempre por separado**, con «evidencia insuficiente» cuando no llegan al
  mínimo. **No se combinan en un número único**, para no crear otra cifra que parezca un CI.

### 3.1 Sondas de transferencia

- Tabla nueva `transfer_probes`: `user_id`, `skill_id`, `source_format`, `target_format`, `due_on`, `status`
  (`pending`/`done`/`expired`), `exercise_attempt_id`, `created_at`.
- Cuando un formato acumula ≥ 6 intentos independientes con precisión ≥ 0,7 en una habilidad, se programa una sonda
  de **otro formato** a 2–5 días.
- `SessionComposer` inserta como máximo **1 sonda por sesión** en M3 y nunca en sesiones de 5 minutos.
- Las sondas son ejercicios normales del banco: para ti no se distinguen. Su intento se marca `item_mode = probe`.

### 3.2 Cambios en las reglas del motor (`adaptive-v2.1`)

- Las puertas de nivel (§5 del motor) añaden: **T4 ≥ 0,5** con evidencia válida, y **T5 en ≥ 2 formatos distintos**.
- Nueva regla **A8 `vary_format`**: si la brecha de transferencia es ≥ 0,3, el siguiente M2 de esa habilidad usa
  formatos todavía no dominados en lugar de subir la dificultad.
- `adaptive:replay` incluye el perfil de transferencia y las decisiones A8.
- Se conserva `adaptive-v2` para comparar (`--engine=v2`).

## 4. Relación entre Evaluación Cognitiva y Entrenamiento

| Aspecto            | Evaluación Cognitiva                                                    | Entrenamiento                                             |
| ------------------ | ----------------------------------------------------------------------- | --------------------------------------------------------- |
| Propósito          | Observar el rendimiento en tareas fijas y dar indicadores de referencia | Desarrollar habilidades con práctica progresiva y variada |
| Ítems              | Bancos y generadores del test (`evaluation_responses`)                  | Banco de la plataforma (`exercise_attempts`)              |
| Retroalimentación  | Ninguna durante la prueba                                               | Inmediata, con explicación                                |
| Escala             | 0–100 del test (θ, EAP), con ET                                         | I1–I7, T1–T5, niveles 1–4                                 |
| Frecuencia         | Rara (Forma B al día 90; después ≥ 90 días entre formas)                | Diaria                                                    |
| Efecto en el motor | **Solo sugerencias de foco**                                            | Dominio, dificultad, niveles, repasos                     |

### 4.1 Cómo la evaluación informa al motor (sin confundir resultados)

1. Al terminar una evaluación, `EvaluationFocusService` traduce cada módulo con la puntuación más baja, o con una
   caída mayor que el umbral, en una **sugerencia de foco** sobre las habilidades con ese `baseline_key`. Se guarda
   en `adaptive_decisions` (`decision_type = evaluation_focus`, auditable).
2. El efecto es un **peso de prioridad** limitado al reparto de M3 (por ejemplo, +15 % de presencia durante
   4 semanas). No toca el dominio, la dificultad, los niveles ni los indicadores.
3. Se expande a **habilidades relacionadas** mediante un mapa de módulos del test → habilidades y formatos. Ejemplo:
   matemáticas → aritmética, fracciones, álgebra y probabilidad en formatos `estimation`, `table`, `case` y
   `simulation`. **Nunca** se generan ejercicios con el formato del módulo del test.
4. El prior inicial sigue saliendo solo de la Forma A y solo hasta el fin de la calibración (D1, D16). Las
   evaluaciones posteriores **no** son prior.

### 4.2 Cómo el entrenamiento **no** se optimiza para el test

- El motor no tiene ninguna función objetivo ligada a la puntuación del test. Sus metas son las puertas de dominio,
  retención y transferencia.
- El tutor IA no recibe ítems, explicaciones ni estrategias del test.
- Los informes nunca presentan una subida en la evaluación como «mejora cognitiva». La muestran junto al efecto de
  práctica, la exposición previa a la forma y la regresión a la media.

## 5. Control de contaminación (test ↔ banco)

**Riesgo detectado en la auditoría:** parte del contenido v1.1 se diseñó a partir de las debilidades de la Forma A.
`MethodDrillGenerator` incluye veraces/mentirosos y cambio de reglas, y existen los temas `instr.rule_switching` y
`solve.routes`. El banco del test usa la etiqueta `verdad-mentira`, y su velocidad de procesamiento tiene un bloque de
cambio de regla. No es necesariamente un problema (son métodos generales), pero hay que **medirlo**:

- Comando `content:contamination-check`: compara cada ítem del banco con los 120 ítems del test y con las plantillas
  de sus generadores (n-gramas normalizados, números y estructura de la respuesta). Informa de los pares con
  similitud alta.
- Prueba en CI: ningún ítem del banco supera el umbral de similitud. Los casos dudosos se revisan a mano y se
  reescriben o se cambian de formato.
- `ExerciseDefinitionValidator` rechaza el contenido nuevo (también el de IA) que supere el umbral.

## 6. Modelo de datos (resumen)

| Necesidad                             | Dónde                                                                                                          |
| ------------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| Registrar evaluaciones                | `assessment_attempts` + `evaluation_responses` (`COGNITIVE_TEST_INTEGRATION.md` §3)                            |
| Registrar intentos de entrenamiento   | `exercise_attempts` (existente, inmutable)                                                                     |
| Relacionar ejercicios con habilidades | `exercises.skill_id` + `exercise_skills` (secundarias, con peso)                                               |
| Habilidades que requieren refuerzo    | `user_skill_states` (estado, indicadores) + `adaptive_decisions` (`evaluation_focus`, A3, A8)                  |
| Medir retención                       | I6/T3, `user_topic_states` (verificación 7/21/45), `review_schedules`                                          |
| Medir transferencia                   | T1–T5 en `user_skill_states.indicators`, `exercises.format`, `transfer_probes`                                 |
| Tendencias en el tiempo               | `skill_events` (entrenamiento) y `assessment_results` (evaluación): **series separadas**                       |
| Indicadores separados                 | Tablas distintas, escalas distintas y gráficos en pestañas distintas. Ninguna consulta los mezcla en una cifra |

Migraciones reversibles: columnas nuevas con valor por defecto, tablas nuevas, sin cambios destructivos.

## 7. Pruebas

- `TransferProfileCalculator`: T1–T5 con datos sintéticos, mínimos de validez y brechas.
- Sondas: se programan con el umbral, como máximo 1 por sesión, no en 5 minutos, formato distinto.
- Puertas: no avanza con T5 en un solo formato; A8 se activa con la brecha.
- Evaluación → foco: solo cambia el reparto de M3; `user_skill_states` no cambia (comprobación explícita).
- Contaminación: el comando detecta un ítem copiado de prueba; la prueba de CI pasa con el banco actual o lista los casos.
- Replay: v2 y v2.1 dan las mismas decisiones cuando no hay datos de formato.

## Notas de implementación (1.2.0)

- Motor `adaptive-v2.1` con T1–T5, puertas de explicación y formatos, A8, evidencia secundaria y sondas, tal como se
  describe arriba (resumen en `docs/ADAPTIVE_ENGINE_SPEC.md` §10).
- Biblioteca de transferencia separada de la evaluación: `content:contamination-check --strict` sin ítems bloqueantes.
- Estadísticas empíricas por ítem a diario (`content:item-stats`, 03:30).
- La pantalla de progreso muestra la tabla T1–T5 por habilidad («—» = evidencia insuficiente) con avisos de
  brecha de familiaridad (≥ 25) y de transferencia (≥ 30).
