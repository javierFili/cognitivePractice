# Fase 6 — Producción

Fecha: 2026-12-04 · Estado: ✅

## Entregado

- `SecurityHeaders`: CSP con nonce por solicitud, `X-Frame-Options`, `nosniff`, `Referrer-Policy`,
  `Permissions-Policy`, COOP y HSTS en HTTPS. Cookie `appearance` restringida a valores conocidos.
- Traducciones al español (`lang/es`: auth, passwords, pagination, validation) y `APP_LOCALE=es` por defecto.
- Pruebas E2E con Playwright contra un servidor real y base `cognitive_x_e2e`: login, páginas principales sin
  errores de consola/CSP, cabeceras, PWA, flujo de entrenamiento con respuesta offline, exportación y móvil.
- `scripts/backup.sh`: volcado MySQL verificado + `storage/app`, sumas SHA-256 y retención.
- Documentación: README, SECURITY, DEPLOYMENT_UBUNTU_NGINX, CHANGELOG, known-issues, informes de fase;
  AI_INTEGRATION, TESTING y `.env.example` actualizados a la configuración real.

## Resultado de las verificaciones finales

Ver la sección de verificación en el resumen de entrega (PHP, Vitest, vue-tsc, lint, build y E2E).
