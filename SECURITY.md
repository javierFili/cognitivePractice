# COGNITIVE X — Seguridad

## Modelo de amenazas (resumen)

Aplicación personal o de pocos usuarios, expuesta a Internet. Activos: credenciales, historial de aprendizaje,
claves de IA y presupuesto de IA. Adversarios: visitantes anónimos, un usuario autenticado curioso que intenta
ver datos de otro, y contenido malicioso (respuestas manipuladas, borradores de IA, texto en ejercicios).

## Controles

**Autenticación y cuentas**

- Registro solo por invitación; Fortify con verificación de correo, 2FA (TOTP) y passkeys.
- Contraseñas con hash (bcrypt/argon según configuración); en producción mínimo 12 caracteres con
  mayúsculas, minúsculas, números, símbolos y comprobación de filtraciones.
- Límite de intentos de inicio de sesión (5/min por correo + IP) y en 2FA.
- Sesiones en base de datos; cierre de otras sesiones y revocación de dispositivos en Perfil.

**Autorización y aislamiento**

- Todo recurso personal se carga a través de la relación del usuario autenticado
  (`$request->user()->relation()->where('uuid', …)`): un recurso ajeno responde 404 sin revelar su existencia.
- Identificadores públicos UUID; ids numéricos no se exponen en exportaciones.
- Gates por rol para administración (invitaciones, revisión de contenido IA, uso global de IA).
- Pruebas automáticas de aislamiento para sesiones, ítems, intentos, evaluaciones, informes, tutor y exportación.

**Integridad de los datos de aprendizaje**

- El cliente nunca recibe `answer_key` ni la corrección antes de responder; la corrección se calcula en el servidor.
- Intentos inmutables e idempotentes por `attempt_uuid`; reenviar con otra respuesta produce 409 y no altera nada.
- Eventos de sesión (mostrado, pista, solución, pausa…) se registran en el servidor; la sincronización offline
  acepta `submitted_at` solo dentro de una ventana de 7 días y nunca en el futuro.
- Claves de dispositivo almacenadas como hash SHA-256; dispositivo revocado → 403.

**Entrada y salida**

- Validación de todas las solicitudes (Form Requests / `validate`). Límite de tamaño de mensajes al tutor.
- El validador de contenido rechaza HTML activo, `javascript:` y manejadores `on*` en ejercicios (también los de IA).
- Las respuestas de IA se limpian (`strip_tags`, caracteres de control, longitud) y el Markdown se renderiza
  escapando primero. Filtro de fuga de respuesta en las pistas de IA.
- CSV de exportación protegido contra inyección de fórmulas (prefijo `'` en celdas que empiezan por `= + - @`).
- La cookie `appearance` (no cifrada) solo acepta `light|dark|system`.

**Cabeceras HTTP** (`App\Http\Middleware\SecurityHeaders`)

- `Content-Security-Policy` con nonce por solicitud para scripts (`script-src 'self' 'nonce-…'`),
  `object-src 'none'`, `frame-ancestors 'none'`, `base-uri 'self'`, `form-action 'self'`.
  Se omite solo mientras corre el servidor de desarrollo de Vite.
- `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`,
  `Permissions-Policy` restrictiva, `Cross-Origin-Opener-Policy: same-origin`, HSTS en HTTPS.

**Límites de uso**

- Rate limiters: `training` 120/min, `sync` 30/min, `ai` 10/min, `exports` 5/min por usuario.
- IA: interruptor global, límite diario por usuario y presupuestos mensuales por usuario y global; las
  llamadas bloqueadas se registran como `limited` y no llegan al proveedor.

**Secretos y privacidad**

- Claves API y credenciales solo en `.env` del servidor (fuera del repositorio, ignorado por git); nunca en el frontend.
- Los informes semanales envían a la IA solo métricas agregadas (sin nombre, correo ni contenido).
- Registro de auditoría (`audit_logs`) de operaciones sensibles con IP como HMAC; los metadatos con nombres
  sensibles se descartan.
- El service worker solo cachea recursos estáticos y las páginas de sesión de entrenamiento; al cerrar sesión se
  borran las páginas cacheadas. Nunca cachea JSON ni respuestas de otros orígenes.

## Operación

- `APP_DEBUG=false` y `APP_ENV=production` en producción; `DB::prohibitDestructiveCommands()` activo.
- Copias de seguridad cifradas en reposo según el destino (ver `scripts/backup.sh`; los archivos se crean con permisos 600).
- Actualizaciones: `composer audit` y `npm audit` periódicos.

## Reportar un problema

Es un proyecto personal: comunica cualquier hallazgo directamente al propietario del despliegue, sin publicarlo.
