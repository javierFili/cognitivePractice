# COGNITIVE X — Estrategia de pruebas

Regla: ninguna funcionalidad se considera terminada sin pruebas. No se avanza de fase con pruebas en rojo.

## Capas

| Capa                 | Herramienta                                  | Ubicación                   | Qué cubre                                                                                                                                                                                                                                                                                                                                                                                                             |
| -------------------- | -------------------------------------------- | --------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Unitarias backend    | Pest 4                                       | `tests/Unit`                | evaluadores (cada tipo, casos límite), SkillMasteryCalculator, DifficultySelector, ReviewScheduler, SeededRandom, validadores de contenido, cálculo de costos IA, adaptadores IA (contratos con `Http::fake`)                                                                                                                                                                                                         |
| Funcionales backend  | Pest 4 + MySQL                               | `tests/Feature`             | auth e invitaciones, autorización y aislamiento multiusuario, sesiones de entrenamiento, registro idempotente de intentos, sincronización offline, programa de 90 días, evaluaciones, límites y costos de IA, exportación y borrado de cuenta, analítica                                                                                                                                                              |
| Componentes frontend | Vitest (vite-plus) + @vue/test-utils + jsdom | `resources/js/**/*.test.ts` | componentes de ejercicio (emiten la respuesta con el contrato correcto), cola offline, utilidades de formato, temporizador de sesión                                                                                                                                                                                                                                                                                  |
| End-to-end           | Playwright (Chromium; WebKit opcional)       | `tests/e2e`                 | inicio de sesión y errores en español, todas las páginas principales sin errores de consola ni violaciones CSP, cabeceras de seguridad, manifest/SW, sesión de entrenamiento (responder/saltar, pausa, respuesta sin conexión y sincronización, abandonar), exportación JSON, Evaluación Cognitiva completa (revisión, recarga, finalizar sin conexión y sincronizar), matriz responsive sin desbordamiento y con axe |

## Comandos

```bash
./vendor/bin/pest                 # backend (usa la base cognitive_x_test)
./vendor/bin/pest --coverage      # requiere xdebug/pcov
npm test                          # frontend (Vitest)
npm run build && npm run test:e2e # E2E: base cognitive_x_e2e recreada en cada ejecución
npm run types:check               # vue-tsc
npm run cognitive-test:verify     # hashes del motor original vendorizado (41 ficheros, v1.1.0)
php artisan content:validate      # catálogo, banco, lecciones y taxonomía sin escribir
php artisan content:contamination-check --strict  # 0 ítems bloqueantes frente a la evaluación
./vendor/bin/pint --test          # estilo PHP
```

## E2E (Playwright)

- `playwright.config.ts` levanta `php -S` dentro de `public/` con variables que apuntan a la base
  `cognitive_x_e2e` (`E2E_DB_DATABASE` para cambiarla), correo `array` e IA desactivada.
- `tests/e2e/global-setup.ts` ejecuta `migrate:fresh --seed` (banco real) y crea un único aprendiz verificado.
- El proyecto `setup` inicia sesión una sola vez y guarda el estado (la ruta de login está limitada a 5/min).
- Requiere `npm run build` y que no esté corriendo `vite` (`public/hot` ausente). Navegador: `npx playwright install chromium`.
- Matriz responsive (`tests/e2e/responsive.spec.ts`): proyectos `mobile` (Pixel 7), `w360`, `w320`, `iphone14`,
  `ipad-mini` y `desktop-wide`. Cada página principal se comprueba sin desbordamiento horizontal (el ayudante indica
  qué elementos se salen); axe (WCAG 2.1 A/AA, impacto grave o crítico) corre en `mobile`, `ipad-mini` y
  `desktop-wide`. `E2E_WEBKIT=1` ejecuta `iphone14` en WebKit real (requiere `sudo npx playwright install-deps webkit`).
- Ejemplo: `npx playwright test --project=setup --project=w320 tests/e2e/responsive.spec.ts`.

## Datos de prueba

- Las pruebas crean sus datos con factories; el banco de contenido se importa con `ContentImporter` en las
  pruebas que lo necesitan (mismo código que producción).
- Nunca se usan datos simulados en la base de desarrollo/producción: los seeders solo cargan catálogo,
  banco de ejercicios validado, evaluaciones y prompts.
- La IA en pruebas usa `FakeAIProvider` o `Http::fake`; ninguna prueba llama a un proveedor real.

## Casos críticos obligatorios

- Un usuario no puede ver ni responder sesiones, intentos, programas, evaluaciones ni interacciones de otro (404).
- El payload enviado al cliente nunca contiene `answer_key` ni `is_correct` antes de responder.
- Reenviar el mismo `attempt_uuid` no duplica el intento; reenviarlo con otra respuesta produce conflicto y no altera la calificación.
- Ningún cambio de dificultad con una sola respuesta.
- Al superar el límite diario o el presupuesto, la IA no se llama y se registra `limited`.
- Registro público deshabilitado en modo invitación.
- Motor v2 (`tests/Unit/Engine/AdaptiveV2Test.php`): 4/4 aciertos no avanza; sin retención no se abre nivel;
  memorización bloquea; dominado → recuperar; error dominante → ejercicios dirigidos; bajada solo con evidencia en
  ≥ 2 sesiones; cuantiles Beta.
- Personalización (`tests/Feature/Engine/PersonalizationV2Test.php`): prior de lectura de código, clasificación de
  errores, escalera de ayuda y modo sin ayuda, autoclasificación sin tocar el intento, cuaderno privado (404),
  generador determinista y válido, Forma B aparte, `adaptive:replay` sin escritura.
- Evaluación Cognitiva (`tests/Feature/Evaluation/CognitiveEvaluationTest.php`, `tests/e2e/evaluation.spec.ts`,
  `resources/js/modules/cognitive-test/bridge.test.ts`): el motor vendorizado coincide con el original por hash,
  reanudación, cola sin conexión, importación, aislamiento entre usuarios; nunca se muestra como CI ni diagnóstico.
- Transferencia y Nivel 4 (`tests/Unit/Engine/TransferV21Test.php`, `tests/Feature/Engine/TransferAndLevel4Test.php`):
  T1–T5 y brechas, puertas de formato y explicación, A8 antes de A5, evidencia secundaria solo en I1, sondas (1 por
  sesión, nunca en 5 min), regla de acceso D23; sin datos de formato v2.1 se comporta igual que v2.
- Tipos del Nivel 4 (`tests/Unit/Exercise/Level4EvaluatorsTest.php`, `resources/js/lib/level4/level4.test.ts`):
  definición válida y respuesta canónica con 1,0, crédito parcial, objetivos inalcanzables o triviales rechazados, y
  paridad PHP ↔ TypeScript de los motores con el fixture compartido `tests/Fixtures/level4-cases.json`.
