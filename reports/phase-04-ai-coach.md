# Fase 4 — AI Coach

Fecha: 2026-12-04 · Estado: ✅

## Entregado

- `AIProviderInterface` con `AnthropicProvider` (SDK oficial `anthropic-ai/sdk`, modelo por defecto
  `claude-opus-5-5`, effort `low`, fallbacks de servidor opcionales), `OpenAICompatibleProvider` para OpenAI y
  DeepSeek, y `NullProvider`.
- Tutor: explicación tras responder, pista socrática (cuenta como pista y pasa por `AnswerLeakFilter`), chat
  con hilos, análisis de errores, resumen semanal.
- Prompts versionados (`ai_prompt_versions`), salida saneada y renderizado Markdown seguro.
- `AIUsageGuard`: interruptor global, límite diario por usuario, presupuestos mensuales por usuario y global,
  registro de uso con costo estimado.
- Generación de ejercicios con validación completa (incluye detección de duplicados y recálculo aritmético) y
  revisión humana obligatoria antes de publicar.

## Pruebas

Contratos de los tres proveedores con transporte simulado (sin llamadas reales), lógica del tutor con
`FakeAIProvider`, límites, fugas de respuesta y pipeline de generación.
