# Especificación del motor adaptativo personalizado (`adaptive-v2`, propuesta)

Fecha: 2026-12-04 · Estado: **aprobado por el propietario (2026-12-04)**
Parte de `adaptive-v1` (`ADAPTIVE_ENGINE.md`, implementado en `app/Domain/Adaptive`). Este documento describe
**qué se conserva, qué cambia y por qué**.

## 0. Auditoría de `adaptive-v1`

| Aspecto           | v1 actual                                                                                                                                              | Valoración                                                                             |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------- |
| Dominio           | Una sola cifra: media bayesiana suavizada (prior con peso 4) sobre los últimos 30 intentos, con pesos por pistas, dificultad, recencia y transferencia | ✅ Buena base; mezcla en una cifra indicadores que conviene ver por separado           |
| Subir dificultad  | R1: dominio ≥ 0,85, ≥ 8 intentos en el nivel, ≥ 2 sesiones, pistas ≤ 25 %, ≥ 2 transferencias                                                          | ✅ Nunca sube por una respuesta. Se conserva y se endurece con la retención            |
| Muestras pequeñas | Prior + mínimo de 6 intentos                                                                                                                           | ⚠️ Usa la estimación puntual, no la incertidumbre                                      |
| Retención         | Repaso SM-2 por tema                                                                                                                                   | ⚠️ Programa repasos, pero la retención no entra en el dominio ni en la subida de nivel |
| Errores           | `mistake_tag` libre: **349 etiquetas distintas** en 416 ejercicios                                                                                     | ❌ No hay categorías (conceptual, cálculo, interpretación, memoria, atención)          |
| Memorización      | Peso 0,7 a ejercicios repetidos                                                                                                                        | ⚠️ No detecta memorización: no existen variantes equivalentes para comparar            |
| Fase              | `min(fase del calendario, fase por dominio)`                                                                                                           | ⚠️ El calendario limita el avance. El nuevo plan lo quita (decisión D2)                |
| Prior inicial     | Puntuación externa / 100; el mismo 24 para las 4 habilidades matemáticas y el mismo **5 para lectura de código**                                       | ❌ Prior irreal para un desarrollador profesional                                      |
| `adaptive:replay` | Documentado en `ADAPTIVE_ENGINE.md` §10                                                                                                                | ❌ **No existe en el código**                                                          |
| Velocidad         | Solo informativa                                                                                                                                       | ✅ Se conserva                                                                         |

## 1. Modelo de dominio por habilidad (y por tema)

El estado de cada habilidad (y de cada tema) deja de ser una sola cifra y pasa a ser un **vector de siete indicadores**. Para avanzar se usan **puertas**, no una suma ponderada: un indicador fuerte no compensa uno débil.

Notación: intentos calificados del usuario en la habilidad, ventana de los últimos 40 intentos o 60 días. `s` = puntuación en [0,1]. «Independiente» = sin pistas y sin solución revelada.

| #   | Indicador                 | Cálculo                                                                                                                                                                                      | Mínimo para ser válido  |
| --- | ------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------- |
| I1  | **Precisión**             | Beta posterior: `α = α0 + Σ w·s`, `β = β0 + Σ w·(1−s)`, con prior `(α0, β0) = m0·(p0, 1−p0)`, `m0 = 4`. Se informa la media y el **límite inferior al 80 %** (`L80`, cuantil 0,2 de la Beta) | 6 intentos              |
| I2  | **Consistencia**          | Proporción de las últimas 4 sesiones con práctica de la habilidad en las que la precisión fue ≥ 0,7                                                                                          | 3 sesiones              |
| I3  | **Complejidad alcanzada** | Dificultad más alta con ≥ 4 intentos independientes y precisión ≥ 0,75 en ella                                                                                                               | 4 intentos en ese nivel |
| I4  | **Fluidez (tiempo)**      | Mediana de `active_ms / estimated_seconds` en aciertos independientes. **Solo informativa**: nunca sube el dominio. Sirve para detectar prisa (ver §3)                                       | 6 aciertos              |
| I5  | **Autonomía (pistas)**    | `1 − (intentos con pista o solución) / intentos`                                                                                                                                             | 6 intentos              |
| I6  | **Retención**             | Precisión en ítems de repaso respondidos ≥ 7 días después de la última práctica del tema, con ejercicios **distintos** a los ya vistos                                                       | 3 repasos               |
| I7  | **Transferencia**         | Precisión en el primer intento de ítems nunca vistos de **otra familia o contexto** (ver §4)                                                                                                 | 3 ítems                 |

Pesos `w` de I1, tomados de v1: pistas `(1 − 0,2·h)` con mínimo 0,4; solución revelada ×0,5; recencia `0,95^k`; dificultad relativa `1 + 0,15·Δ` acotado a [0,6, 1,4]. El peso por repetición cambia: un ítem ya visto aporta 0,5 (antes 0,7) y su acierto **no cuenta** para I3, I6 ni I7.

### Estados resultantes (visibles para ti, por tema y habilidad)

| Estado                 | Condición                                                         |
| ---------------------- | ----------------------------------------------------------------- |
| `sin evidencia`        | I1 inválido (< 6 intentos)                                        |
| `aprendiendo`          | L80(I1) < 0,55                                                    |
| `en desarrollo`        | 0,55 ≤ L80 < 0,75                                                 |
| `dominado provisional` | L80 ≥ 0,75 y I2 ≥ 0,75, pero I6 o I7 todavía sin evidencia válida |
| `dominado`             | todas las puertas de avance (§5) superadas                        |
| `a recuperar`          | era `dominado` y I6 cae por debajo de 0,5 en 2 repasos seguidos   |

### Cómo se evitan conclusiones con muestras pequeñas

1. **Límite inferior, no la media.** Las decisiones usan `L80`. Ejemplo: 4 aciertos de 4 con prior 0,3 dan una media de 0,65 pero un `L80` ≈ 0,51. No avanza.
2. **Mínimos por indicador** (tabla anterior). Un indicador inválido se muestra como «evidencia insuficiente», nunca como 0.
3. **Varias sesiones.** I2 exige evidencia repartida en el tiempo: una buena racha en un solo día no basta.
4. **Prior débil y acotado.** La evaluación externa entra como prior con `m0 = 4`, acotado a [0,15, 0,6], y solo hasta que termine la calibración integrada de las semanas 1–2 (ver §7). Así un 5 o un 12 no obligan a empezar desde lo más básico si demuestras más.
5. **Histéresis.** Tras un cambio de nivel, los contadores del nivel se reinician y no se permite otro cambio en ≥ 2 sesiones.

## 2. Reglas de adaptación (orden de evaluación)

| Regla                      | Condición                                                                                                               | Acción                                                                                                         |
| -------------------------- | ----------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| A0 `insufficient_evidence` | algún indicador requerido inválido                                                                                      | Mantener nivel y dificultad; priorizar ítems que aporten la evidencia que falta (p. ej. un repaso si falta I6) |
| A1 `recover`               | estado `a recuperar`                                                                                                    | Lección breve de repaso + 2 guiados + 3 independientes del tema; volver a dificultad −1                        |
| A2 `step_down`             | precisión de los últimos 6 intentos del nivel < 0,4, en ≥ 2 sesiones                                                    | Dificultad −1 y más ejercicios guiados (ejemplo resuelto antes de cada tipo nuevo)                             |
| A3 `targeted_error`        | una categoría de error ≥ 40 % de los fallos en los últimos 10 intentos (mínimo 4 fallos)                                | Insertar ejercicios dirigidos a esa categoría (§3) en el siguiente M2                                          |
| A4 `memorization_check`    | alerta de memorización (§4)                                                                                             | Sustituir los repetidos por variantes de otra familia; no avanzar mientras siga activa                         |
| A5 `advance_difficulty`    | L80 ≥ 0,80 en la dificultad actual, ≥ 8 intentos independientes, I2 ≥ 0,75, I5 ≥ 0,75, ≥ 2 aciertos en variantes nuevas | Dificultad +1 (máx. 5)                                                                                         |
| A6 `advance_level`         | puertas de §5                                                                                                           | Abrir los temas del siguiente nivel para esa habilidad                                                         |
| A7 `hold`                  | resto de casos                                                                                                          | Mantener; variar ejercicios dentro del tema                                                                    |

La mezcla de dificultad dentro de un bloque se conserva de v1: 70 % en el nivel recomendado, 20 % uno por debajo y 10 % uno por encima, este último solo en `dominado provisional` o `dominado`.

## 3. Detección y clasificación de errores

### Taxonomía (cinco categorías pedidas, alineadas con el informe externo)

Se adopta la misma lista de tipos que usa el informe de la evaluación externa. Así los perfiles de error son comparables entre ambos sistemas. Las cinco categorías que pediste son grupos de esos tipos:

| Tu categoría                                                    | Tipos incluidos (criterio del informe)                                              |
| --------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| Conceptual                                                      | `conceptual`                                                                        |
| Cálculo                                                         | `procedural` (cálculo), `incomplete`                                                |
| Interpretación                                                  | `interpretation`                                                                    |
| Memoria                                                         | `memory` (fallo de retención)                                                       |
| Atención                                                        | `attention` (detalle visible), `haste` (respuesta en < 25 % del tiempo recomendado) |
| _Razonamiento_ (nueva, la más frecuente en tu evaluación: 29 %) | `reasoning`: inferencia inválida o cadena lógica incompleta                         |
| _Auxiliares_                                                    | `timeout`, `omission`, `strategy`, `unknown`                                        |

Detalle de los tipos:

| Categoría              | Definición                                                                            | Ejemplos de etiquetas actuales                                                                 |
| ---------------------- | ------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| `conceptual`           | No se conoce o se aplica mal la regla o el concepto                                   | `negation_universal_as_none`, `added_numerators_and_denominators`, `premise_as_conclusion`     |
| `procedural` (cálculo) | El concepto es correcto, pero falla un paso de ejecución                              | `sign_error`, `left_to_right_ignoring_precedence`, `off_by_one_over`                           |
| `interpretation`       | Se entendió mal el enunciado, se usó un dato irrelevante o se respondió otra pregunta | `extra_information`, `nights_days_confusion`, `divide_by_final_value`                          |
| `memory`               | Se pierde información intermedia en problemas de varios pasos o en span               | errores de recuerdo en `memory_recall`; error en un paso tardío habiendo acertado los primeros |
| `attention`            | Descuido: dato copiado mal o línea equivocada, en un concepto que ya se domina        | `picked_identical_line`, `intermediate_cell_not_checked`                                       |
| `reasoning`            | Inferencia inválida o cadena lógica incompleta (casos sin considerar)                 | `ignores_one_constraint`, `one_solution_assumed`, `contradicts_premise`                        |
| `haste`                | Respuesta incorrecta en < 25 % del tiempo recomendado                                 | detección por tiempo                                                                           |
| `strategy` (auxiliar)  | Sin plan: se prueba al azar o se abandona                                             | saltar sin intentar, respuesta vacía                                                           |
| `unknown`              | No clasificable con seguridad                                                         | —                                                                                              |

### Cómo se asigna (tres fuentes combinadas)

1. **Contenido.** Cada `mistake_tag` del banco recibe un campo `error_category`. Las 349 etiquetas se mapean una vez, en una tabla revisada por ti.
2. **Comportamiento** (reglas deterministas):
    - Fallo en un tema `dominado`, con tiempo < 40 % del estimado → `attention`.
    - Fallo en un paso posterior al primero de un problema multi-paso, con los anteriores correctos → `memory` o `procedural`.
    - Fallo justo después de una pista conceptual → `conceptual`.
3. **Auto-clasificación** en la reflexión de M3: «¿Por qué fallé?», con las cinco opciones y «no lo sé». Es metacognición útil y aporta datos.

**Regla de combinación.** Prevalece la categoría del contenido. Si el comportamiento la contradice, se guardan las dos y gana la que tenga más evidencia en las últimas 2 semanas. La auto-clasificación desempata.

### Respuesta por categoría

| Categoría        | Ejercicios recomendados                                                                                                         |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| `conceptual`     | Micro-lección + ejemplo resuelto + ejercicios del mismo concepto con contraste («¿por qué esto no es un ejemplo de…?»)          |
| `procedural`     | Práctica deliberada del paso concreto con autoverificación (por ejemplo, sustituir la solución en la ecuación)                  |
| `interpretation` | Ejercicios de «reformula el enunciado», «¿qué dato sobra?» y «¿qué se pregunta?» antes de resolver                              |
| `memory`         | Problemas multi-paso con tabla de estados o traza obligatoria; span con estrategia                                              |
| `attention`      | Problemas largos con lista de comprobación final; sin presión de tiempo                                                         |
| `reasoning`      | Enumeración explícita de casos o estados en tabla, contraejemplos («¿hay otra posibilidad?») y verificación de cada restricción |
| `haste`          | Sin cambio de dificultad; recordatorio de comprobar antes de confirmar                                                          |
| `strategy`       | Plantilla de resolución en 4 pasos (entender, plan, ejecutar, comprobar) y ejemplos resueltos                                   |

## 4. Detección de memorización frente a comprensión

**Requisito de contenido:** cada ítem pertenece a una **familia** (mismo concepto y estructura, distinto contenido superficial) y las familias tienen variantes. En matemáticas y lógica las variantes se generan proceduralmente. Ver C5 en el changelog.

Se activa una alerta de memorización si se cumple cualquiera de estas condiciones (con ≥ 5 intentos en cada grupo comparado):

| Señal                   | Condición                                                                                                                                                                        |
| ----------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Brecha repetido / nuevo | precisión en ítems ya vistos − precisión en variantes nuevas de la misma familia ≥ 0,25                                                                                          |
| Rapidez sospechosa      | aciertos en ítems repetidos con tiempo < 30 % del estimado, y fallos en sus variantes                                                                                            |
| Fallo de explicación    | acierto en el ítem, pero la explicación de una frase (cuando se pide) no menciona el principio clave. La evalúa el validador de rúbrica o la IA como sugerencia, nunca como nota |
| Fallo de transferencia  | I1 alto con I7 < 0,4                                                                                                                                                             |

**Efecto de la alerta:** se bloquea el avance (A4) y el sistema da prioridad a variantes nuevas y a ejercicios de explicar. La alerta se retira tras 4 aciertos seguidos en variantes nuevas.

## 5. Criterios para avanzar de nivel

Se cumplen todos, por habilidad, sobre los temas del nivel:
`L80(I1) ≥ 0,75` · `≥ 12` intentos independientes en `≥ 3` sesiones · `I2 ≥ 0,75` · `I5 ≥ 0,75` · `I6 ≥ 0,70` (≥ 3 repasos) · `I7 ≥ 0,67` (≥ 3 ítems) · sin alerta de memorización.
**No hay límite de calendario** (decisión D2).

## 6. Retención y repasos

- Se conserva el SM-2 simplificado por tema, con un cambio: la calidad `q` usa **solo intentos independientes**. Un acierto con pista cuenta como `q = min(q, 0,6)`.
- Se añaden **repasos de verificación** a 7, 21 y 45 días de cada tema `dominado provisional`. Alimentan I6 y siempre usan un ejercicio nuevo de la familia.
- M1 (5 min) toma primero los repasos vencidos, de mayor a menor retraso. Si no hay ninguno vencido, toma temas con I6 todavía sin evidencia válida.
- Límite: máximo 3 ítems de repaso por sesión, para que el repaso no desplace el aprendizaje nuevo.

## 7. Prior inicial (corrige el problema del 5 en lectura de código)

| Habilidad                                               | Prior hasta el fin de la calibración                                                                    |
| ------------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| Habilidades con `baseline_key`                          | `clamp(puntuación/100, 0,15, 0,6)` con `m0 = 4`                                                         |
| `code_reading`, `programming_fundamentals`, `debugging` | 0,5 (experiencia profesional), **sin** usar el 5 de pensamiento computacional                           |
| `algorithmic_thinking`, `problem_solving_code`          | 0,25 (coherente con la dificultad declarada en implementación compleja)                                 |
| Habilidades matemáticas                                 | 0,3 para aritmética y fracciones, y 0,2 para álgebra y probabilidad, en lugar del 24 común a las cuatro |

**Dificultad inicial, según el nivel máximo con acierto en el informe (Forma A):**

| Dificultad inicial | Habilidades                                                                               |
| ------------------ | ----------------------------------------------------------------------------------------- |
| 1                  | resolución de problemas, algoritmos, lógica, álgebra, memoria visual, pensamiento crítico |
| 2                  | aritmética, fracciones y proporciones, memoria de trabajo, espacial 2D, abstracto, verbal |
| 3                  | atención, espacial 3D                                                                     |

Al terminar la calibración: `prior = (prior_externo·2 + observado·n) / (2 + n)`, igual que en v1, pero con n ≥ 4 intentos independientes por habilidad en lugar de 1.

## 8. Lo que la IA no puede hacer en el motor

La IA no escribe en `user_skill_states`, `skill_events`, `adaptive_decisions` ni `review_schedules`. Sus valoraciones de explicaciones son **sugerencias**: se guardan en `ai_interactions` y solo influyen en la alerta de memorización si coinciden con una señal determinista.

## 9. Reproducibilidad y pruebas

- Nueva versión `adaptive-v2`. `adaptive-v1` se conserva para comparar.
- Implementar de verdad `php artisan adaptive:replay {user} [--skill=] [--version=]`.
- Casos de prueba nuevos: 4 aciertos de 4 no avanzan; el avance exige retención; la alerta de memorización bloquea el avance; la clasificación combinada de errores; un tema `dominado` pasa a `a recuperar`; el prior de lectura de código no usa el 5.

## 10. `adaptive-v2.1` (v1.2.0, implementado)

Detalle en `docs/GENERAL_COGNITIVE_TRANSFER.md` y `docs/LEVEL_4_COGNITIVE_INTEGRATION.md`. Parámetros en
`config/adaptive.php` (`transfer`, `probes`, `level4`, `level_gates.explanation|formats`).

- **Perfil T1–T5** (`TransferProfileCalculator`, puro): conocidos, nuevos del mismo formato, retención, explicación
  (rúbrica 0–2 → 0–1) y otro formato o contexto. Brecha de familiaridad T1 − T2 y de transferencia T2 − T5. Mínimos
  5/5/3/3/3; con menos evidencia el valor es «insuficiente», nunca 0. El formato principal se excluye de T5.
- **Puertas de nivel** añadidas: T4 ≥ 0,5 cuando es válido y primer intento correcto en `min(2, otros formatos
  practicados)` formatos distintos del principal.
- **A8 `vary_format`** (antes de A5): si T2 − T5 ≥ 0,30 se varía el formato en lugar de subir la dificultad.
- **Habilidades secundarias**: cada intento de un ejercicio integrado es evidencia de sus secundarias con su peso
  (0,4 por defecto). Solo entra en I1; no cuenta para consistencia, autonomía, retención ni puertas. Se registra como
  `SkillEvent` `secondary_attempt`.
- **Respuesta abierta**: su evidencia pesa `transfer.explanation_weight` = 0,5 en I1 y su puntuación alimenta T4.
- **Sondas de transferencia** (`TransferProbeService`): tras ≥ 6 intentos independientes con ≥ 70 % en un formato se
  programa una sonda en otro formato a los 2–5 días; como máximo 1 por sesión, solo en M3 y nunca en sesiones de 5 min;
  caducan a los 21 días.
- **Nivel 4** (`Level4Access`, D23): un área se abre con su habilidad principal en nivel 3 y L80 ≥ 0,55, y las
  secundarias del área en nivel ≥ 2; solo se proponen temas con ejercicios publicados. En sesiones de 30 min el bloque
  de integración dura 8 min (5/10/8/4/3).
- **Foco de la evaluación**: las habilidades señaladas por la última Evaluación Cognitiva reciben prioridad en M3. La
  evaluación nunca escribe en el estado de dominio.
- **Equivalencia**: sin datos de formato, v2.1 decide exactamente igual que v2 (probado con `adaptive:replay`).
