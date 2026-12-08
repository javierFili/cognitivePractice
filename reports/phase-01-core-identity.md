# Fase 1 — Core & Identity

Fecha: 2026-12-04 · Estado: ✅

## Entregado

- Proyecto Laravel 13.45 con starter kit Vue (Inertia 3, Tailwind 4, reka-ui), Wayfinder y vite-plus.
- MySQL 8 para desarrollo (`cognitive_x`) y pruebas (`cognitive_x_test`); colas, caché y sesiones en base de datos.
- Registro solo por invitación (gestión en Perfil → Invitaciones), roles owner/admin/learner, comando
  `cognitive:create-owner`, 2FA y passkeys de Fortify.
- Perfil de aprendizaje, preferencias (zona horaria, duración por defecto, modo guiado, temporizador, IA),
  sesiones y dispositivos con revocación.
- Layout con barra lateral, navegación inferior en móvil, apariencia clara/oscura, interfaz en español.

## Pruebas

Autenticación, registro por invitación, preferencias, sesiones/dispositivos e invitaciones (Pest, MySQL).

## Decisiones

- UUID como clave pública de recursos; acceso siempre a través de relaciones del usuario (404 para recursos ajenos).
- Sin commits: el repositorio git se gestiona localmente y el propietario hace commit/push.
