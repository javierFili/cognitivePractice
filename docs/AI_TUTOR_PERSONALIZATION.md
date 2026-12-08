# Personalización del tutor de IA

Fecha: 2026-12-04 · Estado: **aprobado por el propietario (2026-12-04)** · Base actual: `AI_INTEGRATION.md`

## 0. Auditoría del tutor actual

| Aspecto                        | Hoy                                                                                                   | Valoración                             |
| ------------------------------ | ----------------------------------------------------------------------------------------------------- | -------------------------------------- |
| Pista IA                       | Pregunta socrática, filtrada contra fuga de la respuesta; cuenta como pista                           | ✅ Se conserva                         |
| Explicación                    | Solo después de responder; señala el paso donde fallaste                                              | ✅ Se conserva                         |
| Momento de la pista            | Disponible **en cuanto aparece el ejercicio**, sin haber intentado nada                               | ❌ Contradice «primero razonar»        |
| Adaptación al nivel            | Los prompts reciben tipo y dificultad, pero **no tu estado en la habilidad** ni tus errores recientes | ❌ Explica igual a todos los niveles   |
| Varias formas de resolver      | No existe                                                                                             | ❌                                     |
| Comentar tu razonamiento       | No existe                                                                                             | ❌                                     |
| Ejercicios a partir de errores | Generación solo para administradores, revisión humana, sin vínculo con tus errores                    | ⚠️                                     |
| Control de dependencia         | Límite diario de solicitudes                                                                          | ⚠️ No mide cuánto dependes de la ayuda |
| Integridad                     | La IA no escribe en intentos, puntuaciones ni estados                                                 | ✅ Se mantiene como regla absoluta     |

## 1. Principios

1. **Primero tú, después la ayuda.** La IA no aparece antes de que hayas intentado razonar.
2. **Ayuda graduada.** Cada nivel de la escalera solo se ofrece cuando el anterior no bastó.
3. **Nunca resuelve por ti antes de que respondas.** El filtro de fuga se aplica a todo lo que la IA dice antes de que envíes tu respuesta.
4. **El backend manda.** Las respuestas las corrige el evaluador determinista. La IA no modifica puntuaciones, dominio, repasos ni decisiones.
5. **Explicaciones a tu medida:** en español, con teoría breve, un ejemplo y pasos. La profundidad depende de tu estado en la habilidad.

## 2. Escalera de ayuda (por ejercicio)

| Paso                        | Cuándo se ofrece                                                                           | Qué hace                                                                           | Efecto en el dominio                                              |
| --------------------------- | ------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------- | ----------------------------------------------------------------- |
| 0 · Intento                 | Siempre primero                                                                            | Lees, anotas datos y piensas. Opcional: escribir «mi plan» en una frase            | —                                                                 |
| 1 · Pregunta socrática (IA) | Tras escribir tu plan o razonamiento parcial (≥ 1 frase), **o** tras 60 s de tiempo activo | Una pregunta que orienta el siguiente paso, sin datos de la solución               | Cuenta como pista                                                 |
| 2 · Pista oficial           | Después del paso 1                                                                         | Pista escrita del banco: estrategia                                                | Cuenta como pista                                                 |
| 3 · Pista concreta          | Después del paso 2                                                                         | Pista oficial más específica (siguiente paso), si el ítem la tiene                 | Cuenta como pista; peso mínimo                                    |
| 4 · Respuesta               | Respondes                                                                                  | Corrige el backend                                                                 | —                                                                 |
| 5 · Explicación             | Tras responder (correcto o no)                                                             | Explicación adaptada (§3): dónde falló y por qué, más una pregunta de comprobación | —                                                                 |
| 6 · Variante                | Tras un fallo                                                                              | «Prueba una variante»: un ítem nuevo de la misma familia, sin ayuda previa         | Cuenta como intento independiente                                 |
| — · Ver solución            | Solo en modo guiado y antes de responder                                                   | Muestra la solución completa                                                       | El intento cuenta como guiado (peso ×0,5) y no sirve para avanzar |

**Comentar tu razonamiento (nuevo).**

- Antes de responder puedes escribir tu razonamiento y pedir «¿voy bien?».
- La IA señala la **primera** inconsistencia o el paso que falta, sin confirmar ni desmentir el resultado final.
- Pasa por el mismo filtro de fuga y cuenta como pista.

## 3. Explicaciones adaptativas

El prompt recibe un contexto mínimo y autorizado:

- tu estado en la habilidad (`aprendiendo`, `en desarrollo`, `dominado provisional` o `dominado`);
- las 2 categorías de error más frecuentes en el tema;
- tus preferencias de aprendizaje;
- el idioma.

Nunca recibe nombre, correo ni historial completo.

| Estado                              | Estilo de explicación                                                                                                    |
| ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| `aprendiendo`                       | Define el concepto con palabras simples, ejemplo mínimo, pasos numerados, un error típico y una pregunta de comprobación |
| `en desarrollo`                     | El paso clave y por qué funciona, más el error concreto cometido                                                         |
| `dominado provisional` / `dominado` | Breve, con un método alternativo o un caso límite                                                                        |

**Método primero.** Para tu perfil, el error más frecuente es de razonamiento (cadenas incompletas, casos sin considerar). Por eso, en lógica, resolución de problemas y matemáticas, las explicaciones **empiezan por la representación** (tabla de casos, tabla de doble entrada, Venn, datos-incógnita-ecuación) antes del cálculo.

Según la categoría del error:

- `interpretation`: empieza por «qué pedía el enunciado».
- `procedural`: muestra el paso correcto junto al tuyo.
- `conceptual`: repasa la regla.
- `memory`: propone una tabla de estados.
- `attention`: propone una lista de comprobación.
- `reasoning`: pregunta «¿qué otro caso es posible?» y muestra la enumeración completa.

**Otra forma de resolverlo (nuevo, después de responder).**

- Muestra 1–2 métodos alternativos: algebraico o por tanteo razonado, tabla de verdad o deducción, iterativo o recursivo.
- Indica cuándo conviene cada uno.

## 4. Generación de ejercicios relacionados con tus errores

Botón **«Practicar este error»** en un error recurrente:

1. **Primero, contenido determinista:** si hay generador procedural (fracciones, proporciones, ecuaciones, tablas de verdad, De Morgan, silogismos, trazado), se generan variantes con la clave calculada por código.
2. **Si no, la IA genera un borrador** con el mismo pipeline de validación actual:
    - estructura;
    - contenido sin HTML;
    - autoevaluación de la clave y los distractores;
    - recálculo aritmético;
    - duplicados;
    - explicación.
3. Lo que pasa la validación automática **pero no tiene revisión humana** se usa como **práctica sin efecto en el dominio** (peso 0, marcado «práctica generada»). Solo cuenta para el dominio tras tu aprobación en Revisión (decisión D6).
4. **Contextos aplicados:** como máximo 1 de cada 3 variantes usa un contexto de programación o de tu trabajo (Laravel, Java, APIs, cloud). El resto, contextos cotidianos o abstractos, para no convertirlo todo en programación.

## 5. Recomendaciones de repaso

- **Qué** repasar lo decide el motor (repasos vencidos, retención baja, errores recurrentes).
- La IA solo **redacta** la recomendación y el motivo, a partir de esos datos. Si la IA no está disponible, se muestra el texto determinista.

## 6. Control de dependencia

| Métrica           | Definición                                                | Acción                                                                                    |
| ----------------- | --------------------------------------------------------- | ----------------------------------------------------------------------------------------- |
| Índice de ayuda   | % de ítems de la semana con cualquier ayuda (IA o pistas) | Si supera el 35 %, el informe semanal lo señala y sugiere activar «modo sin ayuda» 2 días |
| Pista → acierto   | % de ítems acertados tras una pista socrática             | Mide si las pistas sirven; sin efecto en tu dominio                                       |
| Bloqueos por fuga | Respuestas descartadas por revelar la solución            | Monitorizar la calidad de los prompts                                                     |

**«Modo sin ayuda»** es un ajuste opcional: oculta las pistas y el tutor hasta responder.

## 7. Nuevos prompts (versionados en `ai_prompt_versions`)

| Clave                      | Función                                                        |
| -------------------------- | -------------------------------------------------------------- |
| `tutor.hint` v2            | Pregunta socrática con contexto de estado y categoría de error |
| `tutor.reasoning_feedback` | Comenta tu razonamiento sin revelar el resultado               |
| `tutor.explain` v2         | Explicación por estado y categoría de error                    |
| `tutor.methods`            | Métodos alternativos después de responder                      |
| `content.from_error`       | Borrador de variantes dirigidas a una etiqueta de error        |
| `coach.recommend` v2       | Redacción de recomendaciones deterministas                     |

## 8. Lo que no cambia

- Claves solo en el servidor.
- Límites diarios y presupuestos.
- Interruptor global.
- Proveedor nulo sin respuestas simuladas.
- Registro de uso y costos.
- Revisión humana antes de publicar en el banco.
