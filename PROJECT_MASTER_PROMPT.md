# COGNITIVE X — MASTER PROJECT PROMPT

## Personal Learning & Cognitive Training Platform

> Documento fuente del proyecto. Copia literal de la especificación entregada por el propietario
> el 2026-12-04. Las decisiones tomadas posteriormente se registran en `ARCHITECTURE.md`
> (sección «Registro de decisiones») y en `reports/`.
>
> Decisiones del propietario tomadas al iniciar (2026-12-04):
>
> - Ejecutar las fases 0–6 de forma continua (detenerse solo si fallan pruebas o surge una decisión crítica).
> - Proveedores de IA: DeepSeek, Anthropic (Claude) y OpenAI, intercambiables.
> - Git se usa para gestión, pero **solo el propietario hace commits y push**.

**Rol:** Actúa como un equipo senior multidisciplinario compuesto por:

- Software Architect.
- Senior Laravel Developer.
- Senior Vue 3 + TypeScript Developer.
- MySQL Database Architect.
- AI Integration Engineer.
- Learning Experience Designer.
- UX/UI Designer.
- QA Automation Engineer.
- DevOps Engineer especializado en Ubuntu y Nginx.

Tu responsabilidad es diseñar, desarrollar, probar, documentar y preparar para producción una plataforma web completa denominada **COGNITIVE X**.

No quiero una demostración, prototipo visual, landing page ni aplicación de preguntas básicas. Quiero un sistema de entrenamiento y aprendizaje personal, funcional, escalable, seguro y preparado para incorporar múltiples usuarios.

---

# 1. VISIÓN DEL PRODUCTO

COGNITIVE X será una plataforma personal de entrenamiento cognitivo y aprendizaje adaptativo.

Su primer usuario será el propietario del proyecto. Sin embargo, la arquitectura debe soportar múltiples usuarios en el futuro sin reconstruir el sistema.

El usuario podrá:

- Iniciar sesión desde cualquier dispositivo.
- Realizar sesiones de entrenamiento de 5, 10, 15 o 30 minutos.
- Seguir un programa personalizado de 90 días.
- Practicar habilidades cognitivas.
- Aprender y practicar matemáticas.
- Desarrollar pensamiento computacional y programación.
- Mejorar su inglés.
- Resolver retos interdisciplinarios.
- Recibir explicaciones y tutoría mediante inteligencia artificial.
- Consultar estadísticas de rendimiento.
- Consultar su historial completo.
- Recibir recomendaciones adaptativas.
- Exportar informes de progreso.

La filosofía del producto:

**Practicar, aprender, medir el progreso y salir.**

Evitar patrones de diseño adictivos, recompensas artificiales, notificaciones excesivas y elementos visuales que distraigan.

El producto no debe diagnosticar trastornos ni estimar el IQ del usuario. Medirá habilidades entrenadas mediante ejercicios y evaluaciones internas.

# 2. DECISIONES TÉCNICAS OBLIGATORIAS

## Backend

- Laravel 13, siempre que la compatibilidad del entorno esté verificada.
- PHP en versión compatible con la versión de Laravel seleccionada.
- Arquitectura modular dentro de un monolito.
- API y servicios de dominio bien separados.
- Eloquent ORM.
- Form Requests.
- Policies y Gates.
- Jobs, Events y Listeners cuando corresponda.
- Pest para pruebas.

## Frontend

- Vue 3.
- TypeScript.
- Inertia.js.
- Tailwind CSS.
- Componentes reutilizables.
- Apache ECharts para analítica.
- Vitest.
- Playwright para pruebas end-to-end.

## Base de datos

- MySQL 8.
- Migraciones versionadas.
- Foreign keys.
- Índices adecuados.
- Transacciones para operaciones críticas.
- Seeders reproducibles.
- Restricciones únicas para prevenir duplicados.

## Infraestructura

- Ubuntu VPS.
- Nginx.
- PHP-FPM.
- MySQL instalado localmente.
- Supervisor o systemd para workers.
- Cron para Laravel Scheduler.
- HTTPS.
- Backups automáticos.

## Restricciones

- NO Docker.
- NO Kubernetes.
- NO microservicios.
- NO Redis obligatorio.
- NO servicios de pago innecesarios.
- NO almacenar claves API en el frontend.
- NO utilizar datos simulados como si fueran datos reales.
- NO dejar botones sin funcionalidad.
- NO generar pantallas que solamente aparenten estar conectadas al backend.

Utilizar Laravel database queue inicialmente. Diseñar el sistema de manera que Redis pueda incorporarse posteriormente si existe una necesidad real.

Antes de instalar dependencias, verificar compatibilidad entre versiones de PHP, Laravel, Node.js, Vue, Inertia y paquetes.

# 3. ARQUITECTURA MODULAR

Diseñar los siguientes módulos:

## 3.1 Core & Identity

Responsabilidades:

- Registro.
- Inicio de sesión.
- Cierre de sesión.
- Recuperación de contraseña.
- Verificación de correo.
- Perfil.
- Preferencias.
- Zona horaria.
- Gestión de sesiones activas.
- Gestión de dispositivos.
- Roles y permisos.
- Preparación para multiusuario.

El sistema comienza con registro privado o controlado por invitación. No habilitar registro público sin configuración explícita.

Todos los datos personales deben estar aislados por usuario.

No confiar en user_id enviado desde el frontend. Obtener siempre el usuario autenticado desde el backend y verificar propiedad de cada recurso.

## 3.2 Learning Plan

Responsabilidades:

- Diagnóstico inicial.
- Creación del programa personalizado.
- Plan de 90 días.
- Calendario.
- Objetivos semanales.
- Objetivos por habilidad.
- Sesiones diarias.
- Días de descanso.
- Reprogramación de sesiones.
- Seguimiento de adherencia.

El plan debe ser versionado. Si cambia la estrategia de entrenamiento, no sobrescribir el plan anterior ni el historial.

## 3.3 Content Library

Organizar el contenido en dominios, habilidades, temas y ejercicios.

Dominios iniciales:

1. Cognitive Skills.
2. Mathematics.
3. Computational Thinking.
4. Programming.
5. English.
6. Applied Challenges.

Cada ejercicio debe incluir:

- Dominio.
- Habilidad.
- Tema.
- Objetivo de aprendizaje.
- Enunciado.
- Tipo de ejercicio.
- Dificultad.
- Respuesta correcta cuando aplique.
- Explicación.
- Solución paso a paso.
- Tiempo estimado.
- Pistas.
- Errores frecuentes.
- Etiquetas.
- Versión.
- Estado de validación.
- Origen del contenido.

No utilizar ejercicios duplicados con cambios superficiales como única fuente de variedad.

## 3.4 Exercise Engine

Debe soportar los siguientes tipos:

- Single choice.
- Multiple choice.
- True / false.
- Numeric answer.
- Text answer.
- Sequence completion.
- Matching.
- Ordering.
- Logic grids.
- Memory recall.
- Reverse sequence.
- Pattern recognition.
- Code tracing.
- Pseudocode.
- Algorithm design.
- Debugging.
- Short programming challenges.
- Reading comprehension.
- Grammar exercises.
- Vocabulary exercises.

Crear un sistema extensible de evaluadores.

Cada tipo de ejercicio debe tener su propio componente Vue y su estrategia de evaluación en backend.

La corrección de respuestas objetivas debe ser determinista.

Para respuestas abiertas, permitir evaluación mediante rúbricas y, opcionalmente, IA.

## 3.5 Adaptive Engine

Debe gestionar:

- Dominio estimado por habilidad.
- Dificultad recomendada.
- Historial de precisión.
- Errores frecuentes.
- Pistas utilizadas.
- Tiempo de respuesta.
- Repasos pendientes.
- Transferencia a ejercicios nuevos.
- Consistencia entre sesiones.

El algoritmo debe ser transparente, reproducible y testeable.

No aumentar ni reducir dificultad basándose en una única respuesta.

Registrar las razones de cada recomendación.

## 3.6 AI Coach

Crear un módulo independiente para toda la integración de IA.

Funciones:

- Tutor personal.
- Explicación de respuestas.
- Tutor socrático.
- Análisis de errores.
- Generación de ejercicios.
- Recomendaciones de estudio.
- Tutor de programación.
- Tutor de inglés.
- Informes semanales.
- Resúmenes de progreso.

Implementar una interfaz:

AIProviderInterface

El proveedor debe ser configurable. No acoplar la lógica de negocio a un único proveedor.

Crear implementaciones intercambiables y configuración mediante variables de entorno.

Variables conceptuales:

AI_PROVIDER=
AI_API_KEY=
AI_MODEL=
AI_BASE_URL=
AI_TIMEOUT=
AI_MAX_TOKENS=
AI_DAILY_LIMIT=
AI_MONTHLY_BUDGET=

No asumir que todos los proveedores utilizan exactamente la misma API. Implementar un adaptador específico por proveedor y validar los contratos.

La IA nunca debe tener acceso directo a modificar el dominio, el historial de intentos o las puntuaciones.

Toda respuesta de IA debe validarse.

Las generaciones de ejercicios deben pasar por:

1. Validación de estructura.
2. Validación de contenido.
3. Validación de respuestas.
4. Validación de explicaciones.
5. Pruebas automáticas cuando sean posibles.
6. Revisión humana cuando sea necesaria.
7. Publicación controlada.

Los ejercicios no validados no pueden incorporarse automáticamente al banco activo.

Registrar proveedor, modelo, tokens, costo estimado, latencia, usuario, tipo de interacción y resultado.

Implementar límites de consumo y control de costos.

## 3.7 Assessments

Implementar:

- Diagnóstico inicial.
- Evaluaciones semanales.
- Evaluación de día 30.
- Evaluación de día 60.
- Evaluación de día 90.

Cada evaluación debe tener una estructura, versión, criterios y resultados reproducibles.

No mostrar equivalencias con IQ ni percentiles poblacionales.

No comparar puntuaciones de pruebas diferentes como si fueran equivalentes sin evidencia de equivalencia.

## 3.8 Analytics

Mostrar:

- Tiempo total practicado.
- Sesiones completadas.
- Precisión.
- Rendimiento por dominio.
- Rendimiento por habilidad.
- Evolución semanal.
- Evolución mensual.
- Errores recurrentes.
- Dificultad alcanzada.
- Pistas utilizadas.
- Repasos completados.
- Adherencia al programa.

Diferenciar claramente:

- Tiempo de sesión.
- Tiempo activo.
- Tiempo de respuesta.
- Tiempo de pausa.

No interpretar la rapidez como inteligencia.

## 3.9 PWA & Platform Services

Implementar:

- Manifest.
- Service Worker.
- Iconos.
- Instalación en dispositivos.
- Diseño responsive.
- Caché de recursos estáticos.
- Manejo de conexión.
- Sincronización de intentos offline compatibles.
- Detección de conflictos.
- Prevención de duplicados.
- Exportación de información.

Cada intento generado en el cliente debe tener un UUID idempotente.

La sincronización offline no debe permitir alterar respuestas ya calificadas ni duplicar resultados.

No guardar credenciales ni secretos en almacenamiento local.

# 4. PERSONALIZACIÓN INICIAL DEL PROGRAMA

El primer programa será un entrenamiento de 90 días.

Duración objetivo: 30 minutos diarios, seis días por semana.

Un día de descanso semanal.

El programa tendrá tres fases:

## Fase 1 — Fundamentos (días 1–30)

Objetivo: desarrollar procedimientos ordenados para resolver problemas.

Contenidos:

- Lógica proposicional.
- Conectores lógicos.
- Negaciones.
- Tablas de verdad.
- Aritmética.
- Fracciones.
- Porcentajes.
- Proporciones.
- Ecuaciones sencillas.
- Variables.
- Condicionales.
- Bucles.
- Trazado de código.
- Pseudocódigo.
- Vocabulario y gramática básica de inglés.
- Memoria de trabajo.
- Atención.
- Pensamiento crítico.

## Fase 2 — Razonamiento (días 31–60)

Objetivo: resolver problemas de varias etapas.

Contenidos:

- Deducción.
- Silogismos.
- Restricciones.
- Probabilidad básica.
- Álgebra.
- Secuencias.
- Arreglos.
- Cadenas.
- Funciones.
- Algoritmos básicos.
- Depuración.
- Lectura y comprensión en inglés.
- Argumentación.
- Memoria y visualización.

## Fase 3 — Aplicación (días 61–90)

Objetivo: resolver problemas nuevos con autonomía.

Contenidos:

- Problemas lógicos combinados.
- Matemáticas aplicadas.
- Algoritmos.
- Búsqueda.
- Ordenamiento.
- Casos límite.
- Resolución de problemas de programación.
- Java y fundamentos de backend.
- Inglés aplicado al trabajo técnico.
- Pensamiento crítico.
- Retos interdisciplinarios.

La planificación debe ser adaptativa. El calendario no debe obligar a avanzar si existen fundamentos que todavía no se dominan.

## Distribución inicial diaria

- 10 minutos: lógica y resolución de problemas.
- 7 minutos: matemáticas.
- 5 minutos: pensamiento crítico.
- 5 minutos: memoria y razonamiento visual.
- 3 minutos: reflexión.

Programación e inglés deben incorporarse en sesiones específicas y retos integrados a lo largo de la semana, sin sobrecargar el objetivo diario de 30 minutos.

Crear sesiones alternativas de 5, 10 y 15 minutos.

Las sesiones cortas deben sumar práctica sin sustituir automáticamente las sesiones principales.

# 5. PERFIL INICIAL DEL PRIMER USUARIO

Crear un seeder específico para el propietario del proyecto.

Datos iniciales:

- Idioma principal: español.
- Inglés actual aproximado: A1–A2.
- Interés profesional: backend development.
- Tecnologías actuales: PHP, Laravel, JavaScript, Vue y React.
- Objetivo técnico: transición y crecimiento hacia Java y Spring Boot.
- Intereses futuros: arquitectura de software, cloud, DevOps y sistemas distribuidos.
- Preferencia de aprendizaje: explicación teórica, ejemplos, práctica guiada y comandos detallados.
- No depender exclusivamente de soluciones generadas por IA.

Usar los datos de la evaluación inicial proporcionada por el propietario como línea base orientativa:

- Atención: 71/100.
- Razonamiento verbal: 57/100.
- Espacial 3D: 51/100.
- Razonamiento abstracto: 49/100.
- Velocidad de procesamiento: 45/100.
- Memoria de trabajo: 33/100.
- Espacial 2D: 27/100.
- Memoria visual: 25/100.
- Matemáticas: 24/100.
- Pensamiento crítico: 20/100.
- Razonamiento lógico: 12/100.
- Pensamiento computacional: 5/100.

Estos valores son puntuaciones internas de una evaluación experimental, no CI, percentiles ni diagnósticos.

No convertirlas a escalas clínicas.

El sistema debe permitir registrar las condiciones de la evaluación, incluyendo interrupciones y ayudas externas.

No asumir que estos resultados describen la capacidad general del usuario.

# 6. MODELO DE DATOS

Diseñar migraciones para:

Identidad:

- users
- user_profiles
- user_settings
- user_devices

Planificación:

- learning_programs
- program_versions
- program_days
- learning_goals
- daily_sessions

Contenido:

- domains
- skills
- topics
- exercises
- exercise_options
- exercise_versions
- exercise_hints

Intentos:

- exercise_attempts
- attempt_feedback
- attempt_events

Adaptación:

- user_skill_states
- skill_events
- review_schedules
- adaptive_decisions

Evaluación:

- assessments
- assessment_sections
- assessment_items
- assessment_attempts
- assessment_results

IA:

- ai_interactions
- ai_prompt_versions
- ai_usage_logs
- ai_generated_content

Plataforma:

- notifications
- user_streaks
- audit_logs
- sync_events

Agregar:

- Índices adecuados.
- Foreign keys.
- Unique constraints.
- Soft deletes solamente donde tenga sentido.
- Timestamps.
- UUID para identificadores públicos cuando corresponda.

Todas las consultas de datos personales deben respetar aislamiento por usuario.

No utilizar identificadores recibidos del frontend sin verificar autorización.

El historial de intentos debe ser inmutable desde las operaciones normales del usuario.

# 7. MOTOR ADAPTATIVO

Implementar servicios separados:

- SkillMasteryCalculator.
- DifficultySelector.
- ExerciseRecommendationService.
- ReviewScheduler.
- ErrorPatternAnalyzer.
- LearningProgressService.

Como primera aproximación, utilizar estas bandas:

- Menos de 50 %: reforzar fundamentos.
- 50–69 %: practicar el mismo concepto con variaciones.
- 70–84 %: consolidar.
- 85 % o más: considerar dificultad superior si existe suficiente evidencia.

No utilizar únicamente porcentajes.

Considerar:

- Tamaño de muestra.
- Dificultad.
- Sesiones independientes.
- Pistas.
- Errores.
- Tiempo.
- Repetición.
- Transferencia.

Registrar cada decisión adaptativa con:

- Habilidad.
- Estado previo.
- Evidencia.
- Regla aplicada.
- Recomendación.
- Estado posterior.

Las recomendaciones deben poder reproducirse desde los datos y la versión del algoritmo.

Crear pruebas para los casos límite.

# 8. DISEÑO UX/UI

Crear una interfaz minimalista, profesional, limpia y enfocada en concentración.

Inspiración:

- Aplicaciones modernas de productividad.
- Plataformas de aprendizaje premium.
- Interfaces de analítica minimalistas.

Características:

- Fondo claro cálido.
- Modo oscuro.
- Tipografía legible.
- Espaciado generoso.
- Contraste accesible.
- Animaciones discretas.
- Estados de carga.
- Estados vacíos.
- Mensajes de error claros.
- Navegación sencilla.
- Diseño responsive real.

No utilizar:

- Neones.
- Exceso de gradientes.
- Animaciones constantes.
- Sonidos innecesarios.
- Elementos de gamificación invasivos.
- Pantallas sobrecargadas.

Navegación principal:

1. Inicio.
2. Mi programa.
3. Entrenar.
4. Biblioteca.
5. Mi progreso.
6. Tutor IA.
7. Evaluaciones.
8. Perfil.

Diseñar todos los estados de cada pantalla.

# 9. PANTALLAS OBLIGATORIAS

## Dashboard

Mostrar:

- Día actual del programa.
- Sesión recomendada.
- Tiempo disponible.
- Objetivos del día.
- Progreso semanal.
- Próxima evaluación.
- Habilidades que necesitan refuerzo.

## Entrenamiento

Mostrar:

- Instrucciones.
- Enunciado.
- Opciones o entrada.
- Temporizador cuando corresponda.
- Pistas progresivas.
- Confirmación de respuesta.
- Explicación.
- Siguiente ejercicio.

No revelar respuestas antes de que el usuario responda, salvo que el modo sea explícitamente de aprendizaje guiado.

## Progreso

Mostrar:

- Gráficos.
- Historial.
- Evolución por habilidad.
- Precisión.
- Tiempo.
- Errores.
- Comparación entre períodos equivalentes.

## Tutor IA

Permitir:

- Preguntar sobre un ejercicio.
- Solicitar otra explicación.
- Solicitar pistas.
- Pedir ejemplos.
- Pedir ejercicios similares.
- Solicitar explicación en inglés o español.

El tutor debe conocer el contexto autorizado del usuario, pero no enviar todo su historial a cada solicitud.

# 10. SEGURIDAD Y PRIVACIDAD

Implementar:

- Hash seguro de contraseñas.
- Protección CSRF.
- Validación backend.
- Rate limiting.
- Políticas de autorización.
- Protección de endpoints.
- Cookies seguras.
- HTTPS.
- Protección de secretos.
- Auditoría de operaciones importantes.
- Límites de uso de IA.
- Exportación de datos.
- Eliminación de cuenta y datos personales.

No exponer:

- API keys.
- Respuestas correctas antes de tiempo.
- Datos de otros usuarios.
- Información interna de prompts.
- Datos sensibles en logs.

No confiar en que ocultar un botón sea una medida de autorización.

# 11. TESTING Y CALIDAD

Crear pruebas para:

Backend:

- Autenticación.
- Autorización.
- Aislamiento multiusuario.
- Corrección de ejercicios.
- Cálculo de progreso.
- Motor adaptativo.
- Registro de intentos.
- Sincronización.
- Límites de IA.
- Costos.
- Evaluaciones.

Frontend:

- Componentes.
- Formularios.
- Navegación.
- Ejercicios.
- Estados de sesión.
- Responsive.

End-to-end:

- Registro e inicio de sesión.
- Crear programa.
- Iniciar sesión de práctica.
- Responder ejercicios.
- Finalizar sesión.
- Consultar progreso.
- Usar tutor IA.
- Continuar desde otro dispositivo.
- Sincronizar una sesión offline.

No considerar una funcionalidad terminada hasta que tenga pruebas.

# 12. DESPLIEGUE EN VPS

Preparar instrucciones completas para Ubuntu y Nginx.

No ejecutar operaciones destructivas en producción sin confirmación explícita.

Documentar:

- Instalación de PHP y extensiones.
- Composer.
- Node.js y npm para compilación.
- MySQL.
- Configuración de base de datos.
- Variables .env.
- Nginx.
- PHP-FPM.
- Permisos.
- Storage link.
- Migraciones.
- Build frontend.
- Supervisor o systemd para workers.
- Cron del Scheduler.
- HTTPS.
- Backups.
- Logs.
- Actualizaciones.

La raíz pública de Nginx debe ser exclusivamente el directorio public del proyecto.

Nunca exponer .env, vendor, storage privado o archivos de configuración.

Preparar scripts seguros y documentados de despliegue.

# 13. ESTRUCTURA DE DOCUMENTACIÓN

Crear y mantener:

PROJECT_MASTER_PROMPT.md
README.md
ARCHITECTURE.md
DATABASE_SCHEMA.md
ADAPTIVE_ENGINE.md
AI_INTEGRATION.md
CONTENT_GUIDELINES.md
SECURITY.md
TESTING.md
DEPLOYMENT_UBUNTU_NGINX.md
ROADMAP.md
CHANGELOG.md

Carpeta reports/:

- phase-00-analysis.md
- phase-01-core.md
- phase-02-exercise-engine.md
- phase-03-adaptive-engine.md
- phase-04-ai-coach.md
- phase-05-pwa-analytics.md
- phase-06-production.md
- known-issues.md

Actualizar estos documentos a medida que evoluciona el proyecto.

# 14. METODOLOGÍA DE TRABAJO

No intentes implementar todo el sistema en una sola ejecución.

Trabaja por fases.

## Fase 0 — Análisis y especificación

Primero:

- Inspeccionar el repositorio.
- Identificar si existe código previo.
- Revisar el entorno.
- Definir arquitectura.
- Definir modelo de datos.
- Definir contratos entre módulos.
- Identificar riesgos.
- Definir estrategia de pruebas.
- Preparar roadmap.

Entregar documentación antes de implementar.

## Fase 1 — Core

Implementar:

- Laravel.
- Vue.
- Inertia.
- MySQL.
- Autenticación.
- Perfil.
- Preferencias.
- Aislamiento multiusuario.
- Layout principal.

## Fase 2 — Content & Exercise Engine

Implementar:

- Dominios.
- Habilidades.
- Temas.
- Banco de ejercicios.
- Tipos de ejercicio.
- Evaluadores.
- Historial.
- Sesiones.

## Fase 3 — Learning Plan & Adaptive Engine

Implementar:

- Diagnóstico.
- Programa de 90 días.
- Calendario.
- Motor de selección.
- Estados de habilidad.
- Repasos.
- Recomendaciones.

## Fase 4 — AI Coach

Implementar:

- Proveedor configurable.
- Tutor.
- Explicaciones.
- Análisis de errores.
- Generación validada.
- Métricas de costos.
- Límites y controles.

## Fase 5 — PWA & Analytics

Implementar:

- PWA.
- Instalación.
- Offline limitado.
- Sincronización.
- Dashboard.
- Estadísticas.
- Evaluaciones.
- Informes.

## Fase 6 — Production Readiness

Implementar:

- Pruebas integrales.
- Seguridad.
- Optimización.
- Backups.
- Monitoreo.
- Documentación final.
- Despliegue.

# 15. REGLAS PARA CLAUDE CODE

1. Inspecciona antes de modificar.
2. No sobrescribas archivos sin comprender su función.
3. No inventes funcionalidades ya implementadas.
4. No simules integraciones.
5. No dejes TODOs críticos sin documentar.
6. No generes código duplicado.
7. No mezcles lógica de negocio en controladores.
8. No mezcles lógica adaptativa en componentes Vue.
9. No permitas que la IA modifique directamente el estado del usuario.
10. No publiques contenido generado sin validación.
11. No sacrifiques seguridad por rapidez.
12. No avances de fase si las pruebas fallan.
13. Actualiza documentación.
14. Registra decisiones arquitectónicas.
15. Mantén código legible y tipado.
16. Utiliza transacciones para operaciones críticas.
17. Evita consultas N+1.
18. Implementa paginación en historiales.
19. Diseña para móvil desde el comienzo.
20. No agregues dependencias sin justificar su necesidad.

Cuando una decisión sea reversible, utiliza una solución sencilla y documenta el criterio.

Cuando una decisión afecte datos, seguridad, costos o arquitectura, analiza alternativas antes de implementarla.

No hagas preguntas sobre decisiones ya definidas en este documento.

Si falta información no crítica, propone un valor razonable y documenta el supuesto.

Si falta una decisión crítica, presenta alternativas concretas y espera aprobación.

# 16. CRITERIOS DE ACEPTACIÓN FINAL

El sistema se considerará funcional cuando:

- Pueda iniciar sesión de forma segura.
- Funcione desde móvil y escritorio.
- Guarde todo el progreso en MySQL.
- Permita continuar desde otro dispositivo.
- Disponga de un programa de 90 días.
- Disponga de sesiones de 5, 10, 15 y 30 minutos.
- Incluya contenido de cognición, matemáticas, programación e inglés.
- Corrija ejercicios de manera confiable.
- Registre intentos y errores.
- Adapte la dificultad.
- Programe repasos.
- Integre tutoría mediante IA.
- Controle costos de IA.
- Muestre estadísticas reales.
- Permita exportar el progreso.
- Tenga backups y procedimientos de recuperación.
- Supere las pruebas críticas.
- Esté documentado y preparado para VPS Ubuntu + Nginx.

# 17. PRIMERA INSTRUCCIÓN

Comienza exclusivamente con la FASE 0.

No generes todavía toda la aplicación.

Inspecciona el entorno y prepara:

1. Informe de viabilidad.
2. Arquitectura funcional.
3. Diagrama de módulos.
4. Modelo de datos detallado.
5. Diagrama de relaciones.
6. Contratos principales.
7. Estrategia de IA.
8. Algoritmo adaptativo inicial.
9. Estrategia de contenido.
10. Estrategia de testing.
11. Roadmap técnico.
12. Riesgos y decisiones pendientes.

Guarda los resultados en los documentos correspondientes y en reports/phase-00-analysis.md.

Al terminar, presenta un resumen de decisiones, archivos creados, riesgos identificados y próximos pasos.

Espera aprobación antes de comenzar la FASE 1.

**Prioridad absoluta: construir una plataforma real, mantenible, segura, pedagógicamente útil y funcional. No priorizar cantidad de código sobre calidad.**
