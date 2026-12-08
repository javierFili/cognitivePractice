# COGNITIVE X — Motor adaptativo

> **Versión vigente: `adaptive-v2.1`** (v1.2.0). Especificación completa en `docs/ADAPTIVE_ENGINE_SPEC.md` (§10 para
> v2.1: perfil de transferencia T1–T5, puertas de explicación y formatos, regla A8, evidencia secundaria, sondas de
> transferencia y Nivel 4). Este documento describe además el motor `adaptive-v1`, que se conserva para
> `adaptive:replay`.

> **Desde la versión 1.1.0 el motor activo es `adaptive-v2`**, especificado en
> [docs/ADAPTIVE_ENGINE_SPEC.md](docs/ADAPTIVE_ENGINE_SPEC.md). Mapa del código v2:
>
> | Pieza                                                                             | Clase                                                              |
> | --------------------------------------------------------------------------------- | ------------------------------------------------------------------ |
> | Evidencia (ventana de 40 intentos / 60 días, repetidos y guiados con peso 0,5)    | `SkillStateService::evidence()` → `Data\AttemptEvidence`           |
> | Indicadores I1–I7, L80 (cuantil 0,2 de la Beta), puertas §5, memorización, estado | `MasteryIndicatorCalculator` + `App\Support\BetaDistribution`      |
> | Reglas A0–A7                                                                      | `AdaptiveRules`                                                    |
> | Calibración integrada C0/C1 (semanas 1–2)                                         | `SkillStateService::staircase()` / `finishCalibration()`           |
> | Clasificación de errores (contenido → comportamiento; autoclasificación aparte)   | `ErrorClassifier`                                                  |
> | Estados por tema y repasos de verificación 7/21/45 días                           | `SkillStateService::updateTopicState()`, `ReviewScheduler`         |
> | Cola de la sesión por módulos                                                     | `ExerciseRecommendationService::buildQueue()`, `SessionComposer`   |
> | Auditoría sin escritura                                                           | `php artisan adaptive:replay {email} [--skill=] [--engine=v2\|v1]` |
>
> Los intentos de ítems `practice` (IA sin revisar) no actualizan ningún estado. Parámetros en
> `config/adaptive.php`; los de v1 siguen en `adaptive.v1`. El resto de este documento describe **v1**.

## `adaptive-v1` (histórico)

Principios: transparente, reproducible, testeable. Toda decisión queda registrada en
`adaptive_decisions` con estado previo, evidencia, regla, recomendación, estado posterior y versión del
algoritmo. Ninguna decisión de dificultad se toma con una sola respuesta. La rapidez nunca aumenta la
estimación de dominio.

Código: `app/Domain/Adaptive/*`. Parámetros: `config/adaptive.php` (versionados junto con `algorithm_version`).

## 1. Evidencia

Para cada habilidad se toma la ventana de los últimos **N = 30** intentos calificados (`evaluation_status = graded`).
Cada intento aporta:

- `score` ∈ [0,1] (parcial en matching, ordering, memoria, etc.).
- **Penalización por pistas**: `effective = score × (1 − 0.2 × hints_used)`, mínimo `0.4 × score`.
  En modo guiado (respuesta revelada) `effective × 0.5`.
- **Peso por dificultad relativa**: `w_d = 1 + 0.15 × (difficulty − recommended_difficulty)`, acotado a [0.6, 1.4]
  (un acierto en un ejercicio más difícil pesa más; un fallo en uno más fácil también pesa más).
- **Peso por recencia**: `w_r = 0.93^k` (k = posición desde el más reciente).
- **Transferencia**: primer intento sobre un ejercicio nunca visto → `w_t = 1.2`; repeticiones del mismo ejercicio → `w_t = 0.7`.

## 2. SkillMasteryCalculator

Estimación bayesiana suavizada (tamaño de muestra incluido):

```
mastery = (Σ w·effective + m0·prior) / (Σ w + m0)        con m0 = 4 pseudo-observaciones
w = w_d · w_r · w_t
prior = línea base (diagnóstico interno > evaluación externa/100 > 0.3 por defecto)
```

Además calcula: `accuracy_recent` (media simple de los últimos 10 scores), `hint_rate`, `n` (evidencia),
`sessions` (sesiones distintas en la ventana), `transfer_correct` (aciertos ≥ 0.8 en primer intento),
`n_at_level` (intentos en la dificultad recomendada) y `median_time_ratio` (tiempo / tiempo estimado; solo informativo).

## 3. Bandas

| mastery   | Banda         | Acción pedagógica                                                                    |
| --------- | ------------- | ------------------------------------------------------------------------------------ |
| < 0.50    | `reinforce`   | Reforzar fundamentos: temas de la fase base, dificultad baja, más pistas disponibles |
| 0.50–0.69 | `vary`        | Mismo concepto con variaciones (otros ejercicios del mismo tema)                     |
| 0.70–0.84 | `consolidate` | Consolidar: mezcla de dificultad actual y +1 ocasional, repasos espaciados           |
| ≥ 0.85    | `advance`     | Candidato a subir dificultad si hay evidencia suficiente (regla R1)                  |

## 4. DifficultySelector (reglas, en orden)

| Regla                      | Condición                                                                                                          | Resultado               |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------ | ----------------------- |
| R0 `insufficient_evidence` | `n_at_level < 6`                                                                                                   | Mantener dificultad     |
| R1 `advance`               | mastery ≥ 0.85 **y** n_at_level ≥ 8 **y** sesiones distintas ≥ 2 **y** hint_rate ≤ 0.25 **y** transfer_correct ≥ 2 | dificultad + 1 (máx. 5) |
| R2 `step_down`             | accuracy de los últimos 6 intentos a este nivel < 0.40 **y** sesiones distintas ≥ 2                                | dificultad − 1 (mín. 1) |
| R3 `hold`                  | resto de casos                                                                                                     | Mantener                |

Tras cambiar de nivel se reinicia `n_at_level` (cuenta solo intentos posteriores al cambio), lo que impide
oscilaciones consecutivas.

## 5. Selección de ejercicios (ExerciseRecommendationService)

Entrada: plan de bloques de la sesión, estado del usuario, semilla (uuid de la sesión). Salida: lista ordenada
de `session_items` con motivo. Generador pseudoaleatorio determinista (`mt_srand(crc32(seed))` encapsulado en
`SeededRandom`) → misma entrada = misma cola.

Prioridad dentro de cada bloque:

1. **Repasos vencidos** (`review_schedules.due_on ≤ hoy`) de habilidades del bloque → ejercicio nuevo del tema (transferencia).
2. **Habilidad con menor mastery** del bloque.
3. **Temas de la fase efectiva** (ver §6), eligiendo ejercicios no vistos en los últimos 7 días; si no hay, los menos recientes.
4. Distribución de dificultad: 70 % en el nivel recomendado, 20 % un nivel por debajo, 10 % uno por encima
   (este último solo en bandas `consolidate`/`advance`).
5. Número de ejercicios del bloque = `floor(minutos × 60 / tiempo_estimado_medio)`, acotado a [1, 8].

## 6. Fase efectiva (el calendario no obliga a avanzar)

```
fase_calendario = fase del día del programa (1: días 1–30, 2: 31–60, 3: 61–90)
fase_dominio(skill) = 1 si mastery < 0.60 o n < 10; 2 si mastery < 0.75; 3 en otro caso
fase_efectiva(skill) = min(fase_calendario, fase_dominio(skill))
```

Se eligen temas con `phase ≤ fase_efectiva`, priorizando la fase efectiva. Así, si el usuario está en el día 40
pero no domina la lógica proposicional, sigue trabajando sus fundamentos en esa habilidad.

## 7. ReviewScheduler (repaso espaciado por tema, SM-2 simplificado)

Al completar una sesión, para cada tema practicado: `q` = score medio del tema en la sesión.

- `q < 0.6` → repeticiones = 0, intervalo = 1 día, ease = max(1.3, ease − 0.2).
- `q ≥ 0.6` → repeticiones + 1; intervalo = 1 (1.ª), 3 (2.ª), `round(intervalo × ease)` después; ease += 0.1 × (q − 0.8) acotado a [1.3, 2.8].
  Repasar un tema = resolver un ejercicio **distinto** del mismo tema (mide transferencia, no memoria de la respuesta).

## 8. ErrorPatternAnalyzer

Agrupa intentos fallidos por `mistake_tag` (etiqueta del distractor elegido o del evaluador) y por tema en los
últimos 30 días; devuelve los patrones más frecuentes con ejemplos y su tasa de recurrencia. Alimenta el panel
«Errores recurrentes» y el contexto del tutor IA.

## 9. LearningProgressService

Resumen por habilidad (mastery actual vs. prior, tendencia a 7/30 días, dificultad alcanzada, repasos
pendientes) y por programa (día actual, adherencia = días de entrenamiento completados / días de entrenamiento
transcurridos).

## 10. Reproducibilidad

- `algorithm_version` se guarda en cada estado, decisión y sesión.
- `php artisan adaptive:replay {user} --skill=` recalcula los estados desde los intentos y compara con lo
  almacenado (detecta divergencias tras cambiar parámetros).
- Los parámetros cambian solo junto con un nuevo `algorithm_version`.

## 11. Casos límite cubiertos por pruebas

- Sin evidencia → mastery = prior, regla R0.
- Una sola respuesta correcta o incorrecta → nunca cambia la dificultad.
- Muchas respuestas correctas en una sola sesión → no sube (exige ≥ 2 sesiones).
- Aciertos con muchas pistas → no sube (hint_rate).
- Aciertos solo en ejercicios repetidos → no sube (transfer_correct).
- Dificultad 5 con R1 → se mantiene en 5; dificultad 1 con R2 → se mantiene en 1.
- Mismos datos + misma semilla → misma cola de ejercicios.
- Respuestas pendientes de revisión (`needs_review`) no cuentan como evidencia.
