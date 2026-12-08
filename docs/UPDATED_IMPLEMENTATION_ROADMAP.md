# Hoja de ruta actualizada · v1.2.0

Fecha: 2026-12-08 · Estado: **aprobado e implementado en 1.2.0** (2026-12-08). Ver «Notas de implementación» al final.

Documentos de esta iteración:

- [COGNITIVE_TEST_INTEGRATION.md](COGNITIVE_TEST_INTEGRATION.md): el test original como módulo «Evaluación Cognitiva».
- [LEVEL_4_COGNITIVE_INTEGRATION.md](LEVEL_4_COGNITIVE_INTEGRATION.md): Nivel 4 — Integración Cognitiva Avanzada.
- [GENERAL_COGNITIVE_TRANSFER.md](GENERAL_COGNITIVE_TRANSFER.md): transferencia, separación evaluación/entrenamiento, contaminación.
- [MOBILE_FIRST_RESPONSIVE.md](MOBILE_FIRST_RESPONSIVE.md): mobile-first, PWA y accesibilidad.

## 1. Resumen de la auditoría

| #   | Hallazgo                                                                                                                                                                                             |
| --- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| H21 | El test está en `/home/javier/Desktop/javier/cognitiveX` y es una **aplicación independiente** (JS sin dependencias ni backend). La plataforma está en `cognitivePractice`                           |
| H22 | El núcleo del test (bancos, generadores, puntuación, motor, análisis) **no usa el DOM**, es **determinista por semilla** y se carga en Node: se puede reutilizar tal cual y verificar en el servidor |
| H23 | La Forma A del PDF es **un intento de este mismo test**. La plataforma lo trata como «instrumento externo», con introducción manual de la Forma B (`External.vue`)                                   |
| H24 | Las tablas `assessments` / `assessment_attempts` / `assessment_results` sirven para la evaluación. Las respuestas ítem a ítem necesitan una tabla propia para no mezclarse con el banco              |
| H25 | El motor v2 ya tiene retención (I6), transferencia (I7), detección de memorización y familias. Falta la dimensión de **formato**, el perfil T1–T5 y las sondas                                       |
| H26 | El 58 % del banco es de elección única o numérico; solo hay 16 respuestas abiertas; no hay simulaciones, diagramas ni casos multipaso con plan                                                       |
| H27 | Cada ejercicio tiene una sola habilidad: el Nivel 4 necesita habilidades secundarias con peso                                                                                                        |
| H28 | Posible **contaminación**: parte del contenido v1.1 (veraces/mentirosos, cambio de reglas) se parece a formatos del test. Hay que medirla                                                            |
| H29 | Móvil: Evaluaciones no está en la barra inferior; falta `viewport-fit=cover` (safe area de iOS); empezar a entrenar cuesta 4 toques; la E2E móvil solo prueba el Inicio                              |
| H30 | PWA: el SW no precarga el shell, su versión es fija (`cx-v1`) y se actualiza sin aviso. La cola offline idempotente ya existe y es la base de la sincronización de la evaluación                     |
| H31 | Con solo dos formas (A/B), repetir la evaluación expone a los mismos ítems de banco: hacen falta una política de frecuencia y el registro de la exposición                                           |
| H32 | `training.js` del test (planes de 30/60/90 días) duplicaría el programa de la plataforma: no se integra                                                                                              |

## 2. Fases

Cada fase deja la aplicación funcionando y con todas las pruebas en verde (Pest, Vitest, tipos, lint, build y E2E).

| Fase    | Contenido                                                                                                                                                                                                                                                                                           | Dependencias | Volumen    |
| ------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------ | ---------- |
| **7.0** | **Línea base móvil**: matriz de dispositivos en Playwright, `expectNoHorizontalOverflow` en todas las páginas y tipos de ejercicio, axe; corregir lo que salga. `viewport-fit=cover`                                                                                                                | —            | Medio      |
| **7.1** | **Mobile-first**: barra inferior nueva y hoja «Más», Inicio con inicio en 2 toques (5/10/15/30), barra de acción fija, sesión a pantalla completa, hojas inferiores, gráficos adaptados, accesibilidad                                                                                              | 7.0          | Medio–alto |
| **7.2** | **PWA**: versión por compilación, precarga del shell, actualización controlada, manifest ampliado, meta de iOS, indicador de pendientes, `storage.persist()`                                                                                                                                        | 7.1          | Bajo–medio |
| **7.3** | **Evaluación Cognitiva**: copia versionada del motor, `bridge.ts`, componentes Vue, migración (columnas + `evaluation_responses`), servicios y rutas, reanudación, sync offline, verificación con Node, resultados, historial y comparación, migración de la Forma A, retirada de la entrada manual | 7.2          | **Alto**   |
| **7.4** | **Separación y foco**: `EvaluationFocusService` (sugerencias de foco auditables), control de contaminación (comando + CI), política de frecuencia y exposición                                                                                                                                      | 7.3          | Medio      |
| **7.5** | **Transferencia**: `exercises.format` (+ mapeo del banco actual), `TransferProfileCalculator` T1–T5, `transfer_probes`, regla A8, puertas ampliadas, `adaptive-v2.1`, vistas en Progreso                                                                                                            | 7.4          | Medio–alto |
| **7.6** | **Esquema de ejercicio ampliado**: `exercise_skills`, `rationale`, rúbrica estructurada, `quality`, `exercise_item_stats`; validador e importador                                                                                                                                                   | 7.5          | Medio      |
| **7.7** | **Nivel 4**: tipos `case_study`, `simulation`, `diagram`, `schedule_plan` y la respuesta abierta con rúbrica (evaluadores y componentes); regla de acceso; reparto de evidencia; bloque L4 en la sesión                                                                                             | 7.6          | Alto       |
| **7.8** | **Contenido L4**: ~96 ejercicios + 4 simulaciones + 2 generadores de diagramas, lecciones de método por área, revisión por muestreo                                                                                                                                                                 | 7.7          | **Alto**   |
| **7.9** | **Cierre**: documentación (ver §3), CHANGELOG 1.2.0, informe de pruebas, lista de comprobación en dispositivo real                                                                                                                                                                                  | todas        | Bajo       |

Orden razonado: primero el móvil, porque es la prioridad y su red de pruebas protege todo lo demás. Después la
evaluación, que no depende del resto. Por último, transferencia → esquema → Nivel 4, porque el Nivel 4 necesita el
formato, las secundarias y las rúbricas.

## 3. Documentación existente que se actualizará (sin duplicar)

| Documento                                             | Cambio                                                                                 |
| ----------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `ARCHITECTURE.md`                                     | Módulo `Evaluation`, motor del test en el cliente y verificación con Node, ADR 015–018 |
| `DATABASE_SCHEMA.md`                                  | Columnas y tablas nuevas (sección v1.2)                                                |
| `ADAPTIVE_ENGINE.md` / `docs/ADAPTIVE_ENGINE_SPEC.md` | `adaptive-v2.1`: T1–T5, A8, sondas, Nivel 4, foco de evaluación                        |
| `docs/ASSESSMENT_STRATEGY.md`                         | §2 bis: la Forma B se hace en la plataforma; política de frecuencia y exposición       |
| `CONTENT_GUIDELINES.md`                               | Formato, secundarias, rúbricas, rationale, calidad, control de contaminación           |
| `TESTING.md`                                          | Matriz de dispositivos, overflow, axe, offline, pruebas del motor del test             |
| `DEPLOYMENT_UBUNTU_NGINX.md`                          | `node` en tiempo de ejecución (si D18 = sí); cabeceras del SW                          |
| `known-issues.md`                                     | #6 (offline) y #10 (ECharts) actualizados; limitaciones de la evaluación               |
| `ROADMAP.md`, `CHANGELOG.md`                          | v1.2.0                                                                                 |

## 4. Decisiones pendientes (continúan la numeración D1–D16)

| #   | Decisión                                                | Recomendación                                                                                                                           |
| --- | ------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| D17 | Cómo reutilizar el motor del test                       | **Copia versionada** en `resources/js/modules/cognitive-test/engine/` con hashes y script de sincronización. El original queda intacto  |
| D18 | Verificación de la puntuación en el servidor            | **Sí**, con `node` instalado en el servidor (sin `node_modules`). Sin node, `client_scored` con aviso                                   |
| D19 | Datos de la Forma A                                     | ¿Tienes la **exportación JSON** del test? Si la tienes, se importa completa; si no, se conserva el registro del PDF como `imported_pdf` |
| D20 | Frecuencia de la evaluación                             | Forma B al día 90 (D16); después, alternar A/B con **≥ 90 días** entre intentos; mostrar la exposición previa                           |
| D21 | Módulo de creatividad                                   | Incluirlo, **fuera del índice** como en el original, con sus resultados solo descriptivos                                               |
| D22 | Página de entrada manual de la Forma B (`External.vue`) | Retirarla; los registros antiguos en solo lectura                                                                                       |
| D23 | Acceso al Nivel 4                                       | Principal en nivel 3 (L80 ≥ 0,55) y secundarias en nivel ≥ 2 (`LEVEL_4…` §3)                                                            |
| D24 | Renderizador espacial para el entrenamiento             | **Reutilizar `render/svg.js` como biblioteca**, con tareas distintas a las del test y el control de contaminación                       |
| D25 | Respuestas abiertas                                     | Rúbrica determinista + autoevaluación guiada; IA solo como sugerencia; peso 0,5 en I1 y cuentan para T4                                 |
| D26 | Barra inferior                                          | Inicio · Entrenar · Evaluar · Progreso · Más                                                                                            |
| D27 | Volumen inicial del Nivel 4                             | ~96 ejercicios escritos + 4 simulaciones + 2 generadores, con revisión por muestreo                                                     |
| D28 | Evaluación sin conexión                                 | **Sí**: completar offline una evaluación ya iniciada, con sincronización idempotente                                                    |

### Respuestas del propietario (2026-12-08)

| #                      | Resultado                                                                                                                                                                                                                |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| D18                    | **Sí.** El servidor tiene `node`. Hace falta en **tiempo de ejecución** solo para la verificación (el binario, sin `node_modules`); `npm run build` no lo sustituye. Si falta, el intento queda `client_scored`          |
| D19                    | **Importar.** Los datos están en el `localStorage` del navegador donde se hizo el test: se exportan desde el test original (Dashboard → «Exportar JSON») y se suben en la plataforma (pantalla de importación + comando) |
| D20                    | **Sí**                                                                                                                                                                                                                   |
| D23                    | **Sí**                                                                                                                                                                                                                   |
| D24                    | **Sí**                                                                                                                                                                                                                   |
| D17, D21, D22, D25–D28 | **Recomendación aplicada** (confirmado por el propietario)                                                                                                                                                               |

## 5. Riesgos principales

| Riesgo                                                  | Impacto               | Mitigación                                                                                |
| ------------------------------------------------------- | --------------------- | ----------------------------------------------------------------------------------------- |
| Volumen de contenido L4 (redactar y revisar)            | Alto                  | Volumen acotado, simulaciones parametrizables, revisión por muestreo (D5)                 |
| Integración de scripts clásicos en Vite y CSP           | Medio                 | Prueba de concepto al inicio de 7.3 (cargar el motor y renderizar 1 ítem de cada módulo)  |
| Divergencia entre la copia del motor y el original      | Medio                 | Hashes + prueba + script de sincronización                                                |
| Regresiones al refactorizar la sesión para móvil        | Medio                 | Fase 7.0 primero: red E2E por dispositivo                                                 |
| Confundir la mejora en la evaluación con mejora general | Alto (interpretación) | Avisos de validez, exposición, umbrales, series separadas y foco sin efecto en el dominio |
| iOS sin un dispositivo de prueba                        | Medio                 | WebKit en Playwright y una lista manual si consigues un iPhone                            |

## 6. Qué no se hace

- Nada de Docker, microservicios, Redis obligatorio ni servicios externos nuevos. `node` en el servidor solo como
  binario para la verificación (D18).
- No se modifica ni se borra el test original.
- No se meten los ítems del test en el banco de entrenamiento.
- No se presenta ningún resultado como CI, percentil, diagnóstico ni medida de inteligencia general.
- No se inician sesiones de entrenamiento sin conexión (ADR-010).

## Notas de implementación (1.2.0)

Decisiones aplicadas: D17–D28 según las recomendaciones aprobadas (D18: Node solo para compilar; D19: importación
desde la exportación JSON de `localStorage`). Resumen de lo entregado en `CHANGELOG.md` [1.2.0]; desviaciones y
pendientes en `known-issues.md` §v1.2.0.
