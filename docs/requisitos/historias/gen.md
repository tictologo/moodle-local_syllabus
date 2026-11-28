# Historias · HU-GEN · Principios generales y servicios transversales

Alcance: reglas transversales de Syllabus (permiso efectivo en servidor, historial inmutable, privacidad, notificaciones, integración con Virtualización, compatibilidad 4.5 + 5.3, zona horaria, separación entre preparación y cola). Las reglas de negocio de cada módulo viven en su bloque; aquí se fijan los servicios comunes que esos bloques usan. Los nombres de clases de las pruebas son propuestas para la fase 3.

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-GEN-01 | Evaluar el permiso efectivo en servidor en cada operación protegida | Administrador técnico (técnica) | Debe |
| HU-GEN-02 | Aplicar el permiso efectivo en AJAX, servicios web, descargas y enlaces directos | Administrador técnico (seguridad) | Debe |
| HU-GEN-03 | Reservar la aprobación al responsable académico asignado | Responsable académico | Debe |
| HU-GEN-04 | Registrar un historial inmutable de cambios y decisiones | Supervisor académico | Debe |
| HU-GEN-05 | Exportar y borrar datos personales según D-038 | Administrador técnico | Debe |
| HU-GEN-06 | Enviar notificaciones del catálogo de eventos notificables | Responsable académico | Debe |
| HU-GEN-07 | Aplicar la zona horaria institucional y los recordatorios configurables | Administrador técnico | Debe |
| HU-GEN-08 | Exponer a Virtualización una API PHP pública y eventos | Administrador técnico (integración) | Debe |
| HU-GEN-09 | Impedir que la preparación asigne prioridad o turno | Responsable académico | Debe |
| HU-GEN-10 | Verificar cada liberación en Moodle 4.5 y 5.3 con la batería oficial | Administrador técnico (técnica) | Debe |
| HU-GEN-11 | Organizar la navegación por módulos y unidades | Responsable académico | Debería |

---

### HU-GEN-01 · Evaluar el permiso efectivo en servidor en cada operación protegida

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico (historia técnica; beneficiarios: todos los actores) |
| Historia | Como administrador técnico, quiero que cada operación protegida se autorice en servidor con un único evaluador de permiso efectivo, para que nadie opere fuera de su capability, asignación, ámbito, acción o estado. |
| Prioridad | Debe |
| Tipo | Seguridad · Técnica |
| RN | RN-GEN-02, RN-GEN-03, RN-GEN-04, RN-GEN-08, RN-EQU-21, RN-EQU-22 |
| Decisiones | D-015, D-017, D-035, D-036 |
| Depende de | HU-GEN-07; historias de asignaciones de HU-EQU |

**Precondiciones:** existen capabilities de Syllabus definidas en `db/access.php`; las asignaciones (HU-EQU) registran usuario, rol, ámbito (unidad, asignatura, carta, entrega o proyecto), componente y vigencia.

**Flujo principal:** 1. El usuario invoca una acción (consultar, editar, descargar, remitir, aprobar, enviar, retirar). 2. El servidor evalúa, en este orden: usuario autenticado con cuenta institucional y activo (no suspendido ni eliminado); capability de entrada en el contexto; asignación vigente según el reloj del servidor en America/Bogota; ámbito de la asignación que contiene el registro; acción permitida al rol; estado del registro que admite la acción. 3. Si todas las condiciones se cumplen, ejecuta; si una falla, deniega sin efectos y devuelve el motivo genérico sin revelar datos del registro.

**Excepciones:** E1 Usuario invitado o no autenticado: redirección a inicio de sesión. E2 Asignación programada o vencida: denegación. E3 Suplencia vigente (D-015): el principal conserva lectura y pierde aprobar y enviar. E4 Unidad sin responsable académico (D-017): aprobaciones y envíos quedan en espera; la escritura de colaboradores con asignación vigente continúa.

**Criterios de aceptación**

- **CA-GEN-01.1** · Dado un colaborador de cartas *(ficticio)* con asignación activa sobre la carta de Matemáticas básicas 10401 del departamento de Ciencias Básicas (unidad 104) *(ficticio)* en borrador, cuando guarda un cambio, entonces el evaluador autoriza y el cambio se persiste.
- **CA-GEN-01.2** · (negativo, cuenta) Dado un usuario suspendido en Moodle con asignación vigente, cuando invoca cualquier acción de Syllabus, entonces el servidor la deniega; y dado un usuario invitado (guest) o no autenticado, cuando abre cualquier página de Syllabus, entonces se exige inicio de sesión con cuenta institucional y no se muestra ningún dato.
- **CA-GEN-01.3** · (negativo, capability) Dado un usuario con asignación vigente cuyo rol Moodle no tiene la capability de entrada de la acción, cuando la invoca, entonces se deniega.
- **CA-GEN-01.4** · (frontera de fecha) Dada una asignación con fecha final 2027-03-15 *(ficticio)*, cuando el colaborador guarda a las 23:59:59 del 2027-03-15 America/Bogota, entonces se autoriza; cuando guarda a las 00:00:00 del 2027-03-16 America/Bogota, entonces se deniega. Dada una fecha inicial 2027-02-01, a las 23:59:59 del 2027-01-31 se deniega y a las 00:00:00 del 2027-02-01 se autoriza.
- **CA-GEN-01.5** · (negativo, ámbito) Dado un colaborador de cartas asignado a 10401, cuando intenta editar la carta de otra asignatura de la unidad 104 o de la unidad 101 *(ficticio)*, entonces se deniega aunque tenga la capability.
- **CA-GEN-01.6** · (negativo, estado) Dada una carta en estado pendiente, cuando su colaborador de cartas intenta editarla, entonces se deniega porque el estado no admite edición; la decisión no depende de los botones visibles.
- **CA-GEN-01.7** · (negativo, acción) Dado un supervisor académico de la unidad 101, cuando intenta editar, remitir, aprobar o enviar cualquier registro de su unidad, entonces se deniega; la lectura de borradores e historial sí se autoriza.
- **CA-GEN-01.8** · (negativo, categoría Moodle) Dado un usuario con un rol Moodle de gestión o de edición de cursos (`manager`, `editingteacher`) en la categoría Moodle vinculada a la unidad 101 y sin asignación en Syllabus, cuando intenta consultar o editar registros de la unidad, entonces se deniega (RN-GEN-04: la vinculación no otorga autoridad curricular).
- **CA-GEN-01.9** · (momento exacto) Dado un responsable académico cuya asignación se revoca entre la apertura del formulario de aprobación y su envío, cuando envía la aprobación, entonces se deniega y no se registra decisión.
- **CA-GEN-01.10** · (revisión explícita) Dado el código del plugin, cuando el revisor de control de calidad recorre los puntos de entrada, entonces toda acción protegida llama al evaluador único de permiso efectivo y ninguna página decide permisos solo con `has_capability`.

**Pruebas:** PHPUnit `\local_syllabus\local\access\effective_permission_test` (proveedor de datos con las seis condiciones y las fronteras) · Behat `@local_syllabus @gen @permisos`

---

### HU-GEN-02 · Aplicar el permiso efectivo en AJAX, servicios web, descargas y enlaces directos

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico (historia de seguridad) |
| Historia | Como administrador técnico, quiero que las mismas comprobaciones se apliquen a llamadas AJAX, servicios web externos, descarga de archivos y enlaces directos, para que no exista una vía alterna de acceso. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-GEN-08, RN-EQU-22 |
| Decisiones | D-035 |
| Depende de | HU-GEN-01 |

**Precondiciones:** HU-GEN-01 implementada. Funciones externas declaradas en `db/services.php`; archivos servidos por `local_syllabus_pluginfile()`.

**Flujo principal:** 1. Cada función externa valida parámetros, contexto y llama al evaluador. 2. `pluginfile` resuelve el registro dueño del archivo y evalúa la acción "descargar". 3. Cada página con identificador en la URL evalúa la acción sobre ese registro. 4. Toda acción que modifica datos exige `sesskey` válida.

**Excepciones:** E1 Identificador inexistente o no autorizado: misma respuesta de denegación, sin distinguir entre ambos. E2 Enlace recibido en una notificación anterior: se reevalúa el permiso al abrirlo.

**Criterios de aceptación**

- **CA-GEN-02.1** · (negativo, AJAX) Dado un colaborador de insumos con asignación vencida, cuando invoca la función externa de guardado de una temática final, entonces recibe una excepción de permiso y no se modifica ningún dato.
- **CA-GEN-02.2** · (negativo, servicio web) Dado un token de servicio web de un usuario sin asignación en la unidad 104, cuando consulta una carta de 10401 *(ficticio)*, entonces recibe denegación.
- **CA-GEN-02.3** · (negativo, descarga) Dado un archivo de recurso de una entrega de 10401, cuando lo solicita por su URL de `pluginfile` un colaborador vencido, un usuario de otra unidad o un diseñador instruccional sin el proyecto asignado (D-035), entonces la respuesta es denegación y el archivo no se entrega.
- **CA-GEN-02.4** · (negativo, enlace directo) Dado un usuario sin permiso, cuando abre directamente la URL de edición de una carta con su identificador, entonces se deniega sin mostrar título, código ni contenido; la misma respuesta se da para un identificador inexistente.
- **CA-GEN-02.5** · (negativo, CSRF) Dada una petición de modificación sin `sesskey` o con una inválida, cuando llega al servidor, entonces se rechaza sin efectos.
- **CA-GEN-02.6** · (revisión explícita) Dado el inventario de `db/services.php` y de las áreas de archivo, cuando se revisa, entonces cada función y cada área tiene una prueba PHPUnit negativa de permisos.

**Pruebas:** PHPUnit `\local_syllabus\external\*_test`, `\local_syllabus\pluginfile_test` · Behat `@local_syllabus @gen @permisos @javascript`

---

### HU-GEN-03 · Reservar la aprobación al responsable académico asignado

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero que solo mi asignación explícita sobre la unidad propietaria habilite aprobar, para que guardar, finalizar, validar o recomendar nunca se confunda con una aprobación. |
| Prioridad | Debe |
| Tipo | Seguridad · Funcional |
| RN | RN-GEN-05, RN-APR-04 (canónica de RN-GEN-06), RN-APR-20 (canónica de RN-GEN-11) |
| Decisiones | D-015, D-016, D-017 |
| Depende de | HU-GEN-01; historias de aprobación de HU-APR y HU-CAR |

**Precondiciones:** unidad 101 *(ficticio)* con responsable académico asignado.

**Flujo principal:** 1. El responsable académico abre un registro pendiente de su unidad. 2. Aprueba adjuntando la evidencia que exija el bloque (acta en PDF según D-016). 3. El sistema registra la aprobación a su nombre, o "en calidad de suplente" si actúa con suplencia (D-015).

**Excepciones:** E1 La unidad no tiene responsable: la aprobación queda en espera (D-017). E2 El registro llegó al 100 % de una validación automática: sigue sin aprobar.

**Criterios de aceptación**

- **CA-GEN-03.1** · Dado el responsable académico de la unidad 101 con asignación vigente y un registro pendiente de esa unidad, cuando aprueba con la evidencia exigida, entonces el registro cambia de estado y la decisión queda a su nombre.
- **CA-GEN-03.2** · (negativo, rol) Dados un gestor curricular, un administrador técnico y un supervisor académico de la unidad 101, cuando intentan aprobar el registro, entonces se deniega aunque tengan capabilities de gestión o configuración.
- **CA-GEN-03.3** · (negativo, ámbito) Dado el responsable académico de la unidad 101, cuando intenta aprobar un registro de la unidad 104, entonces se deniega.
- **CA-GEN-03.4** · Dado un registro que el colaborador guarda o marca como finalizado, o que una validación automática, un indicador de cumplimiento o una recomendación de IA da por conforme, cuando se consulta su estado, entonces no figura como aprobado ni vigente.
- **CA-GEN-03.5** · (revisión explícita) Dado el texto de la interfaz de aprobación, cuando se revisa, entonces indica que la aprobación en Syllabus registra la decisión del comité curricular respaldada por el acta y no la sustituye (RN-GEN-05, D-016).

**Pruebas:** PHPUnit `\local_syllabus\local\approval\approval_service_test` · Behat `@local_syllabus @gen @aprobacion`

---

### HU-GEN-04 · Registrar un historial inmutable de cambios y decisiones

| Campo | Valor |
| --- | --- |
| Actor | Supervisor académico (consulta); beneficiarios: responsable académico, Recepción CREA |
| Historia | Como supervisor académico, quiero consultar un historial que no se puede alterar de los cambios relevantes, aprobaciones, devoluciones y envíos, para rendir cuentas ante auditorías y reclamaciones. |
| Prioridad | Debe |
| Tipo | Técnica · Seguridad |
| RN | RN-GEN-07, RN-GEN-09, RN-APR-15, RN-APR-16 |
| Decisiones | D-015, D-025, D-029, D-034, D-038 |
| Depende de | HU-GEN-01 |

**Precondiciones:** cada operación relevante de los bloques dispara un evento de Syllabus (Events API) y escribe una entrada en el historial propio del plugin.

**Flujo principal:** 1. Una operación relevante termina con éxito. 2. En la misma transacción se escribe la entrada de historial (actor, calidad en que actúa, fecha y hora, acción, registro, revisión, resultado, motivo u observaciones). 3. Tras la confirmación de la transacción se dispara el evento Moodle correspondiente. 4. El supervisor académico consulta el historial filtrado por su ámbito.

**Excepciones:** E1 La transacción falla: no queda ni entrada ni evento. E2 La retención de registros de Moodle (logstore) purga sus tablas: el historial de Syllabus no se ve afectado.

**Criterios de aceptación**

- **CA-GEN-04.1** · Dada una devolución de la carta de 10401 *(ficticio)* con observaciones, cuando se confirma, entonces existe una entrada con actor, fecha y hora en America/Bogota, acción "devolver", identificador y revisión de la carta, y observaciones; y se dispara el evento correspondiente con el mismo identificador.
- **CA-GEN-04.2** · Dada una decisión tomada por un suplente (D-015), una aprobación con advertencias (D-025), una excepción manual de envío (D-029) o un retiro (D-034), cuando se consulta el historial, entonces la entrada muestra respectivamente la calidad de suplente, la lista de advertencias con el acuse, el motivo de la excepción o el motivo del retiro.
- **CA-GEN-04.3** · (negativo, inmutabilidad) Dado cualquier actor, incluido el administrador técnico, cuando busca editar o borrar una entrada del historial desde la interfaz, AJAX o servicios web, entonces no existe la operación; y la API interna del historial solo expone inserción y consulta.
- **CA-GEN-04.4** · Dada una revisión aprobada de una carta, cuando se aprueba una revisión posterior, entonces la revisión anterior y su decisión se conservan íntegras y consultables (RN-GEN-07, RN-APR-16).
- **CA-GEN-04.5** · Dada la tarea de limpieza del logstore de Moodle ejecutada con retención mínima, cuando termina, entonces el número de entradas del historial de Syllabus no cambia.
- **CA-GEN-04.6** · (negativo, permisos de consulta) Dado un colaborador de cartas de 10401, cuando consulta el historial de otra asignatura, entonces se deniega; y dado un supervisor de la unidad 104, cuando consulta el historial de la unidad 101, entonces se deniega.
- **CA-GEN-04.7** · Dada una operación cuya transacción falla después de escribir datos, cuando se revierte, entonces no queda entrada de historial ni evento disparado.

**Pruebas:** PHPUnit `\local_syllabus\local\history\history_repository_test`, `\local_syllabus\event\*_test` · Behat `@local_syllabus @gen @historial`

---

### HU-GEN-05 · Exportar y borrar datos personales según D-038

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico (como oficial de privacidad del sitio) |
| Historia | Como administrador técnico, quiero que el proveedor de privacidad de Syllabus exporte todos los datos del usuario y, ante un borrado, elimine solo lo que no es evidencia, para cumplir la instrucción jurídica sin romper la trazabilidad. |
| Prioridad | Debe |
| Tipo | Técnica · Seguridad |
| RN | RN-GEN-07, RN-GEN-09 |
| Decisiones | D-038 |
| Depende de | HU-GEN-04, HU-GEN-06 |

**Precondiciones:** proveedor `\local_syllabus\privacy\provider` declarado con metadatos de todas las tablas que contienen datos personales y de las preferencias y notificaciones.

**Flujo principal:** 1. El oficial de privacidad crea una solicitud de exportación o de borrado (herramienta de privacidad de Moodle). 2. Exportación: se incluyen autoría, asignaciones, decisiones, entregas, comentarios, historial, preferencias y notificaciones del usuario. 3. Borrado: se eliminan preferencias del usuario, borradores no entregados (supuesto QN-GEN-4) y notificaciones; se conservan íntegros, sin anonimizar ni seudonimizar, entregables, evidencias, decisiones e historial.

**Excepciones:** E1 Borrado por contexto: mismo criterio que por usuario.

**Criterios de aceptación**

- **CA-GEN-05.1** · Dado un colaborador de insumos *(ficticio)* con una entrega aprobada, comentarios e historial, cuando se exportan sus datos, entonces el paquete de exportación contiene cada uno de esos elementos con su registro y fecha.
- **CA-GEN-05.2** · Dado el mismo usuario, cuando se ejecuta `delete_data_for_user`, entonces la entrega aprobada, su autoría, las decisiones y el historial siguen existiendo con el nombre del autor sin alterar.
- **CA-GEN-05.3** · Dado el mismo usuario con preferencias de Syllabus, notificaciones de Syllabus y un borrador no entregado (según la definición de QN-GEN-4), cuando se ejecuta el borrado, entonces esos tres elementos dejan de existir.
- **CA-GEN-05.4** · Dado el proveedor, cuando se ejecuta la prueba de cumplimiento de privacidad de Moodle (`provider_testcase`), entonces `get_metadata` declara todas las tablas y preferencias con datos personales y la prueba pasa.
- **CA-GEN-05.5** · (negativo, permisos) Dado un usuario sin la capability de gestión de solicitudes de privacidad del sitio, cuando intenta lanzar una exportación o borrado de otro usuario, entonces Moodle lo deniega (sin capability propia de Syllabus que lo amplíe).
- **CA-GEN-05.6** · (revisión explícita) Dada la descripción del proveedor en `lang/es` y `lang/en`, cuando se revisa, entonces explica que entregables y evidencias se conservan por deber contractual (D-038).

**Pruebas:** PHPUnit `\local_syllabus\privacy\provider_test` · Behat no aplica (revisión explícita CA-GEN-05.6)

---

### HU-GEN-06 · Enviar notificaciones del catálogo de eventos notificables

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico (y cada destinatario del catálogo) |
| Historia | Como responsable académico, quiero recibir por la mensajería de Moodle los eventos que requieren mi atención, con un enlace que reevalúa mis permisos, para actuar a tiempo sin revisar cada módulo. |
| Prioridad | Debe |
| Tipo | Técnica · Integración |
| RN | RN-GEN-09, RN-APR-18, RN-EQU-25, RN-PLA-23 |
| Decisiones | D-012, D-015, D-017, D-025, D-029, D-033, D-034, D-036 |
| Depende de | HU-GEN-01, HU-GEN-02, HU-GEN-04, HU-GEN-07 |

**Precondiciones:** proveedores de mensajes declarados en `db/messages.php` (Messaging API); cada evento de origen existe (HU-GEN-04).

**Catálogo propuesto de eventos notificables (cierra V-07 cuando Alejandro lo apruebe, QN-GEN-1):**

| # | Evento | Destinatarios | Fuente |
| --- | --- | --- | --- |
| N1 | Registro remitido a revisión (pendiente) | Responsable académico de la unidad propietaria; durante una suplencia, el suplente | RN-APR-18, D-015 |
| N2 | Registro devuelto | Autor con asignación vigente; si no la tiene, el responsable académico | RN-APR-18 |
| N3 | Registro retirado de revisión | Responsable académico de la unidad propietaria | D-034 |
| N4 | Aprobación con advertencias | Decanatura de la unidad propietaria y responsable académico del programa (supuesto QN-GEN-2, QN-GEN-3) | D-025 |
| N5 | Nueva revisión vigente de una asignatura común | Responsables académicos de los planes receptores que tienen adoptada una revisión anterior | D-012, RN-PLA-23 |
| N6 | Excepción manual de envío concedida | Recepción CREA, con el motivo y los criterios incumplidos | D-029 (ampliada por Q-34) |
| N7 | Solicitud enviada | Recepción CREA | RN-APR-18 |
| N8 | Solicitud aceptada o devuelta por Recepción CREA | Responsable académico de la unidad propietaria | RN-APR-18 |
| N9 | Asignación creada, inicio próximo, vencimiento próximo | Usuario asignado | RN-EQU-25, D-036 |
| N10 | Bloqueo simulado por novedad académica | Responsable académico de la unidad propietaria | D-033 |

La alerta de unidad sin responsable académico (D-017) es un aviso en la interfaz para el equipo académico, no una notificación del catálogo.

**Flujo principal:** 1. Un evento del catálogo se confirma. 2. Un observador resuelve los destinatarios en ese instante y filtra a quienes estén activos y tengan permiso de lectura vigente sobre el registro. 3. Envía un mensaje con el tipo de evento, el registro (código y título), el actor y un enlace. 4. Al abrir el enlace se reevalúa el permiso (HU-GEN-02).

**Excepciones:** E1 Ningún destinatario válido (p. ej., unidad sin responsable, D-017): se registra en el historial que la notificación no tuvo destinatario y el aviso de interfaz sigue visible. E2 El usuario desactivó el canal de correo en sus preferencias: la notificación sigue llegando por el canal de la interfaz si está activo.

**Criterios de aceptación**

- **CA-GEN-06.1** · Dado que el colaborador de cartas remite la carta de 10401 *(ficticio)*, cuando se confirma la remisión, entonces el responsable académico de la unidad 104 recibe una notificación N1 y nadie más la recibe.
- **CA-GEN-06.2** · Dada una suplencia vigente del responsable académico de la unidad 104, cuando se remite la carta, entonces la N1 llega al suplente y no al principal.
- **CA-GEN-06.3** · Dada una aprobación con advertencias en la unidad 101 *(ficticio)*, cuando se confirma, entonces la N4 llega a la decanatura y al responsable académico del programa según QN-GEN-2 y QN-GEN-3, con la lista de advertencias acusadas, y la entrega queda registrada en el historial.
- **CA-GEN-06.4** · Dada una nueva revisión vigente de 10401 y dos planes receptores, uno con la revisión anterior adoptada y otro con la nueva, cuando se aprueba, entonces la N5 llega solo al responsable académico del plan con la revisión anterior, y no modifica la adopción (RN-PLA-23).
- **CA-GEN-06.5** · (D-029 ampliada por Q-34) Dada una excepción manual concedida por el administrador técnico, cuando se envía la solicitud, entonces Recepción CREA recibe la N6 con el motivo y los criterios incumplidos.
- **CA-GEN-06.6** · (negativo, destinatario sin permiso) Dado un autor cuya asignación venció antes de la devolución, cuando se devuelve el registro, entonces él no recibe la N2 y la recibe el responsable académico.
- **CA-GEN-06.7** · (negativo, enlace) Dada una N2 recibida ayer, cuando su destinatario, ya sin asignación vigente, abre el enlace, entonces se deniega el acceso.
- **CA-GEN-06.8** · Dado cualquier proveedor del catálogo, cuando un usuario abre sus preferencias de notificación de Moodle, entonces aparece con nombre en español e inglés y puede activarse o desactivarse por canal.
- **CA-GEN-06.9** · (revisión explícita) Dado `db/messages.php`, cuando se revisa, entonces existe un proveedor por cada fila N1 a N10 aprobada y ninguno sin evento de origen.

**Pruebas:** PHPUnit `\local_syllabus\local\notification\dispatcher_test` (con `redirectMessages`) · Behat `@local_syllabus @gen @notificaciones`

---

### HU-GEN-07 · Aplicar la zona horaria institucional y los recordatorios configurables

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico |
| Historia | Como administrador técnico, quiero configurar la zona horaria institucional y los días de los recordatorios de vencimiento, para que todas las vigencias se calculen igual en servidor y los avisos lleguen a tiempo. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-GEN-08, RN-EQU-21, RN-EQU-22, RN-EQU-25 |
| Decisiones | D-036 |
| Depende de | — (las reglas de negocio de asignaciones están en HU-EQU; esta historia aporta el servicio común) |

**Precondiciones:** ajustes del plugin en la administración del sitio.

**Flujo principal:** 1. El administrador técnico consulta los ajustes: zona horaria institucional (por defecto America/Bogota) y días de recordatorio (por defecto 7 y 1). 2. Los modifica si es necesario. 3. Un servicio común calcula inicio (00:00:00) y fin (23:59:59) de cada vigencia en esa zona. 4. Una tarea programada diaria envía los recordatorios N9.

**Excepciones:** E1 Valor de días no numérico, negativo o repetido: no se guarda. E2 La zona del usuario en su perfil es otra: las vigencias se siguen evaluando en la zona institucional y la interfaz indica la zona.

**Criterios de aceptación**

- **CA-GEN-07.1** · Dada una instalación nueva, cuando se consultan los ajustes, entonces la zona horaria es America/Bogota y los recordatorios son 7 y 1 días.
- **CA-GEN-07.2** · Dado un usuario cuyo perfil tiene la zona Europe/Madrid, cuando su asignación vence el 2027-03-15 *(ficticio)*, entonces sigue autorizado a las 23:59:59 del 2027-03-15 America/Bogota (05:59:59 del día 16 en Madrid) y se le deniega un segundo después; la interfaz muestra "hora de Colombia (America/Bogota)".
- **CA-GEN-07.3** · Dada una asignación que vence el 2027-03-15, cuando la tarea se ejecuta el 2027-03-08 y el 2027-03-14 (America/Bogota), entonces envía un recordatorio cada día y no lo repite si la tarea se ejecuta dos veces el mismo día.
- **CA-GEN-07.4** · (negativo, permisos) Dado un gestor curricular o un responsable académico sin la capability de configuración del sitio, cuando intenta modificar estos ajustes, entonces se deniega.
- **CA-GEN-07.5** · (negativo, validación) Dado el valor "7,-1" o "0", cuando el administrador técnico guarda los días de recordatorio, entonces no se guarda y se muestra el error de validación.
- **CA-GEN-07.6** · Dado que un recordatorio se envía, cuando la asignación vence, entonces el acceso se deniega por la vigencia y no por el envío del recordatorio (RN-EQU-25: la notificación no sustituye la revocación).

**Pruebas:** PHPUnit `\local_syllabus\local\time\institutional_clock_test`, `\local_syllabus\task\send_reminders_test` · Behat `@local_syllabus @gen @vigencias`

---

### HU-GEN-08 · Exponer a Virtualización una API PHP pública y eventos

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico (historia de integración; consumidor: plugin Virtualización) |
| Historia | Como administrador técnico, quiero que Syllabus ofrezca a Virtualización una API PHP pública versionada y eventos, sin que ninguno lea las tablas del otro, para que ambos plugins evolucionen y se actualicen por separado. |
| Prioridad | Debe |
| Tipo | Integración |
| RN | RN-GEN-10, RN-GEN-12, RN-GEN-13 |
| Decisiones | D-003, D-004, D-031, D-033 |
| Depende de | HU-GEN-01, HU-GEN-04; contrato con Virtualización (fase 3) |

**Precondiciones:** contrato del paquete académico (contratos §05). Dirección de la dependencia por confirmar antes de la primera liberación (D-004).

**Flujo principal:** 1. Syllabus publica una clase de API (p. ej. `\local_syllabus\api\package`) que entrega el paquete académico fijado de una solicitud: referencias, revisiones exactas y archivos. 2. Syllabus dispara eventos públicos (solicitud enviada, solicitud aceptada o devuelta, adopción de revisión). 3. Syllabus obtiene el estado del proyecto mediante un punto de extensión (Hooks API) que Virtualización implementará; en el MVP lo implementa un proveedor simulado (D-003). 4. Si no hay proveedor, Seguimiento muestra "no disponible".

**Excepciones:** E1 Virtualización no instalado: Syllabus funciona completo y los estados se muestran como no disponibles o simulados. E2 Versión de API no soportada por el consumidor: la API informa su versión.

**Criterios de aceptación**

- **CA-GEN-08.1** · Dada una solicitud enviada de 10401 *(ficticio)*, cuando un consumidor llama a la API del paquete, entonces recibe identificadores y revisiones fijados de carta, entrega y contexto, iguales a los registrados al enviar, aunque después exista una revisión nueva.
- **CA-GEN-08.2** · (negativo, permisos) Dado un usuario sin permiso sobre el paquete (p. ej., diseñador instruccional sin el proyecto asignado, D-035), cuando el consumidor invoca la API en su nombre, entonces se deniega.
- **CA-GEN-08.3** · Dado un sitio sin Virtualización, cuando se instala Syllabus y se ejecuta su batería completa de pruebas, entonces pasa; y Seguimiento muestra el estado del proyecto como no disponible o simulado.
- **CA-GEN-08.4** · (revisión explícita y prueba automatizada) Dado el código de Syllabus, cuando se busca cualquier consulta SQL o llamada DML sobre tablas cuyo prefijo no sea el de `local_syllabus` (o del núcleo de Moodle), entonces no existe ninguna; la búsqueda forma parte de la CI.
- **CA-GEN-08.5** · Dado el envío de una solicitud, cuando se confirma, entonces se dispara el evento público con el identificador de la solicitud y su fecha de recepción completa, y Syllabus no calcula posición en la cola (D-031).
- **CA-GEN-08.6** · Dado un cambio aprobado en Syllabus, cuando se completa, entonces no se escribe en ningún sistema institucional externo ni en cursos Moodle (RN-GEN-10).
- **CA-GEN-08.7** · Dada una solicitud, cuando se consulta su trazabilidad, entonces se muestran por separado la fecha de inicio de la preparación, la fecha de recepción completa y, si existe, el estado de producción del proveedor (RN-GEN-13).
- **CA-GEN-08.8** · (negativo de permisos) Dados el administrador del sitio y un usuario de Virtualización sin la capability, cuando llaman a `package::adopt` o a `request::get_admitted`, entonces se deniega; `local/syllabus:adoptpackage` y `local/syllabus:readadmitted` no tienen arquetipo por defecto y se evalúan con `doanything = false` (D-052).
- **CA-GEN-08.9** · Dado el contrato 1.1.0, cuando se ejecutan las pruebas de contrato, entonces el DTO de objetivo trae `logicalkey`, `objectivetype` y `cognitivelevel`, el estado de proyecto trae `novelties` además de `novelty`, y un consumidor 1.0.0 sigue funcionando sin cambios (D-053, semver menor).

**Pruebas:** PHPUnit `\local_syllabus\api\package_test`, `\local_syllabus\hook\project_status_test` · Behat `@local_syllabus @gen @integracion`

---

### HU-GEN-09 · Impedir que la preparación asigne prioridad o turno

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero tener claro que preparar insumos o solicitudes no reserva posición ni asigna prioridad, para planificar sin falsas expectativas. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-GEN-13, RN-GEN-14, RN-SOL-08, RN-SOL-30 |
| Decisiones | D-031 |
| Depende de | HU-GEN-08 |

**Precondiciones:** solicitudes en borrador y enviadas en las unidades 101 y 104 *(ficticio)*.

**Flujo principal:** 1. El responsable académico prepara una solicitud. 2. La interfaz no ofrece ningún campo de prioridad, turno ni posición. 3. Al enviar, Syllabus registra solo la fecha de recepción completa.

**Excepciones:** E1 La solicitud se devuelve y se reenvía: la nueva fecha de recepción completa es la del reenvío.

**Criterios de aceptación**

- **CA-GEN-09.1** · Dados el modelo de datos y los formularios de solicitud, cuando se revisan (revisión explícita) y se inspecciona el formulario (Behat), entonces no existe campo de prioridad, turno ni posición en cola.
- **CA-GEN-09.2** · Dada una solicitud con avance de insumos del 100 % en borrador y otra al 40 % *(ficticio)*, cuando se consultan, entonces ninguna tiene fecha de recepción completa ni orden asignado.
- **CA-GEN-09.3** · (negativo, estado) Dada una solicitud en borrador, cuando se invoca por API o servicio web una operación para fijar su fecha de recepción, entonces no existe o se deniega; la fecha solo la escribe el envío.
- **CA-GEN-09.4** · (revisión explícita) Dados los textos de la interfaz sobre plazos de producción, cuando se revisan, entonces presentan la meta de cerca de un mes como orientativa y nunca como compromiso automático.

**Pruebas:** PHPUnit `\local_syllabus\local\request\submission_service_test` · Behat `@local_syllabus @gen @cola`

---

### HU-GEN-10 · Verificar cada liberación en Moodle 4.5 y 5.3 con la batería oficial

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico (historia técnica) |
| Historia | Como administrador técnico, quiero que Syllabus se instale como `local_syllabus` sobre Moodle 4.5 y se verifique también en 5.3 con la batería oficial en verde, para actualizar el campus sin regresiones. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-GEN-01 |
| Decisiones | D-006 (Propuesta), D-008, D-009 |
| Depende de | — |

**Precondiciones:** repositorio con CI basada en moodle-plugin-ci.

**Flujo principal:** 1. Cada PR ejecuta la matriz Moodle 4.5 (PHP 8.1 y 8.3) y Moodle 5.3 (PHP 8.3 y 8.4). 2. Se ejecutan phplint, phpcs, phpdoc, validate, savepoints, mustache, grunt, PHPUnit y Behat. 3. Lo que no funcione en 5.3 se registra en `docs/hoja-de-ruta-5.3.md` antes de liberar.

**Excepciones:** E1 Falla un paso en cualquier celda: no se fusiona a `main`.

**Criterios de aceptación**

- **CA-GEN-10.1** · Dado `version.php`, cuando se revisa, entonces el componente es `local_syllabus` y `requires` corresponde a Moodle 4.5.
- **CA-GEN-10.2** · Dado un PR, cuando termina la CI, entonces todos los pasos de la batería están en verde en las cuatro celdas de la matriz, sin advertencias de phpcs ni phpdoc.
- **CA-GEN-10.3** · (negativo) Dado un PR con un paso en rojo o una prueba marcada como omitida para obtener verde, cuando se intenta fusionar, entonces la protección de rama lo impide (revisión explícita de la configuración de `main`).
- **CA-GEN-10.4** · (revisión explícita y prueba automatizada) Dado el código, cuando se busca, entonces no hay rutas físicas al plugin (`$CFG->dirroot . '/local/syllabus'` sustituido por APIs de componente) ni atributos `data-toggle` de Bootstrap 4.
- **CA-GEN-10.5** · Dada una liberación, cuando se etiqueta, entonces existe evidencia de la ejecución en 5.3 en verde o una entrada en `docs/hoja-de-ruta-5.3.md` por cada diferencia.

**Pruebas:** CI `moodle-plugin-ci` (matriz) · revisión explícita de control de calidad

---

### HU-GEN-11 · Organizar la navegación por módulos y unidades

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero encontrar los módulos de Syllabus organizados por mi unidad, con Equipo académico y Aprobaciones siempre en la cabecera, para trabajar sin pasar por pantallas que no me corresponden. |
| Prioridad | Debería |
| Tipo | Funcional |
| RN | RN-GEN-03, RN-GEN-15 |
| Decisiones | D-041 |
| Depende de | HU-GEN-01; HU-PRO-12 |

**Precondiciones:** usuario con asignación vigente en al menos una unidad.

**Flujo principal:** 1. El usuario entra a Syllabus. 2. Ve los módulos Programas (si le corresponde, HU-PRO-12), Planes de estudio, Cartas descriptivas, Insumos académicos, Solicitudes de virtualización y Seguimiento, según su ámbito. 3. Equipo académico y Aprobaciones aparecen en la cabecera.

**Excepciones:** E1 Sin ninguna asignación vigente: mensaje de que no tiene unidades asignadas, sin datos.

**Criterios de aceptación**

- **CA-GEN-11.1** · Dado el responsable académico de la unidad 101 *(ficticio)*, cuando entra a Syllabus, entonces ve la unidad 101 como contexto y la cabecera muestra Equipo académico y Aprobaciones.
- **CA-GEN-11.2** · (negativo, ámbito) Dado el mismo usuario, cuando revisa los menús, entonces no aparece ninguna entrada ni dato de la unidad 104.
- **CA-GEN-11.3** · Dado un usuario sin asignación vigente, cuando entra, entonces ve el mensaje "no tiene unidades asignadas" y ningún registro.
- **CA-GEN-11.4** · (revisión explícita) Dados los nombres de los módulos en `lang/es`, cuando se revisan, entonces coinciden con RN-GEN-15 y el glosario.

**Pruebas:** Behat `@local_syllabus @gen @navegacion`

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

- **QN-GEN-1 · Catálogo de eventos notificables (V-07).** Actor: responsable académico, Recepción CREA, decanatura. ¿Se aprueba el catálogo N1 a N10 de HU-GEN-06 con esos destinatarios? Propuesta recomendada: sí, como catálogo inicial ampliable; N1 a N10 en el MVP. Impacto: RN-APR-18, RN-EQU-25, RN-PLA-23; `db/messages.php`. Criterio de cierre: decisión que cierre V-07.
- **QN-GEN-2 · Destinatarios y lugar de consulta de la alerta de D-025.** Actor: decanatura, responsable académico. D-025 dice "decanatura y responsable académico del programa", pero la aprobación puede ocurrir en un departamento o la puede tomar el propio responsable. Propuesta recomendada: la alerta va a la decanatura de la unidad propietaria y al responsable académico principal de esa unidad (si decidió un suplente) o queda como constancia propia (si decidió el principal); para asignaturas comunes no se notifica a los programas receptores, que la ven en lectura; se consulta en Aprobaciones, en una lista "Aprobadas con advertencias" filtrada por ámbito. Impacto: RN-CAR-46, RN-APR-15, HU-GEN-06 (N4), HU-APR. Criterio de cierre: ampliación de D-025.
- **QN-GEN-3 · Cómo se registra la decanatura en Syllabus.** Actor: gestor curricular. Para notificar a la decanatura hace falta saber quién es por unidad. Propuesta recomendada: el gestor curricular registra, por unidad, una asignación de decanatura con vigencia, que da lectura de las alertas y del historial de la unidad y ninguna acción; cuando la decanatura asume la responsabilidad (D-017) se le registra además la asignación de responsable académico o suplente. Impacto: RN-EQU-12, D-017, HU-EQU. Criterio de cierre: decisión registrada.
- **QN-GEN-4 · Qué es un "borrador no entregado" a efectos de privacidad (D-038).** Actor: administrador técnico, área jurídica. Una revisión de trabajo de una carta o una entrega en borrador es trabajo institucional compartido. Propuesta recomendada: solo se borran los datos personales que nunca se compartieron (comentarios sin publicar, filtros y vistas guardadas, borradores personales no remitidos que no forman parte de una revisión de trabajo); la revisión de trabajo de una carta o entrega y sus contenidos se conservan como evidencia. Impacto: HU-GEN-05, RN-GEN-07. Criterio de cierre: ampliación de D-038.
- **QN-GEN-5 · Implementación del estado simulado en el MVP (P-11).** Actor: administrador técnico. Propuesta recomendada: un proveedor simulado del punto de extensión de HU-GEN-08, alimentado por el administrador técnico con una capability propia sin autoridad académica (RN-SEG-12: la unidad no modifica el avance). Impacto: HU-SEG, HU-GEN-08. Criterio de cierre: decisión en P-11.

## Alertas normativas

Sin alertas nuevas en este bloque. Las reglas transversales (RN-GEN-05, RN-GEN-10) refuerzan que Syllabus no sustituye a los órganos curriculares ni modifica el currículo oficial. La protección de datos (Ley 1581 de 2012) queda fuera del cotejo de educación superior y está atendida por D-038; QN-GEN-4 debe confirmarla el área jurídica.

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-GEN-01 | ajustada por D-008 | HU-GEN-10 | CA-GEN-10.1, CA-GEN-10.2, CA-GEN-10.5 |
| RN-GEN-02 | vigente | HU-GEN-01 | CA-GEN-01.2 |
| RN-GEN-03 | vigente | HU-GEN-01, HU-GEN-11 | CA-GEN-01.5, CA-GEN-11.1, CA-GEN-11.2 |
| RN-GEN-04 | vigente | HU-GEN-01 (configuración en HU-PRO-14) | CA-GEN-01.8 |
| RN-GEN-05 | vigente | HU-GEN-03 | CA-GEN-03.1, CA-GEN-03.2, CA-GEN-03.5 |
| RN-GEN-06 | fusionada con RN-APR-04 | → RN-APR-04 (HU-GEN-03) | CA-GEN-03.4 |
| RN-GEN-07 | vigente | HU-GEN-04, HU-GEN-05 | CA-GEN-04.4, CA-GEN-05.2 |
| RN-GEN-08 | vigente | HU-GEN-01, HU-GEN-02, HU-GEN-07 | CA-GEN-01.1 a CA-GEN-01.10, CA-GEN-02.1 a CA-GEN-02.6, CA-GEN-07.2 |
| RN-GEN-09 | vigente | HU-GEN-04, HU-GEN-06 | CA-GEN-04.1, CA-GEN-04.2, CA-GEN-04.3, CA-GEN-06.3 |
| RN-GEN-10 | vigente | HU-GEN-08 | CA-GEN-08.6 |
| RN-GEN-11 | fusionada con RN-APR-20 | → RN-APR-20 (HU-GEN-03) | CA-GEN-03.4 |
| RN-GEN-12 | ajustada por D-004 | HU-GEN-08 | CA-GEN-08.1, CA-GEN-08.3, CA-GEN-08.4 |
| RN-GEN-13 | vigente | HU-GEN-08, HU-GEN-09 | CA-GEN-08.7, CA-GEN-09.2 |
| RN-GEN-14 | vigente | HU-GEN-09 | CA-GEN-09.1, CA-GEN-09.2, CA-GEN-09.3, CA-GEN-09.4 |
| RN-GEN-15 | vigente | HU-GEN-11 | CA-GEN-11.1, CA-GEN-11.4 |
