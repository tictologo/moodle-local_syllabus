# Capabilities y matriz de permisos

Diseño de la autorización híbrida (ADR-003). Estado: **aprobado (D-046)**. Fuentes: contratos §02, maestro §07, HU-GEN-01 a 03, HU-EQU-01 a 14, D-002, D-012, D-015, D-017, D-025, D-028, D-029, D-035, D-042 y D-043.

## 1. Regla de evaluación

`permission_service::require($userid, $action, $target)` decide en este orden y se detiene en el primer rechazo:

1. **Usuario activo:** existe, no está suspendido ni borrado, y su autenticación no es `nologin`.
2. **Capability de entrada** de la acción (tabla 2), en el contexto de sistema, con `has_capability($cap, $syscontext, $userid, false)`. El cuarto argumento (`doanything = false`) impide que el administrador del sitio pase sin la capability concedida. Excepciones: `managecatalogs`, que el administrador del sitio tiene sin rol porque es configuración técnica sin autoridad académica (D-070), y `viewall`, de solo lectura, que abre al administrador del sitio las acciones de consulta (`*_view`) que ninguna asignación le abre; cada consulta por esa vía queda en el historial como `admin_view` (D-083).
3. **Ámbito:** una asignación vigente (tabla 3) cuyo ámbito cubre el objetivo (unidad, asignatura o entrega). La vigencia se calcula al instante en America/Bogota con fechas inclusivas: programada antes de `timestart`, activa entre `timestart` y el final del día de `timeend`, vencida después, retirada si `timerevoked > 0` (HU-EQU-06). Las acciones de capability institucional (gestor curricular, Recepción CREA, administrador técnico) no exigen asignación.
4. **Reglas de autoridad:** durante una suplencia vigente el principal pierde aprobar, enviar, asignar y ampliar, y conserva la lectura (D-015, Q-50); sin responsable académico vigente las acciones de aprobación y envío no se ejecutan y el registro queda pendiente (D-017); en asignaturas comunes solo actúa la unidad propietaria, y el receptor solo sigue el estado y registra su contribución a RAP (D-012, Q-40).
5. **Estado del registro:** la acción debe estar permitida en el estado actual (`estados.md`).

**Implementación (S1, 29 nov 2026).** `\local_syllabus\local\access\permission_service::check($userid, $action, $target)` devuelve una `decision` sin efectos (para decidir qué mostrar) y `require_access()` la exige: si se deniega, escribe en el historial una entrada `access_denied` con la acción intentada, el motivo preciso (`user`, `capability`, `scope`, `scheduled`, `expired`, `revoked`, `action`, `substituted`, `unittype`, `state`) y el estado del registro, y lanza `access_denied_exception` con un mensaje genérico que no revela el registro. El objetivo (`target`) se carga siempre del servidor (`target::unit()`, `subject()`, `syllabus_revision()`, `delivery()`); un id inexistente recibe la misma denegación. La matriz vive en `policy` y la vigencia en `validity_calculator`, con el reloj `local\time\institutional_clock`. `require_access()` se llama antes de abrir la transacción de la operación para que la denegación quede registrada. El nombre `require` del ADR-003 se cambió por `require_access` para no usar una palabra reservada de PHP como nombre de método.

**Correcciones de la revisión de Codex (S1, 29 nov 2026).** (a) Cada acción declara en `policy::TARGETS` los tipos de objetivo que admite (nombre de la tabla sin el prefijo `local_syllabus_`; `null` admite cualquiera, como `history_view`); un objetivo de otro tipo se deniega con el motivo `target` y avisa con `debugging`. Cada sesión que conecte un punto de entrada añade ahí los tipos que carga. (b) Un punto de entrada que recibe un id llama a `permission_service::require_access_by_id($userid, $action, $entitytype, $id)`: carga el objetivo en el servidor y exige la acción; si el registro no existe, registra `access_denied` con el motivo `notfound`, sin atribuirlo a una entidad ni a una unidad (entidad y unidad 0, el id recibido solo en `details.requestedid`), y lanza la misma excepción genérica. (c) La exportación de privacidad del actor reduce cada denegación a la acción, el tipo de registro, la acción intentada y la fecha; el historial conserva la evidencia completa (D-038, D-071). (d) `db/upgrade.php` retira la concesión heredada de `managecatalogs` al arquetipo `manager` (D-070).

El servicio se usa igual en páginas, servicios externos (AJAX), `pluginfile`, tareas, observadores, notificaciones (para filtrar destinatarios) y la API pública. Un usuario con varias asignaciones obtiene la unión de permisos de cada ámbito, nunca permisos globales.

## 2. Capabilities (`db/access.php`)

Todas en `CONTEXT_SYSTEM`. Las cuatro primeras se conceden por defecto al arquetipo `user` porque solo abren la puerta: sin asignación no dan acceso a nada. Una institución puede quitarlas del usuario autenticado y concederlas con un rol propio.

| Capability | Tipo | Riesgos | Arquetipo por defecto | Actor | Qué habilita |
| --- | --- | --- | --- | --- | --- |
| `local/syllabus:view` | read | — | user | Todos | Entrar al plugin y ver lo que permitan sus asignaciones. |
| `local/syllabus:lead` | write | RISK_PERSONAL | user | Responsable académico, suplente, delegado de la decanatura | Acciones de autoridad dentro de una unidad con asignación vigente. |
| `local/syllabus:contribute` | write | — | user | Colaboradores de cartas e insumos, revisor disciplinar | Editar, remitir o comentar dentro de su asignación. |
| `local/syllabus:supervise` | read | — | user | Supervisor académico, decanatura | Lectura completa de su unidad (supervisor) o de sus alertas (decanatura). |
| `local/syllabus:manageunits` | write | RISK_PERSONAL, RISK_CONFIG | manager | Gestor curricular | Unidades, registro calificado, responsables, supervisores, decanatura, suplencias, verificación de planes y del respaldo de catálogos. |
| `local/syllabus:viewall` | read | RISK_PERSONAL | ninguno (los administradores del sitio la tienen sin rol, D-083) | Administrador del sitio | Leer todo el plugin en solo lectura; cada lectura queda como `admin_view`. Nunca edita, remite, aprueba ni descarga archivos de entregas. |
| `local/syllabus:managecatalogs` | write | RISK_CONFIG | ninguno (los administradores del sitio la tienen sin rol, D-070) | Administrador técnico | Cargar y archivar elementos de catálogo, RAI incluidos (D-023). El gestor curricular no la recibe. |
| `local/syllabus:setunitcode` | write | RISK_CONFIG | manager | Gestor curricular | Asignar a mano el código de una unidad nueva (100 a 999, QN-PRO-1), además de `manageunits` (D-072, aprobada; CA-PRO-03.4, CA-PRO-03.6). |
| `local/syllabus:receive` | write | RISK_PERSONAL | ninguno | Recepción CREA | Lectura transversal (RN-EQU-29) y decisión de admisibilidad. |
| `local/syllabus:grantexception` | write | RISK_CONFIG | ninguno | Administrador técnico | Excepción manual a la lista de chequeo (D-029). Sin autoridad académica. |
| `local/syllabus:viewindicators` | read | — | ninguno | Recepción CREA, gestor curricular | Indicadores operativos (HU-SEG-13, «Podría»). |
| `local/syllabus:simulatetracking` | write | — | ninguno | Operador del piloto | Cambiar estados del proveedor simulado (solo MVP, Q-52). Se retira con Virtualización. |
| `local/syllabus:adoptpackage` | write | — | ninguno | Líder de Mediaciones Virtuales o gestor de proyectos expresamente autorizado (concede Virtualización a su rol) | Llamar a `package::adopt` (D-052). Se evalúa con `doanything = false`. Virtualización verifica además la autorización del actor sobre el proyecto. |
| `local/syllabus:readadmitted` | read | — | ninguno | Usuario de servicio u otro contexto de tarea de Virtualización | Llamar a `request::get_admitted` en tareas programadas (D-052). Mecanismo exacto (usuario de servicio con la capability u otro contexto de tarea de autorización equivalente) a concretar en el esqueleto de la fase 4. |

La configuración del plugin (`settings.php`) usa `moodle/site:config`. El diseñador instruccional, el profesor experto, el revisor pedagógico y el gestor del proyecto no tienen capability de lectura en Syllabus: Virtualización responde por ellos a través del hook de acceso booleano (D-035, D-052). El productor multimedia no recibe acceso completo al paquete por defecto. Solo `adoptpackage` y `readadmitted` son capabilities de Syllabus que concede Virtualización a sus roles.

## 3. Roles de asignación (`local_syllabus_assignment.role`)

| Rol | Ámbito | Quién lo crea | Fin obligatorio | Capability de entrada |
| --- | --- | --- | --- | --- |
| `responsible` | Unidad | Gestor curricular | No | `lead` |
| `substitute` | Unidad (desplaza al principal) | Gestor curricular | Sí (D-015) | `lead` |
| `deanery` | Unidad | Gestor curricular | No (Q-35) | `supervise` (alertas) y `lead` si además se le asigna como responsable o suplente (D-017) |
| `supervisor` | Unidad | Gestor curricular | No | `supervise` |
| `syllabuscollab` | Asignatura propia de la unidad | Responsable académico | Sí | `contribute` |
| `inputcollab` | Asignatura propia de la unidad | Responsable académico | Sí | `contribute` |
| `reviewer` | Entrega concreta | Responsable académico | Sí (Q-49) | `contribute` |

Nadie se asigna a sí mismo un rol de autoridad (RN-EQU-28). La asignación a una asignatura común solo la hace el departamento propietario (D-001).

## 4. Matriz de permisos

Leyenda: **✓** permitido · **L** solo lectura · **—** denegado · (n) condición al pie. RA = responsable académico de la unidad propietaria (o suplente vigente, o delegado de decanatura registrado como tal); RR = responsable académico de un programa receptor; SU = supervisor; DE = decanatura; CC = colaborador de cartas; CI = colaborador de insumos; RD = revisor disciplinar; CR = Recepción CREA; GC = gestor curricular; AT = administrador técnico.

| Operación | RA | RR | SU | DE | CC | CI | RD | CR | GC | AT |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Crear, editar o archivar unidades y registro calificado | — | — | — | — | — | — | — | — | ✓ | — |
| Consultar la ficha de una unidad y su registro calificado | L | — | L | L | — | — | — | L | ✓ | — |
| Asignar el código manual de una unidad (D-072) | — | — | — | — | — | — | — | — | ✓ | — |
| Asignar responsable, supervisor, decanatura o suplente | — | — | — | — | — | — | — | — | ✓ | — |
| Asignar un supervisor a varias unidades en una operación (HU-PRO-13) | — | — | — | — | — | — | — | — | ✓ (15) | — |
| Cargar catálogos y RAI | — | — | — | — | — | — | — | — | — | ✓ |
| Verificar respaldo de catálogos y correspondencia del plan | — | — | — | — | — | — | — | — | ✓ | — |
| Registrar y aprobar RAP y correspondencias RAI-RAP (1) | ✓ | — | L | — | — | — | — | L | L | — |
| Crear y editar planes y su revisión de trabajo (1) | ✓ | — | L | — | — | — | — | L | L | — |
| Aprobar un plan con PDF | ✓ (2) | — | — | — | — | — | — | — | — | — |
| Crear asignatura y registrar participación propia | ✓ | — | L | — | — | — | — | L | — | — |
| Incorporar una asignatura común a su plan | — | ✓ | — | — | — | — | — | — | — | — |
| Adoptar una revisión y confirmar contribución a RAP del receptor | ✓ (3) | ✓ | L | — | — | — | — | L | — | — |
| Solicitar al departamento una asignatura nueva | ✓ (4) | ✓ | — | — | — | — | — | — | — | — |
| Crear la carta desde cero (revisión A r1, S7) | ✓ (2) | — | — | — | — | — | — | — | — | — |
| Editar la revisión de trabajo de la carta | ✓ (2) | — | L | — | ✓ (5) | L (6) | — | L | L | — |
| Remitir o retirar una revisión de carta | ✓ (2) | — | — | — | ✓ (5) | — | — | — | — | — |
| Aprobar o devolver una carta (acta PDF, acuse de advertencias) | ✓ (2) | — | — | — | — | — | — | — | — | — |
| Duplicar una carta como base (D-026) | ✓ (7) | — | — | — | — | — | — | — | — | — |
| Registrar la necesidad de actualización de la carta vigente (CA-CAR-13.4) | ✓ (2, 18) | — | L | — | — | — | — | L | L | — |
| Asignar o ampliar colaboradores y revisores | ✓ (2) | — | — | — | — | — | — | — | — | — |
| Iniciar una entrega o el asistente de migración | ✓ | — | — | — | — | — | — | — | — | — |
| Escribir desarrollos, recursos y fuentes usadas | ✓ (13) | — | L | — | — | ✓ (5) | L | L | — | — |
| Comentar una entrega | ✓ | — | — | — | — | — | ✓ (5) | — | — | — |
| Remitir o retirar una entrega | ✓ (13) | — | — | — | — | ✓ (5) | — | — | — | — |
| Valorar con la rúbrica, aprobar o devolver una entrega | ✓ (2) | — | — | — | — | — | — | — | — | — |
| Aprobar entregas en grupo (HU-APR-08) | ✓ (17) | — | — | — | — | — | — | — | — | — |
| Descargar archivos de insumos y actas | ✓ | — | ✓ | — | — | ✓ (5) | ✓ (5) | ✓ (8) | — | — |
| Preparar una solicitud, individual o agrupada (HU-SOL-05) | ✓ (9) | — | L | — | — | — | — | L | L (16) | — |
| Enviar una solicitud | ✓ (2) | — | — | — | — | — | — | — | — | — |
| Conceder excepción manual | — | — | — | — | — | — | — | — | — | ✓ (10) |
| Admitir o devolver una solicitud | — | — | — | — | — | — | — | ✓ (19) | — | — |
| Cerrar una solicitud admitida, con motivo (D-069) | — | — | — | — | — | — | — | ✓ | — | — |
| Retirar o cancelar una solicitud (Q-42) | ✓ | — | — | — | — | — | — | — | — | — |
| Consultar paquete académico | ✓ | — | ✓ | — | — | — | — | ✓ | — | — |
| Seguimiento de su unidad | ✓ | — | ✓ | — | — | — | — | ✓ | — | — |
| Registrar una observación o hallazgo sobre un proyecto admitido (S13, HU-SEG-06) | ✓ (2, 14) | — | — | — | — | — | — | — | — | — |
| Seguimiento de asignaturas comunes recibidas (RN-SEG-24) | — | L | L (11) | — | — | — | — | — | — | — |
| Alertas de aprobación de la unidad (Q-35) | ✓ | ✓ (12) | ✓ | ✓ | — | — | — | — | — | — |
| Historial de un registro | ✓ | — | ✓ | — | L (5) | L (5) | — | ✓ | ✓ | — |
| Indicadores operativos de solicitudes (HU-SEG-13) | L | — | L | — | — | — | — | L (20) | L (20) | — |
| Vincular una unidad con categorías Moodle (HU-PRO-14) | — | — | — | — | — | — | — | — | ✓ (21) | — |

Condiciones:
1. Solo en programa académico formal (D-042); en departamento y educación continua la operación no existe.
2. Exige autoridad vigente: el principal no actúa durante una suplencia; sin autoridad vigente queda pendiente (D-015, D-017). La autoaprobación se marca (Q-51).
3. Solo sobre sus propios planes.
4. Un departamento atiende la solicitud; el programa la crea.
5. Solo sobre la asignatura o entrega de su asignación vigente; después de vencida, nada (CA-08). La lectura de carta del colaborador de insumos es la revisión de su entrega (HU-INS-02).
6. Lectura de la carta completa aplicable, sin edición.
7. Solo desde cartas que puede leer; la copia nunca convierte la asignatura en común.
8. Toda descarga queda registrada (RN-EQU-29).
9. Solo la unidad propietaria; un receptor nunca prepara la solicitud de una asignatura común (D-001).
10. Solo sobre una solicitud en borrador, con motivo; notifica a Recepción CREA (N6).
11. El supervisor del programa receptor ve lo mismo que el RR (RN-SEG-24).
12. El responsable académico del programa recibe y consulta las alertas de las asignaturas comunes que incorpora (Q-35).
13. El responsable académico edita y remite insumos solo si la asignatura no tiene un colaborador de insumos con asignación vigente (D-060, RN-INS-50); con colaborador vigente solo revisa, comenta, aprueba o devuelve. **Retirar** una entrega remitida lo puede hacer siempre el responsable o el suplente con autoridad (D-034), y el colaborador solo si es el autor de la remisión y su asignación sigue vigente (D-085, aprobada el 30 nov 2026). Devolver una entrega no tiene ruta hasta S10, ni por URL (D-085 g).
14. Solo con la solicitud en estado admitida; la observación no se edita ni se elimina y su atención la registra el operador del proveedor simulado (S13, HU-SEG-06; interpretación por confirmar con Alejandro).
15. Una asignación por unidad; solo unidades activas; una unidad archivada, inexistente o ya supervisada por la persona en esas fechas se omite con su motivo (D-095 d).
16. Solo lectura de las solicitudes de cualquier unidad y de su bandeja; no lee entregas de insumos ni paquetes (D-095 b, aprobada el 1 dic 2026).
17. Solo entregas de insumos pendientes sin advertencias por acusar, sin autoaprobación, con la rúbrica en suficiente registrada por entrega; los planes y las cartas exigen acta y se deciden uno a uno (D-016, D-095 a).
18. Solo sobre la revisión vigente de una asignatura y unidad activas, con motivo; la carta sigue vigente y la alerta no se edita ni se elimina (D-096 f).
19. Una solicitud de una unidad o asignatura archivada solo se devuelve; no se admite (D-096 a, aprobada el 1 dic 2026).
20. Con `local/syllabus:viewindicators`, todas las unidades; RA y SU, solo su unidad (QN-SEG-3, D-096 d).
21. Solo en unidades activas, uno por propósito; informativo: no concede permisos (CA-PRO-14.4, D-096 c).

## 5. Acciones del servicio

Constantes de `\local_syllabus\local\access\action`, una por fila de la matriz más las de lectura: `unit_create`, `unit_manage` (solo unidades activas), `unit_reactivate` (solo archivadas), `unit_view`, `unit_code_assign`, `assignment_manage_institutional`, `assignment_manage_team` (las dos solo en unidades activas), `team_view` (vista del equipo académico: responsable académico, suplente y gestor curricular; el supervisor no, CA-EQU-12.4), `referent_view` (lee referentes, RAP y correspondencias: responsable, suplente, supervisor, decanatura, colaboradores de cualquier asignatura de la unidad, gestor curricular y Recepción CREA; solo programa, D-077) y `referent_edit` (registra una revisión de los referentes: solo responsable y suplente con autoridad, unidad activa; durante una suplencia el principal solo lee, D-078), `catalog_manage`, `catalog_verify`, `outcome_edit`, `outcome_approve`, `plan_view` (lee planes y su malla: responsable, suplente, supervisor, decanatura, comité curricular, comité institucional, gestor curricular y Recepción CREA; solo programa y programa de educación continua, S5), `plan_edit` (registra o cambia un plan y sus participaciones: responsable y suplente con autoridad, en planes activos, vigentes o en transición, S5), `plan_approve` (aprueba o devuelve una revisión pendiente del plan con su acta: responsable y suplente con autoridad, en programa y programa de educación continua, Q-54 d; objetivo `plan_rev`, S6), `plan_verify` (verificación institucional de un plan aprobado: solo el gestor curricular, solo programa; objetivo `plan`, S6), `subject_create` (solo unidades activas, con autoridad, D-078), `subject_view` (lee asignaturas de la unidad: los roles de `plan_view` más colaboradores; también en departamentos, D-012), `subject_manage` (edita, archiva o elimina una asignatura propia activa: responsable y suplente con autoridad, S5), `participation_adopt`, `contribution_confirm`, `subjectrequest_create` (un programa solicita una asignatura nueva a un departamento: responsable y suplente con autoridad, solo programa activo; la solicitud nace enviada, S16, D-093), `subjectrequest_attend` (atiende o rechaza la solicitud: responsable y suplente con autoridad del departamento destinatario, solo solicitudes enviadas; objetivo `subject_request`; S16, D-093), `syllabus_create` (crea la carta desde cero en la revisión A r1: responsable y suplente con autoridad, asignatura y unidad activas; objetivo `subject`, S7), `syllabus_view` (lee la carta: responsable, suplente, supervisor, colaborador de cartas, colaborador de insumos solo en revisiones vigentes o históricas, revisor disciplinar solo en la revisión vigente o histórica de la entrega que revisa, gestor curricular y Recepción CREA, S7 y S10), `syllabus_edit` (edita los apartados y componentes de la revisión en borrador: responsable y suplente con autoridad y colaborador de cartas en su asignación vigente; una carta de asignatura o unidad archivada solo se lee, S7), `syllabus_submit` (con autoridad, D-078; la remisión es de S8), `syllabus_withdraw`, `syllabus_decide`, `syllabus_copy` (crea la carta de una asignatura sin carta a partir de una revisión aprobada de otra: responsable y suplente con autoridad sobre la asignatura destino, objetivo `subject`; la fuente exige además `syllabus_view`; S16, D-093), `delivery_view`, `delivery_start`, `delivery_edit`, `delivery_comment`, `delivery_submit`, `delivery_withdraw`, `delivery_decide` (aprueba o devuelve con la rúbrica de suficiencia, S10), `delivery_migrate` (asistente de migración a otra letra de la carta: responsable y suplente con autoridad y colaborador de insumos de la asignatura, sobre una entrega en borrador, pendiente, aprobada o reemplazada; D-087 f), `delivery_relink` (corrige la correspondencia de una entrega en borrador o aprobada a una corrección formal de la misma letra: solo responsable y suplente con autoridad; D-087 e), `file_download`, `request_edit`, `request_send`, `request_withdraw`, `request_cancel`, `request_exception`, `request_decide`, `package_view`, `tracking_view`, `tracking_view_received`, `tracking_observe` (registra una observación o un hallazgo posterior sobre un proyecto: solo responsable y suplente con autoridad, solo con la solicitud admitida y la unidad y la asignatura activas; objetivo `request`; S13), `alerts_view`, `history_view`, `indicators_view` (responsable, suplente y supervisor de su unidad; con `local/syllabus:viewindicators`, todas, D-096 d), `syllabus_alert` (necesidad de actualización de la carta vigente: responsable y suplente con autoridad, D-096 f), `tracking_simulate`.

La prueba `permission_matrix_test` recorre esta tabla completa con un usuario por columna, más los casos negativos de vencimiento (último instante del día final y primer instante del siguiente), suplencia y vacancia.
