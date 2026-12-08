# Fase 0 — Análisis y especificación

Fecha: 2026-12-04

## 1. Inspección del repositorio

- Carpeta `cognitivePractice` vacía, sin código previo ni repositorio git.
- Se inicializó git (`git init`). Por decisión del propietario **no se realizan commits ni push**: los hace él.

## 2. Informe de viabilidad

| Requisito                       | Evaluación                                                                                  |
| ------------------------------- | ------------------------------------------------------------------------------------------- |
| Laravel 13                      | Disponible (13.45). PHP 8.4.27 cumple (≥ 8.3). ✔                                            |
| Vue 3 + TS + Inertia + Tailwind | Starter kit oficial: Inertia 3, Vue 3.5, Tailwind 4, TS 5. ✔                                |
| Pest                            | Pest 4.7 compatible con PHPUnit 12.5. ✔                                                     |
| Vitest                          | Incluido en vite-plus (Vitest 5.1). Node 22.23 ≥ 22.18. ✔                                   |
| Playwright                      | `@playwright/test` 1.65; requiere descargar Chromium (`npx playwright install chromium`). ✔ |
| ECharts                         | `echarts` 6 + `vue-echarts`. ✔                                                              |
| MySQL 8                         | 8.0.46 local, acceso root disponible; bases `cognitive_x` y `cognitive_x_test` creadas. ✔   |
| Sin Redis/Docker                | Colas, caché y sesiones en base de datos. ✔                                                 |
| IA multi-proveedor              | SDK oficial de Anthropic para PHP + adaptadores HTTP para OpenAI y DeepSeek. ✔              |
| Nginx                           | No instalado en local (no hace falta en desarrollo); documentado para el VPS. ✔             |

Conclusión: viable con el stack exigido sin desviaciones.

Desviación menor documentada: el PHP local no tiene `pdo_sqlite`, así que las pruebas corren sobre MySQL
(`cognitive_x_test`), lo que además prueba el motor real.

## 3. Entregables de la fase

| #   | Entregable                      | Documento                      |
| --- | ------------------------------- | ------------------------------ |
| 1   | Informe de viabilidad           | este documento §2              |
| 2   | Arquitectura funcional          | `ARCHITECTURE.md` §1–§5        |
| 3   | Diagrama de módulos             | `ARCHITECTURE.md` §3           |
| 4   | Modelo de datos detallado       | `DATABASE_SCHEMA.md`           |
| 5   | Diagrama de relaciones          | `DATABASE_SCHEMA.md` (Mermaid) |
| 6   | Contratos principales           | `ARCHITECTURE.md` §4           |
| 7   | Estrategia de IA                | `AI_INTEGRATION.md`            |
| 8   | Algoritmo adaptativo inicial    | `ADAPTIVE_ENGINE.md`           |
| 9   | Estrategia de contenido         | `CONTENT_GUIDELINES.md`        |
| 10  | Estrategia de testing           | `TESTING.md`                   |
| 11  | Roadmap técnico                 | `ROADMAP.md`                   |
| 12  | Riesgos y decisiones pendientes | este documento §4–§5           |

## 4. Riesgos

| Riesgo                                    | Impacto                                        | Mitigación                                                                                                     |
| ----------------------------------------- | ---------------------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| Volumen y calidad del banco de ejercicios | Alto: sin contenido variado no hay aprendizaje | Banco escrito a mano por tema + procedurales deterministas; validador único; generación IA con revisión humana |
| Ejercicios espaciales en formato texto    | Medio                                          | Representaciones con cuadrículas y descripciones; SVG en el roadmap                                            |
| Ejecución de código del usuario           | Alto (seguridad)                               | No se ejecuta código en v1: cloze, trazado y depuración deterministas                                          |
| Costos de IA                              | Medio                                          | Límites diarios, presupuesto mensual global y por usuario, registro de cada llamada                            |
| Respuestas de IA incorrectas              | Medio                                          | La IA no califica ni publica; filtros anti-revelación; revisión humana del contenido generado                  |
| Precios de OpenAI/DeepSeek cambiantes     | Bajo                                           | Precios configurables por `.env` y documentados como estimaciones                                              |
| Offline y claves de respuesta             | Medio                                          | Las claves no salen del servidor; corrección diferida al sincronizar                                           |
| vite-plus es reciente                     | Bajo                                           | Fijado por el starter kit oficial; si da problemas se puede volver a Vite + Vitest estándar                    |
| Interpretación clínica de puntuaciones    | Alto (ético)                                   | Textos de la interfaz sin CI ni percentiles; la línea base se etiqueta como orientativa                        |

## 5. Decisiones

Tomadas por el propietario: ejecución continua de las fases 0–6; proveedores DeepSeek, Claude y OpenAI;
sin commits automáticos.

Supuestos razonables (reversibles, documentados):

- Modelo por defecto de Anthropic `claude-opus-5-5` (cambiable a Sonnet/Haiku 5.5 con `AI_MODEL` para reducir costo).
- Límites de IA por defecto: 40 interacciones/día, presupuesto global de 10 USD/mes.
- Zona horaria por defecto del propietario: `Europe/Rome` (editable en Preferencias).
- Días de entrenamiento: lunes a sábado; descanso el domingo (editable).
- Evaluaciones semanales los sábados en lugar de la sesión normal (bloque corto de 10 minutos).

Pendientes de confirmación (no bloquean el desarrollo):

- Dominio y correo de salida para producción (verificación y recuperación de contraseña).
- Proveedor de IA activo en producción y su presupuesto real.
- Política de backups externos (destino fuera del VPS).
