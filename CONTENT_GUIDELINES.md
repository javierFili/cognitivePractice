# COGNITIVE X — Guía de contenido

## 1. Principios pedagógicos

- Cada ejercicio tiene **un objetivo de aprendizaje** concreto y verificable.
- Variedad real: distintas estructuras de problema, contextos y representaciones. Los ejercicios
  procedurales (aritmética, memoria, tablas de verdad) complementan, pero nunca sustituyen, a los
  escritos a mano.
- La explicación enseña el **procedimiento**, no solo el resultado (solución paso a paso con ≥ 2 pasos).
- Errores frecuentes documentados; en opción múltiple cada distractor representa un error real y lleva
  `mistake_tag` (alimenta ErrorPatternAnalyzer).
- Pistas progresivas: la 1.ª orienta, la 2.ª concreta el método, la 3.ª (opcional) casi resuelve. Nunca dan la respuesta literal.
- Idioma: español, salvo el dominio English (enunciados en inglés, instrucciones y explicaciones en español sencillo).
- Sin referencias a CI, percentiles ni diagnósticos. La velocidad se mide pero no se interpreta como capacidad.

## 2. Taxonomía

Dominio → Habilidad → Tema (con fase 1/2/3) → Ejercicio (con versiones).

| Dominio                                  | Habilidades (code)         | Temas (code · fase)                                                                                                                                             |
| ---------------------------------------- | -------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Cognitive Skills (`cognitive`)           | `attention`                | attention.selective·1, attention.sustained·2                                                                                                                    |
|                                          | `working_memory`           | wm.digit_span·1, wm.reverse_span·1, wm.updating·2, wm.complex·3                                                                                                 |
|                                          | `visual_memory`            | vm.grid_recall·1, vm.visualization·2                                                                                                                            |
|                                          | `processing_speed`         | ps.symbol_matching·1                                                                                                                                            |
|                                          | `spatial_2d`               | sp2.rotation·1, sp2.reflection·2, sp2.paths·3                                                                                                                   |
|                                          | `spatial_3d`               | sp3.cube_counting·1, sp3.nets·2                                                                                                                                 |
|                                          | `abstract_reasoning`       | abs.number_patterns·1, abs.symbol_patterns·2, abs.matrices·3                                                                                                    |
|                                          | `verbal_reasoning`         | verb.analogies·1, verb.inference·2                                                                                                                              |
|                                          | `logical_reasoning`        | logic.propositions·1, logic.connectives·1, logic.negation·1, logic.truth_tables·1, logic.deduction·2, logic.syllogisms·2, logic.constraints·2, logic.combined·3 |
|                                          | `critical_thinking`        | ct.claims_evidence·1, ct.fallacies·2, ct.argumentation·2, ct.evaluation·3                                                                                       |
| Mathematics (`mathematics`)              | `arithmetic`               | math.arithmetic·1, math.order_operations·1                                                                                                                      |
|                                          | `fractions_ratios`         | math.fractions·1, math.percentages·1, math.proportions·1                                                                                                        |
|                                          | `algebra`                  | math.simple_equations·1, math.algebra·2, math.sequences·2, math.applied·3                                                                                       |
|                                          | `probability`              | math.probability·2, math.applied_probability·3                                                                                                                  |
| Computational Thinking (`computational`) | `code_reading`             | comp.variables·1, comp.conditionals·1, comp.loops·1, comp.code_tracing·1                                                                                        |
|                                          | `algorithmic_thinking`     | comp.pseudocode·1, comp.decomposition·1, comp.algorithms_basic·2, comp.search·3, comp.sorting·3, comp.edge_cases·3                                              |
| Programming (`programming`)              | `programming_fundamentals` | prog.functions·2, prog.arrays·2, prog.strings·2                                                                                                                 |
|                                          | `debugging`                | prog.debugging·2                                                                                                                                                |
|                                          | `problem_solving_code`     | prog.problem_solving·3                                                                                                                                          |
|                                          | `java_backend`             | prog.java_basics·3, prog.backend·3                                                                                                                              |
| English (`english`)                      | `vocabulary`               | en.vocab_basic·1, en.vocab_technical·3                                                                                                                          |
|                                          | `grammar`                  | en.grammar_basic·1, en.grammar_tenses·2                                                                                                                         |
|                                          | `reading`                  | en.reading_basic·2, en.reading_technical·3                                                                                                                      |
| Applied Challenges (`applied`)           | `interdisciplinary`        | app.challenges·2, app.integrated·3                                                                                                                              |

Correspondencia con la línea base del propietario (`skills.baseline_key`): attention, verbal_reasoning,
spatial_3d, abstract_reasoning, processing_speed, working_memory, spatial_2d, visual_memory,
mathematics (→ arithmetic, fractions_ratios, algebra, probability), critical_thinking, logical_reasoning,
computational_thinking (→ code_reading, algorithmic_thinking). Sin dato externo: prior 0.30 (inglés 0.25 por A1–A2).

## 3. Dificultad (1–5)

1 = un paso, conceptos aislados · 2 = dos pasos o distractores plausibles · 3 = varios pasos, combinación de
conceptos · 4 = problema no rutinario · 5 = transferencia a contexto nuevo con casos límite.

## 4. Formato de archivo (`database/content/<dominio>/<tema>.json`)

```json
{
    "topic": "logic.negation",
    "exercises": [
        {
            "code": "logic-neg-001",
            "type": "single_choice",
            "difficulty": 1,
            "estimated_seconds": 60,
            "learning_objective": "Negar correctamente una proposición universal.",
            "instructions": "Elige la opción correcta.",
            "prompt": "¿Cuál es la negación de «Todos los servidores están activos»?",
            "payload": {},
            "answer_key": {},
            "options": [
                {
                    "key": "A",
                    "label": "Ningún servidor está activo.",
                    "correct": false,
                    "mistake_tag": "negation_universal_as_none",
                    "feedback": "Negar «todos» no equivale a «ninguno»."
                },
                {
                    "key": "B",
                    "label": "Al menos un servidor no está activo.",
                    "correct": true
                }
            ],
            "hints": [
                "Piensa qué basta para que la afirmación original sea falsa."
            ],
            "explanation": "Para que «todos están activos» sea falsa basta un contraejemplo...",
            "solution_steps": [
                "Identifica el cuantificador: «todos».",
                "La negación de ∀x P(x) es ∃x ¬P(x)."
            ],
            "common_mistakes": [
                "Confundir la negación de «todos» con «ninguno»."
            ],
            "tags": ["cuantificadores", "negación"]
        }
    ]
}
```

### 4.1 Campos de personalización (v2)

- `family`: ítems isomorfos (misma estructura, distintos datos) comparten familia, p. ej. `logic-neg-f2`. El motor
  distingue «variante nueva» (misma familia) de «familia nueva» (transferencia) y las formas mensuales A/B/C se
  construyen por familias.
- `context`: `abstract`, `everyday` o `programming`.
- `options[].error_category`: categoría del error que revela ese distractor (`conceptual`, `procedural`,
  `interpretation`, `memory`, `attention`, `reasoning`, `incomplete`, `strategy`…). Si falta, se usa la categoría
  de su `mistake_tag` en `database/content/_meta/error_taxonomy.json`; toda etiqueta nueva debe añadirse ahí.
- Micro-lecciones: una por tema en `database/content/_meta/lessons/<área>.json` (`title`, `summary`, `body`,
  `method{name, steps}`, `worked_example{problem, steps, answer}`, `key_ideas`, `common_pitfalls`). El importador
  rechaza temas sin lección válida.
- Ejercicios procedurales con método: `MethodDrillGenerator` (semilla fija, deterministas); se importan con
  `content:import` igual que el resto.
- Ítems generados por IA a partir de un error del usuario quedan con `status = practice`: se pueden practicar,
  pero no cuentan para el dominio hasta que se aprueban.

### 4.2 Campos v1.2 (transferencia y Nivel 4)

- `format`: formato de la tarea, independiente del tema (`sequence`, `matrix`, `scenario`, `constraints`, `table`,
  `chart`, `text`, `argument`, `code`, `calculation`, `estimation`, `diagram`, `simulation`, `plan`, `case`,
  `recall`, `explanation`). Si falta se infiere del tipo y del tema (`ExerciseFormat::infer`) y queda revisable. La
  transferencia se mide entre formatos: variar el formato de un mismo razonamiento es lo que la hace visible.
- `secondary_skills`: hasta 3 `{"skill": "<código>", "weight": 0.1–0.6}` (0,4 por defecto); no puede repetir la
  principal. La evidencia secundaria solo entra en la precisión (I1).
- `rationale` (≤ 1 500 caracteres): por qué el ejercicio integra esas habilidades.
- `quality`: objeto libre de metadatos (`review`, `author`…). El contenido del Nivel 4 se publica con
  `quality.review = "pending_sample"` para revisión humana por muestreo.
- **Fase 4 (temas `l4.*`)**: `format`, `secondary_skills` y `rationale` son obligatorios. 12 ejercicios por área en
  familias de 3 y al menos 3 formatos por área.
- **Contaminación**: ningún ejercicio puede parecerse a un ítem de la Evaluación Cognitiva (entrenar para el test
  invalidaría la comparación). `php artisan content:contamination-check --strict` falla con similitud ≥ 0,55 y avisa
  desde 0,35 (trigramas, Jaccard y contención). Las huellas están en `_meta/cognitive_test_fingerprints.json`.
- **Sin marcado**: el contenido nunca lleva HTML ni SVG. Los diagramas se describen como datos y los dibuja Vue.

`code` es único y estable: cambiar el contenido de un ejercicio existente crea **una nueva versión** al reimportar
(`php artisan content:import`), nunca sobrescribe la anterior.

## 5. Contratos por tipo (`payload` público · `answer_key` privado · respuesta del usuario)

| Tipo                  | payload                                                                                                               | answer_key                                                                        | respuesta                           | Evaluador                                         |
| --------------------- | --------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------- | ----------------------------------- | ------------------------------------------------- |
| single_choice         | — (usa `options`)                                                                                                     | —                                                                                 | `{"choice":"B"}`                    | Choice                                            |
| multiple_choice       | — (`options`, varias correctas)                                                                                       | —                                                                                 | `{"choices":["A","C"]}`             | MultipleChoice (parcial: aciertos − errores, ≥ 0) |
| true_false            | `{}`                                                                                                                  | `{"value":true}`                                                                  | `{"value":true}`                    | TrueFalse                                         |
| numeric               | `{"unit":"%"}` opc.                                                                                                   | `{"value":0.75,"tolerance":0.001,"expression":"3/4"}`                             | `{"value":"3/4"}`                   | Numeric (acepta fracciones, coma decimal)         |
| text_answer           | `{"open":false}`                                                                                                      | `{"accepted":["..."],"rubric":[{"criterion":"...","any_of":["..."],"weight":1}]}` | `{"text":"..."}`                    | Text / Rubric                                     |
| sequence_completion   | `{"sequence":["2","4",null,"16"]}`                                                                                    | `{"values":["8"]}`                                                                | `{"values":["8"]}`                  | Sequence                                          |
| matching              | `{"left":[{"id":"l1","label":".."}],"right":[{"id":"r1","label":".."}]}`                                              | `{"pairs":{"l1":"r1"}}`                                                           | `{"pairs":{...}}`                   | Matching (parcial)                                |
| ordering              | `{"items":[{"id":"a","label":".."}]}`                                                                                 | `{"order":["a","b","c"]}`                                                         | `{"order":[...]}`                   | Ordering (parcial posicional)                     |
| logic_grid            | `{"entities":["Ana","Luis"],"attributes":[{"key":"color","label":"Color","values":["rojo","azul"]}],"clues":["..."]}` | `{"solution":{"Ana":{"color":"rojo"}}}`                                           | `{"solution":{...}}`                | LogicGrid (parcial por celda)                     |
| memory_recall         | `{"items":["7","2","9"],"display_seconds":6,"ordered":true}`                                                          | `{"items":["7","2","9"]}`                                                         | `{"items":[...]}`                   | Recall                                            |
| reverse_sequence      | `{"items":["4","1","8"],"display_seconds":6}`                                                                         | `{"items":["8","1","4"]}`                                                         | `{"items":[...]}`                   | Recall (ordenado)                                 |
| pattern_recognition   | `{"pattern":["▲","■","▲","?"]}` + `options`                                                                           | —                                                                                 | `{"choice":"A"}`                    | Choice                                            |
| code_tracing          | `{"language":"javascript","code":"..."}`                                                                              | `{"output":"6","accepted":["6"]}`                                                 | `{"output":"6"}`                    | CodeOutput (normaliza espacios por línea)         |
| pseudocode            | `{"task":"..."}`                                                                                                      | `{"rubric":[...],"reference":"..."}`                                              | `{"text":"..."}`                    | Rubric                                            |
| algorithm_design      | `{"items":[pasos]}`                                                                                                   | `{"order":[...]}`                                                                 | `{"order":[...]}`                   | Ordering                                          |
| debugging             | `{"language":"php","code":"..."}` + `options` (arreglos)                                                              | `{"line":3}`                                                                      | `{"line":3,"choice":"B"}`           | Debugging (línea 50 % + arreglo 50 %)             |
| short_programming     | `{"language":"javascript","template":"for (let i = 0; ___1___; i++)"}`                                                | `{"blanks":{"1":["i < n"]}}`                                                      | `{"blanks":{"1":"i<n"}}`            | Cloze (ignora espacios)                           |
| reading_comprehension | `{"passage":"...","questions":[{"id":"q1","prompt":"...","options":[{"key":"A","label":"..."}]}]}`                    | `{"answers":{"q1":"A"}}`                                                          | `{"answers":{...}}`                 | MultiQuestion (parcial)                           |
| grammar               | `{"text":"She ___1___ to work.","blanks":[{"id":"1","options":["go","goes"]}]}`                                       | `{"blanks":{"1":["goes"]}}`                                                       | `{"blanks":{"1":"goes"}}`           | Cloze                                             |
| vocabulary            | — (`options`) o `{}` con texto                                                                                        | — o `{"accepted":[...]}`                                                          | `{"choice":"A"}` o `{"text":"..."}` | Choice / Text                                     |

**Tipos del Nivel 4** (evaluadores en `app/Domain/Exercise/Evaluators`, motores en `app/Domain/Exercise/Level4`):

| Tipo          | payload                                                                                                                                                                                                                                                                      | answer_key                                                                                                 | respuesta                                                            | Puntuación                                                                           |
| ------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| case_study    | `{"context":"…","steps":[{"id":"s1","kind":"choice\|numeric\|text","prompt":"…","options":[…],"unit":"€","weight":1,"reveal":"…","constraint_change":"…"}]}` (2–6 pasos)                                                                                                     | `{"steps":{"s1":{"choice":"a"},"s2":{"value":360,"tolerance":0.5},"s3":{"any_of":["…"],"reference":"…"}}}` | `{"answers":{"s1":"a",…}}`                                           | parcial por peso del paso; correcto ≥ 0,8                                            |
| simulation    | `{"model":"queue\|stock_flow\|inventory\|population","params":{…},"steps":12,"max_runs":3,"controls":[{"id","label","min","max","step","initial","unit"}],"goal":{"metric","op":"<=\|>=\|==\|between","value","description","optimize":{"control","direction":"min\|max"}}}` | `{}`                                                                                                       | `{"controls":{…},"runs":1}`                                          | cumple 1,0 (óptimo si hay `optimize`), cumple no óptimo 0,6                          |
| diagram       | `task`: `grid_path` (`rows`, `cols`, `start`, `goal`, `walls`, `must_visit`), `rotate_fit` (`board{rows,cols,filled}`, `piece`), `graph_path` / `graph_cut` (`nodes[{id,label,x,y}]`, `edges[{from,to,weight}]`, `from`, `to`)                                               | `{}` (lo resuelve el servidor)                                                                             | `{"path":[…]}` · `{"rotation":90,"row":0,"col":1}` · `{"nodes":[…]}` | válido y óptimo 1,0; válido no óptimo 0,5                                            |
| schedule_plan | `{"workers":2,"target":7,"tasks":[{"id","label","duration","deps":[…]}]}` (3–8 tareas)                                                                                                                                                                                       | `{}` (opc. `order`)                                                                                        | `{"order":[…]}`                                                      | dentro del objetivo 1,0; dependencias bien pero largo 0,5                            |
| open_response | `{"criteria":[{"id","description"}]}` (2–6)                                                                                                                                                                                                                                  | `{"rubric":[{"id","points","check":{"any_of":[…]}}],"exemplars":{"good":"…"}}` (≥ 1 criterio con `check`)  | `{"text":"…","self":{"c3":true}}`                                    | rúbrica: `check` automático, resto por autoevaluación; aprueba ≥ 0,7; peso 0,5 en I1 |

El validador rechaza objetivos inalcanzables (simulación, planificación), simulaciones triviales (los valores
iniciales ya cumplen) y diagramas sin solución. La simulación usa aritmética entera para que la vista previa del
navegador coincida exactamente con la corrección del servidor.

Límites: enunciado ≤ 2 000 caracteres, pasaje ≤ 4 000, ≤ 8 opciones, ≤ 3 pistas, ≤ 12 ítems de orden/memoria.

Nota sobre memoria: en `memory_recall` y `reverse_sequence` los ítems llegan al cliente para mostrarse durante
`display_seconds` y se ocultan después; es un ejercicio de autoentrenamiento, no de examen supervisado.

## 6. Estados y origen

- `status`: draft → in_review → published → retired. Solo `published` entra en sesiones.
- `validation_status`: unvalidated, auto_validated (pasa el validador), human_reviewed, rejected.
- `source`: seed (banco escrito y revisado en el repositorio), procedural (generado por código determinista y
  validado), ai (generado por IA y revisado por una persona), human (creado en la aplicación).

## 7. Lista de comprobación del autor

- [ ] Objetivo, enunciado, explicación y ≥ 2 pasos de solución.
- [ ] La respuesta es única e inequívoca (o la rúbrica es explícita).
- [ ] Cada distractor representa un error real con `mistake_tag`.
- [ ] Pistas progresivas sin revelar la respuesta.
- [ ] Dificultad y tiempo estimado coherentes.
- [ ] No es una variación superficial de otro ejercicio del mismo tema.
