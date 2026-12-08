/* COGNITIVE X — Programas de entrenamiento de 30, 60 y 90 días derivados de los resultados reales.
 * Nota honesta: el entrenamiento mejora sobre todo la tarea entrenada y tareas muy próximas; la transferencia a la
 * inteligencia general no está demostrada. Los objetivos se formulan como cambios de rendimiento medibles. */
(function (root) {
  'use strict';
  const CX = root.CX;
  const T = CX.training = {};

  T.LIBRARY = {
    logical: { skill: 'Deducción formal y problemas con restricciones', ex: ['Resolver 3 problemas de restricciones (ordenamientos, asignaciones tipo "quién vive dónde") construyendo siempre una tabla de doble entrada.', 'Traducir 5 silogismos a diagramas de Venn antes de decidir su validez.', 'Problemas de caballeros y bribones: enumerar todos los casos (V/F) en una tabla en lugar de razonar "de cabeza".'] },
    abstract: { skill: 'Inducción de reglas en matrices y secuencias', ex: ['Resolver 5 matrices por sesión anotando por escrito la regla de cada atributo (forma, número, relleno, tamaño, orientación) antes de mirar las opciones.', 'Crear tus propias matrices de 3×3 con dos reglas simultáneas y comprobar que tienen una única solución.'] },
    mathematical: { skill: 'Planteamiento y resolución de problemas cuantitativos', ex: ['3 problemas de enunciado diarios: escribir datos, incógnita y ecuación antes de calcular.', 'Probabilidad y combinatoria: resolver por enumeración pequeña y después por fórmula, comparando.', 'Series numéricas: tabla de diferencias de primer y segundo orden y cocientes.'] },
    verbal: { skill: 'Inferencia y comprensión de textos argumentativos', ex: ['Leer un artículo de opinión al día y escribir en una línea su conclusión y su supuesto implícito.', 'Distinguir en 5 enunciados qué "se deduce necesariamente", qué "es compatible" y qué "contradice" un texto breve.'] },
    spatial2d: { skill: 'Rotación y transformación mental en el plano', ex: ['Ejercicios de rotación mental de figuras (poliominós) con corrección inmediata; aumentar la complejidad cuando la precisión supere el 90 %.', 'Plegado de papel: predecir el resultado y comprobarlo con papel real después.', 'Tangram o pentominós: 15 min de composición de figuras.'] },
    spatial3d: { skill: 'Visualización tridimensional', ex: ['Dibujar vistas superior, frontal y lateral de construcciones de cubos (reales o en imágenes) y verificar con un modelo físico.', 'Desarrollos de cubo: dibujar un desarrollo, predecir qué caras quedan opuestas y adyacentes, y plegarlo para comprobar.', 'Programas de modelado 3D sencillos (p. ej. construir con bloques en un editor) 2 veces por semana.'] },
    workingMemory: { skill: 'Retención y manipulación de información', ex: ['Amplitud de dígitos directa e inversa con dificultad creciente (método escalera: +1 elemento tras 2 aciertos).', 'Cálculo mental encadenado: listas de 5-8 operaciones sin anotar.', 'Tareas n-back (2-back, 3-back) 15 min. Atención: mejoran la tarea entrenada; la transferencia es limitada.'] },
    visualMemory: { skill: 'Memoria visoespacial', ex: ['Tarea de bloques de Corsi o recordar posiciones en una rejilla, con secuencias crecientes.', 'Observar una imagen 10 s y reproducirla de memoria con el mayor detalle posible; comparar.'] },
    attention: { skill: 'Atención selectiva y sostenida', ex: ['Tareas de cancelación (tachar un símbolo objetivo en una hoja densa) cronometradas, registrando omisiones y falsas alarmas.', 'Comparación de códigos (original/copia) en bloques de 3 caracteres.', 'Sesiones de trabajo concentrado de 25 min sin interrupciones (técnica pomodoro), registrando las distracciones.'] },
    processing: { skill: 'Velocidad de procesamiento sin perder precisión', ex: ['Tareas de comparación rápida y clasificación con tiempo límite; objetivo: mantener ≥ 95 % de precisión mientras baja el tiempo.', 'Lectura rápida de listas (buscar un objetivo) con cronómetro.'] },
    critical: { skill: 'Evaluación de argumentos y evidencia', ex: ['Analizar una noticia científica al día: ¿hay grupo de control? ¿tamaño de muestra? ¿correlación o causalidad? ¿tasa base?', 'Reescribir un argumento débil para hacerlo válido y anotar qué supuesto faltaba.'] },
    computational: { skill: 'Pensamiento algorítmico y resolución sistemática', ex: ['Seguir a mano programas cortos con una tabla de variables (trazado) antes de ejecutarlos.', 'Problemas de optimización pequeños (rutas, planificación con dependencias): proponer una solución y demostrar que no existe otra mejor.', 'Descomponer una tarea cotidiana compleja en pasos con condiciones y bucles explícitos.'] },
    creativity: { skill: 'Pensamiento divergente', ex: ['Tarea de usos alternativos: 3 minutos por objeto, 1 objeto al día; después clasificar las ideas por categorías y buscar categorías ausentes.', 'Generar 10 soluciones a un problema cotidiano antes de evaluar ninguna.'] },
  };

  /** Construye los planes a partir de la sesión analizada. */
  T.build = function (s) {
    const mods = s.results.modules, an = s.results.analysis;
    const rankedLow = an.ranked.slice().reverse(); // de peor a mejor
    const focus = (an.weaknesses.length ? an.weaknesses : rankedLow).slice(0, 3);
    while (focus.length < 3 && rankedLow.length > focus.length) { const c = rankedLow.find((id) => !focus.includes(id)); if (!c) break; focus.push(c); }
    const keep = an.strengths[0] || an.ranked[0];
    const target = (id, add) => {
      const m = mods[id]; const sc = m.score;
      const lv = m.breakLevel ? `precisión ≥ 60 % en el nivel ${m.breakLevel} de ${CX.modules[id].short}` : `mantener ≥ 75 % de aciertos en el nivel ${Math.max(2, m.maxLevelCorrect || 2)}`;
      return add ? `Puntuación del módulo en la reevaluación (forma alternativa): de ${sc} a ≥ ${Math.min(100, sc + add)} (cambios menores no se distinguen del error de medida); ${lv}.` : `Mantener la puntuación actual (${sc}) dentro de su margen de error; ${lv}.`;
    };
    const entry = (id, freq, dur, objective, add, exIdx) => {
      const L = T.LIBRARY[id];
      return { module: id, skill: L.skill, exercises: exIdx == null ? L.ex : L.ex.slice(0, exIdx), frequency: freq, duration: dur, objective, indicator: target(id, add), current: mods[id].score };
    };
    const plans = [];
    if (!focus.length) return { plans, focus, note: 'Sin datos suficientes para un plan.' };
    plans.push({ days: 30, title: 'Fase 1 — Fundamentos (30 días)', items: [
      entry(focus[0], '5 días por semana', '20 min por sesión', 'Automatizar un método de resolución explícito y reducir los errores del tipo más frecuente en este módulo.', 10, 2),
      focus[1] && entry(focus[1], '3 días por semana', '15 min por sesión', 'Construir el hábito de verificación paso a paso.', 10, 2),
    ].filter(Boolean) });
    plans.push({ days: 60, title: 'Fase 2 — Aumento de dificultad (60 días)', items: [
      entry(focus[0], '4 días por semana', '25 min por sesión', 'Trabajar en el nivel donde la precisión cae (punto de quiebre) hasta superar el 60 % de aciertos.', 15),
      focus[1] && entry(focus[1], '3 días por semana', '20 min por sesión', 'Pasar del método guiado a resolver con límite de tiempo razonable.', 15),
      focus[2] && entry(focus[2], '2 días por semana', '15 min por sesión', 'Introducir el tercer foco con ejercicios básicos.', 10, 2),
    ].filter(Boolean) });
    plans.push({ days: 90, title: 'Fase 3 — Consolidación y reevaluación (90 días)', items: [
      ...focus.map((id, i) => entry(id, i === 0 ? '3 días por semana' : '2 días por semana', '20 min por sesión', 'Mantener lo ganado con práctica espaciada y mezclada (alternar tipos de problema).', 20)),
      keep && !focus.includes(keep) ? entry(keep, '1 día por semana', '15 min', 'Mantener la fortaleza actual.', 0, 1) : null,
    ].filter(Boolean), retest: 'Al final de cada fase, realiza una nueva evaluación en COGNITIVE X (usa la forma alternativa). Compara por módulo usando el umbral que muestra el informe de comparación (error típico de la diferencia, normalmente 15-30 puntos por módulo); los cambios menores no son distinguibles del ruido de medida.' });
    return { plans, focus, keep, note: 'El entrenamiento específico mejora sobre todo las tareas entrenadas y las muy similares. Una mejora en COGNITIVE X tras practicar no demuestra un aumento de la inteligencia general.' };
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = T;
})(typeof window !== 'undefined' ? window : globalThis);
