# COGNITIVE X — Integración de IA (AI Coach)

## 1. Principios

1. La IA es un servicio de apoyo: **nunca** modifica intentos, puntuaciones, estados de habilidad ni el banco
   activo. Solo escribe en `ai_interactions`, `ai_usage_logs` y `ai_generated_content`.
2. Toda respuesta se valida antes de mostrarse o almacenarse.
3. Las claves API viven solo en `.env` del servidor. El frontend jamás las recibe.
4. Contexto mínimo autorizado: se envía el ejercicio en cuestión y un resumen agregado (no el historial completo).
5. Costos medidos y limitados por usuario (día) y globalmente (mes).
6. Si no hay proveedor configurado, el tutor lo indica claramente («IA no configurada»): no hay respuestas simuladas.

## 2. Proveedores

`App\Domain\AI\Contracts\AIProviderInterface`:

```php
interface AIProviderInterface {
    public function name(): string;                 // anthropic | openai | deepseek | null
    public function isConfigured(): bool;
    public function complete(AIRequest $request): AIResponse;  // AIProviderException en error
}
// AIRequest: system, messages[{role,content}], maxTokens, temperature?, jsonMode, model?
// AIResponse: text, model, inputTokens, outputTokens, latencyMs, finishReason, raw (sin secretos)
```

| Proveedor          | Clase                                  | Transporte                           | Contrato                                                                                                                                                                                        |
| ------------------ | -------------------------------------- | ------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Anthropic (Claude) | `AnthropicProvider`                    | SDK oficial `anthropic-ai/sdk` (PHP) | Messages API: `system` aparte, `content[]` por bloques, `usage.input_tokens/output_tokens`, `stop_reason` (incluye `refusal`)                                                                   |
| OpenAI             | `OpenAICompatibleProvider('openai')`   | HTTP (cliente Laravel)               | `POST /v1/chat/completions`, `Authorization: Bearer`, `choices[0].message.content`, `usage.prompt_tokens/completion_tokens`                                                                     |
| DeepSeek           | `OpenAICompatibleProvider('deepseek')` | HTTP (cliente Laravel)               | `POST {base}/chat/completions` (base `https://api.deepseek.com`), formato tipo chat-completions con particularidades propias (`reasoning_content` en `deepseek-reasoner`, códigos 402 de saldo) |
| Ninguno            | `NullProvider`                         | —                                    | `isConfigured() = false`; el tutor muestra el estado deshabilitado                                                                                                                              |

Cada adaptador valida el contrato de respuesta (campos obligatorios, tipos) y lanza `AIException`
(códigos `not_configured`, `disabled`, `limit_reached`, `rate_limited`, `provider_error`) si no se cumple. Las pruebas usan `Http::fake()` con respuestas reales documentadas de cada API y un
`FakeAIProvider` para la lógica de negocio.

## 3. Configuración (`config/ai.php`)

```
AI_ENABLED=false                  # interruptor global; sin él la IA no se llama aunque haya claves
AI_PROVIDER=null                  # anthropic | openai | deepseek | null
AI_TIMEOUT=45                     # segundos por solicitud

ANTHROPIC_API_KEY=
ANTHROPIC_MODEL=claude-opus-5-5   # p. ej. claude-sonnet-5-5 o claude-haiku-5-5 para reducir costo
ANTHROPIC_EFFORT=low              # low | medium | high (profundidad de razonamiento y costo)
ANTHROPIC_FALLBACKS=true          # reintento en servidor con un modelo recomendado si el modelo declina (beta)

OPENAI_API_KEY=
OPENAI_MODEL=gpt-4o-mini
OPENAI_BASE_URL=https://api.openai.com/v1

DEEPSEEK_API_KEY=
DEEPSEEK_MODEL=deepseek-chat
DEEPSEEK_BASE_URL=https://api.deepseek.com

AI_USER_DAILY_REQUESTS=60         # solicitudes por usuario y día (zona horaria del usuario)
AI_USER_MONTHLY_USD=5             # presupuesto mensual por usuario
AI_GLOBAL_MONTHLY_USD=20          # presupuesto mensual global
```

Tabla de precios (USD por millón de tokens, entrada/salida) en `config/ai.php → prices`: Opus 5.5 4/20,
Sonnet 5.5 2/10, Haiku 5.5 0.10/0.50, gpt-4o-mini 0.15/0.60, deepseek-chat 0.27/1.10. Los precios de OpenAI y
DeepSeek cambian a menudo: **revísalos** antes de producción. Un modelo sin precio se registra con costo 0 y
marcado `price_unknown`. Los topes de tokens de salida por tipo están en `config/ai.php → max_tokens`.

Anthropic: llamada con `outputConfig.effort` y, si `ANTHROPIC_FALLBACKS=true`, `fallbacks: "default"` con la
cabecera beta `server-side-fallback-2026-07-01`: si el modelo declina por política, la API reintenta en el
servidor con el modelo recomendado y se factura solo el intento que responde. Desactivable con
`ANTHROPIC_FALLBACKS=false`.

## 4. Funciones

| Función                         | Clave de prompt                      | Disponible                                           | Notas                                                                                                                                   |
| ------------------------------- | ------------------------------------ | ---------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Explicar respuesta              | `tutor.explain`                      | tras responder                                       | usa enunciado, respuesta del usuario, solución oficial                                                                                  |
| Tutor socrático                 | `tutor.socratic`                     | siempre                                              | preguntas guía; no da la respuesta                                                                                                      |
| Pista                           | `tutor.hint`                         | antes de responder                                   | se envía la solución al proveedor, pero la respuesta se filtra: si contiene la respuesta correcta se descarta y se usa la pista oficial |
| Análisis de errores             | `tutor.error_analysis`               | progreso                                             | usa patrones agregados de ErrorPatternAnalyzer                                                                                          |
| Ejemplos / ejercicios similares | `tutor.examples`                     | siempre                                              | los «similares» se crean como borrador en `ai_generated_content`, no en el banco                                                        |
| Recomendaciones                 | `coach.recommend`                    | progreso                                             | basadas en estados de habilidad agregados                                                                                               |
| Tutor de programación / inglés  | `tutor.programming`, `tutor.english` | chat                                                 | instrucciones de sistema especializadas                                                                                                 |
| Informe semanal                 | `report.weekly`                      | `reports:weekly` (lunes 06:00) y botón en el informe | solo se envían métricas agregadas (sin nombre, correo ni contenido de ejercicios); si la IA falla, el informe se guarda sin narrativa   |
| Generación de ejercicios        | `content.generate`                   | admin                                                | pipeline de validación (§6)                                                                                                             |
| ¿Voy bien?                      | `tutor.reasoning_feedback`           | antes de responder, tras el plan o 60 s              | comenta el razonamiento del usuario sin dar la respuesta; pasa por el mismo filtro de fuga                                              |
| Otra forma de resolverlo        | `tutor.methods`                      | tras un fallo                                        | métodos alternativos; nunca cambia la calificación                                                                                      |
| Practicar este error (IA)       | `content.from_error`                 | tras un fallo, si el banco no tiene variantes        | ítems validados con `status = practice` y `needs_review`: peso 0 en el dominio hasta su aprobación (D6)                                 |

**Escalera de ayuda (v1.1):** las pistas, el tutor y «¿voy bien?» se desbloquean en el servidor solo después de
que el usuario escriba su plan o tras 60 s en el ítem (`adaptive.tutor_unlock_seconds`); los ítems guiados están
abiertos desde el inicio. Con el «modo sin ayuda» nada aparece hasta responder. Una pista de la IA cuenta como
pista. `tutor.explain` y `tutor.hint` están en v2 y reciben el estado de la habilidad y la categoría del error.
La IA nunca modifica dominio, puntuaciones ni decisiones del motor.

Idioma: `es` o `en` por solicitud (preferencia por defecto en ajustes).

## 5. Control de costos y límites

`AIUsageGuard::assertCanUse(user)` antes de cada llamada:

1. `AI_ENABLED`, proveedor configurado e IA habilitada en los ajustes del usuario.
2. Solicitudes del usuario hoy (zona horaria del usuario) < `AI_USER_DAILY_REQUESTS`.
3. Costo del mes del usuario < `AI_USER_MONTHLY_USD` y costo global del mes < `AI_GLOBAL_MONTHLY_USD`.
4. Rate limiter HTTP `ai` (10/min por usuario).
   Si falla: interacción registrada con `status=limited` y mensaje claro. Cada llamada (éxito o error) crea un
   `ai_usage_logs` con proveedor, modelo, tokens, costo estimado, latencia, tipo y estado. Panel de costos en
   Perfil → Uso de IA (admin ve el global).

## 6. Pipeline de generación de ejercicios

1. **Estructura**: JSON parseable, campos obligatorios, tipo soportado, tamaños máximos (`ExerciseDefinitionValidator`, el mismo que valida el banco seed).
2. **Contenido**: tema existente, longitud razonable, sin HTML/scripts, sin datos personales, no duplicado (similitud normalizada con el banco, umbral 0.85).
3. **Respuestas**: el evaluador del tipo valida la definición (`validateDefinition`) y se auto-evalúa la clave: la respuesta correcta debe obtener score 1 y cada distractor < 1.
4. **Explicación**: explicación y solución paso a paso no vacías, al menos 2 pasos.
5. **Pruebas automáticas**: para numéricos con expresión aritmética declarada, se recalcula el resultado; para code tracing con código declarado como expresión simple no se ejecuta código (decisión de seguridad), se exige revisión humana.
6. **Revisión humana**: todo contenido IA queda en `needs_review`; un usuario con rol owner/admin lo aprueba o rechaza en Perfil → Contenido IA (revisión).
7. **Publicación controlada**: al aprobar se crea el ejercicio con `source=ai`, `validation_status=human_reviewed`, versión 1, en una transacción. Nunca hay publicación automática.

## 7. Seguridad de prompts

- Los prompts de sistema están versionados en `ai_prompt_versions` (seed) y nunca se envían al cliente.
- El texto del usuario se envía como mensaje `user`, delimitado; las instrucciones del sistema prohíben revelar el prompt.
- Las respuestas se limpian (sin HTML activo; se renderiza como texto/markdown seguro) y se limitan en longitud.
- Los logs no guardan claves ni cabeceras; `request_summary` guarda un resumen sin datos sensibles.
