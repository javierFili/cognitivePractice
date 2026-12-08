# COGNITIVE X — Arquitectura

Estado: vigente desde la Fase 0 (2026-12-04). Se actualiza al cerrar cada fase.

## 1. Visión técnica

Monolito modular Laravel 13 + Inertia 3 + Vue 3 (TypeScript) sobre MySQL 8. Un único proceso
PHP-FPM sirve la aplicación; un worker de colas (`queue:work` sobre la tabla `jobs`) ejecuta
tareas diferidas (IA, informes, recálculos) y el Scheduler (`schedule:run` vía cron) lanza tareas
periódicas. Sin Docker, sin Redis obligatorio, sin microservicios.

```
Navegador / PWA (Vue 3 + TS + Inertia, Service Worker, IndexedDB para cola offline)
        │  HTTPS (cookies de sesión, CSRF)                     │ fetch JSON (sync, tutor)
        ▼                                                      ▼
Nginx ──► PHP-FPM ──► Laravel 13
                       ├─ Http (Controllers finos, FormRequests, Policies, Middleware)
                       ├─ Domain/* (servicios de dominio por módulo, sin dependencias HTTP)
                       ├─ Models (Eloquent, persistencia compartida)
                       ├─ Jobs / Events / Listeners
                       └─ AI adapters (Anthropic SDK · OpenAI HTTP · DeepSeek HTTP · Null)
                                   │
                                   ▼
                                MySQL 8  (datos, sesiones, caché, colas, auditoría)
```

## 2. Entorno verificado (Fase 0)

| Componente            | Versión                                           | Compatibilidad                             |
| --------------------- | ------------------------------------------------- | ------------------------------------------ |
| PHP                   | 8.4.27 (pdo_mysql, intl, bcmath, gd, zip, sodium) | Laravel 13 requiere ≥ 8.3 ✔                |
| Laravel               | 13.45.0                                           | ✔                                          |
| Inertia (laravel/vue) | 3.x                                               | ✔ con Vue 3.5                              |
| Vue / TypeScript      | 3.5 / 5.x                                         | ✔                                          |
| Tailwind              | 4.3                                               | ✔                                          |
| Vite                  | vite-plus 1.8 (Vite 8 + Vitest 5.1 + oxlint)      | Vitest 5.1 requiere Node ≥ 22.18 ✔ (22.23) |
| Node / npm            | 22.23 / 10.9                                      | ✔                                          |
| MySQL                 | 8.0.46                                            | ✔                                          |
| Pest                  | 4.7 (PHPUnit 12.5)                                | ✔                                          |
| Composer              | 2.8                                               | ✔                                          |

Notas:

- El PHP local no tiene `pdo_sqlite`; las pruebas usan la base MySQL `cognitive_x_test`.
- La plantilla base es el starter kit oficial `laravel/vue-starter-kit` (rama main), que aporta
  Fortify (login, registro, reset, verificación, 2FA, passkeys), layout con sidebar y modo oscuro.
- Vitest no se instala aparte: viene incluido en vite-plus (`vp test`, API en `vite-plus/test`).

## 3. Módulos

Cada módulo vive en `app/Domain/<Módulo>` (servicios, contratos, DTOs, value objects). Los
controladores HTTP del módulo están en `app/Http/Controllers/<Módulo>` y solo orquestan:
validan (FormRequest), autorizan (Policy) y delegan en un servicio. Los modelos Eloquent están en
`app/Models` porque son la capa de persistencia compartida (y así conviven con factories estándar).

```
                 ┌──────────────┐
                 │   Identity   │ usuarios, perfil, ajustes, roles, invitaciones, dispositivos
                 └──────┬───────┘
        ┌───────────────┼──────────────────────────────┐
        ▼               ▼                              ▼
 ┌─────────────┐  ┌─────────────┐               ┌─────────────┐
 │   Content   │◄─┤  Exercise   │◄──────────────┤ Assessment  │
 │ dominios,   │  │  engine:    │  evaluadores  │ diagnóstico,│
 │ habilidades,│  │ tipos,      │               │ semanales,  │
 │ temas,      │  │ evaluadores,│               │ día 30/60/90│
 │ ejercicios  │  │ intentos    │               └──────┬──────┘
 └──────┬──────┘  └──────┬──────┘                      │
        │                ▼                             ▼
        │         ┌─────────────┐  eventos     ┌─────────────┐
        └────────►│  Training   │─────────────►│  Adaptive   │ dominio por habilidad,
                  │ sesiones    │ AttemptGraded│  engine     │ dificultad, repasos,
                  │ 5/10/15/30  │              │             │ decisiones registradas
                  └──────┬──────┘              └──────┬──────┘
                         ▼                            ▼
                  ┌─────────────┐              ┌─────────────┐
                  │LearningPlan │◄─────────────┤  Analytics  │ métricas, series, informes,
                  │ programa 90d│              │  / Export   │ exportaciones
                  │ versiones   │              └─────────────┘
                  └─────────────┘
 ┌─────────────┐  solo lectura de contexto autorizado;     ┌─────────────┐
 │  AI Coach   │  escribe únicamente en tablas ai_*  ───── │  Platform   │ PWA, sync offline,
 │ proveedores │  (nunca en intentos/estados/puntuaciones) │             │ auditoría, rachas
 └─────────────┘                                           └─────────────┘
```

| Módulo       | Namespace                 | Responsabilidad                                                                                                                                 | Escribe en                                                               |
| ------------ | ------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Identity     | `App\Domain\Identity`     | registro por invitación, perfil, ajustes, zona horaria, roles, sesiones/dispositivos, exportación y borrado de cuenta                           | users, user_profiles, user_settings, user_devices, invitations           |
| Content      | `App\Domain\Content`      | catálogo, importación validada del banco, versionado de ejercicios, publicación                                                                 | domains, skills, topics, exercises, exercise_versions/options/hints      |
| Exercise     | `App\Domain\Exercise`     | registro de tipos, evaluadores deterministas, presentación pública sin claves, registro inmutable de intentos                                   | exercise_attempts, attempt_feedback, attempt_events                      |
| Training     | `App\Domain\Training`     | composición y ciclo de vida de sesiones (iniciar, pausar, responder, terminar, reflexión)                                                       | daily_sessions, session_items                                            |
| LearningPlan | `App\Domain\LearningPlan` | programa de 90 días versionado, calendario, objetivos, reprogramación, adherencia                                                               | learning_programs, program_versions, program_days, learning_goals        |
| Adaptive     | `App\Domain\Adaptive`     | SkillMasteryCalculator, DifficultySelector, ExerciseRecommendationService, ReviewScheduler, ErrorPatternAnalyzer, LearningProgressService       | user_skill_states, skill_events, review_schedules, adaptive_decisions    |
| Assessment   | `App\Domain\Assessment`   | evaluaciones versionadas, condiciones de aplicación, resultados reproducibles, línea base externa                                               | assessments, assessment_*,                                               |
| AI           | `App\Domain\AI`           | AIProviderInterface y adaptadores, guardas de costo/uso, tutor, generación validada, informes narrativos                                        | ai_interactions, ai_usage_logs, ai_generated_content, ai_prompt_versions |
| Reporting    | `App\Domain\Reporting`    | informes semanales deterministas (`ProgressReportService`, comando `reports:weekly`), comparación con la semana anterior, narrativa IA opcional | progress_reports                                                         |
| Export       | `App\Domain\Export`       | exportación de datos personales (JSON completo, CSV de intentos) sin secretos                                                                   | — (solo lectura; auditoría vía Platform)                                 |
| Sync         | `App\Domain\Sync`         | sincronización offline idempotente por `client_uuid`                                                                                            | sync_events, user_devices                                                |
| Platform     | `App\Domain\Platform`     | auditoría (`AuditLogger`)                                                                                                                       | audit_logs                                                               |

Las métricas y series de progreso viven en `Adaptive\LearningProgressService`; las rachas en `Training\StreakService`.
Transversal HTTP: `App\Http\Middleware\SecurityHeaders` (CSP con nonce y cabeceras de seguridad).

## 4. Contratos principales entre módulos

```php
// Exercise engine
interface ExerciseEvaluator {
    public function supports(): array;                                 // tipos que evalúa
    public function evaluate(ExerciseVersion $v, array $response): EvaluationResult;
    public function validateDefinition(array $payload, array $answerKey, array $options): array; // errores
}
final class EvaluationResult { bool|null $isCorrect; float $score /*0..1*/; string $status /*graded|needs_review*/;
                               array $details; ?string $mistakeTag; string $evaluator /*clase@versión*/; }
EvaluatorRegistry::for(string $type): ExerciseEvaluator
ExercisePresenter::publicPayload(ExerciseVersion $v): array          // nunca incluye answer_key/is_correct
AttemptRecorder::record(User $u, RecordAttemptData $d): AttemptOutcome // idempotente por uuid, transaccional

// Eventos
AttemptGraded(ExerciseAttempt $attempt)   → Adaptive\Listeners\UpdateSkillState (síncrono, misma transacción lógica)
SessionCompleted(DailySession $session)  → ReviewScheduler, LearningPlan adherence, user_streaks
AssessmentCompleted(AssessmentAttempt $a)→ Adaptive (prior de estados), LearningPlan (objetivos)

// Adaptive
SkillMasteryCalculator::calculate(Collection $evidence, float $prior): MasteryEstimate
DifficultySelector::decide(UserSkillState $s, MasteryEstimate $m): AdaptiveDecisionData
ExerciseRecommendationService::buildQueue(User $u, SessionPlan $plan, string $seed): array<ExerciseVersion>
ReviewScheduler::scheduleAfterSession(DailySession $s): void
ErrorPatternAnalyzer::topPatterns(User $u, ?Skill $s, int $limit): array

// AI
interface AIProviderInterface {
    public function name(): string;
    public function complete(AIRequest $request): AIResponse;  // lanza AIProviderException
}
AICoachService::{explain, socratic, hint, analyzeErrors, recommend, chat}(User, ...): TutorReply
AIUsageGuard::assertCanUse(User $u): void                   // interruptor, límites diarios y presupuestos mensuales
GeneratedExerciseValidator::validate(array $definition): ValidationReport

// Platform
SyncService::apply(User $u, array $items, ?UserDevice $device): array // applied|duplicate|conflict|rejected

// Reporting / Export
ProgressReportService::generateWeekly(User $u, CarbonImmutable $weekStart, bool $withNarrative = true): ?ProgressReport
UserDataExporter::toArray(User $u): array; UserDataExporter::attemptRows(User $u): Generator
```

Reglas transversales:

- El usuario siempre se obtiene de `auth()`; todos los recursos personales se cargan mediante
  relaciones del usuario o con Policy explícita (`UserOwned` trait + `OwnedResourcePolicy`).
- Identificadores públicos = UUID (sesiones, intentos, programas, evaluaciones, interacciones IA).
- Los intentos no tienen ruta de edición ni de borrado para el usuario; solo se eliminan en el
  borrado completo de cuenta (cascada).
- La IA lee contexto mínimo y escribe solo en tablas `ai_*`. Cualquier efecto sobre el dominio
  (publicar un ejercicio) pasa por una acción humana autorizada.

## 5. Flujo principal de una sesión

1. `POST /train/sessions` (minutos 5/10/15/30, tipo). `SessionComposer` obtiene el día del
   programa, construye el plan de bloques (distribución diaria) y llama a
   `ExerciseRecommendationService` con semilla = uuid de la sesión (reproducible).
2. La sesión guarda `session_items` (ejercicio + versión exacta). El cliente recibe solo payloads
   públicos.
3. Cada respuesta: `POST /train/sessions/{uuid}/attempts` con `attempt_uuid` generado en el
   cliente. `AttemptRecorder` evalúa con el evaluador del tipo, guarda el intento inmutable y emite
   `AttemptGraded`. El cliente recibe corrección, explicación y solución.
4. `POST /train/sessions/{uuid}/complete` con reflexión opcional → métricas de tiempo, repasos,
   adherencia, racha.
5. Si se pierde la conexión: el cliente guarda las respuestas en IndexedDB con su uuid y las envía
   a `POST /sync` al reconectar; la corrección se muestra tras sincronizar.

## 6. Frontend

- `resources/js/pages/<módulo>/*.vue` (páginas Inertia), `components/exercises/<Tipo>Exercise.vue`
  (un componente por tipo, registrados en `exerciseRegistry.ts`), `components/charts/*` (ECharts
  vía vue-echarts con importación modular para reducir el bundle).
- Sin lógica adaptativa en Vue: el cliente muestra lo que decide el backend.
- Navegación (escritorio): Inicio · Mi programa · Entrenar · Evaluación Cognitiva · Mi progreso · Biblioteca ·
  Cuaderno · Informes · Tutor IA · Revisiones del entrenamiento (`resources/js/lib/navigation.ts`).
- Mobile-first: barra inferior Inicio · Entrenar · Evaluar · Progreso · Más (hoja con el resto), modo foco sin barra
  durante una sesión o la evaluación, barra de acciones fija con safe areas (`docs/MOBILE_FIRST_RESPONSIVE.md`).
- Evaluación Cognitiva: `resources/js/modules/cognitive-test/` (motor original vendorizado y verificado por hash,
  puente, almacenamiento local en IndexedDB) y `pages/evaluation/*`. Los ítems, el temporizador, el informe y el CSS
  son los del test original (CSS limitado a `.cx-stage`); la puntuación oficial la recalcula el servidor.
- Nivel 4: `components/exercises/{CaseStudy,Simulation,Diagram,SchedulePlan,OpenResponse}Exercise.vue`; los motores
  de simulación y planificación tienen un gemelo TypeScript (`lib/level4/`) para la vista previa, fijado por el fixture
  compartido con PHP. Los diagramas llegan como datos y se dibujan en Vue (el contenido nunca lleva SVG).
- PWA: `public/sw.js` versionado por build (`/sw.js?v=<build>`), aviso de actualización controlado
  (`lib/pwa.ts`), cola sin conexión (`lib/offlineQueue.ts`) e indicador global de pendientes.

## 7. Registro de decisiones (ADR resumido)

| #   | Decisión                                                                                      | Alternativas                             | Motivo                                                                                                               |
| --- | --------------------------------------------------------------------------------------------- | ---------------------------------------- | -------------------------------------------------------------------------------------------------------------------- |
| 001 | Starter kit oficial Vue (Fortify, Inertia 3, Tailwind 4)                                      | Breeze, montaje manual                   | Mantenido por Laravel, auth completa y probada (42 tests)                                                            |
| 002 | Modelos en `app/Models`, servicios en `app/Domain/<Módulo>`                                   | Módulos con modelos propios (nwidart)    | Sin dependencia extra; factories estándar; límites claros por namespace                                              |
| 003 | Pest 4 sobre PHPUnit 12                                                                       | PHPUnit puro                             | Requisito del proyecto                                                                                               |
| 004 | Vitest vía vite-plus                                                                          | Instalar vitest aparte                   | vite-plus ya fija Vitest 5.1; instalarlo aparte genera conflicto de peer deps                                        |
| 005 | Pruebas sobre MySQL (`cognitive_x_test`)                                                      | SQLite en memoria                        | PHP local sin pdo_sqlite; además prueba el motor real (FK, JSON, índices)                                            |
| 006 | Registro por invitación (`REGISTRATION_MODE=invite`)                                          | Abierto, cerrado                         | Requisito: no habilitar registro público sin configuración explícita                                                 |
| 007 | Banco de contenido en `database/content/*.json` importado con el mismo validador que la IA    | Seeders PHP con arrays                   | Un solo pipeline de validación; contenido revisable en git                                                           |
| 008 | Ejercicios versionados inmutables; intentos referencian `exercise_version_id`                 | Editar en sitio                          | Reproducibilidad de correcciones y del motor adaptativo                                                              |
| 009 | Sin ejecución de código del usuario en el servidor (v1)                                       | Sandbox (Docker/firejail)                | Seguridad y restricción NO Docker; los retos de programación usan huecos (cloze), trazado y depuración deterministas |
| 010 | Offline: respuestas en cola, corrección al sincronizar                                        | Enviar claves al cliente                 | Las claves de respuesta nunca salen del servidor antes de responder                                                  |
| 011 | Anthropic vía SDK oficial `anthropic-ai/sdk`; OpenAI y DeepSeek con adaptadores HTTP propios  | Un cliente "OpenAI-compatible" para todo | La spec exige un adaptador por proveedor; cada API tiene contrato distinto                                           |
| 012 | Colas en base de datos; caché y sesiones en base de datos                                     | Redis                                    | Sin Redis obligatorio; el cambio es solo de `.env`                                                                   |
| 013 | Gráficos con `echarts` + `vue-echarts` (import modular)                                       | ECharts a mano                           | Componente reactivo probado; ~importación por partes                                                                 |
| 014 | Informes imprimibles en HTML (imprimir → PDF desde el navegador) + JSON/CSV                   | dompdf                                   | Evita dependencia pesada; suficiente para uso personal                                                               |
| 015 | Evaluación Cognitiva integrada reutilizando el motor original sin iframe (vendorizado + hash) | iframe, reescritura en Vue               | Una sola fuente de verdad de ítems y puntuación; sin divergencias; el original no se modifica                        |
| 016 | La evaluación reutiliza `assessments`/`assessment_attempts`/`assessment_results`              | Tablas nuevas paralelas                  | Requisito: no duplicar tablas; historial y comparación comunes                                                       |
| 017 | Evaluadores del Nivel 4 deterministas; gemelos TS solo para vista previa                      | Corrección en el cliente                 | El servidor sigue siendo la única autoridad de la puntuación                                                         |
| 018 | Respuesta abierta con rúbrica + autoevaluación guiada, peso 0,5 en I1 (D25)                   | Corrección por IA                        | La IA nunca puntúa; la autoevaluación pesa menos que la evidencia objetiva                                           |
| 019 | Service worker versionado por build con actualización bajo demanda                            | `skipWaiting` automático, Workbox        | Nunca cambia de versión a mitad de una sesión; sin dependencias nuevas                                               |
