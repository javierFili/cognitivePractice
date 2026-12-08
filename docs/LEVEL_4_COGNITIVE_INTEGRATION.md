# Nivel 4 — Integración Cognitiva Avanzada

Fecha: 2026-12-08 · Estado: **aprobado e implementado en 1.2.0** (2026-12-08). Ver «Notas de implementación» al final · Versión objetivo: 1.2.0

## 1. Punto de partida

| Elemento actual                                                                                    | Dónde                                                                 |
| -------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- |
| Niveles por habilidad 1 Fundamentos · 2 Desarrollo · 3 Aplicación; avance solo por dominio (D2)    | `config/adaptive.php` (`max_level = 3`), `ADAPTIVE_ENGINE_SPEC.md` §5 |
| Temas con `phase` 1–3; regla A6 `advance_level` abre los temas del siguiente nivel                 | `catalog.json`, `AdaptiveRules`                                       |
| Cada ejercicio tiene **una** habilidad (`exercises.skill_id`)                                      | Esquema de contenido                                                  |
| Dominio `applied` con `interdisciplinary` (`app.challenges`, `app.integrated`) y `software_design` | `catalog.json`                                                        |
| 20 tipos de ejercicio; el 58 % del banco es `single_choice` o `numeric`; solo 16 `text_answer`     | `database/content`                                                    |
| Espacial: representaciones de texto, sin SVG (pendiente en `ROADMAP.md`)                           | —                                                                     |

**Conclusión:** el Nivel 4 no es «dificultad 5 de lo mismo». Necesita tres cosas que hoy no existen:

1. Ejercicios con **varias habilidades** (principal más secundarias).
2. **Formatos nuevos**: casos de varios pasos, simulaciones, diagramas interactivos, información incompleta y
   respuestas abiertas con rúbrica.
3. Una **regla de acceso** propia, porque combina habilidades que avanzan a ritmos distintos.

## 2. Qué es el Nivel 4

- Es un **nivel transversal**. Los niveles 1–3 son por habilidad; el 4 trabaja sobre **áreas de integración** (A–H)
  que combinan habilidades ya trabajadas.
- Cada ejercicio exige **elegir una estrategia antes de resolver**. El paso de plan forma parte de la respuesta en los
  formatos de caso y se puntúa con la rúbrica.
- Se mezclan las áreas (práctica intercalada) en lugar de hacer bloques por tema.
- La dificultad crece por **número de restricciones, pasos, fuentes de información y grado de novedad**, no por
  volumen de cálculo.

### 2.1 Áreas

| Área                              | Tema nuevo (`phase = 4`)                                                      | Habilidad principal                       | Secundarias típicas                               | Formatos principales                                                                                 |
| --------------------------------- | ----------------------------------------------------------------------------- | ----------------------------------------- | ------------------------------------------------- | ---------------------------------------------------------------------------------------------------- |
| A. Razonamiento complejo          | `l4.complex_reasoning`                                                        | `logical_reasoning`                       | `abstract_reasoning`, `working_memory`            | Deducción multipaso, restricciones múltiples, evaluación de hipótesis, patrones compuestos           |
| B. Pensamiento sistémico          | `l4.systems`                                                                  | `software_design` (pensamiento sistémico) | `information_interpretation`, `problem_solving`   | **Simulación** de sistemas con retroalimentación, mapas de dependencias, efectos de segundo orden    |
| C. Memoria y procesamiento        | `l4.memory_processing`                                                        | `working_memory`                          | `instruction_comprehension`, `arithmetic`         | Actualización con varias fuentes, manipulación mental, integración de datos dispersos                |
| D. Pensamiento crítico            | `l4.critical_analysis`                                                        | `critical_thinking`                       | `information_interpretation`, `probability`       | Análisis de argumentos, supuestos ocultos, correlación frente a causalidad, evidencia contradictoria |
| E. Razonamiento matemático        | `l4.quantitative`                                                             | `algebra` / `probability`                 | `information_interpretation`, `logical_reasoning` | Problemas multipaso, estimación (Fermi), probabilidad aplicada, lectura de gráficos                  |
| F. Espacial y visual              | `l4.spatial_planning`                                                         | `spatial_2d` / `spatial_3d`               | `problem_solving`, `working_memory`               | **Diagramas interactivos** SVG: rotar, plegar, colocar, trazar rutas                                 |
| G. Problemas nuevos               | `l4.novel_problems`                                                           | `problem_solving`                         | variable                                          | Escenarios desconocidos, información incompleta, restricciones que cambian a mitad                   |
| H. Integración interdisciplinaria | `l4.interdisciplinary` (sustituye a `app.integrated` como destino de nivel 4) | `interdisciplinary`                       | 2–3 de distintos dominios                         | Casos: matemáticas + lógica, programación + resolución, verbal + análisis, espacial + planificación  |

Los temas actuales `app.integrated`, `design.systems_thinking` y `design.scenarios` (fase 3) se conservan. Sus
ejercicios de dificultad 4–5 se revisan para ver si sirven como puente hacia el Nivel 4.

## 3. Regla de acceso (propuesta para D23)

Un área del Nivel 4 se abre cuando:

- la habilidad principal del área está en **nivel 3** con estado `en desarrollo` o mejor (L80 ≥ 0,55), y
- cada secundaria está al menos en **nivel 2**.

Mientras tanto, el área aparece en el mapa de niveles con lo que falta («Te falta: lógica en nivel 3»). Así se
respeta D2 (solo dominio, sin calendario) sin exigir el dominio completo de todas las habilidades.

**Alternativa:** abrir el Nivel 4 en modo «exploración» desde el principio, con dificultad baja y peso 0,5 en el
dominio. Es más motivador, pero con el perfil de la Forma A (lógica 12, resolución de problemas 5) generaría mucha
frustración.

### 3.1 Dominio en el Nivel 4

- Cada intento suma evidencia a la **habilidad principal** (peso 1) y a las **secundarias** (peso 0,4 cada una,
  configurable en `config/adaptive.php`). Así un ejercicio integrado no infla varias habilidades como si fuera
  práctica pura de cada una.
- Por área se calcula el estado L4 con los mismos indicadores I1–I7 y las mismas puertas (§5 del motor), con un umbral
  de transferencia más alto (I7 ≥ 0,7). El nivel 4 de un área **no tiene «dominado» sin I7 válido**.
- La sesión de 30 minutos recibe un bloque L4 (dentro de M2 o M3) cuando hay áreas abiertas. Las sesiones de
  5 minutos no incluyen L4 (no hay tiempo para un caso).

## 4. Formatos de ejercicio

| Formato                       | ¿Existe?                                                           | Qué hace falta                                                                                                                                                                                                      |
| ----------------------------- | ------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Caso multipaso                | `MultiQuestionEvaluator` existe                                    | Tipo `case_study`: contexto + 3–5 preguntas encadenadas (numéricas, elección, abiertas), puntuación parcial por paso, paso de plan                                                                                  |
| Respuesta abierta con rúbrica | `RubricEvaluator` (palabras clave, generoso: `known-issues.md` #3) | Rúbrica estructurada (§5) con criterios observables, autoevaluación guiada y verificación determinista de los criterios comprobables                                                                                |
| Simulación                    | No                                                                 | Tipo `simulation`: modelo determinista por pasos (stocks y flujos, colas, inventario, caché) con parámetros que el usuario ajusta; objetivo verificable (p. ej., «estabiliza la cola por debajo de 10 en 20 pasos») |
| Diagrama interactivo          | No                                                                 | Tipo `diagram`: SVG con acciones (seleccionar, rotar, colocar, unir nodos); evaluador sobre el estado final                                                                                                         |
| Planificación                 | `ordering`, `logic_grid`                                           | Tipo `schedule_plan`: tareas con duraciones, dependencias y recursos; el evaluador comprueba restricciones y optimalidad                                                                                            |
| Información incompleta        | No como formato                                                    | Opción explícita «falta información», con la pregunta «¿qué dato necesitas?» (elección o abierta) y un segundo paso que revela el dato                                                                              |
| Restricciones cambiantes      | No                                                                 | Dentro de `case_study`: un paso añade o cambia una restricción y pide adaptar la solución                                                                                                                           |
| Estimación                    | `numeric` con tolerancia                                           | Tolerancia relativa (orden de magnitud) y justificación breve de los supuestos                                                                                                                                      |
| Programación + resolución     | `code_tracing`, `debugging`, `short_programming` (sin ejecución)   | Casos que combinan trazado y diseño; sigue sin sandbox (ADR-009)                                                                                                                                                    |

Todos los evaluadores siguen siendo **deterministas** y viven en `App\Domain\Exercise\Evaluators`. Cada tipo nuevo
tiene su componente en `components/exercises/` diseñado primero para móvil.

### 4.1 Renderizado espacial

Para F (espacial y visual) hay dos opciones (D24):

- **(a) Recomendada:** reutilizar como **biblioteca** el `render/svg.js` del test (proyección isométrica, visibilidad,
  rotaciones, poliominós), con **tareas distintas** a las del test: construir, completar, planificar o explicar en
  lugar de elegir la rotación correcta entre cuatro. Se ahorra mucho trabajo y la geometría ya está verificada.
- **(b)** Escribir un renderizador propio. Separa del todo los dos módulos, pero duplica la geometría.

En los dos casos, ningún estímulo de entrenamiento usa los **generadores ni los formatos de ítem** del test.

## 5. Contenido

### 5.1 Esquema de ejercicio (amplía el actual)

| Campo pedido                     | Estado                        | Propuesta                                                                                                                                                                                     |
| -------------------------------- | ----------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Identificador único              | ✅ `uuid`, `code`             | —                                                                                                                                                                                             |
| Área cognitiva principal         | ✅ `skill_id`                 | —                                                                                                                                                                                             |
| Habilidades secundarias          | ❌                            | Tabla `exercise_skills` (`exercise_id`, `skill_id`, `weight`); en JSON, `secondary_skills: [{code, weight}]`                                                                                  |
| Dificultad                       | ✅ 1–5                        | En L4, dificultad 1–5 **dentro** del nivel (`phase = 4`)                                                                                                                                      |
| Tiempo estimado                  | ✅                            | —                                                                                                                                                                                             |
| Instrucciones                    | ✅                            | —                                                                                                                                                                                             |
| Tipo de interacción              | ✅ `type`                     | Tipos nuevos de §4                                                                                                                                                                            |
| Respuesta esperada o rúbrica     | ✅ / parcial                  | `answer_key.rubric`: `criteria[{id, description, points, check?}]`, `levels`, `exemplars` (respuesta modelo y una incorrecta comentada)                                                       |
| Explicación                      | ✅                            | —                                                                                                                                                                                             |
| Justificación                    | Parcial (`solution_steps`)    | `rationale`: por qué la respuesta es correcta y por qué cada distractor no lo es                                                                                                              |
| Etiquetas                        | ✅                            | —                                                                                                                                                                                             |
| Versión                          | ✅ `exercise_versions`        | —                                                                                                                                                                                             |
| Indicadores de calidad           | Parcial (`validation_status`) | Columna `quality` (json: revisor, fecha, banderas de ambigüedad, motivo) y tabla `exercise_item_stats` calculada (n, p empírica, tiempo mediano, discriminación simple, reportes del usuario) |
| **Formato** (para transferencia) | ❌                            | `format`: `sequence`, `scenario`, `table`, `chart`, `code`, `diagram`, `argument`, `simulation`, `case`… (ver `GENERAL_COGNITIVE_TRANSFER.md`)                                                |

`ExerciseDefinitionValidator` y `ContentImporter` se amplían con estos campos. **Un solo pipeline de validación**
para el contenido escrito y el generado por IA (ADR-007).

### 5.2 Volumen inicial (propuesta para D27)

- **8 áreas × 12 ejercicios = ~96 ejercicios** escritos a mano en el repositorio (D5), en al menos **3 formatos** por
  área, con **familias de 3 variantes**.
- **4 simulaciones** parametrizables (B, E, G) y **2 generadores** de diagramas (F). Las variantes salen de los
  parámetros, no de copiar enunciados.
- Revisión por muestreo del propietario (como en D5) antes de publicar. Los ítems no revisados quedan como `practice`
  (peso 0, D6).

Es preferible una biblioteca pequeña y revisada a una grande generada.

### 5.3 IA

- La IA puede **proponer** ejercicios L4 (`content.generate`), que pasan por `GeneratedExerciseValidator` y por
  revisión humana. **Nunca** publica, fija la respuesta correcta ni cambia resultados.
- Para respuestas abiertas, la IA puede **sugerir** qué criterios de la rúbrica se cumplen. Se guarda en
  `ai_interactions` y se muestra como sugerencia. La nota la pone el evaluador determinista más la autoevaluación (D25).

## 6. Cambios técnicos

| Área      | Cambio                                                                                                                                                                                                                                                                                    |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| BD        | `topics.phase` admite 4; `exercise_skills`; `exercises.format`, `exercises.quality`; `exercise_item_stats`; `user_skill_states.level` admite 4 solo para habilidades de integración, o tabla `user_area_states` (decidir en la implementación, preferible reutilizar `user_topic_states`) |
| Config    | `adaptive.max_level = 4`, `adaptive.level4` (regla de acceso, pesos de las secundarias, umbral I7)                                                                                                                                                                                        |
| Motor     | Regla A6 ampliada: abrir áreas L4 según §3; `SkillStateService` reparte evidencia a las secundarias; `SessionComposer` añade el bloque L4                                                                                                                                                 |
| Contenido | `database/content/level4/*.json`, catálogo ampliado, lecciones (método por área: por ejemplo, «mapa de dependencias antes de actuar»)                                                                                                                                                     |
| Frontend  | Componentes `CaseStudyExercise`, `SimulationExercise`, `DiagramExercise`, `SchedulePlanExercise`, `RubricAnswer`; mapa de niveles con el 4                                                                                                                                                |

## 7. Pruebas

- Validador: cada ejercicio L4 tiene secundarias, formato, rúbrica o clave, rationale y al menos 3 formatos por área.
- Evaluadores nuevos: casos correctos, parciales, inválidos y respuestas manipuladas.
- Simulaciones: deterministas (misma semilla y parámetros → mismo estado) y objetivo alcanzable (lo comprueba un
  resolvedor en la prueba).
- Motor: el área no se abre sin los requisitos; el reparto de evidencia a las secundarias; sin «dominado» con I7 inválido.
- E2E móvil: un caso L4 completo en Pixel 7 sin desplazamiento horizontal; diagrama usable con el dedo y con el teclado.

## 8. Riesgos

| Riesgo                                                    | Mitigación                                                                                   |
| --------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| Contenido costoso de escribir y revisar                   | Volumen inicial acotado (96); simulaciones parametrizables; revisión por muestreo            |
| Las rúbricas abiertas son subjetivas                      | Criterios observables, ejemplos y autoevaluación guiada; peso reducido en I1 (D25)           |
| Los diagramas son difíciles de usar en pantallas pequeñas | Diseño táctil desde el inicio, alternativa por botones (rotar 90°, mover) y prueba en 320 px |
| Doble cómputo de evidencia por las secundarias            | Peso 0,4 y pruebas del reparto                                                               |

## Notas de implementación (1.2.0)

- Tipos implementados con evaluadores deterministas: `case_study`, `simulation` (cola, stock y flujo, inventario,
  población), `diagram`, `schedule_plan` y `open_response` (D25). Contratos en `CONTENT_GUIDELINES.md` §5.
- `diagram` ofrece cuatro tareas: `grid_path` (camino más corto por puntos obligatorios), `rotate_fit` (girar y
  encajar una pieza), `graph_path` (camino de menor coste) y `graph_cut` (mínimo de nodos que desconectan dos puntos).
  Para F (espacial, D24) se usan estos diagramas interactivos, sin SVG en el contenido.
- Vista previa en el navegador con gemelos TypeScript de los motores (`resources/js/lib/level4/`), fijados contra PHP
  por `tests/Fixtures/level4-cases.json`. El servidor es la única autoridad de la puntuación.
- Contenido inicial (D27) en `database/content/level4/` y lecciones en `_meta/lessons/level4.json`, marcado
  `quality.review = pending_sample`.
- Progreso: «Nivel 4 · Integración cognitiva avanzada» lista las 8 áreas con lo que falta para abrir cada una.
