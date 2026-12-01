# Servicios, API pública, eventos y tareas

Estado: **aprobado (D-046)**. Nombres de clase en inglés (convención del repositorio); los nombres definitivos se fijan en el esqueleto de la fase 4. Arquitectura en ADR-002.

## 1. Servicios de dominio (`classes/local/`)

Cada servicio es la única puerta de escritura de su módulo. Todos reciben el actor, llaman a `permission_service`, validan el estado, escriben en una transacción y registran historial y evento.

| Servicio | Responsabilidad | Historias |
| --- | --- | --- |
| `access\permission_service` | Permiso efectivo (capabilities.md). | HU-GEN-01, 02, 03; HU-EQU-08, 14 |
| `assignment\assignment_service` (S3; la vigencia la calcula `access\validity_calculator`) | Asignaciones, suplencias, decanatura, ampliaciones y retiros; vacancia y «Mi trabajo». | HU-EQU-01 a 11 |
| `unit\unit_service`, `unit\code_generator`, `unit\registration` | Unidades por tipo (D-042, D-047), oferta, registro calificado como referencia; códigos atómicos con bloqueo `code-unit` e índice único, sin reutilizar los de unidades archivadas ni los retirados al borrar (`local_syllabus_retired_code`, ADR-006). | HU-PRO-01 a 06, 12 a 16 |
| `catalog\catalog_service`, `outcome\outcome_service` | Catálogos, verificación, RAI/RAP y correspondencias. | HU-PRO-07 a 11; HU-EVA-02 |
| `plan\plan_service`, `plan\participation_service` | Planes con revisiones, participaciones, requisitos, adopción y contribuciones; solicitud de asignatura nueva. | HU-PLA-01 a 16 |
| `subject\subject_service` | Identidad, dedicación (48 h, D-021, D-044 a), archivo. | HU-PLA-05, 06, 15 |
| `syllabus\syllabus_service`, `syllabus\validator`, `syllabus\comparer` | Revisiones, componentes, relaciones, validaciones bloqueantes y advertencias, comparación por clave lógica, duplicación. | HU-CAR-01 a 17; HU-EVA-01, 03 a 06. S7 (0.7.0): `syllabus_service` (crear, apartados con lista blanca de campos, identificación leída de la asignatura, contenido canónico y huella), `item_service` (objetivos, competencias, RAI y RAP por referencia, temáticas en árbol, estrategias y bibliografía, con sus relaciones) y `validator` (hallazgos por apartado y gravedad). `comparer` y la duplicación quedan para S8 |
| `delivery\delivery_service`, `delivery\migration_service` | Entregas, temáticas, recursos, fuentes, comentarios y asistente de migración. | HU-INS-01 a 15 |
| `workflow\decision_service`, `workflow\hasher`, `workflow\workflow_target` (adaptador por tipo; S6: `plan_revision_target`), `workflow\file_access` | Remisión, retiro, devolución, aprobación, acta, acuse, rúbrica, cola por vacancia y bandeja (ADR-005). Las cartas (S8) y las entregas (S10) añaden su adaptador. | HU-APR-01 a 12 |
| `request\request_service`, `request\checklist`, `request\package_builder` | Solicitudes, lista de chequeo por tipo, excepción, envío, admisibilidad, paquete (ADR-009). | HU-SOL-01 a 12; HU-GEN-09 |
| `tracking\tracking_service`, `tracking\simulated_provider` | Consulta de estados por hook, rótulo de origen, adopción de paquete actualizado. | HU-SEG-01 a 13 |
| `notification\dispatcher`, `notification\assignment_notifier` (S3: N9), `notification\approval_notifier` (S6: N1 a N4) | Resolución de destinatarios y envío N1–N10. | HU-GEN-06 |
| `history\recorder` | Historial inmutable. | HU-GEN-04 |

## 2. API pública para Virtualización (`classes/api/`)

Fachada estable con versión semántica `\local_syllabus\api\version::CURRENT = '1.3.0'`. Devuelve objetos de datos inmutables (`classes/api/dto/`), nunca registros de la base de datos. Cada método recibe el `userid` en cuyo nombre se consulta y aplica el permiso efectivo por asignación o capacidad institucional, sin la lectura global del administrador del sitio (D-091 a), o el hook del proyecto; `request::get_admitted` y `package::adopt` se autorizan con las capabilities `local/syllabus:readadmitted` y `local/syllabus:adoptpackage` (D-052, `capabilities.md`).

| Método | Devuelve o hace | Contrato |
| --- | --- | --- |
| `request::get_admitted(int $since): request_summary[]` | Ítems admitidos desde una fecha, con unidad, asignatura, tipo, fecha de recepción completa, `requestcode` (D-062) y versión vigente del paquete. Autorizado por `local/syllabus:readadmitted` (usuario de servicio u otro mecanismo de tarea equivalente, D-052). | D-031: Virtualización ordena su cola con `timereceived`; conciliación completa (D-054). |
| `request::get_admissions(int $after, int $userid): request_summary[]` (1.3.0) | Ítems admitidos después de un cursor técnico de admisión (`admissioncursor`), en orden de admisión, hasta 500. Mismo permiso que `get_admitted`. | D-091 b: conciliación incremental; la cola sigue ordenada por `timereceived`. |
| `request::get(int $requestitemid, int $userid): request_detail` | Solicitud con su ítem, contextos de uso y estado de admisibilidad. | HU-SOL-10 |
| `package::get(int $requestitemid, int $version, int $userid): package` | Paquete completo de contratos §05: contexto, carta, relaciones, evaluación, insumos, solicitud y trazabilidad, con URL de archivos que pasan por `pluginfile`. | CA-GEN-08.1, CA-14 |
| `package::get_file(int $requestitemid, int $version, string $area, int $itemid, string $filepath, string $filename, int $userid): stored_file` (1.3.0) | Un archivo fijado en esa versión del paquete, solo si sus bytes coinciden con la huella fijada; la URL del DTO pasa por `pluginfile` (área `package`) con la misma regla. | Codex S11-S12 H3 |
| `package::adopt(int $requestitemid, int $syllabusrevid, ?int $deliveryid, string $reason, int $userid): int` | Crea la versión siguiente del paquete con una revisión aprobada; devuelve el número de versión. Exige `local/syllabus:adoptpackage` del `userid`. | HU-SEG-08, RN-SEG-21, D-052 |
| `subject::get(string $code, int $userid): subject_detail` | Identidad, unidad propietaria, revisión vigente y planes que la incorporan. | Lectura de contexto |
| `syllabus::get_revision(int $syllabusrevid, int $userid): syllabus_revision` | Revisión exacta con componentes y relaciones. | Lectura del DI |
| `version::CURRENT` | Versión del contrato. | Compatibilidad entre liberaciones |

## 3. Hooks que define Syllabus (`classes/hook/`, descubiertos por `\local_syllabus\hooks`)

Verificado en 4.5 y 5.3: el gestor de hooks descubre los hooks de un plugin en la clase `<componente>\hooks` que implementa `\core\hook\discovery_agent` (`lib/classes/hook/manager.php`). Virtualización registra sus callbacks en su `db/hooks.php`.

| Hook | Cuándo se despacha | Qué responde el implementador |
| --- | --- | --- |
| `project_status_requested` | Al mostrar Seguimiento, la vista por plan y los indicadores. | Por cada ítem solicitado: estado, fase, avance, posición en cola, fechas (aceptación, inicio, entrega comprometida), bloqueo, lista de novedades `novelties` (D-053; `novelty` como alias de compatibilidad), aceptación final y origen (`real` o `simulated`). Sin respuesta: «no disponible». |
| `project_access_requested` | Cuando la API recibe una consulta en nombre de un usuario sin asignación ni capability en Syllabus. | Si ese usuario tiene asignado el proyecto del ítem y puede leer el paquete (diseñador instruccional, profesor experto, revisor pedagógico, gestor del proyecto; D-035, D-052). Booleano: sin granularidad por bloques. |

## 4. Eventos (`classes/event/`)

Todos extienden `\core\event\base`, contexto de sistema, `edulevel = LEVEL_OTHER`, con `objecttable` y `objectid`, y guardan en `other` lo que necesitan los consumidores. Los marcados **P** son públicos y forman parte del contrato con Virtualización.

| Evento | Se dispara | Consumidores |
| --- | --- | --- |
| `unit_created`, `unit_updated`, `unit_archived`, `unit_reactivated`, `unit_deleted` | Gestión de unidades (S2) | Registro |
| `assignment_created`, `assignment_updated`, `assignment_revoked` | Equipo académico, suplencias y decanatura | N9 |
| `plan_revision_submitted`, `plan_revision_withdrawn`, `plan_revision_approved`, `plan_revision_returned` (S6) | Planes | N1, N2, N3 |
| `participation_adopted` **P** | Adopción de revisión por un plan | Registro, Virtualización |
| `syllabus_revision_created` (S7: carta creada desde cero; `other`: syllabusid, subjectid, unitid, code, letter, revnum), `syllabus_revision_submitted`, `syllabus_revision_withdrawn`, `syllabus_revision_returned` | Cartas | N1, N2, N3 |
| `syllabus_revision_approved` **P** | Carta vigente nueva | N5 a receptores, Virtualización |
| `approval_with_warnings` | Aprobación con advertencias | N4 |
| `delivery_submitted`, `delivery_withdrawn`, `delivery_returned` | Insumos | N1, N2, N3 |
| `delivery_approved` **P** | Entrega aprobada con la rúbrica (S10); `other` lleva `from`, `to` y `apiversion`, como el resto de decisiones de entregas | Virtualización |
| `delivery_migrated` | Entrega nueva creada por el asistente de migración (S10); la clasificación de temáticas queda en el historial (`delivery_migrate`) | Registro |
| `file_downloaded` | Descarga por Recepción CREA | Registro (RN-EQU-29) |
| `request_sent` **P**, `request_withdrawn` **P**, `request_cancelled` **P** | Solicitudes | N7, Virtualización |
| `request_exception_granted` | Excepción manual | N6 |
| `request_admitted` **P**, `request_returned` **P** | Admisibilidad | N8, Virtualización |
| `package_version_created` **P** | Paquete nuevo o adoptado | Virtualización |
| `tracking_blocked` | Bloqueo simulado (MVP) | N10 |

La vigencia de suplencias y asignaciones y la vacancia (D-017) se calculan al consultar; no generan eventos, y el aviso de unidad sin responsable es de interfaz (HU-GEN-06).

## 5. Servicios externos (`db/services.php`)

Solo para AJAX de la propia interfaz (no se publican a terceros): guardado de componentes de la carta, reordenamiento del árbol temático, guardado parcial de temáticas, buscador de asignaturas para requisitos (RN-PLA-29), cálculo de la lista de chequeo. Extienden `\core_external\external_api` (4.5 y 5.3), validan parámetros y contexto, y delegan en el servicio de dominio.

## 6. Mensajes (`db/messages.php`)

Proveedores `submitted` (N1), `returned` (N2, y N8 para las decisiones de Recepción CREA, en lugar del `requestdecided` previsto), `withdrawn` (N3), `approvalwarnings` (N4), `newrevision` (N5), `exceptiongranted` (N6), `requestsent` (N7), `assignment` (N9), `trackingblocked` (N10, S18), `observationattended` (respuesta de CREA a una observación, S18) y `registrationexpiry` (D-044 c, tarea diaria `send_registration_alerts`, S18). Solo mensajería nativa de Moodle (D-067). Valores por defecto: interfaz y correo activados.

## 7. Tareas programadas (`db/tasks.php`)

| Tarea | Frecuencia | Qué hace |
| --- | --- | --- |
| `send_assignment_reminders` | Diaria, 06:00 America/Bogota | Inicio próximo y vencimiento a 7 y 1 días (D-036). |
| `notify_registration_expiry` | Diaria | Alerta de vencimiento del registro calificado a 18 y 13 meses (D-044 c). |

## 8. Ajustes (`settings.php`)

`timezone` (America/Bogota), `reminderdays` (7,1), `registrationalertmonths` (18,13), `simulatedtracking` (activado en el MVP), `maxactsize` (por defecto el límite del sitio).
