# Experiencia mobile-first, responsive y PWA

Fecha: 2026-12-08 · Estado: **aprobado e implementado en 1.2.0** (2026-12-08). Ver «Notas de implementación» al final · Versión objetivo: 1.2.0

> **Prioridad del propietario:** uso principal desde el teléfono, con continuidad en el portátil y el escritorio.

## 1. Auditoría del estado actual

La auditoría es **estática** (lectura del código). La medición en dispositivos y anchos reales es el primer paso de
la implementación (§7).

| Área                   | Estado actual                                                                                                                                     | Valoración                                 |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------ |
| Navegación móvil       | `MobileBottomNav.vue`: Inicio · Mi programa · Entrenar · Mi progreso · Perfil. **Evaluaciones no está** en la barra                               | ⚠️                                         |
| Safe area (iPhone)     | La barra usa `env(safe-area-inset-bottom)`, pero el `viewport` de `app.blade.php` **no tiene `viewport-fit=cover`**, así que en iOS el valor es 0 | ❌                                         |
| Inicio rápido          | Abrir → Inicio → «Entrenar» → elegir minutos (selector) → «Comenzar»: **4 toques** y 2 pantallas                                                  | ⚠️ El encargo pide empezar de inmediato    |
| Sesión                 | `training/Session.vue` tiene 1 208 líneas; no hay pruebas de desbordamiento por tipo de ejercicio                                                 | ⚠️ Revisar                                 |
| Pruebas móviles        | `mobile.spec.ts` solo comprueba la barra inferior y el desbordamiento **del Inicio** en un Pixel 7                                                | ❌ Insuficiente                            |
| Gráficos               | ECharts (~196 kB gzip), carga diferida                                                                                                            | ⚠️ Pesado para móvil                       |
| Movimiento reducido    | `@media (prefers-reduced-motion)` en `app.css` y la preferencia `reduced_motion` en ajustes                                                       | ✅                                         |
| PWA: manifest          | Nombre, iconos (incluido maskable), `standalone`, accesos directos Entrenar/Progreso                                                              | ✅ Falta el acceso a Evaluación y capturas |
| PWA: service worker    | Estáticos cache-first **bajo demanda** (sin precarga del shell); navegaciones network-first con copia; `VERSION = 'cx-v1'` fijo                   | ⚠️                                         |
| Actualizaciones        | `skipWaiting` inmediato sin aviso: una pestaña abierta puede mezclar versiones                                                                    | ⚠️                                         |
| Offline                | Solo se puede **continuar** una sesión ya abierta; las respuestas van a una cola IndexedDB y a `POST /sync` (idempotente por `client_uuid`)       | ✅ Base sólida                             |
| Recuperación de sesión | Las sesiones de entrenamiento se reanudan desde el servidor (`openSession`)                                                                       | ✅                                         |

## 2. Principios

1. **Diseñar a 360 px** (Android medio) y comprobar a 320 px (mínimo). Después ampliar a `sm` (640), `md` (768,
   tableta), `lg` (1024) y `xl` (1280).
2. **Una columna** en móvil. Las rejillas solo desde `md`.
3. **Zona del pulgar**: la acción principal de cada pantalla (Responder, Siguiente, Comenzar) va abajo, en una barra
   fija por encima de la navegación, de ancho completo y al menos **48 px** de alto.
4. **Cero desplazamiento horizontal involuntario.** Las tablas y el código anchos se desplazan **dentro** de su
   contenedor (`overflow-x-auto` con indicador), nunca la página. Los SVG usan `viewBox` y `max-width: 100%`.
5. **Texto**: base de 16 px (evita el zoom automático de iOS en los inputs); enunciados a 17–18 px en los ejercicios.
6. **Mínimo de pantallas**: cada flujo frecuente se resuelve en una o dos.
7. Mismo diseño sobrio actual (tokens de `app.css`, componentes `ui/*`). Sin gamificación.

## 3. Navegación

### 3.1 Barra inferior (propuesta para D26)

`Inicio` · `Entrenar` · `Evaluar` · `Progreso` · `Más`

- **Más** abre una hoja inferior con: Mi programa, Biblioteca, Cuaderno, Informes, Tutor IA, Perfil y Ajustes.
- Durante una sesión o evaluación, la barra inferior **se oculta**: la pantalla queda para el ejercicio, con una barra
  superior compacta (salir/pausar, progreso, temporizador).
- En escritorio se mantiene la barra lateral actual, con «Evaluación Cognitiva» y «Mi programa».

### 3.2 Inicio en móvil

Orden de arriba abajo:

1. **Tarjeta «Hoy»**: recomendación del día en una frase (lo decide el backend: foco, repaso o sonda), estado de la
   sesión a medias y **4 botones de duración: 5 · 10 · 15 · 30 min**. Un toque crea la sesión (`POST /train/sessions`)
   y abre el primer ejercicio. Si hay una sesión a medias, el botón principal es «Continuar».
2. Constancia semanal (sin rachas, D8) y 2–3 indicadores clave.
3. Avisos (revisión semanal, evaluación disponible, sincronización pendiente).
4. El resto (gráficos, mapa de niveles) más abajo o en Progreso.

**Objetivo medible:** abrir la app → primer ejercicio en **2 toques** (abrir + duración).

## 4. Pantallas de ejercicio

| Elemento                         | Móvil                                                                                                                   |
| -------------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| Barra superior                   | 48 px: ✕/pausa · «3 de 12» · temporizador (si `show_timer`) · indicador de conexión                                     |
| Enunciado                        | Ancho completo, 17 px. Las tablas y el código se desplazan dentro de su caja; se puede ampliar el código                |
| Opciones                         | Tarjetas de ancho completo, ≥ 48 px, separadas 8 px, con estado seleccionado claro (borde + icono, no solo color)       |
| Numérico                         | `inputmode="decimal"`, vista previa de la interpretación («Se leerá como 1,5»)                                          |
| Ordenar o emparejar              | Arrastrar **y** botones ↑/↓ (accesible y fiable en táctil)                                                              |
| Rejillas (lógica, memoria)       | Celdas ≥ 44 px; si no caben, desplazamiento interno con la primera columna fija                                         |
| Diagramas y SVG (L4, evaluación) | Escalables; toque para ampliar; acciones por botones además de gestos                                                   |
| Respuesta abierta                | `textarea` que crece; contador opcional; la rúbrica en un desplegable                                                   |
| Retroalimentación                | Hoja inferior (D11: primero dónde falló, después «ver solución»), con «Siguiente» fijo                                  |
| Modales                          | En móvil, hojas inferiores a pantalla completa con cierre accesible; en escritorio, diálogos centrados                  |
| Temporizador                     | Siempre visible en la barra superior; aviso discreto a 10 s en las tareas con límite; sin parpadeos si `reduced_motion` |

## 5. Gráficos y estadísticas

- Los gráficos ocupan el ancho disponible y tienen una altura fija por breakpoint (200 px en móvil).
- Leyendas debajo, nunca a un lado, en móvil. Tooltips por toque.
- Para las barras por habilidad y las barras de evaluación con intervalo: **SVG propio** ligero (ya existe
  `SkillBars.vue`). ECharts se reserva para las series temporales en Progreso, con carga diferida.
- Cada gráfico tiene una **tabla alternativa** accesible («Ver datos»).

## 6. PWA

| Mejora                           | Detalle                                                                                                                                                                                        |
| -------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Versión del SW por compilación   | `VERSION` = hash del manifest de Vite, inyectado al compilar. Limpia las cachés antiguas de forma fiable                                                                                       |
| Precarga del shell               | Al instalar, precargar los assets de entrada (manifest de Vite) además de `offline.html`. Primera carga offline sin huecos                                                                     |
| Actualización controlada         | Sin `skipWaiting` automático: aviso «Nueva versión disponible · Actualizar», que **nunca** interrumpe una sesión o evaluación                                                                  |
| Manifest                         | Acceso directo «Evaluación», `id`, capturas (`screenshots`) para el diálogo de instalación de Android, `display_override: ["standalone"]`                                                      |
| iOS                              | `viewport-fit=cover`, `apple-mobile-web-app-capable`, `apple-mobile-web-app-status-bar-style`, splash con el color de fondo                                                                    |
| Sesiones de entrenamiento        | Se mantiene la cola actual. Se añade: disparar la sincronización con `online`, `visibilitychange` y al abrir la app; indicador «N respuestas pendientes»                                       |
| Evaluación Cognitiva **offline** | Como el motor del test funciona entero en el cliente, una evaluación iniciada puede **completarse sin conexión**: estado en IndexedDB y respuestas en la cola con uuid (`evaluation_response`) |
| Persistencia                     | `navigator.storage.persist()` al empezar una evaluación, para que el navegador no borre IndexedDB                                                                                              |
| Cierre de sesión                 | Se conserva `clear-pages`; además, se avisa si hay respuestas sin sincronizar antes de cerrar                                                                                                  |

**Qué funciona sin conexión y qué no** (se mostrará así, sin decir «totalmente offline»):

| Sin conexión ✅                                                        | Requiere conexión ❌                                                                    |
| ---------------------------------------------------------------------- | --------------------------------------------------------------------------------------- |
| Continuar una sesión de entrenamiento ya abierta                       | Iniciar sesiones nuevas (el motor decide en el servidor)                                |
| Continuar o completar una Evaluación Cognitiva ya iniciada             | Iniciar sesión, autenticación                                                           |
| Guardar respuestas localmente y sincronizarlas después, sin duplicados | Tutor IA, pistas IA, generación de contenido                                            |
| Abrir páginas visitadas recientemente (copia en caché)                 | Corrección inmediata de las respuestas de entrenamiento (llega al sincronizar, ADR-010) |

**Iniciar sesiones de entrenamiento sin conexión** exigiría enviar las claves al cliente o un banco local, y eso choca
con ADR-010. Se deja fuera.

## 7. Accesibilidad

| Requisito             | Medida                                                                                                                                                                       |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Contraste             | AA (4,5:1 en texto, 3:1 en componentes), en los modos claro y oscuro; se comprueba con axe en E2E                                                                            |
| Teclado               | Todo el flujo de sesión y evaluación sin ratón. Atajos opcionales (1–5 para opciones, Intro para confirmar, F/J en velocidad)                                                |
| Foco visible          | Anillo de foco consistente (`focus-visible`); foco movido al enunciado al cambiar de ejercicio                                                                               |
| Etiquetas             | `aria-label` en los botones de icono; las opciones son `radio`/`checkbox` nativos; el temporizador con `aria-live="off"` y aviso final con `polite`                          |
| Alternativas visuales | Descripciones textuales en los diagramas de entrenamiento. En la evaluación, donde una descripción revelaría la respuesta, se documenta la limitación (C4 del test original) |
| Movimiento            | `prefers-reduced-motion` + preferencia `reduced_motion`: sin animaciones de transición ni contadores animados                                                                |
| Tamaño táctil         | ≥ 44 × 44 px (objetivo de 48), con separación ≥ 8 px                                                                                                                         |
| Zoom                  | Sin `maximum-scale`; la maquetación aguanta un 200 % de texto                                                                                                                |

## 8. Pruebas

| Prueba                            | Detalle                                                                                                                                              |
| --------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| Matriz de proyectos de Playwright | `Pixel 7` (412), `Galaxy S9+` / 360 px, **320 px** personalizado, `iPhone 14` (WebKit), `iPad Mini`, `Desktop Chrome` 1280                           |
| Desbordamiento                    | Ayudante `expectNoHorizontalOverflow(page)` en **todas** las páginas y en cada tipo de ejercicio, incluidos los de L4 y los módulos de la evaluación |
| Flujo rápido                      | Inicio → 5 min → primer ejercicio en 2 toques                                                                                                        |
| Offline                           | `context.setOffline(true)` a mitad de la sesión y de la evaluación; recarga; reconexión; sin duplicados en el servidor                               |
| Accesibilidad                     | `@axe-core/playwright` en Inicio, sesión, evaluación y progreso (sin violaciones serias o críticas)                                                  |
| Teclado                           | Sesión completa solo con teclado                                                                                                                     |
| Táctil                            | Tamaño mínimo de los objetivos medido en la sesión                                                                                                   |
| Capturas                          | Capturas por proyecto, para revisarlas a mano                                                                                                        |
| Dispositivo real                  | Lista de comprobación manual en Android (Chrome) y, si es posible, iPhone (Safari): instalación, offline, teclado numérico, giro de pantalla         |

## 9. Riesgos

| Riesgo                                                      | Mitigación                                                                             |
| ----------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `Session.vue` es grande; refactorizarlo puede romper flujos | Extraer componentes (barra superior, hoja de feedback) con las E2E existentes como red |
| Safari/iOS: IndexedDB y SW con particularidades             | Proyecto WebKit en E2E; `storage.persist()`; reintentos de la cola                     |
| Ocultar la barra inferior durante una sesión confunde       | Botón ✕ siempre visible y confirmación al salir                                        |
| Actualización del SW a mitad de una evaluación              | Actualización manual y diferida (§6)                                                   |

## Notas de implementación (1.2.0)

- Barra inferior Inicio · Entrenar · Evaluar · Progreso · Más (D26), hoja «Más» con el resto de secciones y
  «Perfil y ajustes»; modo foco sin barra en `/train/sessions/*` y `/evaluation/*/run`; barra de acciones fija con
  `env(safe-area-inset-bottom)`; `viewport-fit=cover` y metadatos de iOS.
- Inicio en un toque (5/10/15/30 min) en el Inicio; indicador global de respuestas pendientes en la cabecera.
- Service worker versionado por build (`/sw.js?v=<build>`) sin `skipWaiting` automático: aviso «Actualizar» que no
  aparece durante la evaluación. `storage.persist()` al encolar la primera respuesta sin conexión.
- Manifest: `id`, `display_override`, accesos directos Entrenar · Evaluación · Progreso. **Pendiente**: `screenshots`.
- E2E: matriz `mobile` (Pixel 7), `w360`, `w320`, `iphone14`, `ipad-mini`, `desktop-wide` (1440) en
  `tests/e2e/responsive.spec.ts`: 15 páginas sin desbordamiento horizontal y axe WCAG 2.1 A/AA sin violaciones graves.
  WebKit real con `E2E_WEBKIT=1` (requiere librerías del sistema).
