# Respuesta a la revisión de seguridad de S15 (Codex)

- **Informe:** `docs/revisiones/codex/2026-12-01-seguridad-s15.md` (Codex, 1 dic 2026).
- **Dónde se corrige:** PR #66, rama `claude/project-thread-a8yur8`, versión 0.9.3 (2026120106), antes de fusionar S15.
- **Decisión de Alejandro:** D-094 (1 dic 2026), que acepta las recomendaciones a las cuatro preguntas del informe.

## Hallazgos

| # | Severidad | Estado | Qué se hizo | Prueba |
| --- | --- | --- | --- | --- |
| 1 | Mayor | Resuelto | La actualización ya no copia la revisión del ítem en todas las versiones. `local_syllabus_upgrade_package_revisions()` (`db/upgradelib.php`) toma la revisión de `traceability.syllabusrevid` de cada fotografía cuando la huella coincide y la revisión es de la asignatura del ítem. Si no se puede confirmar, usa la revisión del ítem, deja `package_revision_review` en el historial de la solicitud y avisa al administrador durante la actualización. Solo lee versiones sin revisión, así que repetirla no cambia nada. | `test_upgrade_package_revisions`: devolución y reenvío sobre A r1 y B r1, fotografía alterada, segunda ejecución sin cambios. |
| 2 | Mayor | Resuelto | `syllabus::get_revision` usa la columna solo para encontrar candidatos. Cada versión candidata debe estar íntegra, su fotografía debe fijar esa revisión y el ítem debe ser de la misma asignatura. Una versión alterada queda registrada como `package_altered` (canal `context`) y una con índice incoherente como `package_index_mismatch`. Ninguna de las dos concede. | `test_subject_and_revision_api`: índice desalineado y fotografía alterada, ambos denegados y registrados. |
| 3 | Mayor | Resuelto (D-094 a) | La adopción parte de los bloques de la versión íntegra de partida. Conserva los contextos de uso, el bloque de la solicitud, `sentby` y `timesent`. Fija de nuevo la carta, sus relaciones y su evaluación, la huella y la aprobación de la revisión adoptada, las contribuciones a los RAP sobre esa revisión y, si la hay, la entrega nueva. El adoptante queda en `traceability.adoption`, `createdby` y el historial. | `test_adoption`: actores distintos, nivel del plan cambiado después de la admisión, remitente, fecha, solicitud y contexto conservados, `createdby` del adoptante. |
| 4 | Mayor | Resuelto | `api\access::require_item()` y `require_context()` ya no evalúan dos veces. La decisión por asignación (`check_assigned`, sin `viewall`) es la única que autoriza, así que una asignación que vence entre dos comprobaciones no puede terminar concedida por la lectura global. | `test_api_without_global_reading` sigue cubriendo el rechazo. La ventana entre dos evaluaciones ya no existe porque solo hay una. |
| 5 | Mayor | Resuelto (D-094 e) | `syllabus_service::compare_revisions()` ordena por la secuencia curricular: longitud de la letra, luego la letra y luego el número de revisión. La usan la adopción simulada (`is_later`) y la lista de revisiones del formulario. | `test_curricular_order_of_revisions`: Z frente a AA en ambos sentidos, AZ frente a BA y la misma letra con distinto número. |
| 6 | Menor | Resuelto | `adoption::require_adopter()` comprueba la cuenta activa y `adoptpackage` (sin `doanything`) con denegación registrada. `tracking_action.php` la llama antes de leer el ítem o el estado de la simulación. La admisibilidad se sigue comprobando bajo el bloqueo. La descarga registra `version` (la pedida) y `servedversion` (la servida). | `test_pinned_files_of_the_package`: las descargas con versión 1 y 0 registran 1 y 0 como pedidas y 1 como servida. El rechazo de la adopción simulada ya lo cubre `test_simulated_adoption_resolves_the_blocks`. |
| 7 | Menor | Parcial | La descarga lee solo la versión pedida con una consulta acotada (`package_builder::version_row`). El costo del hook por proyecto en las lecturas de contexto queda como BD-12 en `notas-bd-produccion.md`, para medirlo y, si pesa, acordar un hook por lotes con Virtualización en S19. | Medición pendiente en S19. |
| 8 | Menor | Resuelto (D-094 d) | `adoption::adopt()` rechaza una llamada dentro de una transacción abierta (`$DB->transactions_forbidden()`) y el contrato 1.3.0 lo declara como precondición de `package::adopt`. La escritura y lo que resuelva la simulación van en un `try` que revierte la transacción ante cualquier fallo. | `test_adoption`: llamada dentro de una transacción rechazada, y fallo de la resolución simulada sin versión ni historial. |

## Preguntas para Alejandro

Las cuatro quedaron decididas en D-094 (1 dic 2026).

1. **Qué cambia al adoptar:** solo lo que depende de la revisión adoptada. El resto conserva la fotografía del envío (D-094 a).
2. **Planes en la ficha:** se incluyen todos los planes que toman la asignatura. Son códigos y nombres de planes, no contenido de otras cartas (D-094 b).
3. **Retención de archivos fijados:** en el MVP no se borra ninguno mientras exista la versión que lo fija. El plazo y quién autoriza el borrado se definirán con jurídica y archivo junto con A10, en S19 (D-094 c).
4. **Transacción del consumidor:** Syllabus la hace cumplir y no depende de un compromiso de Virtualización (D-094 d).

## Pendiente

- H7: medir el costo del hook por proyecto en S19 (BD-12).
- Recorrido HTTP de `pluginfile.php` con denegación uniforme (señalado en «Controles»): sigue cubierto por la prueba de servicio. Un escenario Behat de descarga queda para la pasada de Antigravity.
- Prueba de dos admisiones concurrentes: el bloqueo común es el mismo de las otras escrituras. La prueba de procesos paralelos queda para S19.
