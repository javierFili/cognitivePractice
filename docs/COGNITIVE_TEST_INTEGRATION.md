# Integración del test cognitivo · Módulo «Evaluación Cognitiva»

Fecha: 2026-12-08 · Estado: **aprobado e implementado en 1.2.0** (2026-12-08). Ver «Notas de implementación» al final · Versión objetivo: 1.2.0

> La Evaluación Cognitiva es una **herramienta experimental**. Sus resultados son **indicadores internos de
> rendimiento en las tareas de la plataforma**: no son un CI, un percentil, un diagnóstico clínico ni una prueba
> psicométrica validada. Que mejore la puntuación no demuestra que haya mejorado la inteligencia general.

## 0. Rutas: qué es cada carpeta

El encargo indica `/home/javier/Desktop/javier/cognitiveX` como ruta del proyecto. Lo que hay en disco es esto:

| Carpeta                                         | Qué contiene                                                                                                               |
| ----------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| `/home/javier/Desktop/javier/cognitivePractice` | **La plataforma COGNITIVE X**: Laravel 13 + Vue 3 + MySQL, v1.1.0 con el motor `adaptive-v2`                               |
| `/home/javier/Desktop/javier/cognitiveX`        | **El test original**, «COGNITIVE X — Evaluación cognitiva» v1.1.0: una aplicación independiente (HTML/CSS/JS, sin backend) |

El PDF `public/COGNITIVE X — Evaluación cognitiva.pdf` (la «Forma A», la línea base oficial según D1) es el informe
que generó **este mismo test**. Por eso la plataforma ya lo trata como «instrumento externo»: `BaselineService`,
la página `assessments/External.vue` para introducir la Forma B a mano y `OwnerProfileSeeder::FORM_A`.

**El original no se modifica ni se borra.** Todo lo que se reutilice se copia, con su versión registrada (§3).

## 1. Inventario del test original

### 1.1 Tecnología

- Unos 7 000 líneas de JavaScript ES6 en **scripts clásicos** (IIFE), sin dependencias, que se registran en un espacio
  de nombres global `CX`. Funciona con `file://` y sin conexión.
- Pruebas: 170 con `node:test`, más E2E con Chromium (`tests/e2e.js`, `e2e-audit.js`). El núcleo se carga en Node
  con `vm` (`tests/_load.js`).
- Persistencia en `localStorage` (`cognitivex.v1.active`, `.history`, `.prefs`), con exportación e importación en JSON.
- Auditoría del 2026-12-03: **READY WITH LIMITATIONS** (`FINAL_READINESS_REPORT.md`, `KNOWN_LIMITATIONS.md`).

### 1.2 Capas

| Capa                    | Archivos                                                                                                                           | ¿Usa el DOM?              | Reutilización                                                                                |
| ----------------------- | ---------------------------------------------------------------------------------------------------------------------------------- | ------------------------- | -------------------------------------------------------------------------------------------- |
| Núcleo                  | `core.js` (RNG `mulberry32` con semilla, utilidades, registro de módulos)                                                          | No                        | **Tal cual**                                                                                 |
| Render                  | `render/svg.js` (figuras, poliominós, isométrica, visibilidad exacta, rotaciones 3D)                                               | No (devuelve cadenas SVG) | **Tal cual**                                                                                 |
| Bancos                  | `banks/*.bank.js`: 120 ítems redactados (lógico, matemático, verbal, crítico, computacional; 24 cada uno, formas A/B, niveles 1–4) | No                        | **Tal cual**: fuente única de las preguntas                                                  |
| Módulos                 | `assessments/*.js`: 12 módulos más creatividad; `_base.js` con las fábricas de módulos de banco y generativos                      | No                        | **Tal cual**                                                                                 |
| Puntuación              | `scoring.js`: corrección, clasificación de errores, EAP de θ, escala 0–100 v2, resumen por módulo                                  | No                        | **Tal cual**: fuente única de las reglas                                                     |
| Motor                   | `state.js`: sesión, escalera adaptativa fija (2 aciertos suben, 2 fallos bajan), cierre de bloques, reanudación                    | No                        | **Tal cual**                                                                                 |
| Análisis                | `analytics.js`: fortalezas y debilidades, errores, curva de dificultad, comparación entre sesiones con umbral                      | No                        | **Tal cual**                                                                                 |
| Planes de entrenamiento | `training.js`: planes de 30/60/90 días                                                                                             | No                        | **No se integra**: duplicaría el programa y el motor adaptativo de la plataforma             |
| Almacenamiento          | `storage.js` (`localStorage`)                                                                                                      | Sí                        | **Se sustituye** por IndexedDB y el servidor                                                 |
| Interfaz                | `app.js`, `components/itemview.js`, `timer.js`, `charts.js`, `report.js`, CSS                                                      | Sí                        | **Se reescribe en Vue** con el diseño de COGNITIVE X; se conservan las reglas de interacción |

### 1.3 Módulos

| Módulo (id)                          | Fuente de ítems                                                                | Ítems/sesión | Habilidad de la plataforma (`baseline_key`) |
| ------------------------------------ | ------------------------------------------------------------------------------ | ------------ | ------------------------------------------- |
| Razonamiento lógico (`logical`)      | Banco                                                                          | 8            | `logical_reasoning`                         |
| Razonamiento abstracto (`abstract`)  | Generador SVG (matrices, secuencias, analogías)                                | 8            | `abstract_reasoning`                        |
| Matemático (`mathematical`)          | Banco + series generadas                                                       | 9            | `mathematics`                               |
| Verbal (`verbal`)                    | Banco                                                                          | 8            | `verbal_reasoning`                          |
| Espacial 2D (`spatial2d`)            | Generador SVG (rotación, simetría, transformación, papel, superposición)       | 8            | `spatial_2d`                                |
| Espacial 3D (`spatial3d`)            | Generador isométrico (rotación, conteo, desarrollos, vistas, pintado, ocultos) | 8            | `spatial_3d`                                |
| Memoria de trabajo (`workingMemory`) | Generador                                                                      | 8            | `working_memory`                            |
| Memoria visual (`visualMemory`)      | Generador (Corsi, cambio, secuencia de figuras, reconocimiento, posiciones)    | 8            | `visual_memory`                             |
| Atención (`attention`)               | Generador (intruso, cancelación, conteo, comparación)                          | 8            | `attention`                                 |
| Velocidad (`processing`)             | 4 bloques × 16 ensayos cronometrados (el 4.º, con cambio de regla)             | 64           | `processing_speed`                          |
| Pensamiento crítico (`critical`)     | Banco                                                                          | 8            | `critical_thinking`                         |
| Computacional (`computational`)      | Banco                                                                          | 8            | `computational_thinking`                    |
| Creatividad (`creativity`)           | 2 tareas abiertas de 3 min                                                     | 2            | Fuera del índice global                     |

La correspondencia ya existe en `BaselineService::MODULES` y en `skills.baseline_key`, así que no hay que inventarla.

### 1.4 Propiedades que hay que conservar

1. **Determinismo**: cada ítem se reconstruye a partir de `{kind, id|sub, level, seed}`. La sesión solo guarda referencias.
2. **Sin retroalimentación durante la prueba**: la interfaz no conoce la respuesta correcta y `engine.submit` no devuelve nada.
3. **Respuestas inmutables**: un módulo cerrado no acepta envíos y sus registros se congelan.
4. **Omisión explícita y tiempo agotado automático**. El límite duro es 2 × `timeRec`.
5. **Interrupciones**: un ítem de memoria cuya presentación ya empezó se sustituye al reanudar.
6. **Escala comparable**: dificultades fijas por nivel y EAP. Umbral de cambio interpretable ≈ 25 puntos por módulo.
7. **Formas A/B** (ítems de banco equivalentes) y alternancia por historial.

## 2. Arquitectura propuesta

**Decisión de diseño:** el motor del test sigue siendo la **fuente única de verdad** (preguntas, generadores, reglas
de puntuación). La plataforma lo **envuelve**, sin reescribirlo en PHP. Reescribir en PHP la geometría 3D verificada,
los generadores y el EAP duplicaría la lógica, y las dos versiones acabarían divergiendo.

```
resources/js/modules/cognitive-test/
  engine/            copia literal de core, render/svg, banks, assessments, scoring, state, analytics (v1.1.0)
  engine/VERSION     versión del test + sha256 de cada archivo
  bridge.ts          importa los scripts clásicos (se registran en globalThis.CX) y expone una API tipada
  store.ts           sesión activa en IndexedDB (sustituye a storage.js) + cola de sincronización
  components/        EvalItem.vue, EvalChoice.vue, EvalNumeric.vue, EvalGrid.vue, EvalSequence.vue,
                     EvalTrials.vue (velocidad, F/J y botones), EvalCreativity.vue, EvalTimer.vue
pages/evaluation/    Index.vue (inicio e historial) · Run.vue (aplicación) · Result.vue · Compare.vue
scripts/cognitive-test/rescore.cjs   carga engine/ con vm en Node y vuelve a puntuar una sesión (§2.3)
```

### 2.1 Flujo

```
Run.vue ──► bridge.createSession({form, seed del servidor, módulos})
   │          engine.currentItem ─► EvalItem.vue (renderiza prompt, SVG y opciones; no conoce la clave)
   │          respuesta ─► engine.submit ─► registro ─► store.ts (IndexedDB) ─► POST /evaluation/{uuid}/responses
   │                                                               └─ sin conexión: cola ─► POST /sync (idempotente)
   └─ al cerrar cada módulo ─► POST /evaluation/{uuid}/modules/{id}/close (resumen del módulo)
      al terminar ─► engine.finalize ─► POST /evaluation/{uuid}/finish ─► servidor: verificación (§2.3) ─► resultados
```

- La **semilla y la forma las decide el servidor** al crear el intento (`POST /evaluation`). Así no se puede reiniciar
  la sesión para conseguir ítems más fáciles.
- **Reanudación**: el estado del motor se guarda en IndexedDB tras cada respuesta y en el servidor (`engine_state`).
  Al volver se usa la copia más avanzada. Se conserva la regla de sustitución de los ítems de memoria.
- **Pausas**: solo entre módulos, como en el original. Se registran los cambios de pestaña (`visibilitychange`, D10),
  el dispositivo, el tiempo activo y el transcurrido.
- **Temporizadores**: siempre visibles en móvil (barra fija superior compacta). En la velocidad de procesamiento,
  botones grandes de «Iguales / Diferentes» en lugar de F/J, sin cambiar la lógica ni los anclajes de tiempo.

### 2.2 Interfaz

- `itemview.js` construye el DOM a mano. Se sustituye por componentes Vue que reproducen sus **reglas**: sin
  respuesta correcta, confirmación de omisión, vista previa de la interpretación numérica («Se leerá como 1,5»),
  presentación única de los estímulos de memoria, rejillas `single/multi/ordered`.
- Los enunciados y SVG del motor son cadenas HTML generadas localmente a partir de bancos del repositorio. Se insertan
  con `v-html`, pasando por una lista blanca de etiquetas (las de `ITEM_SCHEMA.md` más SVG). Hay que comprobar que la
  CSP actual (`script-src 'self' 'nonce-…'`) no bloquea los atributos `style` de los SVG; si lo hace, se pasan a clases.
- Se aplica el estilo de la plataforma: el tema oscuro y cian del original no se copia.

### 2.3 Integridad de la puntuación

En el test original la clave está en el cliente (limitación T1). En la plataforma:

1. El cliente puntúa con `scoring.js` para poder funcionar sin conexión.
2. El servidor guarda las **respuestas en bruto** con la referencia de cada ítem (no solo el resultado).
3. Al terminar, un job ejecuta `node scripts/cognitive-test/rescore.cjs`, que carga **los mismos archivos** de
   `engine/` con `vm`, reconstruye cada ítem a partir de su semilla y vuelve a puntuar. Si coincide:
   `scoring_status = server_verified`; si no, `mismatch` y se muestra un aviso.
4. Si el servidor no tiene `node` (hoy la guía de despliegue lo instala solo para compilar), el intento queda como
   `client_scored` y se avisa. **Decisión D18.**

### 2.4 Compatibilidad con versiones futuras del test

- `engine/VERSION` guarda la versión y los hashes. Cada intento guarda `engine_version`.
- `rescore.cjs` y la revisión de respuestas cargan la versión con la que se hizo el intento. Las versiones anteriores
  se conservan en `engine/versions/<x.y.z>/` cuando cambie algo que afecte a ítems o puntuación.
- Script `npm run cognitive-test:sync` que copia desde la carpeta original, recalcula los hashes y avisa si cambian
  bancos o puntuación. Una prueba falla si los hashes de `VERSION` no coinciden con los archivos.
- Las comparaciones entre intentos de **distinta versión de escala** muestran un aviso, como ya hace el original.

## 3. Modelo de datos

Se **reutilizan** las tablas de evaluación existentes: no se crean tablas paralelas a `assessments`.

| Tabla                                   | Cambio                                                                                                                                                                                                                                                                    |
| --------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `assessments`                           | Nuevo `kind = cognitive_evaluation`. Un registro por versión del motor (`code = cognitive-evaluation`, `version = 1.1.0`)                                                                                                                                                 |
| `assessment_sections`                   | Una por módulo del test (12 + creatividad), con `skill_id` vía `baseline_key`, `scoring.module_id`                                                                                                                                                                        |
| `assessment_attempts` (nuevas columnas) | `form` (A/B), `seed`, `engine_version`, `engine_state` (json, para reanudar), `scoring_status` (`client_scored`/`server_verified`/`mismatch`/`imported`), `global_index`, `global_index_se`, `source` (`platform`/`imported_pdf`/`imported_json`)                         |
| `assessment_results`                    | Una fila por módulo: `normalized` = puntuación 0–100 del test; `details` = θ, ET, aciertos por nivel, tipos de error, tiempos                                                                                                                                             |
| **`evaluation_responses`** (nueva)      | `id`, `uuid` (cliente, único), `assessment_attempt_id`, `module_id`, `step`, `item_ref` (json: `{kind, id, sub, level, seed}`), `level`, `response` (json), `correct`, `partial`, `rt_ms`, `omitted`, `timed_out`, `error_type`, `discarded`, `created_at`. **Inmutable** |

¿Por qué una tabla nueva para las respuestas? `exercise_attempts` exige un `exercise_version_id`. Meter los ítems
del test en `exercises` los mezclaría con el banco de entrenamiento, y eso es justo lo que el §3 del encargo prohíbe.
Mantenerlos aparte garantiza por construcción que el motor de entrenamiento nunca los seleccione.

### 3.1 Datos que ya existen

| Registro actual                                                        | Migración propuesta                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| ---------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `external_baseline` (Forma A, cifras del PDF vía `OwnerProfileSeeder`) | Se conserva como intento de `cognitive_evaluation` con `source = imported_pdf`, `form = A` y sus condiciones. Sin respuestas ítem a ítem                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| Sesiones guardadas en el `localStorage` del test (D19: **importar**)   | El propietario las exporta desde el test original (Dashboard → «Exportar JSON», formato `cognitivex-export`) en el mismo navegador donde lo hizo. La plataforma ofrece una pantalla «Importar evaluaciones anteriores» y el comando `cognitive-test:import {email} {archivo}`. Se validan con las reglas de `storage.js`, se vuelven a puntuar con el motor de su versión y se guardan con `source = imported_json`, sin duplicar (id de sesión). Si la sesión importada es la Forma A del 4 dic, sustituye al registro `imported_pdf` como línea base (los mismos datos, ahora con cada respuesta) |
| `external_followup` (Forma B manual, `External.vue`)                   | La página de entrada manual se retira y la Forma B se hace dentro de la plataforma. Los registros antiguos se muestran en solo lectura                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| `BaselineService::formComparison`                                      | Se generaliza a `EvaluationComparisonService` (cualquier par de intentos) y reutiliza los umbrales de `analytics.compare`                                                                                                                                                                                                                                                                                                                                                                                                                                                                           |

La migración es **reversible**: columnas nuevas con valor por defecto y tabla nueva. El `down()` las elimina sin tocar
los registros existentes.

## 4. Backend

| Pieza                                          | Responsabilidad                                                                                                             |
| ---------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| `App\Domain\Evaluation\EvaluationService`      | Crear el intento (forma, semilla, versión), guardar respuestas idempotentes, cerrar módulos, finalizar, abandonar           |
| `EvaluationScoringVerifier` (job)              | Ejecutar `rescore.cjs` con `Symfony\Process` (sin shell, con tiempo límite) y comparar                                      |
| `EvaluationComparisonService`                  | Comparar dos intentos por módulo: Δ, umbral √(ET₁² + ET₂²) y aviso de regresión a la media                                  |
| `EvaluationHistoryService`                     | Historial y series por módulo para los gráficos                                                                             |
| `SyncService` (existente)                      | Nuevos `item_type`: `evaluation_response` y `evaluation_finish`, con la misma idempotencia por `client_uuid`                |
| `BaselineService` (existente)                  | Mantiene el registro de la línea base. El prior (D1) sigue saliendo **solo** de la Forma A (D16: la Forma B nunca es prior) |
| `EvaluationController` + FormRequests + Policy | Rutas bajo `/evaluation`. Lo propio lo garantiza `OwnedResourcePolicy`                                                      |

Eventos: `EvaluationCompleted` → el motor adaptativo recalcula las **sugerencias de foco** (ver
`GENERAL_COGNITIVE_TRANSFER.md` §4). **Nunca** modifica el dominio, los niveles ni los indicadores de entrenamiento.

## 5. Frontend

| Pantalla            | Contenido                                                                                                                                                        |
| ------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Evaluación · Inicio | Aviso de validez, duración (90–120 min, pausable entre módulos), forma que toca, cuándo conviene repetirla, historial                                            |
| Aplicación          | Barra superior fija con módulo, progreso y temporizador. Ítem a pantalla completa en móvil y botones de respuesta en la zona del pulgar                          |
| Resultados          | Índice global con ET, barras por módulo con intervalo, aciertos por nivel, tipos de error y tiempos. Se muestra «diferencia no interpretable» cuando corresponda |
| Revisión            | Ítem por ítem, solo cuando el intento está cerrado. Reconstruido a partir de la semilla                                                                          |
| Comparar            | Dos intentos, Δ por módulo con umbral; gráfico de evolución por módulo (ancho adaptable)                                                                         |

Se reutilizan `components/ui/*`, `EChart.vue` y `chartTheme.ts`. Como alternativa más ligera para móvil se pueden
usar barras SVG propias (ECharts pesa unos 196 kB comprimido; ver `known-issues.md` #10).

## 6. Política de uso para no convertirlo en preparación

- Hay **dos formas** (A y B), y los generadores cambian con la semilla. Los ítems de banco se repiten cada dos
  evaluaciones. Por eso:
    - La Forma B se hace al día 90 (D16). Después se alternan A y B con **un mínimo recomendado de 90 días** (D20).
    - Cada intento guarda la **exposición previa** (cuántas veces se vio esa forma). El informe la muestra junto al
      efecto de práctica.
- Los ítems, las explicaciones y las estrategias del test **no se muestran fuera de la revisión** del propio intento.
  El tutor IA no recibe su contenido.
- El banco de entrenamiento pasa un **control de contaminación** (`GENERAL_COGNITIVE_TRANSFER.md` §5).

## 7. Pruebas necesarias

| Tipo       | Casos                                                                                                                           |
| ---------- | ------------------------------------------------------------------------------------------------------------------------------- |
| Vitest     | `bridge.ts` carga el motor y genera los 13 módulos; mismo ítem con la misma semilla; `store.ts` reanuda y no duplica            |
| Vitest     | Hashes de `engine/VERSION` iguales a los archivos                                                                               |
| Node       | Se ejecutan las 170 pruebas originales contra la copia de `engine/` (adaptando `_load.js`)                                      |
| Pest       | Crear intento, respuestas idempotentes por uuid, módulo cerrado rechaza envíos, propiedad (otro usuario → 403), finalizar, sync |
| Pest       | Verificación: coincide → `server_verified`; respuesta manipulada → `mismatch`; sin node → `client_scored`                       |
| Pest       | La evaluación **no** cambia `user_skill_states` ni `skill_events`; solo genera sugerencias de foco                              |
| Pest       | Migración reversible; el registro de la Forma A sigue visible                                                                   |
| Playwright | Evaluación rápida (subconjunto de módulos) en escritorio y Pixel 7; recarga a mitad; sin conexión a mitad y sincronización      |
| Playwright | Sin desplazamiento horizontal en ningún ítem a 320, 360, 390 y 412 px (incluidos los SVG 3D)                                    |

## 8. Riesgos

| Riesgo                                                                                                         | Mitigación                                                                                  |
| -------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| Los scripts clásicos dependen de `globalThis.CX` y del orden de carga                                          | `bridge.ts` importa en el orden de `index.html`; prueba de carga en Vitest                  |
| CSP y atributos `style` en los SVG generados                                                                   | Comprobación temprana; si hace falta, clases CSS o `style-src` con nonce                    |
| SVG 3D ilegibles en 320 px                                                                                     | `viewBox` escalable, ampliar con un toque y prueba visual en las capturas E2E               |
| Accesibilidad: los estímulos visuales no tienen equivalente textual sin revelar la respuesta (C4 del original) | Se documenta como limitación; navegación por teclado y foco visibles en todos los controles |
| Node no disponible en el servidor                                                                              | `client_scored` con aviso (D18)                                                             |
| iOS/Safari sin probar en el original (C2)                                                                      | Prueba E2E con WebKit (`devices['iPhone 14']`) y en un dispositivo real                     |

## 9. Decisiones pendientes

Se recogen numeradas en `UPDATED_IMPLEMENTATION_ROADMAP.md` §4 (D17–D28).

## Notas de implementación (1.2.0)

- Motor original 1.1.0 vendorizado en `resources/js/modules/cognitive-test/engine/` (41 ficheros con hash en
  `_meta`); `npm run cognitive-test:sync` lo copia desde el original sin modificarlo y `npm run cognitive-test:verify`
  falla si cualquier fichero difiere. El original no se ha tocado.
- Sin iframe: los scripts del motor se cargan como módulos de efecto lateral; la vista del ítem (`itemview.js`), el
  temporizador, el informe de revisión y el CSS son los originales (CSS limitado a `.cx-stage`).
- Persistencia: copia local en IndexedDB (`cognitive-x-evaluation`) en cada respuesta y estado en el servidor con
  debounce de 1,5 s; al abrir se reanuda la copia más avanzada. Sin conexión, el estado y la finalización van a la cola
  (`lib/offlineQueue.ts`) y se aplican al volver la red (probado en E2E). El service worker guarda la página de la
  evaluación en curso para poder reabrirla sin red.
- Importación (D19) desde la exportación JSON que el test original guarda en `localStorage`; hasta 20 MB.
- iOS/WebKit: el proyecto E2E `iphone14` usa Chromium salvo con `E2E_WEBKIT=1` (ver `known-issues.md`); queda
  pendiente probarlo en un iPhone real.
