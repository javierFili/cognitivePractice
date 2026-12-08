# Changelog

Formato basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/).

## [1.2.0] — 2026-12-08

Evaluación Cognitiva integrada, Nivel 4, transferencia y móvil/PWA (ver `docs/UPDATED_IMPLEMENTATION_ROADMAP.md`).

### Añadido

- **Evaluación Cognitiva** como módulo oficial (`/evaluation`), sin iframe: motor original 1.1.0 vendorizado y
  verificado por hash (`npm run cognitive-test:sync` / `:verify`), reanudación desde el servidor o desde una copia local
  (IndexedDB), cola sin conexión para guardar y finalizar, revisión ítem a ítem, historial, comparación entre formas e
  importación de la exportación JSON del test original. Se presenta como evaluación de entrenamiento: no es un test de
  CI, no es un diagnóstico y no es un test psicométrico validado.
- **Motor `adaptive-v2.1`**: perfil de transferencia T1–T5 con brechas de familiaridad y transferencia, puertas de
  nivel de explicación y formatos, regla A8 (`vary_format`), evidencia de habilidades secundarias (peso 0,4, solo en I1),
  sondas de transferencia (como máximo 1 por sesión, solo en M3) y prioridad de foco según la evaluación.
- **Nivel 4 — Integración Cognitiva Avanzada**: 8 áreas con regla de acceso propia (D23), bloque de integración de
  8 minutos en las sesiones de 30, y cinco tipos nuevos con evaluadores deterministas: caso multipaso, simulación
  (cola, stock y flujo, inventario, población; mismo motor en PHP y TypeScript), diagrama (camino en cuadrícula, girar y
  encajar, camino más corto y corte mínimo en grafos), planificación con dependencias y respuesta abierta con rúbrica
  estructurada y autoevaluación guiada (peso 0,5 en I1, D25).
- Formato de tarea en cada ejercicio, habilidades secundarias, `rationale` y metadatos de calidad;
  `content:contamination-check` (similitud con los ítems de la evaluación) y `content:item-stats` (diario 03:30).
- Progreso: tabla de transferencia T1–T5 por habilidad y mapa del Nivel 4 con lo que falta para abrir cada área.
- Móvil: barra inferior Inicio · Entrenar · Evaluar · Progreso · Más, modo foco durante la sesión y la evaluación,
  barra de acciones fija, inicio en un toque (5/10/15/30 min), indicador global de respuestas pendientes, safe areas
  (`viewport-fit=cover`) y metadatos de iOS.
- PWA: service worker versionado por build con aviso «Actualizar» (nunca cambia de versión a mitad de sesión), caché
  de páginas de sesión y de evaluación para reanudar sin conexión, `storage.persist()`, acceso directo «Evaluación» e
  `id` en el manifiesto.
- E2E en matriz de dispositivos (Pixel 7, 360 px, 320 px, iPhone 14, iPad Mini, escritorio ancho) sin desbordamiento
  horizontal y con axe (WCAG 2.1 A/AA).

### Cambiado

- «Evaluaciones» del menú pasa a llamarse «Revisiones del entrenamiento»; la Evaluación Cognitiva tiene su propia
  entrada.
- Exportación JSON v3: añade las respuestas ítem a ítem de la Evaluación Cognitiva y las sondas de transferencia (el
  perfil T1–T5 ya viaja en los estados por habilidad); `normalized` nulo se exporta como `null`, no como 0.

## [1.1.0] — 2026-12-04

Personalización según la evaluación de la Forma A (ver `docs/PERSONALIZATION_CHANGELOG.md`).

### Añadido

- Motor `adaptive-v2`: indicadores I1–I7 (L80 de la posterior Beta), estados, reglas A0–A7, calibración integrada
  en las semanas 1–2, puertas de nivel sin calendario, detección de memorización, clasificación de errores por
  contenido y comportamiento, repasos de verificación (7/21/45 días) y `php artisan adaptive:replay`.
- Sesiones por módulos (M1 recuperar · M2 foco · M3 complemento) con micro-lecciones, ejercicios guiados,
  «explica en una frase», autoclasificación de errores en la reflexión y «Practicar este error».
- Escalera de ayuda (plan o 60 s), modo sin ayuda, «¿voy bien?» y «otra forma de resolverlo» con el tutor.
- Evaluaciones personales: revisión semanal, formas paralelas en los días 30/60/90 con Δθ ajustado por
  dificultad, registro de cambios de pestaña y Forma B externa como control independiente.
- Cuaderno de notas, mapa de niveles, indicadores con «evidencia insuficiente», errores recurrentes.
- Banco ampliado a 867 ítems con familias, contextos, taxonomía de errores y una lección por tema.

### Cambiado

- Constancia semanal en lugar de racha; la Forma A es la línea base (sin diagnóstico interno); priors corregidos.
- `assessments:build` ahora recibe `{email} {kind}`; el seeder ya no construye evaluaciones.
- Exportación JSON v2 con estados por tema, autoclasificaciones, cuaderno y lecciones vistas.

## [1.0.0] — 2026-12-04

Primera versión completa (fases 0–6 del plan maestro).

### Añadido

- **Fase 0** — análisis, arquitectura, modelo de datos, contratos de ejercicios y estrategias de IA, motor
  adaptativo, contenido y pruebas.
- **Fase 1** — Laravel 13 + Inertia 3 + Vue 3/TS + Tailwind 4 sobre MySQL; cuentas por invitación con roles,
  perfil de aprendizaje, preferencias, zona horaria, sesiones y dispositivos, navegación y aislamiento por usuario.
- **Fase 2** — catálogo (6 dominios, 24 habilidades, 67 temas), banco validado (416 ejercicios escritos +
  95 procedurales), 20 tipos de ejercicio con evaluador y componente, intentos inmutables e idempotentes,
  sesiones de 5/10/15/30 minutos, historial.
- **Fase 3** — diagnóstico y prior por habilidad, programa de 90 días versionado (descansos, reprogramación,
  objetivos), motor adaptativo `adaptive-v1` con decisiones auditables, repasos espaciados, evaluaciones
  semanales equivalentes y de día 30/60/90.
- **Fase 4** — tutor IA con proveedores Anthropic (SDK oficial), OpenAI y DeepSeek y proveedor nulo; pistas con
  filtro de fuga de respuesta, explicaciones, chat, análisis de errores, generación de ejercicios con validación
  y revisión humana, límites diarios y presupuestos mensuales, panel de uso.
- **Fase 5** — PWA instalable (manifest, iconos, service worker, página offline), continuación de sesión sin
  conexión con cola IndexedDB y sincronización idempotente, panel y gráficas de progreso, informes semanales
  automáticos e imprimibles con resumen IA opcional, exportación JSON/CSV.
- **Fase 6** — cabeceras de seguridad con CSP por nonce, endurecimiento de la cookie de apariencia, traducciones
  al español, pruebas E2E con Playwright (escritorio y móvil), script de copias de seguridad, documentación de
  despliegue, seguridad e informes de fase.
