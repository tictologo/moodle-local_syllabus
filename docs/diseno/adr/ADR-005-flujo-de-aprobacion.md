# ADR-005 · Motor común de remisión y decisión con huella de contenido

**Estado:** Aceptada (D-046, 28 nov 2026).

## Contexto

Cartas, planes, entregas de insumos, RAP y solicitudes comparten el ciclo borrador → pendiente → aprobado/devuelto, con retiro (D-034), aprobación con advertencias (D-025), acta en PDF (D-016), autoaprobación marcada (Q-51), suplencia (D-015) y cola por vacancia (D-017). CA-18 y HU-APR-10 prohíben decisiones concurrentes o sobre contenido modificado.

## Decisión

- Un servicio `\local_syllabus\local\workflow\decision_service` con adaptadores por tipo de registro (`workflow_target`), que define estados permitidos, validaciones bloqueantes y advertencias.
- Al remitir se calcula la **huella**: SHA-256 de una serialización JSON canónica (claves ordenadas, UTF-8, sin identificadores de fila, con claves lógicas) del contenido y sus relaciones. Se guarda en el registro y en la decisión.
- Toda decisión corre en `$DB->start_delegated_transaction()` bajo un lock de `\core\lock\lock_config::get_lock_factory('local_syllabus')` con clave `<tipo>-<id>`; verifica estado pendiente, huella y autoridad en ese instante; si algo cambió, revierte e informa (HU-APR-10).
- Cada decisión es una fila de `local_syllabus_decision`: acción, actor, calidad (principal, suplente, delegado de decanatura), huella, motivo, advertencias acusadas (JSON), marca de autoaprobación y, si aplica, el acta en el área de archivos `act`.
- La «cola» por vacancia no es una tabla: es el conjunto de registros pendientes de una unidad sin responsable vigente; ninguna tarea los aprueba sola.

## Alternativas descartadas

- Un motor de flujos genérico configurable: sobredimensionado para cinco tipos de registro fijos.
- Bloqueo pesimista de edición al remitir: la huella ya protege el contenido y no deja registros bloqueados por sesiones caídas.

## Consecuencias

- Reglas comunes (retiro, acuse, acta, suplencia) se prueban una vez.
- La serialización canónica es contrato interno: cambiarla invalida huellas pendientes, así que se versiona (`hashversion`).
- **Nota de implementación (S6, 29 nov 2026).** El adaptador de la revisión del plan usa el mismo bloqueo que todos los servicios de estructura (`code_generator::LOCK_RESOURCE`) en lugar de `<tipo>-<id>`: así una decisión no se cruza con un cambio del plan o de una asignatura. El bloqueo serializa las escrituras del plugin y no es reentrante: ninguna operación que ya lo tenga puede llamar al motor (la aprobación agrupada de HU-APR-08, fuera del MVP, tendrá que tomarlo una vez y decidir dentro). Revisar en S14 si conviene un bloqueo por unidad.
- El contenido de una revisión pendiente queda fijo en todos los servicios (RN-APR-10): no cambian la estructura ni la clasificación del plan, ni los créditos y horas de sus asignaturas, propias o comunes. Un plan que dejó de estar vigente no recibe aprobación (D-020).
- El evento y las notificaciones corren después del commit; si fallan, la decisión queda guardada y el fallo se registra con `debugging`, sin error para el usuario.
