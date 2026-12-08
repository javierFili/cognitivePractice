# COGNITIVE X — Esquema de base de datos

MySQL 8, `utf8mb4_unicode_ci`, InnoDB. Todas las FK con índice. Convenciones:

- `id` BIGINT autoincremental interno; `uuid` CHAR(36) único cuando el recurso se expone por URL o se crea en el cliente.
- Tablas de datos personales tienen `user_id` con FK `cascadeOnDelete` (borrado de cuenta = borrado de datos).
- Registros históricos inmutables (`exercise_attempts`, `attempt_events`, `skill_events`, `adaptive_decisions`,
  `ai_usage_logs`, `audit_logs`, `sync_events`) solo tienen `created_at`; no hay rutas de edición.
- Soft deletes solo en `exercises` (retirar del banco sin romper el historial).

## Diagrama de relaciones

```mermaid
erDiagram
  users ||--|| user_profiles : tiene
  users ||--|| user_settings : tiene
  users ||--o{ user_devices : usa
  users ||--o{ invitations : emite
  users ||--o{ learning_programs : sigue
  learning_programs ||--o{ program_versions : versiona
  program_versions ||--o{ program_days : planifica
  learning_programs ||--o{ learning_goals : define
  users ||--o{ daily_sessions : realiza
  program_days ||--o{ daily_sessions : cumple
  daily_sessions ||--o{ session_items : contiene
  domains ||--o{ skills : agrupa
  skills ||--o{ topics : agrupa
  topics ||--o{ exercises : contiene
  exercises ||--o{ exercise_versions : versiona
  exercise_versions ||--o{ exercise_options : ofrece
  exercise_versions ||--o{ exercise_hints : ofrece
  users ||--o{ exercise_attempts : responde
  exercise_versions ||--o{ exercise_attempts : evaluada_en
  daily_sessions ||--o{ exercise_attempts : agrupa
  exercise_attempts ||--o{ attempt_feedback : recibe
  exercise_attempts ||--o{ attempt_events : registra
  users ||--o{ user_skill_states : estima
  skills ||--o{ user_skill_states : mide
  users ||--o{ skill_events : acumula
  users ||--o{ review_schedules : programa
  users ||--o{ adaptive_decisions : explica
  assessments ||--o{ assessment_sections : divide
  assessment_sections ||--o{ assessment_items : contiene
  users ||--o{ assessment_attempts : presenta
  assessment_attempts ||--o{ assessment_results : produce
  assessment_attempts ||--o{ exercise_attempts : incluye
  users ||--o{ ai_interactions : consulta
  ai_interactions ||--o{ ai_usage_logs : mide
  ai_prompt_versions ||--o{ ai_interactions : usa
  ai_interactions ||--o{ ai_generated_content : genera
  users ||--o{ progress_reports : recibe
  users ||--|| user_streaks : lleva
  users ||--o{ sync_events : sincroniza
  users ||--o{ audit_logs : audita
```

## Identidad

| Tabla         | Columnas clave                                                                                                                                                                         | Restricciones / índices          |
| ------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------- |
| users         | id, uuid, name, email, password, role (`owner`/`admin`/`learner`), email_verified_at, 2FA (Fortify), remember_token, timestamps                                                        | uuid único, email único          |
| user_profiles | user_id, primary_language, english_level, professional_interest, current_technologies (json), technical_goal, future_interests (json), learning_preferences (json), notes              | user_id único                    |
| user_settings | user_id, timezone, locale, default_session_minutes, daily_goal_minutes, training_weekdays (json ISO 1–7), ai_enabled, ai_language (`es`/`en`), guided_mode, show_timer, reduced_motion | user_id único                    |
| user_devices  | id, uuid, user_id, device_key_hash, label, user_agent, last_ip_hash, last_seen_at, revoked_at                                                                                          | (user_id, device_key_hash) único |
| invitations   | id, email, token_hash, role, invited_by, expires_at, accepted_at, accepted_user_id                                                                                                     | token_hash único, índice email   |
| sessions      | estándar Laravel (driver database): permite listar y cerrar sesiones activas                                                                                                           | índice user_id                   |

## Planificación

| Tabla             | Columnas clave                                                                                                                                                                                                                                                                                 | Restricciones                                               |
| ----------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------- |
| learning_programs | id, uuid, user_id, name, status (`active`/`paused`/`completed`/`archived`), starts_on, length_days (90), current_version_id                                                                                                                                                                    | uuid único; índice (user_id, status)                        |
| program_versions  | id, learning_program_id, version, strategy (json: fases, distribución diaria, días de entrenamiento), reason, effective_from_day, algorithm_version, created_at                                                                                                                                | (program, version) único                                    |
| program_days      | id, program_version_id, day_number, scheduled_on, phase (1–3), day_type (`training`/`rest`/`assessment`), focus (json), planned_minutes, status (`planned`/`completed`/`partial`/`missed`/`rescheduled`), rescheduled_to                                                                       | (version, day_number) único; índice scheduled_on            |
| learning_goals    | id, user_id, learning_program_id, skill_id?, scope (`weekly`/`skill`/`program`), week_number?, title, metric (`minutes`/`sessions`/`accuracy`/`mastery`), target_value, current_value, status, due_on                                                                                          | índice (user_id, scope, status)                             |
| daily_sessions    | id, uuid, user_id, program_day_id?, kind (`main`/`short`/`review`/`free`/`assessment`), planned_minutes (5/10/15/30), status (`in_progress`/`completed`/`abandoned`), plan (json bloques), seed, started_at, ended_at, active_seconds, pause_seconds, paused_at, reflection, algorithm_version | uuid único; índice (user_id, status), (user_id, started_at) |
| session_items     | id, daily_session_id, position, block, exercise_id, exercise_version_id, reason (`review`/`weak_skill`/`phase_topic`/`transfer`/`challenge`), status (`pending`/`answered`/`skipped`)                                                                                                          | (session, position) único                                   |

## Contenido

| Tabla             | Columnas clave                                                                                                                                                                                                                                                                                                                     | Restricciones                                                                 |
| ----------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- |
| domains           | id, code, name, description, sort                                                                                                                                                                                                                                                                                                  | code único                                                                    |
| skills            | id, domain_id, code, name, description, baseline_key, sort                                                                                                                                                                                                                                                                         | code único                                                                    |
| topics            | id, skill_id, code, name, description, phase (1–3), sort                                                                                                                                                                                                                                                                           | code único; índice (skill_id, phase)                                          |
| exercises         | id, uuid, code, topic_id, skill_id, type, difficulty (1–5), status (`draft`/`in_review`/`published`/`retired`), validation_status (`unvalidated`/`auto_validated`/`human_reviewed`/`rejected`), source (`seed`/`procedural`/`ai`/`human`), estimated_seconds, tags (json), current_version_id, created_by?, timestamps, deleted_at | uuid y code únicos; índice (skill_id, status, difficulty), (topic_id, status) |
| exercise_versions | id, exercise_id, version, learning_objective, instructions, prompt, payload (json público), answer_key (json privado), explanation, solution_steps (json), common_mistakes (json), content_hash, change_note, created_at                                                                                                           | (exercise, version) único; índice content_hash                                |
| exercise_options  | id, exercise_version_id, option_key, label, is_correct, mistake_tag, feedback, position                                                                                                                                                                                                                                            | (version, option_key) único                                                   |
| exercise_hints    | id, exercise_version_id, level, content                                                                                                                                                                                                                                                                                            | (version, level) único                                                        |

## Intentos

| Tabla             | Columnas clave                                                                                                                                                                                                                                                                                                                                                                                                                                       | Restricciones                                                                                                                    |
| ----------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| exercise_attempts | id, uuid (cliente), user_id, exercise_id, exercise_version_id, daily_session_id?, session_item_id?, assessment_attempt_id?, mode (`practice`/`guided`/`review`/`assessment`), response (json), response_hash, is_correct (null si pendiente), score (0–1), evaluation_status (`graded`/`needs_review`), evaluator, mistake_tag, hints_used, difficulty, response_ms, active_ms, shown_at, submitted_at, source (`online`/`offline_sync`), created_at | uuid único; (session_item_id) único cuando no nulo; índices (user_id, created_at), (user_id, exercise_id), (user_id, is_correct) |
| attempt_feedback  | id, exercise_attempt_id, kind (`evaluator`/`rubric`/`ai`/`reflection`), content (json), created_at                                                                                                                                                                                                                                                                                                                                                   | índice attempt                                                                                                                   |
| attempt_events    | id, user_id, daily_session_id?, exercise_attempt_id?, session_item_id?, type (`shown`/`hint`/`pause`/`resume`/`submit`/`blur`/`focus`), payload (json), client_seq, occurred_at, created_at                                                                                                                                                                                                                                                          | índice (daily_session_id, occurred_at)                                                                                           |

## Adaptación

| Tabla              | Columnas clave                                                                                                                                                                                                                                   | Restricciones                                      |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------- |
| user_skill_states  | id, user_id, skill_id, mastery (0–1), prior (0–1), evidence_count, sessions_count, recommended_difficulty (1–5), band (`reinforce`/`vary`/`consolidate`/`advance`), accuracy_recent, hint_rate, last_practiced_at, algorithm_version, updated_at | (user, skill) único                                |
| skill_events       | id, user_id, skill_id, exercise_attempt_id?, type (`attempt`/`baseline`/`assessment`), mastery_before, mastery_after, created_at                                                                                                                 | índice (user, skill, created_at)                   |
| review_schedules   | id, user_id, topic_id, skill_id, due_on, interval_days, ease, repetitions, last_quality, status (`pending`/`done`), last_reviewed_at                                                                                                             | (user, topic) único; índice (user, due_on, status) |
| adaptive_decisions | id, user_id, skill_id?, daily_session_id?, decision_type (`difficulty`/`band`/`queue`), rule, state_before (json), evidence (json), recommendation (json), state_after (json), algorithm_version, created_at                                     | índice (user, created_at)                          |

## Evaluación

| Tabla               | Columnas clave                                                                                                                                                                     | Restricciones                         |
| ------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------- |
| assessments         | id, code, version, kind (`diagnostic`/`weekly`/`day30`/`day60`/`day90`/`external_baseline`), title, description, criteria (json), time_limit_minutes, status                       | (code, version) único                 |
| assessment_sections | id, assessment_id, skill_id?, title, position, scoring (json)                                                                                                                      | (assessment, position) único          |
| assessment_items    | id, assessment_section_id, exercise_version_id, position, weight                                                                                                                   | (section, position) único             |
| assessment_attempts | id, uuid, user_id, assessment_id, status (`in_progress`/`completed`/`abandoned`), conditions (json: interrupciones, ayudas externas, dispositivo, notas), started_at, completed_at | uuid único; índice (user, assessment) |
| assessment_results  | id, assessment_attempt_id, assessment_section_id?, skill_id?, raw_score, max_score, normalized (0–100), details (json)                                                             | (attempt, section) único              |

## Personalización v2 (migración `2026_12_05_000100_personalization_v2`)

| Tabla / columnas                                                                                                    | Contenido                                                                                                                        |
| ------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| exercises + `family_code`, `context`                                                                                | familia de ítems isomorfos y contexto (`abstract`/`everyday`/`programming`); `status` admite `practice` (IA sin revisar, peso 0) |
| exercise_options + `error_category`                                                                                 | categoría del error del distractor (oculta al cliente)                                                                           |
| error_taxonomy                                                                                                      | mistake_tag → categoría                                                                                                          |
| exercise_attempts + `error_category`, `error_source`, `self_explanation`, `notes_used`, `item_mode`                 | clasificación automática, explicación del usuario, uso del cuaderno, modo guiado/independiente; los intentos siguen inmutables   |
| attempt_feedback kind `self_classification`, `classification`                                                       | autoclasificación de la reflexión y conflicto contenido/comportamiento                                                           |
| user_skill_states + `state`, `level`, `level_changed_at`, `memorization_flag`, `indicators` (json), `calibrated_at` | estado v2 por habilidad                                                                                                          |
| user_topic_states                                                                                                   | estado, dominio y etapa de verificación (7/21/45 días) por tema                                                                  |
| lessons, lesson_views                                                                                               | micro-lección por tema y lecturas del usuario                                                                                    |
| notebook_entries                                                                                                    | cuaderno privado (uuid, título, texto, tema/ejercicio opcional)                                                                  |
| session_items + `lesson_id`, `item_mode`, `ask_explanation`                                                         | composición de M2                                                                                                                |
| user_settings + `no_help_mode`                                                                                      | modo sin ayuda                                                                                                                   |
| assessments + `user_id`                                                                                             | formas personales (`weekly`, `day30/60/90`, `external_followup`); `results.details` guarda θ, error típico e ítems calibrados    |

## Evaluación Cognitiva y Nivel 4 v1.2 (migración `2026_12_08_000100_cognitive_evaluation_v12`)

Reversible (`down()` probado). No duplica tablas: la Evaluación Cognitiva reutiliza `assessments` / `assessment_attempts` / `assessment_results`.

| Tabla / columnas                                                                                                                                                       | Contenido                                                                                                                                                                   |
| ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| assessment_attempts + `form`, `engine_version`, `source`, `scoring_status`, `global_index`, `global_index_se`, `engine_state`, `external_session_id`, `state_saved_at` | intento de la Evaluación Cognitiva (motor original 1.1.0, `source` = `platform`/`import`); el estado se guarda para reanudar                                                |
| assessment_results.`normalized` nullable                                                                                                                               | módulos sin puntuación normalizada (p. ej. creatividad sin puntuar)                                                                                                         |
| evaluation_responses                                                                                                                                                   | una fila por ítem respondido (módulo, paso, referencia del ítem, nivel, respuesta, acierto/parcial, omitido, tiempo agotado, tipo de error, `source` online/offline/import) |
| exercises + `format`, `quality`                                                                                                                                        | formato de la tarea (17 valores, inferido para el contenido anterior) y metadatos de calidad                                                                                |
| exercise_versions + `rationale`                                                                                                                                        | por qué el ejercicio integra sus habilidades (obligatorio en fase 4)                                                                                                        |
| exercise_skills                                                                                                                                                        | habilidades secundarias con peso 0,1–0,6 (evidencia secundaria, solo cuenta en I1)                                                                                          |
| exercise_item_stats                                                                                                                                                    | estadísticas empíricas diarias por ejercicio (`content:item-stats`)                                                                                                         |
| exercise_attempts + `explanation_score`                                                                                                                                | rúbrica 0–2 de la explicación (o de la respuesta abierta) → T4                                                                                                              |
| transfer_probes                                                                                                                                                        | sondas de transferencia programadas (formato origen → destino, estado, intento que la resolvió)                                                                             |

## IA

| Tabla                | Columnas clave                                                                                                                                                                                                                                                                      | Restricciones                                              |
| -------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------- |
| ai_prompt_versions   | id, key, version, system_prompt, template, is_active, created_at                                                                                                                                                                                                                    | (key, version) único                                       |
| ai_interactions      | id, uuid, user_id, thread_uuid, kind, exercise_id?, exercise_attempt_id?, ai_prompt_version_id?, language, request_summary, response_text, status (`ok`/`error`/`limited`/`rejected`/`disabled`), validation (json), created_at                                                     | uuid único; índice (user, thread_uuid), (user, created_at) |
| ai_usage_logs        | id, user_id?, ai_interaction_id?, provider, model, kind, input_tokens, output_tokens, cost_usd (decimal 12,6), latency_ms, status, error_code, created_at                                                                                                                           | índice (user, created_at), (created_at)                    |
| ai_generated_content | id, uuid, requested_by, ai_interaction_id?, content_type (`exercise`), topic_id?, payload (json), validation_status (`pending`/`failed`/`needs_review`/`approved`/`rejected`/`published`), validation_report (json), reviewed_by?, reviewed_at, review_note, published_exercise_id? | uuid único; índice validation_status                       |

## Plataforma

| Tabla            | Columnas clave                                                                                                                                  | Restricciones                           |
| ---------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------- |
| notifications    | estándar Laravel                                                                                                                                | —                                       |
| user_streaks     | user_id, current_days, longest_days, last_active_on                                                                                             | user_id único                           |
| audit_logs       | id, user_id?, action, subject_type, subject_id, metadata (json, sin secretos), ip_hash, created_at                                              | índice (user, created_at), action       |
| sync_events      | id, user_id, device_id?, client_uuid, item_type, payload_hash, status (`applied`/`duplicate`/`conflict`/`rejected`), result (json), received_at | (user, client_uuid) único               |
| progress_reports | id, uuid, user_id, period_type (`weekly`/`monthly`/`custom`), period_start, period_end, data (json), narrative, ai_interaction_id?, created_at  | (user, period_type, period_start) único |

## Transacciones críticas

- Registro de intento + feedback + actualización de estado de habilidad + skill_event + decisión adaptativa.
- Creación de programa (programa + versión + 90 días + objetivos).
- Nueva versión de programa (versión + días desde el día efectivo).
- Publicación de contenido IA (ejercicio + versión + opciones + pistas + estado del borrador).
- Sincronización: cada elemento en su propia transacción (un fallo no bloquea el resto del lote).
- Borrado de cuenta (cascada FK + auditoría anonimizada).
