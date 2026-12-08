# COGNITIVE X — Roadmap técnico

| Fase | Contenido                                                                                                                                                             | Estado        |
| ---- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------- |
| 0    | Análisis, arquitectura, modelo de datos, contratos, estrategias (IA, adaptativa, contenido, pruebas)                                                                  | ✅ 2026-12-04 |
| 1    | Core & Identity: Laravel 13 + Inertia + Vue + MySQL, invitaciones, roles, perfil, preferencias, zona horaria, sesiones/dispositivos, layout y navegación, aislamiento | ✅            |
| 2    | Content & Exercise Engine: taxonomía, banco validado, 20 tipos con evaluador y componente, intentos inmutables, sesiones 5/10/15/30, historial                        | ✅            |
| 3    | Learning Plan & Adaptive: diagnóstico, programa 90 días versionado, calendario, objetivos, motor adaptativo, repasos, recomendaciones                                 | ✅            |
| 4    | AI Coach: proveedores Anthropic/OpenAI/DeepSeek/Null, tutor, explicaciones, análisis de errores, generación validada, costos y límites                                | ✅            |
| 5    | PWA & Analytics: manifest, service worker, offline + sync, dashboard, estadísticas, evaluaciones 30/60/90, informes y exportación                                     | ✅            |
| 6    | Producción: pruebas integrales (Pest, Vitest, Playwright), cabeceras de seguridad y CSP, traducciones, backups, monitoreo, despliegue Ubuntu + Nginx                  | ✅ 2026-12-04 |

## Después de la v1 (propuestas, no comprometidas)

- Sandbox de ejecución de código aislado (fuera de Docker: p. ej. servicio con `nsjail`) para retos de programación con tests reales.
- Redis para colas/caché si la carga lo justifica (cambio de `.env`).
- Ejercicios visuales con SVG (rotación 2D/3D) además de las representaciones de texto.
- Notificaciones push opcionales (desactivadas por defecto) para recordatorio diario.
- Más contenido Java/Spring Boot y sistemas distribuidos alineado con los intereses del propietario.
- Panel multiusuario (organizaciones) si se incorporan más usuarios.

## v1.2.0 (propuesta, pendiente de aprobación — 2026-12-08)

Evaluación Cognitiva integrada (el test original como módulo), Nivel 4 — Integración Cognitiva Avanzada,
métrica de transferencia, experiencia mobile-first y mejoras de la PWA. Plan, fases 7.0–7.9 y decisiones D17–D28 en
[docs/UPDATED_IMPLEMENTATION_ROADMAP.md](docs/UPDATED_IMPLEMENTATION_ROADMAP.md).
