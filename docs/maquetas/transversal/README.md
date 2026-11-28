# Maqueta · Bloque 10: Transversal

Prototipo HTML (`prototipo.html`) con datos ficticios. Cubre las partes visibles de HU-GEN-04, 05, 06, 07 y 11. Las demás historias de GEN (permiso efectivo, aprobación reservada, API, prioridad y batería de pruebas) no tienen pantalla propia.

Qué muestra:

- **Inicio y navegación (HU-GEN-11):** módulos según el rol y la unidad; Equipo académico y Aprobaciones siempre en la cabecera; sin asignación vigente solo aparece el mensaje «no tiene unidades asignadas». El administrador ve Ajustes y Privacidad.
- **Notificaciones (HU-GEN-06):** campana con contador y lista con el catálogo N1 a N10, sin leer y leídas. El enlace reevalúa el permiso: la casilla «Mi asignación ya venció» muestra la denegación.
- **Preferencias de notificación:** una fila por evento, con canal de interfaz y de correo.
- **Historial inmutable (HU-GEN-04):** filtro por unidad, acción y registro; muestra la calidad del actor (suplente, administrador, Recepción CREA), las advertencias acusadas, el motivo de excepciones y retiros. Sin editar ni borrar. Otra unidad se deniega; el colaborador solo ve su asignatura.
- **Ajustes (HU-GEN-07):** zona horaria institucional (America/Bogota) y días de recordatorio (7, 1), con validación y un ejemplo de vigencia a las 23:59:59.
- **Privacidad (HU-GEN-05):** resumen de lo que se exporta y de lo que se elimina o se conserva sin anonimizar (D-038).

Propuestas de la maqueta que no están cerradas en la especificación: el administrador técnico no consulta el historial académico, y el colaborador de cartas solo ve el historial de su asignatura.
