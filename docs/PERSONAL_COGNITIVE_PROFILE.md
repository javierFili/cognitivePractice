# Perfil cognitivo y de aprendizaje personal

> **Naturaleza de este documento.** Es un análisis pedagógico para orientar el entrenamiento. No es un
> diagnóstico psicológico ni clínico, no estima un CI y no describe la capacidad intelectual general.
> Las puntuaciones son internas de una evaluación experimental sin baremos poblacionales; aquí se usan
> como **hipótesis de partida**.

Fecha: 2026-12-04 · Versión 3 (con el informe original y las decisiones del propietario) · Estado: **aprobado por el propietario (2026-12-04)**

---

## 1. Fuentes

| Fuente                                                                                                          | Uso                                                                                                        |
| --------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| **Informe original** `COGNITIVE X — Evaluación cognitiva.pdf` (Forma A, sesión 1, 4 dic 2026 09:12, 26 páginas) | Fuente principal: aciertos por módulo y nivel, tipos de error, tiempos, método de puntuación y condiciones |
| `PROJECT_MASTER_PROMPT.md` §5                                                                                   | Contexto profesional y preferencias                                                                        |
| Mensaje del propietario del 2026-12-04                                                                          | Contexto adicional; coincide con el informe                                                                |

El PDF es un documento personal: debe guardarse fuera de `public/` y fuera de git (ver `PERSONALIZATION_CHANGELOG.md`, H20).

## 2. Cómo se calculan las puntuaciones (según el propio informe)

- **Prueba adaptativa:** 89 ejercicios en 11 módulos de 8 ítems y matemáticas con 9. Velocidad de procesamiento es aparte: 64 ensayos en 4 bloques.
- **Escala 0–100 = posición en la escala de dificultad**, estimada con un modelo logístico y dificultades nominales por nivel (1–4). **No es un porcentaje de aciertos.** Por eso un 63 % de aciertos en espacial 2D da un 27: casi todos los ítems fueron de nivel 1.
- **Error típico por módulo:** entre ±9 y ±21. El informe advierte que diferencias de menos de ~25 puntos entre módulos, o entre sesiones, **no son fiables**. El índice global tiene un error de ±5–6.
- **Tiempo:** solo puntúa en velocidad de procesamiento.

Esto **resuelve la «inconsistencia» señalada en la versión 1** de este documento: el índice 35 frente al 53 % de aciertos no es un error. La prueba te mantuvo en ítems fáciles en muchos módulos (54 de 89 fueron de nivel 1), y en esa escala acertar ítems fáciles puntúa poco.

## 3. Datos globales

| Dato                              | Valor                                                                                  |
| --------------------------------- | -------------------------------------------------------------------------------------- |
| Aciertos                          | 47 / 89 (53 %)                                                                         |
| Índice global                     | 35 (sin velocidad: 34); dispersión entre módulos: 20 puntos                            |
| Precisión por nivel de dificultad | N1 **54 %** (54 ítems) · N2 **58 %** (26) · N3 **38 %** (8) · N4 0 % (1)               |
| Punto de quiebre                  | Nivel 3 (primer nivel con precisión < 50 % y ≥ 4 ítems)                                |
| Tiempo                            | **1 h 3 min efectivos, 2 h 0 min transcurridos** (≈ 57 min en pausas)                  |
| Cambios de pestaña                | 14                                                                                     |
| Errores por precipitación         | 1 (respuestas en < 25 % del tiempo recomendado)                                        |
| Patrones de inconsistencia        | Ninguno detectado                                                                      |
| Carga de conocimiento previo      | 86 de 89 ítems eran de **baja carga** (53 % de aciertos); 3 de carga media/alta (33 %) |

Lectura:

1. **No respondiste deprisa ni al azar.** Hubo un solo error por precipitación, y en espacial 3D, memoria visual y atención tus errores llegaron _más tarde_ que tus aciertos: ítems por encima de tu nivel, no prisa.
2. **La precisión en N1 (54 %) y en N2 (58 %) es casi igual.** Es compatible con que los fallos en N1 se concentren en módulos concretos (lógica, computacional, matemáticas), no en una dificultad general.
3. **Pausas y salidas de la pestaña (D15, confirmado):**
    - Las pausas fueron de descanso y de trabajo, se tomaron **al terminar cada categoría** y **no se consultó ninguna fuente**.
    - Los resultados son válidos.
    - Como las pausas ocurrieron entre módulos y no dentro de ellos, su efecto sobre memoria de trabajo y memoria visual es probablemente pequeño. El cambio de tarea (trabajo) pudo influir en la concentración al retomar, pero no hay forma de cuantificarlo.
4. **Casi todos los ítems eran de baja carga de conocimiento.** Esto **corrige mi hipótesis anterior** de «falta de conocimientos». La hipótesis más precisa es **falta de métodos explícitos de resolución**: tablas, enumeración de casos, diagramas de Venn, plantear antes de calcular. Coincide con las recomendaciones del propio informe.

## 4. Análisis de errores

Total: 53 errores (42 en los módulos adaptativos y 11 en velocidad).

| Tipo (criterio del informe)                                | Total | En módulos adaptativos | % adaptativos |
| ---------------------------------------------------------- | ----: | ---------------------: | ------------: |
| Razonamiento (inferencia inválida o cadena incompleta)     |    12 |                     12 |      **29 %** |
| Atención (la opción elegida difiere en un detalle visible) |    21 |                     11 |      **26 %** |
| Conceptual (regla o concepto incorrecto)                   |     7 |                      7 |          17 % |
| Cálculo                                                    |     4 |                      4 |          10 % |
| Retención                                                  |     4 |                      4 |          10 % |
| Falta de tiempo                                            |     2 |                      1 |           2 % |
| Precipitación                                              |     1 |                      1 |           2 % |
| Respuesta incompleta                                       |     1 |                      1 |           2 % |
| Interpretación                                             |     1 |                      1 |           2 % |

- El 40 % de «atención» del resumen del informe está inflado por el módulo de velocidad (10 de 21). En los módulos de razonamiento domina el **error de razonamiento**: cadenas lógicas incompletas.
- El informe aclara que «error de atención» significa que la opción elegida difería en un detalle visible, **no un problema de atención**.

**Errores repetitivos** (mismo subtipo):

| Módulo · subtipo                        | Fallos     |
| --------------------------------------- | ---------- |
| Computacional · resolución de problemas | **5 de 5** |
| Espacial 2D · simetría                  | 3 de 4     |
| Memoria de trabajo · manipulación       | 3 de 4     |
| Pensamiento crítico · sesgos            | 3 de 4     |
| Lógico · verdad-mentira                 | 2 de 2     |
| Matemático · álgebra                    | 2 de 2     |
| Matemático · planteamiento              | 2 de 2     |
| Matemático · proporciones               | 2 de 2     |

## 5. Análisis por área

Leyenda de evidencia: 🟢 suficiente para orientar · 🟡 débil, debe confirmarse · 🔴 insuficiente.
«±» es el error típico que muestra el informe.

### 5.1 Resolución de problemas y pensamiento computacional — 5 ± 9 · 🟢

- **Datos:** **1/8** aciertos, todos de nivel 1; **1 min 30 s de media por ítem**; 7 errores, de ellos 6 de razonamiento; subtipo «resolución de problemas» 5 de 5 fallos.
- **Qué evalúa:** según los ejercicios que propone el informe, problemas de planificación y optimización pequeños (rutas, dependencias), descomposición y seguimiento sistemático. **No es lectura de código.**
- **Qué indica:** es la debilidad con **más evidencia** de todo el informe. Dedicaste tiempo (90 s por ítem), no hubo prisa, y aun así fallaste en el nivel más fácil, con errores de razonamiento: cadenas incompletas o casos sin considerar.
- **Limitaciones:** 8 ítems; tipo exacto de cada ítem no detallado.
- **Coherencia con tu experiencia:** encaja con lo que describes («comprendo parte del problema, me cuesta implementar soluciones complejas»). Que trabajes como desarrollador y aquí saques 5 no es contradictorio: se mide **resolución sistemática de problemas nuevos tipo puzzle**, no desarrollo de aplicaciones.
- **Desarrollar:**
    - un método explícito (entender → representar → enumerar casos o estados → comprobar);
    - tablas de estados;
    - descomposición;
    - problemas de planificación y optimización pequeños;
    - trazado de programas.
- **Comprobar:**
    - precisión en problemas nuevos de nivel 1 y 2;
    - en el instrumento externo, el objetivo del propio informe es pasar de 5 a ≥ 25 en la Forma B.

### 5.2 Razonamiento lógico — 12 ± 11 · 🟢 (dirección)

- **Datos:** 3/8, todos de nivel 1; 53 s de media; errores: 2 conceptuales, 1 de cálculo, 1 de atención y 1 por precipitación; verdad-mentira 0/2.
- **Qué indica:** la prueba nunca te subió del nivel 1. Los fallos en «verdad-mentira» (caballeros y bribones) apuntan a no enumerar los casos de forma sistemática.
- **Limitaciones:** 8 ítems y errores de tipos variados, lo que no muestra un patrón único.
- **Desarrollar:**
    - proposiciones, negación y condicional;
    - tablas de verdad como **herramienta** para resolver acertijos;
    - restricciones con tabla de doble entrada;
    - silogismos con diagramas de Venn.
- **Comprobar:** precisión ≥ 60 % en nivel 1 y después en nivel 2, con ítems nuevos.

### 5.3 Pensamiento crítico — 20 ± 12 · 🟡

- **Datos:** 3/8; N1 2/4, N2 1/4; errores: 2 conceptuales, 1 de razonamiento, 1 de interpretación y 1 de atención; **sesgos 3 de 4 fallos**.
- **Qué indica:** el razonamiento verbal (75 % de aciertos) es bueno, pero faltan **criterios explícitos** para evaluar evidencia: grupo de control, tamaño de muestra, correlación frente a causalidad, tasa base y sesgos.
- **Limitaciones:** 8 ítems.
- **Desarrollar:** lista de comprobación de evidencia, sesgos cognitivos frecuentes, estructura de argumentos y supuestos implícitos.
- **Comprobar:** evaluación de argumentos y estudios nuevos; capacidad de nombrar el defecto.

### 5.4 Razonamiento matemático — 24 ± 10 · 🟢 (dirección)

- **Datos:** 4/9; N1 4/7, N2 0/2; errores: 2 conceptuales, 2 de cálculo y 1 por falta de tiempo; álgebra 0/2, **planteamiento 0/2**, proporciones 0/2.
- **Qué indica:** el obstáculo principal es **convertir el enunciado en una ecuación** (planteamiento) y las proporciones, más que el cálculo aislado.
- **Limitaciones:** 9 ítems repartidos en varios subtipos, con 2 ítems por subtipo.
- **Desarrollar:**
    - escribir datos, incógnita y ecuación antes de calcular;
    - proporciones y regla de tres;
    - ecuaciones lineales;
    - después, álgebra de varios pasos.
- **Comprobar:** problemas con enunciado de nivel 1 y 2, nuevos.

### 5.5 Memoria de trabajo — 33 ± 11 · 🟡

- **Datos:** 4/8; N1 3/4, N2 1/4; 11 s de media; errores: 2 de retención, 1 de respuesta incompleta y 1 de cálculo; **manipulación 3 de 4 fallos**.
- **Qué indica:** mantener información va mejor que **manipularla** (invertir, reordenar, actualizar). Es la capacidad que más pesa en los problemas de varios pasos: probablemente contribuye a los errores de razonamiento de lógica y computacional.
- **Limitaciones:** es el módulo más sensible a interrupciones. Las pausas fueron entre categorías (D15), así que el efecto es probablemente menor.
- **Desarrollar:**
    - span inverso y actualización con escalera;
    - sobre todo, **descarga externa** (anotar estados) en problemas reales.
- **Comprobar:** span inverso; precisión en problemas multi-paso con y sin notas.

### 5.6 Memoria visual — 25 ± 11 · 🟡

- **Datos:** 4/8, todos de nivel 1; 6 s de media; errores: 2 de retención y 2 de atención; errores más lentos que los aciertos.
- **Qué indica:** retener configuraciones visuales cuesta. Su relevancia profesional directa es baja.
- **Desarrollar:** mantenimiento ligero (rejillas, Corsi); usar diagramas como apoyo externo.

### 5.7 Inteligencia espacial 2D — 27 ± 13 · 🟡

- **Datos:** **5/8 (63 %)**; N1 4/7, N2 1/1; **simetría 3 de 4 fallos**.
- **Qué indica:** la precisión es aceptable; la puntuación es baja porque casi todos los ítems fueron de nivel 1. La dificultad concreta es la **simetría o reflexión**.
- **Corrección respecto a la versión 1:** espacial 2D (27) y 3D (51) **no se contradicen**. Tienen la misma precisión (5/8), con distinto recorrido de dificultad, y la diferencia (24) está por debajo del umbral de fiabilidad (~25).
- **Desarrollar:** reflexiones y simetrías; mantenimiento ligero.

### 5.8 Inteligencia espacial 3D — 51 ± 16 · 🟡

- **Datos:** 5/8; N1 2/2, N2 2/3, **N3 1/3**; 3 errores de razonamiento; errores más lentos que los aciertos.
- **Desarrollar:** no es prioridad; mantenimiento.

### 5.9 Razonamiento abstracto — 49 ± 13 · 🟡

- **Datos:** **6/8 (75 %)**; N1 2/2, N2 4/6; 21 s de media; 2 errores de atención.
- **Qué indica:** buena detección de patrones; los fallos son de detalle, no de regla.
- **Desarrollar:** anotar la regla de cada atributo antes de mirar las opciones; reglas compuestas.

### 5.10 Razonamiento verbal — 57 ± 21 · 🟡

- **Datos:** **6/8 (75 %)**; N1 2/2, N2 **4/4**, N3 0/2.
- **Qué indica:** fortaleza relativa; el límite está en el nivel 3 (inferencias complejas). Es una base útil para pensamiento crítico y para leer documentación.
- **Limitaciones:** el error típico es el mayor del informe (±21).

### 5.11 Atención y concentración — 71 ± 16 · 🟡

- **Datos:** **6/8 (75 %)**; N1 2/2, N2 2/2, **N3 2/3**, N4 0/1. Es el único módulo que llegó al nivel 4.
- **Qué indica:** la fortaleza más clara. Es un recurso que el plan aprovecha: puedes sostener tareas largas si tienes método.

### 5.12 Velocidad de procesamiento — 45 · 🟡

- **Datos:**
    - 53/64 aciertos (83 %); precisión corregida por azar 66; velocidad 35; mediana de tiempo de reacción 1.624 ms.
    - Por bloques:

        | Bloque                                | Aciertos | Mediana  | Puntuación |
        | ------------------------------------- | -------- | -------- | ---------- |
        | Comparación de figuras                | 15/16    | 855 ms   | 71         |
        | Comparación de cadenas                | 16/16    | 1.567 ms | 70         |
        | Caracteres confundibles               | 14/16    | 2.949 ms | 38         |
        | **Clasificación con cambio de regla** | **8/16** | 1.628 ms | **0**      |
- **Qué indica:**
    - La comparación simple es buena.
    - El bloque de **cambio de regla** quedó al **50 %, nivel de azar** si es binario. Puede reflejar dificultad para alternar reglas (flexibilidad) **o no haber entendido la instrucción del cambio de regla**. No es posible distinguirlo con estos datos.
- **Desarrollar:**
    - no entrenar la velocidad como objetivo;
    - sí incluir ejercicios de **seguir reglas que cambian**, ligados a comprensión de instrucciones (Nivel 1).
- **Comprobar:** repetir un bloque de cambio de regla con instrucciones verificadas antes de empezar.

### 5.13 Creatividad (fuera del índice)

- **Datos:** fluidez 17, flexibilidad 9, 13 ideas poco frecuentes.
- **Qué indica:** el informe advierte que la puntuación depende de un diccionario y no es precisa. Aun así, en las soluciones alternativas **cuestionaste el supuesto del problema** («¿Solo hay un ascensor?», «ascensor de carga», «poleas»). Es un rasgo útil para pensamiento crítico y diseño de soluciones, aunque aquí solo se registra como observación.

## 6. Resumen de la evidencia

| Evidencia suficiente para orientar                                | Débil                                                             | Requiere confirmar                                |
| ----------------------------------------------------------------- | ----------------------------------------------------------------- | ------------------------------------------------- |
| Resolución sistemática de problemas (1/8 en N1 con 90 s por ítem) | Diferencias entre módulos intermedios (2D, 3D, abstracto, verbal) | Memoria de trabajo y visual (8 ítems, nivel 1–2)  |
| Lógica y matemáticas bloqueadas en N1/N2                          | Pensamiento crítico (8 ítems; patrón claro solo en sesgos)        | Cambio de regla al 50 % (¿instrucción entendida?) |
| Atención, verbal y abstracto como fortalezas relativas            |                                                                   |                                                   |

## 7. Fortalezas observadas

1. **Atención** (6/8, llegó al nivel 4), **razonamiento verbal** (75 %, 4/4 en N2) y **abstracto** (75 %).
2. **Trabajo cuidadoso:** un solo error por precipitación y ninguna inconsistencia detectada.
3. **Comparación perceptiva rápida y precisa** (15/16 y 16/16).
4. **Cuestionar supuestos** en problemas abiertos (sección de creatividad).
5. **Experiencia profesional** y una autodescripción precisa de dónde te atascas.

## 8. Áreas que requieren desarrollo (por evidencia e impacto)

| Prioridad | Área                                                                                                             | Evidencia clave                                                          |
| --------- | ---------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| 1         | **Resolución sistemática de problemas** (método explícito, enumeración de casos, planificación con dependencias) | 1/8 en N1; resolución de problemas 5/5 fallos; 6 errores de razonamiento |
| 2         | **Razonamiento lógico con herramientas** (tablas de verdad, tablas de doble entrada, Venn)                       | 3/8 en N1; verdad-mentira 0/2                                            |
| 3         | **Planteamiento matemático** (enunciado → ecuación, proporciones, álgebra lineal)                                | Planteamiento 0/2, proporciones 0/2, álgebra 0/2; N2 0/2                 |
| 4         | **Pensamiento crítico con criterios** (evidencia, sesgos, correlación y causalidad)                              | Sesgos 3/4 fallos; 3/8 en total                                          |
| 5         | **Memoria de trabajo: manipulación y descarga externa**                                                          | Manipulación 3/4 fallos; probable cuello de botella de 1 y 2             |

Transversal: **comprensión de instrucciones y reglas que cambian** (bloque de cambio de regla al 50 %).

## 9. Limitaciones de la evaluación

1. **8–9 ítems por módulo**, con error típico de ±9 a ±21; diferencias < 25 puntos no son fiables (según el propio informe).
2. **Escala sin calibrar con población:** dificultades nominales por nivel; 50 no es «la media».
3. **Condiciones:** 57 minutos de pausas (descanso y trabajo, entre categorías, sin consultas) y 14 salidas de la pestaña; prueba no supervisada.
4. **Una sola aplicación** (Forma A): no hay fiabilidad test-retest.
5. **Recorridos adaptativos cortos:** varios módulos no salieron del nivel 1, así que no sabemos dónde está tu techo en ellos, solo que el nivel 1 aún no es estable.
6. **Clasificación de errores por diseño de distractores:** describe la opción elegida, no la causa.
7. **Los propios objetivos del informe** (por ejemplo, lógica de 12 a ≥ 22–32) son en parte **menores que su umbral de fiabilidad** (~25 puntos). Ver `ASSESSMENT_STRATEGY.md` §2.

## 10. Perfil de aprendizaje propuesto

| Dimensión                    | Propuesta                                                                                                                                                                                               |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Idioma                       | Español para teoría, explicaciones y tutor. Inglés técnico como habilidad separada (D7)                                                                                                                 |
| Secuencia por concepto       | **Micro-lección (2–3 min) → ejemplo resuelto con el método explícito → ejercicio guiado → independiente → variante de transferencia**                                                                   |
| Método antes que volumen     | Cada tipo de problema se enseña con su representación: tabla de estados, tabla de doble entrada, tabla de verdad, Venn, datos-incógnita-ecuación. El sistema la pide en los primeros ejercicios guiados |
| Ritmo                        | Por dominio, no por calendario. Precisión antes que velocidad                                                                                                                                           |
| Memoria                      | Notas y trazas permitidas y enseñadas en problemas de varios pasos; la memoria de trabajo se entrena aparte (span inverso, actualización), sin notas                                                    |
| Soporte                      | Escalera: intentar → pregunta socrática → pista → explicación tras responder. La IA nunca resuelve antes de un intento                                                                                  |
| Explicación del razonamiento | «Explica en una frase por qué» con regularidad (aprovecha tu fortaleza verbal)                                                                                                                          |
| Conexión profesional         | ~20 % en contextos de programación; el resto desarrolla las habilidades por sí mismas                                                                                                                   |
| Motivación                   | Progreso visible por habilidad; sin rankings, recompensas aleatorias ni castigos                                                                                                                        |
| Línea base                   | **La Forma A es la línea base oficial (D1)**; las semanas 1–2 completan la evidencia dentro de las sesiones normales, y la **Forma B** sirve de control independiente al día 90 (D16)                   |
