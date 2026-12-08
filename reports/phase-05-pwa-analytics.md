# Fase 5 — PWA & Analytics

Fecha: 2026-12-04 · Estado: ✅

## Entregado

- PWA: `manifest.webmanifest`, iconos 192/512/maskable y apple-touch, `sw.js` (assets con hash cache-first,
  navegación network-first con copia de las páginas de sesión y `offline.html`), registro solo en producción,
  limpieza de páginas cacheadas al cerrar sesión.
- Offline: la página de sesión recibe los ejercicios pendientes (`upcoming`, sin registrar «mostrado»); sin
  conexión las respuestas se encolan en IndexedDB y el ejecutor avanza localmente; al reconectar `/sync` aplica
  la cola de forma idempotente y la página se recarga con la corrección.
- Informes semanales (`ProgressReportService`, `reports:weekly` programado los lunes 06:00): precisión,
  minutos, días activos, áreas, cambios de dominio por habilidad, errores frecuentes, comparación con la semana
  anterior y recomendaciones; resumen IA opcional solo con métricas agregadas; vista imprimible.
- Exportación: JSON completo de los datos del usuario y CSV de respuestas (protegido contra inyección de
  fórmulas), con registro de auditoría y límite `exports`.

## Pruebas

Informes (sin actividad → sin informe, idempotencia, narrativa sin datos personales, comando, HTTP y
aislamiento), exportaciones (sin secretos ni datos ajenos, CSV), ítems `upcoming` y sincronización.
