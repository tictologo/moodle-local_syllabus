# Diccionario de datos

Modelo físico propuesto para `local_syllabus` (fase 3, 28 nov 2026). Generado desde una sola fuente junto con `erd.md` y `db/install.xml` del plugin, así que los tres coinciden. Estado: **aprobado (D-046)**.

Convenciones: todas las tablas llevan el prefijo `local_syllabus_` y una clave `id` autonumérica; las fechas son enteros epoch en servidor y se interpretan en America/Bogota (D-036); `0` significa «sin referencia» en claves foráneas opcionales (convención de Moodle); los textos JSON son listas o instantáneas que no se consultan por SQL. Las claves foráneas no las impone la base de datos (comportamiento de Moodle): las garantizan los servicios.

**42 tablas** en 10 grupos. Nombres verificados contra el límite de 53 caracteres de XMLDB y contra las palabras reservadas de MySQL, PostgreSQL, SQL Server y Oracle de Moodle 4.5 (`lib/ddl/*_sql_generator.php`).

## Índice

| Grupo | Tabla | Para qué | Justificación |
| --- | --- | --- | --- |
| Catálogos y referentes | [`local_syllabus_catalog_item`](#local_syllabus_catalog_item) | Elemento de un catálogo institucional simple. | Agrupa nueve listas de igual forma sin EAV (ADR-013). |
| Catálogos y referentes | [`local_syllabus_outcome`](#local_syllabus_outcome) | Identidad de un resultado de aprendizaje: RAI institucional o RAP de un programa. | RAI y RAP tienen revisiones y relaciones (ADR-004, D-023). |
| Catálogos y referentes | [`local_syllabus_outcome_rev`](#local_syllabus_outcome_rev) | Revisión inmutable de un RAI o RAP una vez aprobada. | Cartas y participaciones conservan la revisión que usaron (HU-PRO-10). |
| Catálogos y referentes | [`local_syllabus_outcome_link`](#local_syllabus_outcome_link) | Correspondencia RAI-RAP fijada en la revisión del RAP. | N:M entre revisiones (HU-PRO-11). |
| Catálogos y referentes | [`local_syllabus_referent_rev`](#local_syllabus_referent_rev) | Revisión inmutable de los referentes curriculares de un programa formal: perfil de egreso, propósito formativo y documento curricular de referencia. | Cada actualización crea una revisión nueva y las usadas se conservan (HU-PRO-09, RN-PRO-12, RN-PRO-16, D-077). La unidad guarda una copia de la última para la cabecera. |
| Unidades | [`local_syllabus_unit`](#local_syllabus_unit) | Unidad: programa académico, departamento o programa de educación continua (D-042). | Unidad de gestión y responsabilidad; los campos formales son nulos fuera del programa. |
| Unidades | [`local_syllabus_unit_offer`](#local_syllabus_unit_offer) | Modalidad autorizada de un programa y, si aplica, su lugar de desarrollo. | Relación múltiple modalidad-lugar (HU-PRO-01; Decreto 0529/2024). |
| Unidades | [`local_syllabus_unit_offer_component`](#local_syllabus_unit_offer_component) | Modalidades que combina una modalidad híbrida autorizada. | La híbrida registra sus componentes (A9, D-069); el decreto la define como combinación con la virtual. |
| Unidades | [`local_syllabus_registration`](#local_syllabus_registration) | Registro calificado de un programa, como referencia. | Historial de registros y base de la alerta de vencimiento (HU-PRO-06, HU-PRO-15). |
| Unidades | [`local_syllabus_unit_category`](#local_syllabus_unit_category) | Vínculo opcional de una unidad con una categoría Moodle por propósito. | HU-PRO-14, D-096 c (S18); informativo, no concede autoridad. |
| Unidades | [`local_syllabus_retired_code`](#local_syllabus_retired_code) | Código de unidad retirado al eliminar una unidad sin dependencias. | Un código eliminado no se reutiliza (RN-PRO-04, CA-PRO-03.3, CA-PRO-05.1); quién lo retiró queda en el historial. |
| Planes y asignaturas | [`local_syllabus_subject`](#local_syllabus_subject) | Identidad de una asignatura (código de 5 dígitos, D-010). | Separada de su participación en planes (ADR-05 del maestro). |
| Planes y asignaturas | [`local_syllabus_subject_request`](#local_syllabus_subject_request) | Solicitud de un programa a un departamento por una asignatura nueva. | Q-39 (HU-PLA-10). |
| Planes y asignaturas | [`local_syllabus_plan`](#local_syllabus_plan) | Identidad de un plan de estudios de un programa. | RN-PLA-01 a 05; clasificación separada de la aprobación (D-020). |
| Planes y asignaturas | [`local_syllabus_plan_rev`](#local_syllabus_plan_rev) | Revisión del plan: estructura que se aprueba con PDF (Q-38). | ADR-015. |
| Planes y asignaturas | [`local_syllabus_participation`](#local_syllabus_participation) | Vínculo estable plan ↔ asignatura, con la revisión de carta adoptada. | Destino de adopciones y contribuciones (Q-40, RN-PLA-23). |
| Planes y asignaturas | [`local_syllabus_plan_entry`](#local_syllabus_plan_entry) | Estructura de una revisión del plan: nivel y carácter de cada participación. | ADR-015; carácter por plan (D-019, Q-33). |
| Planes y asignaturas | [`local_syllabus_plan_requisite`](#local_syllabus_plan_requisite) | Prerrequisito o correquisito dentro de una revisión del plan. | RN-PLA-29. |
| Planes y asignaturas | [`local_syllabus_contribution`](#local_syllabus_contribution) | Relación objetivo → RAP del plan receptor sobre la revisión adoptada. | RN-PLA-22, Q-40; matriz de articulación derivada (RN-PLA-24). |
| Cartas descriptivas | [`local_syllabus_syllabus`](#local_syllabus_syllabus) | Identidad de la carta descriptiva de una asignatura. | Una por asignatura propietaria (maestro §14). |
| Cartas descriptivas | [`local_syllabus_syllabus_rev`](#local_syllabus_syllabus_rev) | Revisión de una carta: versión curricular (letra) y revisión (número). | ADR-004; contiene los apartados de valor único. |
| Cartas descriptivas | [`local_syllabus_syllabus_item`](#local_syllabus_syllabus_item) | Componente tipado de una revisión: objetivo, competencia, temática, fuente o estrategia. | Elementos tipados con clave lógica (ADR-004). |
| Cartas descriptivas | [`local_syllabus_syllabus_rel`](#local_syllabus_syllabus_rel) | Relación entre componentes de la misma revisión o con un RAI/RAP. | N:M controladas (maestro §09). |
| Cartas descriptivas | [`local_syllabus_update_alert`](#local_syllabus_update_alert) | Alerta de necesidad de actualización de la revisión vigente. | RN-CAR-41, CA-CAR-13.4, D-096 f (S18). |
| Insumos académicos | [`local_syllabus_delivery`](#local_syllabus_delivery) | Entrega de insumos ligada a una revisión exacta de carta y a un alcance. | RN-INS-01, D-013, D-014. |
| Insumos académicos | [`local_syllabus_delivery_topic`](#local_syllabus_delivery_topic) | Desarrollo de una temática final dentro de la entrega (tres secciones). | Unidad de escritura (glosario); una fila por temática del alcance. |
| Insumos académicos | [`local_syllabus_resource`](#local_syllabus_resource) | Recurso complementario de una entrega. | RN-INS-24 a 28; archivos en el área resource. |
| Insumos académicos | [`local_syllabus_resource_topic`](#local_syllabus_resource_topic) | Asociación de un recurso con temáticas de la entrega. | N:M (HU-INS-04). |
| Insumos académicos | [`local_syllabus_source_use`](#local_syllabus_source_use) | Fuente de la carta usada (o no pertinente) en una temática. | RN-INS-20 a 23 (HU-INS-04). |
| Insumos académicos | [`local_syllabus_comment`](#local_syllabus_comment) | Comentario sobre un registro (revisor disciplinar, observaciones de seguimiento). | D-028, HU-SEG-06. |
| Equipo académico | [`local_syllabus_assignment`](#local_syllabus_assignment) | Asignación con usuario, rol, ámbito y vigencia. | Fuente de autoridad y ámbito (ADR-003); su estado se calcula (ADR-014). |
| Aprobaciones | [`local_syllabus_decision`](#local_syllabus_decision) | Remisión, retiro, devolución, aprobación o decisión de admisibilidad sobre un registro. | Motor común (ADR-005); el acta va en el área act. |
| Aprobaciones | [`local_syllabus_batch`](#local_syllabus_batch) | Operación agrupada (aprobación agrupada) que reúne varias decisiones. | HU-APR-08, D-095 a (S17). |
| Aprobaciones | [`local_syllabus_rubric_rating`](#local_syllabus_rubric_rating) | Valoración de un criterio de la rúbrica de suficiencia en una decisión. | D-027; indicadores de devolución por criterio crítico. |
| Solicitudes | [`local_syllabus_request`](#local_syllabus_request) | Solicitud de virtualización de una unidad propietaria, individual o agrupada. | RN-SOL; sin prioridad ni turno (HU-GEN-09). |
| Solicitudes | [`local_syllabus_request_item`](#local_syllabus_request_item) | Asignatura dentro de una solicitud, con revisión y entrega fijadas. | Agrupadas: cada asignatura conserva lo suyo (HU-SOL-05). |
| Solicitudes | [`local_syllabus_request_context`](#local_syllabus_request_context) | Plan receptor registrado como contexto de uso. | D-012, D-030. |
| Solicitudes | [`local_syllabus_package`](#local_syllabus_package) | Versión del paquete académico fijado de un ítem de solicitud. | ADR-009. |
| Seguimiento | [`local_syllabus_sim_state`](#local_syllabus_sim_state) | Estado simulado de un proyecto (solo MVP, D-003). | Datos del proveedor simulado; se retira cuando exista Virtualización. |
| Seguimiento | [`local_syllabus_observation`](#local_syllabus_observation) | Observación o hallazgo posterior sobre un proyecto (S13). | Texto original inmutable; la respuesta se liga a la observación. |
| Transversal | [`local_syllabus_history`](#local_syllabus_history) | Historial inmutable de cambios y transiciones. | RN-GEN-07; el logstore puede purgarse (ADR-010). |
| Transversal | [`local_syllabus_reminder`](#local_syllabus_reminder) | Recordatorio ya enviado, para no repetirlo. | Tareas programadas (ADR-011). |

## Catálogos y referentes

### local_syllabus_catalog_item

Elemento de un catálogo institucional simple. Agrupa nueve listas de igual forma sin EAV (ADR-013).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| catalogtype | char(30) | no | — | programtype, modality (presencial, virtual, híbrida, a distancia y dual; D-063, D-069), place, academicunit, coursetype, planstructure, evalstrategy, resourcetype, continuingcategory. |
| code | char(30) | no | — | Código estable del elemento. |
| name | char(255) | no | — | Nombre visible. |
| description | text | sí | — | Descripción. |
| derivedlevel | char(10) | sí | — | Solo programtype: undergrad o postgrad (D-037). |
| sourcedoc | char(255) | sí | — | Documento institucional de origen (D-023). |
| verification | int(2) | no | 0 | 0 sin verificar, 1 verificada, 2 con observaciones (Q-44). |
| verifiedby | int(10) | no | 0 | Gestor curricular que verificó o devolvió; distinto de quien cargó o modificó el elemento (D-023, CA-PRO-08.3). 0 sin verificar. → `user` |
| timeverified | int(10) | no | 0 | Fecha de la verificación o de la devolución. |
| verificationnote | text | sí | — | Observación de la devolución al administrador técnico (HU-PRO-08). |
| status | int(2) | no | 1 | 1 activo, 0 archivado. |
| sortorder | int(10) | no | 0 | Orden. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que cargó o modificó el contenido; la verificación no lo cambia (D-023). → `user` |

Únicos: (catalogtype, code).

Índices: (catalogtype, status).

### local_syllabus_outcome

Identidad de un resultado de aprendizaje: RAI institucional o RAP de un programa. RAI y RAP tienen revisiones y relaciones (ADR-004, D-023).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| kind | char(3) | no | — | rai o rap. |
| unitid | int(10) | no | 0 | Programa dueño del RAP; 0 en RAI. → `local_syllabus_unit` |
| code | char(30) | no | — | Código estable. |
| currentrevid | int(10) | no | 0 | Revisión aprobada vigente; 0 si no hay. → `local_syllabus_outcome_rev` |
| status | int(2) | no | 1 | 1 activo, 0 archivado. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Únicos: (kind, unitid, code).

### local_syllabus_outcome_rev

Revisión inmutable de un RAI o RAP una vez aprobada. Cartas y participaciones conservan la revisión que usaron (HU-PRO-10).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| outcomeid | int(10) | no | — | Resultado. → `local_syllabus_outcome` |
| revnum | int(10) | no | 1 | Número de revisión. |
| description | text | no | — | Enunciado. |
| sourcedoc | char(255) | sí | — | Documento curricular citado (D-023, Q-45). |
| status | char(10) | no | draft | draft, pending, approved, superseded. |
| contenthash | char(64) | sí | — | Huella al remitir (ADR-005). |
| verification | int(2) | no | 0 | Solo RAI: 0 sin verificar, 1 verificada, 2 con observaciones (HU-PRO-08). Cada revisión se verifica. |
| verifiedby | int(10) | no | 0 | Solo RAI: gestor curricular que verificó o devolvió la revisión. 0 sin verificar. → `user` |
| timeverified | int(10) | no | 0 | Solo RAI: fecha de la verificación o de la devolución. |
| verificationnote | text | sí | — | Solo RAI: observación de la devolución. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó el enunciado; la verificación no lo cambia. → `user` |

Únicos: (outcomeid, revnum).

### local_syllabus_outcome_link

Correspondencia RAI-RAP fijada en la revisión del RAP. N:M entre revisiones (HU-PRO-11).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| raprevid | int(10) | no | — | Revisión del RAP. → `local_syllabus_outcome_rev` |
| rairevid | int(10) | no | — | Revisión del RAI. → `local_syllabus_outcome_rev` |
| sourcedoc | char(255) | sí | — | Documento curricular citado al aprobar la correspondencia (D-023, Q-45, D-077). |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| usermodified | int(10) | no | 0 | Responsable académico que aprobó la correspondencia (CA-PRO-11.1). → `user` |

Únicos: (raprevid, rairevid).

### local_syllabus_referent_rev

Revisión inmutable de los referentes curriculares de un programa formal: perfil de egreso, propósito formativo y documento curricular de referencia. Cada actualización crea una revisión nueva y las usadas se conservan (HU-PRO-09, RN-PRO-12, RN-PRO-16, D-077). La unidad guarda una copia de la última para la cabecera.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| unitid | int(10) | no | — | Programa académico formal (D-042). → `local_syllabus_unit` |
| revnum | int(10) | no | 1 | Número de revisión. |
| graduateprofile | text | no | — | Perfil de egreso. |
| purpose | text | no | — | Propósito formativo. |
| curriculardoc | char(255) | no | — | Nombre del documento curricular de referencia. |
| docdate | int(10) | no | 0 | Fecha del documento (epoch del día en America/Bogota). |
| provenance | char(255) | no | — | Procedencia: instancia o acto que lo expidió. |
| applicability | char(255) | sí | — | Planes de estudio a los que aplica; texto hasta que existan los planes (S5). |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| usermodified | int(10) | no | 0 | Responsable académico que registró la revisión. → `user` |

Únicos: (unitid, revnum).

## Unidades

### local_syllabus_unit

Unidad: programa académico, departamento o programa de educación continua (D-042). Unidad de gestión y responsabilidad; los campos formales son nulos fuera del programa.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| unittype | char(10) | no | — | program, department, continuing. |
| code | char(3) | no | — | Código de unidad de 3 dígitos desde 101 (D-018, Q-43). |
| name | char(255) | no | — | Nombre oficial. |
| academicunitid | int(10) | no | 0 | Facultad o unidad académica (catálogo). → `local_syllabus_catalog_item` |
| lastsubjectseq | int(2) | no | 0 | Último consecutivo de asignatura usado (máx. 99). |
| snies | char(20) | sí | — | Solo programa. Único entre programas, validado en servicio (D-022). |
| programtypeid | int(10) | no | 0 | Solo programa: tipo de programa académico (D-037). → `local_syllabus_catalog_item` |
| adminplaceid | int(10) | no | 0 | Solo programa y educación continua: sede (Medellín, sede central, o un centro regional). Catálogo place con cinco elementos; 0 en departamento, que se administra desde la sede central (RN-PRO-08). → `local_syllabus_catalog_item` |
| graduateprofile | text | sí | — | Solo programa: perfil de egreso. |
| purpose | text | sí | — | Solo programa: propósito formativo. |
| curriculardoc | char(255) | sí | — | Solo programa: documento curricular de referencia. |
| ratiodirect | int(3) | sí | — | Proporción de referencia, parte de acompañamiento directo (D-044 a). |
| ratioindep | int(3) | sí | — | Proporción de referencia, parte de trabajo independiente (D-044 a). |
| continuingcategoryid | int(10) | no | 0 | Solo educación continua: categoría parametrizable (Q-54 a, D-047). → `local_syllabus_catalog_item` |
| usescredits | int(1) | no | 1 | 0 si un programa de educación continua registra solo horas totales (Q-54 b). |
| description | text | sí | — | Solo educación continua: descripción (HU-PRO-16). |
| status | int(2) | no | 1 | 1 activa, 0 archivada. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Únicos: (code).

Índices: (unittype, status); (snies).

### local_syllabus_unit_offer

Modalidad autorizada de un programa y, si aplica, su lugar de desarrollo. Relación múltiple modalidad-lugar (HU-PRO-01; Decreto 0529/2024).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| unitid | int(10) | no | — | Programa. → `local_syllabus_unit` |
| modalityid | int(10) | no | — | Modalidad (catálogo). → `local_syllabus_catalog_item` |
| placeid | int(10) | no | 0 | Lugar de desarrollo; 0 si la modalidad no identifica lugar (art. 2.5.3.2.2.7). → `local_syllabus_catalog_item` |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Únicos: (unitid, modalityid, placeid).

### local_syllabus_unit_offer_component

Modalidades que combina una modalidad híbrida autorizada. La híbrida registra sus componentes (A9, D-069); el decreto la define como combinación con la virtual.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| offerid | int(10) | no | — | Oferta (unit_offer) cuya modalidad es híbrida. → `local_syllabus_unit_offer` |
| modalityid | int(10) | no | — | Modalidad componente (catálogo), p. ej. presencial o virtual. → `local_syllabus_catalog_item` |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Únicos: (offerid, modalityid).

### local_syllabus_registration

Registro calificado de un programa, como referencia. Historial de registros y base de la alerta de vencimiento (HU-PRO-06, HU-PRO-15).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| unitid | int(10) | no | — | Programa. → `local_syllabus_unit` |
| resolution | char(100) | no | — | Número del acto administrativo. |
| resolutiondate | int(10) | no | — | Fecha de la resolución (inicio del día, America/Bogota). |
| startdate | int(10) | no | 0 | Fecha inicial de vigencia registrada (inicio del día, America/Bogota). |
| expirydate | int(10) | no | — | Fecha final de vigencia registrada (inicio del día; vigente hasta su final, America/Bogota). Dato de referencia, no verificado con el MEN (RN-PRO-10). |
| sniesstatus | char(10) | no | active | Estado SNIES registrado: active, inprocess, inactive. Distinto del estado de gestión de la unidad (RN-PRO-11). |
| degreetitle | char(255) | sí | — | Título que otorga. |
| notes | text | sí | — | Observaciones. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Índices: (unitid); (expirydate).

### local_syllabus_unit_category

Vínculo opcional de una unidad con una categoría Moodle por propósito; informativo, no concede autoridad (HU-PRO-14, RN-GEN-04, D-096 c).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| unitid | int(10) | no | — | Unidad. → `local_syllabus_unit` |
| purpose | char(10) | no | — | offer, design, seed, history. |
| categoryid | int(10) | no | — | Categoría de cursos de Moodle; si se elimina, el vínculo queda como no disponible. → `course_categories` |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Índices: (unitid, purpose) único.

### local_syllabus_retired_code

Código de unidad retirado al eliminar una unidad sin dependencias. Un código eliminado no se reutiliza (RN-PRO-04, CA-PRO-03.3, CA-PRO-05.1); quién lo retiró queda en el historial.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| code | char(3) | no | — | Código de unidad retirado. |
| formerunitid | int(10) | no | 0 | Id que tuvo la unidad eliminada; solo referencia, sin clave foránea. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Únicos: (code).

## Planes y asignaturas

### local_syllabus_subject

Identidad de una asignatura (código de 5 dígitos, D-010). Separada de su participación en planes (ADR-05 del maestro).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| unitid | int(10) | no | — | Unidad propietaria. → `local_syllabus_unit` |
| code | char(5) | no | — | Código de unidad + consecutivo (RN-PLA-19). |
| institutionalcode | char(30) | no | — | Código SUI (Sistema Universitario de Información), p. ej. ADM 081: tres letras y tres dígitos; obligatorio, toda asignatura lo tiene; enlace futuro con el sistema académico. |
| name | char(255) | no | — | Nombre. |
| coursetypeid | int(10) | no | — | Tipo de curso (RN-PLA-28). → `local_syllabus_catalog_item` |
| credits | int(3) | sí | — | Créditos; nulo solo en educación continua sin créditos. |
| modalityid | int(10) | no | 0 | Modalidad en que se dicta la asignatura (catálogo); si es virtual, la carta debe desglosar el acompañamiento directo en sincrónico y asincrónico. 0 sin definir. → `local_syllabus_catalog_item` |
| hoursdirect | int(5) | no | 0 | Horas de acompañamiento directo: tiempo del profesor con los estudiantes, ligado al tiempo dedicado a la asignatura en su vínculo contractual. |
| hoursindep | int(5) | no | 0 | Horas de trabajo independiente. |
| totalhours | int(5) | sí | — | Horas totales cuando no hay créditos (Q-54 b). |
| originsubjectid | int(10) | no | 0 | Asignatura de procedencia, solo referencia (D-011, Q-39). → `local_syllabus_subject` |
| status | int(2) | no | 1 | 1 activa, 0 archivada (RN-PLA-16). |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Únicos: (code).

Índices: (unitid, status).

### local_syllabus_subject_request

Solicitud de un programa a un departamento por una asignatura nueva. Q-39 (HU-PLA-10).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| requnitid | int(10) | no | — | Programa solicitante. → `local_syllabus_unit` |
| depunitid | int(10) | no | — | Departamento que atiende. → `local_syllabus_unit` |
| reason | text | no | — | Motivo. |
| credits | int(3) | sí | — | Créditos deseados. |
| hoursdirect | int(5) | sí | — | Horas de acompañamiento directo deseadas. |
| hoursindep | int(5) | sí | — | Horas independientes deseadas. |
| purposes | text | sí | — | Propósitos deseados. |
| originsubjectid | int(10) | no | 0 | Asignatura de procedencia opcional. → `local_syllabus_subject` |
| status | char(10) | no | draft | draft, sent, attended, rejected. |
| resultsubjectid | int(10) | no | 0 | Asignatura creada al atender. → `local_syllabus_subject` |
| response | text | sí | — | Motivo del rechazo o nota de atención. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Índices: (depunitid, status).

### local_syllabus_plan

Identidad de un plan de estudios de un programa. RN-PLA-01 a 05; clasificación separada de la aprobación (D-020).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| unitid | int(10) | no | — | Programa (no departamento). → `local_syllabus_unit` |
| code | char(30) | no | — | Código único en el programa. |
| name | char(255) | no | — | Denominación. |
| actref | char(255) | no | — | Acto o documento institucional que lo respalda. |
| structureid | int(10) | no | — | Estructura (semestres, niveles…). → `local_syllabus_catalog_item` |
| levels | int(3) | no | 1 | Número de niveles. |
| classification | char(10) | no | current | current (vigente), transition, historic (D-020). |
| verification | int(2) | no | 0 | 0 sin verificar, 1 verificada, 2 con observaciones (Q-38). |
| verificationnote | text | sí | — | Observación del gestor curricular. |
| currentrevid | int(10) | no | 0 | Revisión aprobada vigente. → `local_syllabus_plan_rev` |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Únicos: (unitid, code).

### local_syllabus_plan_rev

Revisión del plan: estructura que se aprueba con PDF (Q-38). ADR-015.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| planid | int(10) | no | — | Plan. → `local_syllabus_plan` |
| revnum | int(10) | no | 1 | Número de revisión. |
| status | char(10) | no | draft | draft, pending, approved, superseded. |
| totalcredits | int(5) | no | 0 | Total de créditos al aprobar (A2, D-044 b). |
| contenthash | char(64) | sí | — | Huella al remitir. |
| lockversion | int(10) | no | 0 | Control optimista de edición. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Únicos: (planid, revnum).

### local_syllabus_participation

Vínculo estable plan ↔ asignatura, con la revisión de carta adoptada. Destino de adopciones y contribuciones (Q-40, RN-PLA-23).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| planid | int(10) | no | — | Plan. → `local_syllabus_plan` |
| subjectid | int(10) | no | — | Asignatura (propia o común). → `local_syllabus_subject` |
| adoptedrevid | int(10) | no | 0 | Revisión de carta adoptada; 0 sin carta vigente. → `local_syllabus_syllabus_rev` |
| timeadopted | int(10) | no | 0 | Fecha de la última adopción. |
| adoptedby | int(10) | no | 0 | Quién adoptó. → `user` |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Únicos: (planid, subjectid).

Índices: (subjectid).

### local_syllabus_plan_entry

Estructura de una revisión del plan: nivel y carácter de cada participación. ADR-015; carácter por plan (D-019, Q-33).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| planrevid | int(10) | no | — | Revisión del plan. → `local_syllabus_plan_rev` |
| participationid | int(10) | no | — | Participación. → `local_syllabus_participation` |
| planlevel | int(3) | no | — | Nivel dentro de la estructura («level» es palabra reservada en Oracle). |
| mandatory | int(1) | no | 1 | 1 obligatorio, 0 electivo. |

Únicos: (planrevid, participationid).

### local_syllabus_plan_requisite

Prerrequisito o correquisito dentro de una revisión del plan. RN-PLA-29.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| planrevid | int(10) | no | — | Revisión del plan. → `local_syllabus_plan_rev` |
| participationid | int(10) | no | — | Asignatura que exige. → `local_syllabus_participation` |
| requiredid | int(10) | no | — | Asignatura exigida. → `local_syllabus_participation` |
| kind | char(3) | no | — | pre o co. |

Únicos: (planrevid, participationid, requiredid, kind).

### local_syllabus_contribution

Relación objetivo → RAP del plan receptor sobre la revisión adoptada. RN-PLA-22, Q-40; matriz de articulación derivada (RN-PLA-24).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| participationid | int(10) | no | — | Participación receptora. → `local_syllabus_participation` |
| syllabusrevid | int(10) | no | — | Revisión de carta sobre la que se confirma. → `local_syllabus_syllabus_rev` |
| objectiveid | int(10) | no | — | Objetivo de esa revisión. → `local_syllabus_syllabus_item` |
| raprevid | int(10) | no | — | Revisión del RAP del programa receptor. → `local_syllabus_outcome_rev` |
| status | char(10) | no | proposed | proposed, confirmed, review. |
| confirmedby | int(10) | no | 0 | Quién confirmó. → `user` |
| timeconfirmed | int(10) | no | 0 | Cuándo. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Únicos: (participationid, syllabusrevid, objectiveid, raprevid).

## Cartas descriptivas

### local_syllabus_syllabus

Identidad de la carta descriptiva de una asignatura. Una por asignatura propietaria (maestro §14).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| subjectid | int(10) | no | — | Asignatura. → `local_syllabus_subject` |
| currentrevid | int(10) | no | 0 | Revisión vigente. → `local_syllabus_syllabus_rev` |
| copiedfromrevid | int(10) | no | 0 | Procedencia al duplicar (D-026). → `local_syllabus_syllabus_rev` |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Únicos: (subjectid).

### local_syllabus_syllabus_rev

Revisión de una carta: versión curricular (letra) y revisión (número). ADR-004; contiene los apartados de valor único.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| syllabusid | int(10) | no | — | Carta. → `local_syllabus_syllabus` |
| letter | char(2) | no | — | Versión curricular A–Z, AA… (D-018); provisional hasta aprobar. |
| revnum | int(5) | no | 1 | Revisión interna. |
| status | char(10) | no | draft | draft, pending, current, historic. |
| classification | char(12) | no | initial | initial, formal, substantive (RN-CAR-53). |
| reason | text | sí | — | Motivo de la nueva revisión. |
| justification | text | sí | — | Apartado de justificación. |
| methodology | text | sí | — | Metodología. |
| specialconditions | text | sí | — | Condiciones especiales. |
| nospecialcond | int(1) | no | 0 | 1 si se declaró expresamente que la asignatura no tiene condiciones especiales (RN-CAR-54, CA-CAR-06.2). |
| hourssync | int(5) | sí | — | Horas de acompañamiento directo sincrónico; obligatorio si la asignatura es virtual. Con hoursasync debe sumar subject.hoursdirect; no altera créditos ni horas autorizados. |
| hoursasync | int(5) | sí | — | Horas de acompañamiento directo asincrónico; obligatorio si la asignatura es virtual. |
| evalhorizon | text | sí | — | Horizonte metodológico de evaluación (HU-EVA-01). |
| baserevid | int(10) | no | 0 | Revisión de la que se copió. → `local_syllabus_syllabus_rev` |
| contenthash | char(64) | sí | — | Huella al remitir. |
| hashversion | int(3) | no | 1 | Versión de la serialización canónica. |
| lockversion | int(10) | no | 0 | Control optimista. |
| timeapproved | int(10) | no | 0 | Fecha de aprobación. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Únicos: (syllabusid, letter, revnum).

Índices: (syllabusid, status).

### local_syllabus_syllabus_item

Componente tipado de una revisión: objetivo, competencia, temática, fuente o estrategia. Elementos tipados con clave lógica (ADR-004).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| revid | int(10) | no | — | Revisión. → `local_syllabus_syllabus_rev` |
| kind | char(12) | no | — | objective, competence, topic, source, strategy, outcome (RAI o RAP seleccionado por referencia, fijado por su relación item_outcome, RN-CAR-13). |
| logicalkey | char(36) | no | — | UUID estable entre revisiones. |
| parentid | int(10) | no | 0 | Temática padre; 0 en la raíz. → `local_syllabus_syllabus_item` |
| sortorder | int(10) | no | 0 | Orden entre hermanos. |
| essential | int(1) | no | 0 | Objetivos: 1 esencial, 0 transversal (D-050). Fuentes: 1 básica, 0 complementaria (RN-CAR-26). |
| cognitivelevel | char(12) | sí | — | Objetivos: nivel de Bloom (remember, understand, apply, analyze, evaluate, create); nulo = sin clasificar, revisiones previas a D-049 (RN-CAR-58). |
| title | char(1333) | sí | — | Enunciado corto o título. |
| description | text | sí | — | Texto largo o cita bibliográfica. |
| catalogitemid | int(10) | no | 0 | Estrategia de evaluación o tipología de competencia del catálogo. → `local_syllabus_catalog_item` |
| url | char(1333) | sí | — | Localizador de la fuente. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Únicos: (revid, logicalkey).

Índices: (revid, kind).

### local_syllabus_syllabus_rel

Relación entre componentes de la misma revisión o con un RAI/RAP. N:M controladas (maestro §09).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| revid | int(10) | no | — | Revisión. → `local_syllabus_syllabus_rev` |
| kind | char(20) | no | — | topic_objective, objective_competence, strategy_objective, strategy_topic, source_topic, item_outcome. |
| fromitemid | int(10) | no | — | Componente de origen. → `local_syllabus_syllabus_item` |
| toitemid | int(10) | no | 0 | Componente de destino; 0 si apunta a un resultado. → `local_syllabus_syllabus_item` |
| outcomerevid | int(10) | no | 0 | RAI o RAP fijado; 0 si no aplica. → `local_syllabus_outcome_rev` |
| chapters | char(255) | sí | — | Fuente → temática: capítulos (RN-CAR-28). |
| pages | char(255) | sí | — | Fuente → temática: páginas. |
| parts | char(255) | sí | — | Fuente → temática: apartados. |
| notes | text | sí | — | Fuente → temática: observaciones. |

Únicos: (fromitemid, toitemid, outcomerevid, kind).

Índices: (revid).

### local_syllabus_update_alert

Alerta de necesidad de actualización de la revisión vigente de una carta; no cambia su estado ni se edita ni se elimina (RN-CAR-41, CA-CAR-13.4, D-096 f).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| syllabusrevid | int(10) | no | — | Revisión vigente al registrar la alerta. → `local_syllabus_syllabus_rev` |
| unitid | int(10) | no | — | Unidad propietaria. → `local_syllabus_unit` |
| reason | text | no | — | Motivo. |
| userid | int(10) | no | — | Autor. → `user` |
| capacity | char(12) | sí | — | Calidad del autor: principal o substitute. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

## Insumos académicos

### local_syllabus_delivery

Entrega de insumos ligada a una revisión exacta de carta y a un alcance. RN-INS-01, D-013, D-014.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| subjectid | int(10) | no | — | Asignatura. → `local_syllabus_subject` |
| syllabusrevid | int(10) | no | — | Revisión de carta. → `local_syllabus_syllabus_rev` |
| scope | char(8) | no | full | full (integral) o partial. |
| status | char(10) | no | draft | draft, pending, approved, superseded. |
| originid | int(10) | no | 0 | Entrega de origen (migración D-013 o modificación de una aprobada). → `local_syllabus_delivery` |
| contenthash | char(64) | sí | — | Huella al remitir. |
| lockversion | int(10) | no | 0 | Control optimista. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Índices: (subjectid, status); (syllabusrevid).

### local_syllabus_delivery_topic

Desarrollo de una temática final dentro de la entrega (tres secciones). Unidad de escritura (glosario); una fila por temática del alcance.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| deliveryid | int(10) | no | — | Entrega. → `local_syllabus_delivery` |
| topicid | int(10) | no | — | Temática final de la revisión. → `local_syllabus_syllabus_item` |
| status | char(10) | no | pending | pending, inprogress, developed. |
| guidingquestion | text | sí | — | Pregunta orientadora. |
| development | text | sí | — | Desarrollo disciplinar (editor; área topicdev). |
| contextualization | text | sí | — | Contextualización. |
| example | text | sí | — | Ejemplificación. |
| application | text | sí | — | Ejercicio o aplicación. |
| absencejustif | text | sí | — | Obsoleto desde D-102: se conserva, oculto en la interfaz y sin exportar al paquete. |
| suggestedres | text | sí | — | Recursos educativos sugeridos para la temática (D-102). |
| textformat | int(2) | no | 1 | Formato de texto de Moodle. |
| lockversion | int(10) | no | 0 | Control optimista. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Únicos: (deliveryid, topicid).

### local_syllabus_resource

Recurso complementario de una entrega. RN-INS-24 a 28; archivos en el área resource.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| deliveryid | int(10) | no | — | Entrega. → `local_syllabus_delivery` |
| name | char(255) | no | — | Nombre. |
| typeid | int(10) | no | — | Tipología (catálogo). → `local_syllabus_catalog_item` |
| url | char(1333) | sí | — | Enlace, si no es archivo. |
| authorship | char(255) | no | — | Autoría o procedencia. |
| usecondition | char(12) | no | — | own, open, institutional, authorized, readonly, pending. |
| intention | text | no | — | Intención pedagógica. |
| guidance | text | sí | — | Orientaciones de uso. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Índices: (deliveryid).

### local_syllabus_resource_topic

Asociación de un recurso con temáticas de la entrega. N:M (HU-INS-04).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| resourceid | int(10) | no | — | Recurso. → `local_syllabus_resource` |
| deliverytopicid | int(10) | no | — | Temática de la entrega. → `local_syllabus_delivery_topic` |

Únicos: (resourceid, deliverytopicid).

### local_syllabus_source_use

Fuente de la carta usada (o no pertinente) en una temática. RN-INS-20 a 23 (HU-INS-04).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| deliverytopicid | int(10) | no | — | Temática de la entrega. → `local_syllabus_delivery_topic` |
| sourceid | int(10) | no | — | Fuente de la revisión. → `local_syllabus_syllabus_item` |
| notpertinent | int(1) | no | 0 | 1 si se señala como no pertinente. |
| note | text | sí | — | Observación. |

Únicos: (deliverytopicid, sourceid).

### local_syllabus_comment

Comentario sobre un registro (revisor disciplinar, observaciones de seguimiento). D-028, HU-SEG-06.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| targettype | char(20) | no | — | delivery, deliverytopic, requestitem. |
| targetid | int(10) | no | — | Registro comentado. |
| userid | int(10) | no | — | Autor. → `user` |
| content | text | no | — | Texto. |
| private | int(1) | no | 0 | 1 si nunca se compartió (borrable por privacidad, Q-53). |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Índices: (targettype, targetid).

## Equipo académico

### local_syllabus_assignment

Asignación con usuario, rol, ámbito y vigencia. Fuente de autoridad y ámbito (ADR-003); su estado se calcula (ADR-014).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| userid | int(10) | no | — | Usuario Moodle activo. → `user` |
| role | char(15) | no | — | responsible, substitute, deanery, supervisor, syllabuscollab, inputcollab, reviewer. |
| unitid | int(10) | no | — | Unidad del ámbito. → `local_syllabus_unit` |
| subjectid | int(10) | no | 0 | Asignatura (colaboradores). → `local_syllabus_subject` |
| deliveryid | int(10) | no | 0 | Entrega (revisor disciplinar). → `local_syllabus_delivery` |
| principalid | int(10) | no | 0 | Asignación del principal (suplencia, D-015). → `local_syllabus_assignment` |
| timestart | int(10) | no | — | Inicio (inclusivo, America/Bogota). |
| timeend | int(10) | no | 0 | Fin inclusivo; 0 = abierta (solo responsable, supervisor, decanatura). |
| timerevoked | int(10) | no | 0 | Retiro; 0 si no se retiró. |
| revokedby | int(10) | no | 0 | Quién retiró. → `user` |
| revokereason | text | sí | — | Motivo del retiro. |
| createdby | int(10) | no | — | Quién asignó. → `user` |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Índices: (userid, role); (unitid, role); (subjectid).

## Aprobaciones

### local_syllabus_decision

Remisión, retiro, devolución, aprobación o decisión de admisibilidad sobre un registro. Motor común (ADR-005); el acta va en el área act.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| targettype | char(20) | no | — | syllabusrev, planrev, delivery, outcomerev, request, requestitem, subjectrequest. |
| targetid | int(10) | no | — | Registro. |
| unitid | int(10) | no | — | Unidad propietaria (consulta de alertas, Q-35). → `local_syllabus_unit` |
| action | char(20) | no | — | submit, withdraw, return, approve, approvewarn, admit, reject, cancel, exception. |
| actorid | int(10) | no | — | Quién decide. → `user` |
| capacity | char(12) | no | — | principal, substitute, deanery, author, crea, techadmin. |
| contenthash | char(64) | sí | — | Huella del contenido decidido. |
| reason | text | sí | — | Motivo u observaciones. |
| warnings | text | sí | — | JSON de advertencias acusadas (D-025). |
| classification | char(12) | sí | — | formal o substantive al aprobar cartas. |
| selfapproval | int(1) | no | 0 | 1 si quien aprueba es el autor (Q-51). |
| batchid | int(10) | no | 0 | Operación agrupada a la que pertenece la decisión; 0 si es individual (HU-APR-08, S17). → `local_syllabus_batch` |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Índices: (targettype, targetid); (unitid, action). Clave foránea: batchid.

### local_syllabus_batch

Operación agrupada que reúne varias decisiones individuales, cada una con su huella y su versión (HU-APR-08, D-095 a). Se conserva como evidencia.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| operation | char(20) | no | — | Tipo de operación: approve. |
| actorid | int(10) | no | — | Quién la inició. → `user` |
| requested | int(4) | no | 0 | Registros enumerados en la confirmación. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Clave foránea: actorid.

### local_syllabus_rubric_rating

Valoración de un criterio de la rúbrica de suficiencia en una decisión. D-027; indicadores de devolución por criterio crítico.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| decisionid | int(10) | no | — | Decisión sobre la entrega. → `local_syllabus_decision` |
| criterion | char(20) | no | — | coverage, rigor, coherence, intention, grounding. |
| rating | int(1) | no | — | 2 suficiente, 1 parcial, 0 insuficiente. |
| topics | text | sí | — | JSON de temáticas afectadas (criterio crítico no suficiente). |

Únicos: (decisionid, criterion).

## Solicitudes

### local_syllabus_request

Solicitud de virtualización de una unidad propietaria, individual o agrupada. RN-SOL; sin prioridad ni turno (HU-GEN-09).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| unitid | int(10) | no | — | Unidad propietaria. → `local_syllabus_unit` |
| interventiontype | char(20) | no | — | full, redesign, support, partialupdate, technical, reuse (contratos §04). |
| grouped | int(1) | no | 0 | 1 agrupada (D-032). |
| status | char(10) | no | draft | draft, sent, admitted, returned, cancelled. |
| description | text | sí | — | Descripción y alcance. |
| population | text | sí | — | Población. |
| duration | char(100) | sí | — | Duración. |
| requirements | text | sí | — | Requerimientos particulares. |
| desireddate | int(10) | no | 0 | Fecha de entrega requerida: cuándo el programa necesita recibir el curso terminado; no es el compromiso de entrega de CREA. |
| timesent | int(10) | no | 0 | Último envío. |
| timereceived | int(10) | no | 0 | Recepción completa; solo la escribe la admisión (D-031). |
| exceptionby | int(10) | no | 0 | Administrador técnico que concedió la excepción (D-029). → `user` |
| exceptionreason | text | sí | — | Motivo de la excepción. |
| exceptioncriteria | text | sí | — | JSON de criterios incumplidos cubiertos. |
| lockversion | int(10) | no | 0 | Control optimista. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Índices: (unitid, status).

### local_syllabus_request_item

Asignatura dentro de una solicitud, con revisión y entrega fijadas. Agrupadas: cada asignatura conserva lo suyo (HU-SOL-05).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| requestid | int(10) | no | — | Solicitud. → `local_syllabus_request` |
| subjectid | int(10) | no | — | Asignatura de la misma unidad. → `local_syllabus_subject` |
| code | char(12) | no | — | Código de proyecto en CREA (D-062): código de la asignatura + letra de la versión curricular (10401B) + consecutivo si ya hubo otra solicitud sobre la misma asignatura y versión (10401B-2, D-062); solo una solicitud activa por asignatura y versión. La solicitud agrupada no tiene código único. |
| syllabusrevid | int(10) | no | — | Revisión fijada. → `local_syllabus_syllabus_rev` |
| deliveryid | int(10) | no | 0 | Entrega aprobada fijada; 0 si el tipo no la exige. → `local_syllabus_delivery` |
| scope | text | sí | — | Alcance y componentes afectados. |
| nonewinputs | int(1) | no | 0 | 1 si se justifica no aportar insumos nuevos. |
| nonewinputsjust | text | sí | — | Justificación. |
| noncurrentreason | text | sí | — | Motivo para fijar una revisión no vigente (D-014). |
| checklist | text | sí | — | JSON de la lista de chequeo al enviar. |
| admissibility | char(10) | no | pending | pending, admitted, returned (Q-42). |
| admissreason | text | sí | — | Motivo de la devolución. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Únicos: (requestid, subjectid); (code).

### local_syllabus_request_context

Plan receptor registrado como contexto de uso. D-012, D-030.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| requestitemid | int(10) | no | — | Ítem de la solicitud. → `local_syllabus_request_item` |
| participationid | int(10) | no | — | Participación en el plan. → `local_syllabus_participation` |
| usemodalityid | int(10) | no | 0 | Modalidad del contexto de uso. → `local_syllabus_catalog_item` |
| modalitywarning | int(1) | no | 0 | 1 si la modalidad no está autorizada (D-030). |
| justification | text | sí | — | Justificación obligatoria si hay advertencia. |

Únicos: (requestitemid, participationid).

### local_syllabus_package

Versión del paquete académico fijado de un ítem de solicitud. ADR-009.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| requestitemid | int(10) | no | — | Ítem. → `local_syllabus_request_item` |
| version | int(5) | no | 1 | Versión; sube con cada adopción explícita. |
| schemaversion | int(3) | no | 1 | Versión del esquema del paquete. |
| snapshot | text | no | — | JSON de referencias y datos mutables fijados. |
| contenthash | char(64) | no | — | Huella del paquete. |
| reason | text | sí | — | Motivo de la adopción (versión > 1). |
| createdby | int(10) | no | — | Quién lo generó. → `user` |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Únicos: (requestitemid, version).

## Seguimiento

### local_syllabus_sim_state

Estado simulado de un proyecto (solo MVP, D-003). Datos del proveedor simulado; se retira cuando exista Virtualización.

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| requestitemid | int(10) | no | — | Ítem admitido. → `local_syllabus_request_item` |
| state | char(15) | no | waiting | waiting, started, mediation, publication, validation, delivered. |
| progress | int(3) | no | 0 | Porcentaje de avance. |
| queueposition | int(5) | no | 0 | Posición en cola simulada. |
| blocked | int(1) | no | 0 | 1 bloqueo por novedad académica (D-033). |
| novelties | text | sí | — | JSON: lista de novedades, cada una con id, elemento, clave lógica, revisión, motivo, responsable, estado, carácter bloqueante y fecha (D-053). |
| timeaccepted | int(10) | no | 0 | Fecha de aceptación del proyecto en CREA (0 no informada). |
| timestarted | int(10) | no | 0 | Fecha de inicio de la producción (0 no informada). |
| timecommitted | int(10) | no | 0 | Entrega comprometida por CREA (0 no informada). |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |
| timemodified | int(10) | no | 0 | Fecha de última modificación. |
| usermodified | int(10) | no | 0 | Último usuario que modificó. → `user` |

Únicos: (requestitemid).

### local_syllabus_observation

Observación de seguimiento o hallazgo posterior sobre un proyecto; no se edita ni se elimina (D-038, D-065).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| requestitemid | int(10) | no | — | Ítem admitido (proyecto). → `local_syllabus_request_item` |
| kind | char(12) | no | observation | observation (RN-SEG-11) o finding (hallazgo posterior a la entrega, RN-SEG-23). |
| userid | int(10) | no | — | Autor. → `user` |
| capacity | char(12) | sí | — | Calidad del autor: principal o substitute. |
| content | text | no | — | Texto original; nunca se modifica. |
| status | char(10) | no | open | open o attended; no existe cerrada (D-065). Un hallazgo queda open. |
| response | text | sí | — | Respuesta de CREA, ligada a la observación. |
| responderid | int(10) | no | 0 | Quién registró la respuesta. → `user` |
| timeresponded | int(10) | no | 0 | Fecha de la respuesta. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Índices: (requestitemid, kind).

## Transversal

### local_syllabus_history

Historial inmutable de cambios y transiciones. RN-GEN-07; el logstore puede purgarse (ADR-010).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| entitytype | char(20) | no | — | Tipo de entidad. |
| entityid | int(10) | no | — | Entidad. |
| unitid | int(10) | no | 0 | Unidad del ámbito. → `local_syllabus_unit` |
| action | char(30) | no | — | Acción. |
| actorid | int(10) | no | — | Actor. → `user` |
| capacity | char(12) | sí | — | Calidad del actor. |
| oldhash | char(64) | sí | — | Huella anterior. |
| newhash | char(64) | sí | — | Huella nueva. |
| details | text | sí | — | JSON con el detalle. |
| timecreated | int(10) | no | 0 | Fecha de creación (epoch). |

Índices: (entitytype, entityid); (unitid, timecreated).

### local_syllabus_reminder

Recordatorio ya enviado, para no repetirlo. Tareas programadas (ADR-011).

| Campo | Tipo | Nulo | Defecto | Descripción |
| --- | --- | --- | --- | --- |
| id | int(10) | no | secuencia | Clave primaria. |
| kind | char(20) | no | — | assignmentend, assignmentstart, registration. |
| itemid | int(10) | no | — | Asignación o registro calificado. |
| userid | int(10) | no | — | Destinatario. → `user` |
| offsetdays | int(5) | no | — | Antelación: días en las asignaciones; meses en el registro calificado (HU-PRO-15). |
| timesent | int(10) | no | — | Envío. |

Únicos: (kind, itemid, userid, offsetdays).
