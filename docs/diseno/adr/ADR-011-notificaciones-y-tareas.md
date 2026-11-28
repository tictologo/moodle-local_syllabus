# ADR-011 · Notificaciones con Messaging API y tareas programadas

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

HU-GEN-06 aprueba el catálogo N1–N10 (Q-36). D-036: America/Bogota y recordatorios a 7 y 1 días. A5 y D-044: alerta de vencimiento del registro calificado.

## Decisión

- Un proveedor de mensajes por fila N1–N10 en `db/messages.php`, nombres en `lang/en` y `lang/es`.
- Los observadores de eventos de Syllabus resuelven destinatarios en ese instante con el servicio de permiso (solo usuarios activos con lectura vigente) y envían con `message_send()`. El enlace siempre reevalúa el permiso.
- Tareas programadas: `send_assignment_reminders` (diaria, 7 y 1 días, configurable), `notify_registration_expiry` (diaria, 18 y 13 meses por defecto, D-044 c). `local_syllabus_reminder` evita envíos duplicados.
- La vigencia de las asignaciones se calcula al consultar, nunca por cron (HU-EQU-06).

## Alternativas descartadas

- Correo directo con `email_to_user`: ignora las preferencias de notificación del usuario.

## Consecuencias

- Pruebas con `redirectMessages()` y `phpunit_util::run_all_adhoc_tasks()`.
