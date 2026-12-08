# COGNITIVE X

Plataforma personal de entrenamiento cognitivo y aprendizaje adaptativo: un programa de 90 días con sesiones
diarias de 5–30 minutos sobre lógica, pensamiento crítico, matemáticas, pensamiento computacional,
programación e inglés técnico. Un motor adaptativo determinista ajusta la dificultad por habilidad y un tutor
de IA (opcional) explica, da pistas socráticas y redacta resúmenes.

**Stack:** Laravel 13 · Vue 3 + TypeScript · Inertia 3 · Tailwind 4 · MySQL 8 · Pest · Vitest · Playwright · ECharts.
Sin Docker ni Redis: colas, caché y sesiones en base de datos.

## Funcionalidades

- **Cuentas por invitación** con roles (owner/admin/learner), 2FA, passkeys, sesiones y dispositivos.
- **Banco de contenido validado**: 6 dominios, 24 habilidades, 67 temas y más de 500 ejercicios de 20 tipos
  (opción única/múltiple, numérico, secuencias, emparejar, ordenar, rejillas lógicas, memoria, trazado y
  depuración de código, cloze, lectura…). Cada ejercicio pasa por el mismo validador: estructura, contenido,
  autoevaluación de la clave y explicación.
- **Sesiones** de 5/10/15/30 minutos por módulos (M1 recuperar · M2 foco con micro-lección, guiado e
  independiente · M3 complemento) y reflexión con autoclasificación de errores. Intentos inmutables e
  idempotentes; escalera de ayuda (plan o 60 s), modo sin ayuda, pausa y abandono registrados en el servidor.
- **Motor adaptativo** (`adaptive-v2`): indicadores de precisión, consistencia, autonomía, retención y
  transferencia; avance por dominio sin calendario, detección de memorización, clasificación de errores,
  repasos de verificación y registro auditable de cada decisión (Mi progreso → Decisiones).
- **Programa de 90 días** versionado, con fases, días de descanso, reprogramación y objetivos semanales.
- **Evaluaciones** personales: revisión semanal, formas paralelas de día 30/60/90 con comparación ajustada por
  dificultad y la Forma B del instrumento externo como control independiente.
- **Cuaderno** de notas opcional y «Practicar este error».
- **Tutor IA** (Anthropic Claude, OpenAI o DeepSeek): explicaciones, pistas sin revelar la respuesta, chat,
  análisis de errores y generación de ejercicios con revisión humana obligatoria. Límites diarios y
  presupuestos mensuales; todo funciona sin IA.
- **PWA instalable** con modo sin conexión: la sesión abierta sigue funcionando offline, las respuestas se
  guardan en IndexedDB y se sincronizan de forma idempotente al reconectar.
- **Informes semanales** automáticos (lunes 06:00) con comparación con la semana anterior, imprimibles, y
  resumen opcional del tutor.
- **Exportación** de todos tus datos (JSON) y de tus respuestas (CSV).

## Requisitos

PHP 8.3+ (extensiones `intl`, `mbstring`, `pdo_mysql`, `bcmath`), Composer 2, Node 22+, MySQL 8.

## Instalación local

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# Edita .env: DB_DATABASE, DB_USERNAME, DB_PASSWORD (y opcionalmente la sección de IA)
php artisan migrate --seed          # catálogo, banco de ejercicios, evaluaciones y prompts (sin datos falsos)
php artisan cognitive:create-owner  # crea la cuenta propietaria (la contraseña se pide por consola)
npm run build                       # o `composer run dev` para desarrollo con recarga
php artisan serve
```

Para que se generen los informes semanales, ejecuta el planificador (`php artisan schedule:work` en local o la
entrada de cron indicada en [DEPLOYMENT_UBUNTU_NGINX.md](DEPLOYMENT_UBUNTU_NGINX.md)).

## Comandos útiles

| Comando                                                               | Qué hace                                                                                    |
| --------------------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| `php artisan content:import --strict`                                 | Importa/actualiza el banco desde `database/content` (versiona cambios, rechaza lo inválido) |
| `php artisan assessments:build {email} [weekly\|day30\|day60\|day90]` | Prepara una evaluación personal (se construye sola al empezarla)                            |
| `php artisan adaptive:replay {email} [--skill=]`                      | Recalcula el motor sobre el historial sin escribir nada (auditoría)                         |
| `php artisan reports:weekly [--user=] [--week=Y-m-d] [--no-ai]`       | Genera los informes semanales (idempotente)                                                 |
| `php artisan cognitive:create-owner`                                  | Crea el propietario                                                                         |
| `scripts/backup.sh [destino]`                                         | Copia de seguridad de MySQL y `storage/app` con retención                                   |

## Pruebas

```bash
php artisan test                    # backend (base cognitive_x_test)
npm test                            # componentes y utilidades (Vitest)
npm run types:check && npm run check
npm run build && npm run test:e2e   # E2E con Playwright (base cognitive_x_e2e)
```

Detalles en [TESTING.md](TESTING.md).

## Documentación

- [ARCHITECTURE.md](ARCHITECTURE.md) — monolito modular, módulos de dominio y flujo de datos
- [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) — modelo de datos
- [ADAPTIVE_ENGINE.md](ADAPTIVE_ENGINE.md) — motor adaptativo
- [CONTENT_GUIDELINES.md](CONTENT_GUIDELINES.md) — cómo escribir y validar ejercicios
- [AI_INTEGRATION.md](AI_INTEGRATION.md) — proveedores, límites, costos y seguridad de la IA
- [SECURITY.md](SECURITY.md) — modelo de seguridad
- [DEPLOYMENT_UBUNTU_NGINX.md](DEPLOYMENT_UBUNTU_NGINX.md) — despliegue en producción
- [ROADMAP.md](ROADMAP.md), [CHANGELOG.md](CHANGELOG.md), [known-issues.md](known-issues.md), `reports/`
