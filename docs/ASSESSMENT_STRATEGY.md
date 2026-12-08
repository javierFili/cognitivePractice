# Estrategia de evaluación

Fecha: 2026-12-04 · Estado: **aprobado por el propietario (2026-12-04)**

> Todas las puntuaciones de COGNITIVE X son **puntuaciones internas de habilidades entrenadas**. No son CI,
> percentiles, normas poblacionales ni medidas clínicas, y no se presentan como tales en ninguna pantalla ni informe.

## 0. Auditoría del sistema actual (`AssessmentBuilder`)

| Evaluación actual                                                     | Problema                                 | Consecuencia                                                              |
| --------------------------------------------------------------------- | ---------------------------------------- | ------------------------------------------------------------------------- |
| Diagnóstico: **1 ítem por habilidad** (24 ítems)                      | Una respuesta no estima nada             | El prior inicial depende de la suerte                                     |
| Semanales: 1 ítem por habilidad, 8 habilidades, 4 formas por fase     | Igual que el anterior                    | Sirven como recordatorio, no como medida                                  |
| Día 30 y día 60: 1 ítem por habilidad, rangos de dificultad distintos | No son formas equivalentes               | Comparar el día 30 con el día 60 mezcla progreso con cambio de dificultad |
| Día 90: **repite exactamente** el diagnóstico                         | Efecto de práctica y de memoria del ítem | Contradice el requisito de «equivalentes, no idénticos»                   |
| Condiciones (interrupciones, ayudas)                                  | Campos manuales en la evaluación externa | No se registran automáticamente                                           |

## 1. Qué se mide y qué no

| Se mide                                    | Cómo                                                                                | No se afirma                                                                                                                              |
| ------------------------------------------ | ----------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| **Progreso en el entrenamiento**           | Rendimiento en familias de ítems entrenadas, con ítems nuevos                       | Que haya cambiado una capacidad general                                                                                                   |
| **Retención**                              | Rendimiento en temas no practicados en ≥ 21 días                                    | —                                                                                                                                         |
| **Transferencia cercana**                  | Ítems nuevos del mismo concepto en otro contexto o formato                          | —                                                                                                                                         |
| **Transferencia lejana (indicador débil)** | Sección de formatos **no entrenados** (§5)                                          | Que el entrenamiento mejore la «inteligencia»: la evidencia científica sobre transferencia lejana del entrenamiento cognitivo es limitada |
| **Perfil de errores**                      | Distribución por categoría (conceptual, cálculo, interpretación, memoria, atención) | —                                                                                                                                         |

## 2. Línea base: Forma A + calibración integrada (decisión D1)

**Decisión del propietario:** no se hace una evaluación inicial adicional. La evaluación ya realizada (Forma A, 89 ítems más 64 ensayos de velocidad) es la línea base oficial.

- **Línea base:** puntuaciones, aciertos por nivel y tipos de error de la Forma A, registrados como `external_baseline` con sus condiciones (D15).
- **Punto de partida:** dificultad inicial por habilidad según el nivel máximo con acierto en la Forma A (`ADAPTIVE_ENGINE_SPEC.md` §7).
- **Calibración integrada (semanas 1–2, sin tiempo extra):** la Forma A no cubre por separado todas las habilidades del plan (por ejemplo, aritmética frente a álgebra, lectura de código frente a resolución de problemas, comprensión de instrucciones). Durante las primeras ~10 sesiones, uno de los ejercicios independientes de M2 se elige para completar la evidencia de las habilidades con menos de 4 intentos, con la escalera de dificultad descrita abajo. Para ti son ejercicios normales de la sesión.
- **Fin de la calibración:** cuando cada habilidad tiene ≥ 4 intentos independientes, o al terminar la semana 2. El prior se combina entonces con lo observado (§7 del motor).

### Escalera de dificultad usada en la calibración (referencia)

- **Cobertura:** las habilidades del plan, desdobladas respecto a los 12 módulos de la Forma A:
    - Matemáticas en aritmética, fracciones y proporciones, álgebra y probabilidad.
    - Pensamiento computacional en **lectura y trazado de código** y **diseño de algoritmos**.
    - Se añaden comprensión de instrucciones e interpretación de información.
- **Escalera** por habilidad, durante la calibración:
    - Se empieza en la dificultad inicial de la habilidad.
    - Si aciertas 2 seguidos, se sube un nivel; si fallas 2 seguidos, se baja un nivel.
    - Máximo 6 ítems por habilidad.
- **Resultado por habilidad:** nivel (1, 2 o 3), dificultad y precisión con intervalo. Si al final de la semana 2 hay menos de 4 ítems válidos, la habilidad sigue marcada «evidencia insuficiente».
- **Condiciones de las evaluaciones** (semanales, mensuales y Forma B): se registran automáticamente el dispositivo, los cambios de pestaña (`visibilitychange`, D10), las pausas y el tiempo activo. Las notas están permitidas en problemas de varios pasos, pero no en memoria.
- **Relación con la Forma A:** referencia oficial de partida. La comparación numérica con escala externa solo se hace con la Forma B (§2 bis).

## 2 bis. Uso del instrumento externo (evaluación COGNITIVE X, formas A y B)

- **Forma A** (4 dic 2026): **línea base oficial**. Se guarda como `external_baseline` con sus condiciones: 1 h 3 min efectivos, 2 h transcurridos, 14 salidas de la pestaña y pausas de descanso o trabajo, tomadas al terminar cada categoría y sin consultas (D15).
- **Forma B (aprobado, D16):** según el informe, tiene ítems distintos de dificultad equivalente. Se aplica **una sola vez, al día 90**, como **control independiente** del banco de entrenamiento. Se aplicaría:
    - en una sola sesión sin pausas largas;
    - sin cambiar de pestaña;
    - a la misma hora del día que la Forma A, si es posible.

    Si el instrumento tiene más formas, podría aplicarse también al día 45 (D16).

- **Interpretación:** solo se consideran cambios **≥ 25 puntos por módulo** (umbral del propio informe) o ≥ 10 en el índice global (error de ±5–6). Algunos objetivos del informe (por ejemplo, lógica 12 → 22) están por debajo de ese umbral; no se usarán como criterio de éxito.
- **Sin mezclar escalas:** las puntuaciones externas nunca se combinan con las internas. Se muestran en una sección propia del informe del día 90.

## 3. Evaluación semanal breve (sábado, 10 min, dentro de M3)

| Sección           | Ítems | Propósito                                                                 |
| ----------------- | ----- | ------------------------------------------------------------------------- |
| Foco de la semana | 3     | Variantes nuevas de los temas más trabajados en la semana                 |
| Retención         | 2     | Temas practicados hace 2–4 semanas y no repasados en los últimos 7 días   |
| Transferencia     | 1–2   | El concepto de la semana en otro contexto                                 |
| Explicación       | 1     | «Explica en 1–2 frases por qué…». Se puntúa con una rúbrica de 0–2 puntos |

- Es un **indicador de tendencia**, no una medida: con 7 ítems la incertidumbre es alta y el informe lo dice.
- Alimenta los indicadores I6 (retención) e I7 (transferencia) del motor, con el mismo peso que la práctica.

## 4. Evaluaciones mensuales (días 30, 60 y 90)

- **Duración:** 2 bloques de 30 minutos, en dos días seguidos, que sustituyen las sesiones de esos días.
- **Formas paralelas A, B y C** (una por mes), construidas a partir de **familias de ítems**: misma familia, misma dificultad y mismo tipo, con datos y contexto distintos. Ninguna forma repite ítems de otra ni de la práctica.
- **Contenido de cada forma:**

| Sección                                                                         | Ítems           | Mide                                                                        |
| ------------------------------------------------------------------------------- | --------------- | --------------------------------------------------------------------------- |
| Habilidades prioritarias (lógica, matemáticas, algoritmos, pensamiento crítico) | 6 por habilidad | Progreso con precisión razonable                                            |
| Resto de habilidades                                                            | 3 por habilidad | Seguimiento                                                                 |
| Retención                                                                       | 6               | Temas no practicados en ≥ 21 días                                           |
| Transferencia lejana                                                            | 6               | Formatos no entrenados (por ejemplo, un puzzle lógico con un formato nuevo) |
| Explicación y diseño                                                            | 2               | Rúbrica: diseño de un algoritmo y evaluación de un argumento                |

- **Comparación entre meses:**
    - Puntuación por sección **ajustada por dificultad**, con un modelo logístico simple: `p = σ(θ − b)`, donde `b` es la dificultad de la familia, estimada con todos los intentos acumulados.
    - Se informa el cambio `Δθ` con su intervalo.
    - Si la equivalencia de las formas no puede verificarse (familias con pocos datos), se indica y la comparación se presenta como orientativa.

## 5. Indicadores que aparecen en los informes

| Indicador                             | Definición                                                       | Se muestra con                                        |
| ------------------------------------- | ---------------------------------------------------------------- | ----------------------------------------------------- |
| Precisión independiente por habilidad | Aciertos sin pistas / ítems                                      | Intervalo al 80 % o el aviso «evidencia insuficiente» |
| Nivel por habilidad                   | Nivel 1/2/3 alcanzado según las puertas del motor                | Fecha en que se alcanzó                               |
| Retención                             | Precisión en ítems de retención                                  | n de ítems                                            |
| Transferencia cercana / lejana        | Precisión en variantes de otro contexto / formatos no entrenados | n de ítems                                            |
| Perfil de errores                     | % por categoría; las 3 etiquetas más recurrentes                 | Tendencia respecto al periodo anterior                |
| Autonomía                             | % de ítems sin ayuda (pistas, tutor, solución)                   | —                                                     |
| Fluidez                               | Tiempo mediano relativo en temas dominados                       | Solo informativo                                      |
| Constancia                            | Días de entrenamiento cumplidos / planificados                   | Sin rachas ni castigos                                |

## 6. Registro de errores recurrentes

- Cada error guarda la etiqueta, la categoría (`ADAPTIVE_ENGINE_SPEC.md` §3), el tema, la familia y la fuente de la clasificación.
- Un error es **recurrente** si la misma etiqueta o categoría aparece ≥ 3 veces en 14 días en ≥ 2 sesiones.
- Los errores recurrentes aparecen en «Mi progreso → Errores» con un ejercicio dirigido y la explicación de la regla, y se cierran tras 3 aciertos independientes en variantes nuevas.

## 7. Limitaciones metodológicas (se muestran resumidas en cada informe)

1. **Efecto de práctica:** mejorar en ítems parecidos a los entrenados no implica mejorar en general.
2. **Regresión a la media:** puntuaciones iniciales muy bajas (5, 12) tienden a subir en una segunda medida aunque no haya aprendizaje. Por eso los avances en resolución de problemas y lógica se confirman con varias fuentes: el banco interno, la retención y la Forma B, nunca con una sola medida.
3. **Muestras pequeñas:** con 3–6 ítems por sección, los intervalos son amplios.
4. **Equivalencia aproximada:** las formas paralelas comparten familias, pero su dificultad real se estima con pocos datos al principio.
5. **Condiciones no controladas:** autoadministrada, en casa, con posibles interrupciones (por eso se registran).
6. **Sin normas:** no hay población de referencia, así que no existen percentiles.
7. **Sesgo de contenido:** el mismo autor del banco diseña las evaluaciones; la transferencia lejana mitiga este sesgo, pero no lo elimina.
8. **Motivación y fatiga:** se recomienda evaluar a la misma hora y sin presión de tiempo, excepto donde el tiempo forme parte de la tarea.
