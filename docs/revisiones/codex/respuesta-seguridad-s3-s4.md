# Respuesta a la revisión de seguridad de S3 y S4

Fecha: 29 nov 2026. Informe: `2026-11-29-seguridad-s3-s4.md`. Correcciones en la versión 0.4.1 (2026112906), rama `claude/project-thread-exdiy6`. Pruebas nuevas en `tests/local/assignment/assignment_hardening_test.php` y `tests/upgradelib_test.php`.

| # | Hallazgo | Resolución |
| --- | --- | --- |
| 1 | Escrituras de asignaciones con una autorización vencida durante la espera del bloqueo | `assign_institutional`, `assign_team`, `extend` y `revoke` cargan el objetivo y exigen el permiso dentro de `code_generator::with_lock()`, justo antes de la transacción; la decisión del historial es esa. Pruebas: `test_substitution_during_the_wait_denies_the_team_assignment`, `test_archiving_during_the_wait_denies_the_institutional_assignment`, `test_substitution_during_the_wait_denies_the_revocation`. |
| 2 | Selector de personas sin límite y con correo para cualquiera | `candidates()` rechaza más de `MAX_USERS` (20) conservados antes de cualquier consulta, limita la búsqueda a 30 y muestra los campos de `showuseridentity` solo con `moodle/site:viewuseridentity`; lo que no se muestra no se busca (D-078 c). Prueba: `test_candidates_are_bounded_and_hide_identity_without_permission`. |
| 3 | Un id de asignatura ajena revela su código | Solo se leen asignaturas activas de la unidad; el resto se nombra por el id recibido, igual para ajena e inexistente (sigue identificando la fila, CA-EQU-04.6). Prueba: `test_foreign_and_missing_subjects_get_the_same_answer`. |
| 4 | Migración 0.4.0 sin procedencia ni clave en reintento | La clave de `usermodified` se comprueba aparte del campo; las filas previas quedan como «legado sin evidencia», sin atribuirse a nadie, y la actualización avisa (D-078 a). Pruebas: `test_upgrade_keeps_existing_correspondences_as_legacy`, `test_interrupted_upgrade_creates_the_key`. |
| 5 | Ids de asignación ajenos e inexistentes con rastro distinto | `require_manage()` registra `notfound` sin unidad ni entidad cuando el actor no tiene relación con la unidad (capability, ámbito, acción, tipo); las denegaciones dentro de su unidad conservan su motivo. Prueba: `test_foreign_and_missing_assignments_leave_the_same_trace`. |
| 6 | Consultas N+1 en vacancias y referentes | `vacant_units_of()` resuelve la autoridad de todas las unidades en una consulta; la historia de referentes se pagina (20 por página) y carga los autores en una sola consulta. |

Preguntas de Codex a Alejandro, resueltas en D-078: correspondencias heredadas como legado sin evidencia; el principal en suplencia solo lee el programa (`REFERENT_EDIT`, `OUTCOME_EDIT`, `PLAN_EDIT` y `SUBJECT_CREATE` exigen autoridad; prueba `test_principal_only_reads_the_programme_during_a_substitution`); identidad del buscador según `showuseridentity`.
