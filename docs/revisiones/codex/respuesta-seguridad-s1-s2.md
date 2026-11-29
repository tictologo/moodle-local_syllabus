# Respuesta a la revisión de seguridad de S1 y S2

Fecha: 29 nov 2026. Informe: `2026-11-29-seguridad-s1-s2.md`. Correcciones en la versión 0.2.1 (2026112903), rama `claude/project-thread-lc9sj6`.

| # | Hallazgo | Resolución |
| --- | --- | --- |
| 1 | Decisión de catálogo no atómica con el contenido revisado | Todo escritor del catálogo y de los RAI toma el bloqueo común de escrituras, lee y revalida dentro de él. Prueba: `test_correction_during_the_wait_is_not_verified`. |
| 2 | Escrituras de unidad con estado y SNIES obsoletos | Edición, archivado, reactivación y registro calificado bajo el mismo bloqueo; la unidad se lee y valida dentro de él y solo se escriben los campos que cambian. Pruebas: `test_stale_snies_is_not_restored_silently`, `test_archiving_needs_the_write_lock`. |
| 3 | Archivados reutilizables en referencias nuevas | La excepción vale por campo y, en las ofertas, por combinación modalidad-lugar y componente (`unit_service::referenced_items`). Prueba: `test_archived_element_is_kept_only_where_it_was`. |
| 4 | Alta de referencias y cambios de catálogo sin control común | Mismo bloqueo; la unidad se valida de nuevo dentro de él al crear y editar. |
| 5 | Filas de ofertas sin límite | `unit_service::MAX_OFFERS` (20) en el servicio y en el formulario, antes de construir las filas. Prueba: `test_number_of_offers_is_bounded`. |
| 6 | Alerta normativa: a distancia e híbrida | Híbrida con componente virtual (D-074). A distancia: se mantiene la decisión de Alejandro, sede física con centros de atención tutorial (D-073, A11). Prueba: `test_hybrid_modality_needs_a_virtual_component`. |
| 7 | Denegaciones dispares para ids inexistentes | `permission_service::deny_not_found()` en las páginas de catálogo y de registro calificado y en el servicio. Prueba: `test_missing_registration_is_denied_and_recorded`. |
| 8 | Alerta normativa: datos migrados | Registros migrados sin inicio: estado «sin dato» y vigencia indeterminada (D-075). Prueba: `test_migrated_registration_has_unknown_validity`; la actualización real se comprobó en local. |

Sigue en S6 el coste de `visible_units` e `is_item_in_use`. Preguntas de Codex a Alejandro: D-072 aprobada, D-073 y A11 resueltas, A13 y A14 resueltas (D-075 para los datos migrados).
