# Contrato entre Syllabus y Virtualización

Versión del contrato **1.3.0**, 1 dic 2026. Estado: **aprobado por Syllabus (D-046)**, ampliado por D-048 a D-054 tras la retroalimentación del diseño de Virtualización y por D-091 (1.3.0, **aceptado por Alejandro el 1 dic 2026**). Base: ADR-008, ADR-009; D-003, D-004, D-012, D-014, D-031, D-033, D-035, D-048 a D-054, D-090, D-091; contratos §05; HU-GEN-08, HU-SOL-10, HU-SEG-01 a 12.

> Lema: *el programa prepara y aprueba; CREA transforma y produce.* Syllabus es dueño de lo curricular y de la solicitud hasta su admisión. Virtualización es dueño de la cola, el proyecto, la mediación, la producción, las fechas comprometidas, las actividades, evidencias, rúbricas y ponderaciones, y la aceptación final.

## 0. Historial de versiones

| Versión | Fecha | Cambios |
| --- | --- | --- |
| 1.0.0 | 28 nov 2026 | Contrato inicial (D-046). |
| 1.3.0 | 1 dic 2026 | Ampliación compatible (semver menor, D-091, S15): (a) la lectura global del administrador del sitio (D-083) no alcanza la API: las lecturas por ítem y de contexto exigen asignación o capacidad institucional, o el hook del proyecto; (b) cursor técnico de admisión `admissioncursor` en `request_summary` y método `request::get_admissions($after, $userid)` para la conciliación incremental; `timereceived` sigue ordenando la cola; (c) archivos fijados en el paquete (recursos e imágenes de los desarrollos) con huella y URL de descarga, y `package::get_file`; campos `syllabusrevid` y `files` en el DTO del paquete; (d) `package::adopt` implementado (HU-SEG-08) con `adoption` en el bloque de trazabilidad; (e) `subject::get` y `syllabus::get_revision` implementados. Un consumidor 1.2.0 sigue funcionando: nada se quita ni cambia de sentido; los paquetes de esquema 1 no traen `files`. |
| 1.2.0 | 28 nov 2026 | Ampliación compatible (semver menor): campo `requestcode` (código de la solicitud o proyecto: código de asignatura + letra de versión, p. ej. 10401B) en `request_summary`, `request_detail` y el paquete (D-062). Es una etiqueta legible; no sustituye a `requestitemid` ni se interpreta por partes. |
| 1.1.0 | 28 nov 2026 | Ampliación compatible (semver menor): nivel cognitivo y tipo de objetivo en el DTO de objetivo (D-049, D-050); colección `novelties` y alias `novelty` (D-053); capabilities `adoptpackage` y `readadmitted` (D-052); conciliación y transición del proveedor simulado (D-054); dirección de la dependencia ratificada y sin registro de proyectos en Syllabus (D-048). Un consumidor 1.0.0 sigue funcionando: 1.0.0 no publicaba valores de tipo de objetivo y `novelty` se conserva. |

## 1. Dependencia

- **Virtualización depende de Syllabus** (D-048, resuelve D-004): declara `$plugin->dependencies = ['local_syllabus' => <versión mínima>]`. Syllabus no declara dependencia ni detecta a Virtualización: solo despacha hooks y eventos, y funciona de forma autónoma.
- Ninguno de los dos lee ni escribe tablas del otro. Ambos incluyen en su CI la búsqueda de consultas a tablas ajenas (CA-GEN-08.4).
- Virtualización adopta los estándares técnicos, de compatibilidad (4.5 → 5.3), seguridad, desarrollo y calidad de Syllabus (D-048).

## 2. Responsabilidades

| Tema | Syllabus | Virtualización |
| --- | --- | --- |
| Carta, insumos, aprobación, acta | Dueño | Lee por API |
| Nivel cognitivo y tipo de los objetivos | Dueño (D-049, D-050) | Lo lee; deriva la tipología de ruta (§7) |
| Dedicación del curso | Dueño, solo a nivel de curso (D-051) | Distribuye entre rutas y actividades |
| Horizonte y estrategias de evaluación, con relaciones | Dueño; sin ponderaciones | Dueño de actividades, evidencias, rúbricas, ponderaciones y su implementación en Moodle |
| Solicitud, lista de chequeo, excepción manual | Dueño hasta el envío | — |
| Admisibilidad (Recepción CREA) | Registra la decisión y fija `timereceived` | Verifica que el ítem esté admitido antes de crear el proyecto (D-048); puede ofrecer su interfaz a Recepción CREA llamando a la API (fuera del MVP) |
| Cola, prioridad, desempates, retiros y reinserciones | — | Dueño (D-031) |
| Proyecto, fases, fechas comprometidas, QA, publicación | — | Dueño |
| Crear o vincular el curso de Moodle | Nunca (RN-SOL-17) | Dueño |
| Complementación académica (novedades) | Atiende la novedad por el flujo normal de revisión y la adopción | La emite y gestiona su ciclo de vida (D-033, D-053) |
| Adopción de un paquete actualizado | Crea la versión nueva del paquete | La pide con motivo y la capability `adoptpackage` |
| Aceptación final y apertura del curso | Fuera del MVP (HU-SEG-11) | Dueño de la oferta; la aprobación interna del diseño se distingue de la aceptación académica externa |
| Acceso a perfiles del proyecto | Aplica la respuesta del hook | Decide quién tiene asignado cada proyecto (D-035, D-052) |

## 3. Identificadores

La solicitud (`request.id`), el ítem de solicitud (`request_item.id`), el paquete (`package.requestitemid` + `version`), el proyecto (de Virtualización) y el curso Moodle son identificadores distintos (contratos §05). **La clave de integración es `requestitemid`** (el código legible `requestcode`, p. ej. 10401B, solo identifica al humano: no es único ni se usa como clave, D-062): un proyecto corresponde a un ítem admitido; una solicitud agrupada produce un ítem por asignatura (D-032). Virtualización impone unicidad de `requestitemid` en su tabla de proyectos; **Syllabus no guarda proyectos ni asociaciones** (D-048, CA-SOL-10.6).

## 4. Syllabus → Virtualización

**Eventos públicos** (servicios-y-eventos.md §4): `request_sent`, `request_withdrawn`, `request_cancelled`, `request_admitted`, `request_returned`, `package_version_created`, `syllabus_revision_approved`, `delivery_approved`, `participation_adopted`. Cada uno lleva en `other`: `requestitemid` (si aplica), `unitid`, `subjectcode` y `apiversion`. `request_admitted` lleva además `timereceived`.

**API de lectura**: `request::get_admitted`, `request::get_admissions` (1.3.0), `request::get`, `package::get`, `package::get_file` (1.3.0), `subject::get`, `syllabus::get_revision` (servicios-y-eventos.md §2). `request::get_admitted` y `request::get_admissions` exigen la capability `local/syllabus:readadmitted` (§5.4). Todo está en `classes/api/` (S12, 0.8.4; S15, 0.9.3).

**Quién lee por la API (D-091 a).** Las lecturas por ítem (`request::get`, `package::get`, `package::get_file`) y de contexto (`subject::get`, `syllabus::get_revision`) se conceden por el permiso efectivo de Syllabus **por asignación o capacidad institucional** (p. ej. Recepción CREA), o por el hook `project_access_requested` (§5.3) para un ítem admitido. **La lectura global del administrador del sitio (`local/syllabus:viewall`, D-083) no abre ninguna lectura de la API**: es solo de la interfaz de Syllabus. Toda denegación responde la excepción genérica y queda en el historial de Syllabus, con el mismo rastro para un registro inexistente y uno fuera del alcance.

**Lecturas de contexto (1.3.0).** `subject::get($code, $userid)` devuelve `subject_detail`: identidad (código de cinco dígitos, código SUI, nombre, créditos, horas), unidad propietaria, revisión vigente y planes que la incorporan con la revisión adoptada; por el hook, se concede si el usuario tiene el proyecto de algún ítem admitido de esa asignatura. `syllabus::get_revision($syllabusrevid, $userid)` devuelve `syllabus_revision` con los bloques carta, relaciones y evaluación con la misma estructura del paquete; solo sirve revisiones aprobadas (vigente o histórica) y, por el hook, solo si la revisión está fijada en alguna versión íntegra del paquete de un ítem admitido de la misma asignatura cuyo proyecto tiene el usuario (D-035); una versión alterada o cuyo índice no coincide con su fotografía no concede y queda en el historial (Codex S15 H2). La ficha de la asignatura incluye todos los planes que la toman (D-094 b).

**Conciliación incremental (1.3.0, D-091 b).** Cada admisión recibe un número que solo crece (`admissioncursor`), asignado bajo el bloqueo común de Syllabus y en la misma transacción de la admisión: una admisión tardía nunca queda detrás de un cursor ya guardado, aunque su envío sea anterior (Codex S11-S12 H1). Virtualización guarda el último `admissioncursor` recibido y llama `request::get_admissions($after, $serviceuserid)` (hasta 500 ítems por llamada, en orden de admisión). `timereceived` se conserva y **sigue siendo el único orden de la cola** (D-031, RN-SOL-26): el cursor solo ordena la sincronización. Un ítem cerrado sale de la lista (D-090 c); Virtualización lo sabe por `request_cancelled`. `request::get_admitted` sigue disponible para la conciliación completa desde 0.

**Archivos fijados (1.3.0, Codex S11-S12 H3).** Desde el esquema 2 del paquete, el bloque de insumos fija cada archivo de recurso (`resources[].file`) y cada imagen de los desarrollos (`topics[].images`) con `area`, `itemid`, `filepath`, `filename`, `contenthash` (SHA-1 de Moodle), `filesize` y `mimetype`. El DTO del paquete los lista en `files`, cada uno con su `url` de descarga (`pluginfile.php/<contexto de sistema>/local_syllabus/package/<requestitemid>/<versión>/<área>/<itemid>/<nombre>`). `package::get_file` y esa URL aplican la misma autorización del paquete (incluido el hook del proyecto), exigen que el archivo esté en la versión pedida y que sus bytes coincidan con la huella fijada; una entrega reemplazada después sigue sirviendo los archivos de la versión que la fijó. Un archivo ajeno a la versión, ausente o alterado recibe la denegación genérica; cada descarga y cada alteración quedan en el historial. Las rutas directas de la entrega conservan su propio control (`file_download`). Los textos de los desarrollos citan sus imágenes como `@@PLUGINFILE@@/<nombre>`: Virtualización las resuelve con la lista `images` de la temática. Los paquetes de esquema 1 (0.9.0 o anterior) no traen `files`; una adopción que conserva los insumos de una versión de esquema 1 conserva ese esquema (`schemaversion` describe siempre el bloque de insumos que trae). El historial de cada descarga guarda la versión pedida (`version`, 0 es la última) y la servida (`servedversion`). En el MVP ningún archivo fijado se borra mientras exista la versión que lo fija; el plazo de retención y quién autoriza el borrado quedan por definir con jurídica y archivo (D-094 c).

**Paquete académico** (`package::get`), por bloques de contratos §05:

| Bloque | Contenido | Origen |
| --- | --- | --- |
| Contexto | Unidad propietaria y tipo de unidad; contextos de uso (plan, participación, revisión adoptada, modalidad y advertencia D-030); perfil de egreso, propósito y RAP aplicables solo si la unidad receptora es un programa formal (D-042) | `request_context`, `participation`, `unit`, `outcome_rev` |
| Carta | Código, letra, revisión, **objetivos con `logicalkey`, tipo y nivel cognitivo** (§4.1), competencias, dedicación del curso, metodología, condiciones especiales | `syllabus_rev`, `syllabus_item`, `subject` |
| Relaciones | Árbol temático, temática → objetivo, objetivo → RAI/RAP, fuentes → temáticas, contribuciones del receptor fijadas; las relaciones de objetivos esenciales y transversales con temáticas, fuentes y estrategias se entregan completas | `syllabus_rel`, instantánea de `contribution` |
| Evaluación | Horizonte y estrategias con sus objetivos y temáticas; cobertura derivada estrategia → RAP (D-040); **sin ponderaciones, evidencias ni calificaciones** | `syllabus_rev`, `syllabus_rel` |
| Insumos | Entrega aprobada del alcance: temáticas, desarrollos, ejemplos, aplicaciones, recursos con autoría, condición de uso y archivos | `delivery`, `delivery_topic`, `resource`, `source_use` |
| Solicitud | Tipo, alcance, población, duración, entrega requerida, justificación de no nuevos insumos, excepción manual y criterios incumplidos (D-029) | `request`, `request_item` |
| Trazabilidad | Identificadores y huellas fijados, autores, decisiones (actor, calidad, fecha, acuse de advertencias), recepción y admisibilidad, versiones del paquete | `decision`, `package`, `history` |

### 4.1 DTO de objetivo (nuevo en 1.1.0)

Nombres de campo indicativos; los definitivos se fijan en el esqueleto de la fase 4 respetando esta estructura.

| Campo | Tipo | Valores |
| --- | --- | --- |
| `logicalkey` | string (UUID) | Estable entre revisiones (ADR-004). |
| `objectivetype` | string | `essential` o `transversal` (D-050). Se almacena como `essential` 1 / 0. |
| `statement` | string | Enunciado; contiene el verbo principal (D-049). |
| `description` | ?string | Texto largo. |
| `cognitivelevel` | ?string | `remember`, `understand`, `apply`, `analyze`, `evaluate`, `create`; **`null` = sin clasificar** (revisiones anteriores a D-049). |
| `sortorder` | int | Orden entre objetivos. |

Reglas: toda revisión que se remita o apruebe tiene todos sus objetivos clasificados (RN-CAR-58); las revisiones anteriores a D-049 y los paquetes ya fijados **no se modifican** y entregan `cognitivelevel = null`; una solicitud nueva sobre una revisión con objetivos sin nivel no pasa la lista de chequeo («carta sin errores bloqueantes», RN-SOL-02) hasta que exista una revisión nueva aprobada.

## 5. Virtualización → Syllabus

### 5.1 Hook `project_status_requested`

Respuesta por `requestitemid`:

| Campo | Tipo | Valores |
| --- | --- | --- |
| `state` | string | `waiting`, `started`, `mediation`, `publication`, `validation`, `delivered` |
| `progress` | int | 0 a 100, informado por Virtualización |
| `queueposition` | ?int | Posición en su cola |
| `timeaccepted`, `timestarted`, `timecommitted` | ?int | Fechas del proyecto (maestro §02: no son la fecha de solicitud) |
| `blocked` | bool | Verdadero mientras exista alguna novedad **activa y bloqueante** (D-053) |
| `novelties` | object[] (nuevo en 1.1.0) | Lista de novedades; ver §5.2 |
| `novelty` | ?object | Compatibilidad con 1.0.0: la novedad que representa según la regla de §5.2; se retira en una versión mayor tras un periodo de convivencia |
| `finalacceptance` | ?string | Fuera del MVP |
| `origin` | string | `real` o `simulated` |

### 5.2 Novedades académicas

Cada elemento de `novelties`:

| Campo | Tipo | Notas |
| --- | --- | --- |
| `id` | string | Identidad propia de la novedad (definida por el proveedor). |
| `elementtype` | string | Tipo del elemento afectado (objetivo, temática, recurso…). |
| `elementkey` | ?string | Clave lógica (`logicalkey`) del elemento. |
| `syllabusrevid` | ?int | Revisión sobre la que se emite. |
| `reason` | string | Motivo. |
| `responsible` | ?string | Responsable de atenderla. |
| `status` | string | Estado definido por el proveedor; `resolved` es el único inactivo. |
| `blocking` | bool | Carácter bloqueante (una decisión de mediación sin cambio curricular no bloquea, RN-SEG-22). |
| `timecreated` | int | Fecha de emisión. |

Regla determinista para `novelty`: la novedad **activa y bloqueante más antigua**; si ninguna bloquea, la **activa más antigua**; empate por `id` menor; si no hay novedades activas, `null`. Syllabus no levanta bloqueos: se resuelven con una revisión o entrega aprobada y su adopción (RN-SEG-21). Virtualización gestiona el ciclo de vida de las novedades y solicita `package::adopt` cuando corresponda.

### 5.3 Hook `project_access_requested`

Sigue **booleano** (D-052): recibe `userid` y `requestitemid` y responde verdadero si el usuario tiene asignado el proyecto. Virtualización lo concede a los perfiles autorizados y asignados al proyecto (diseñador instruccional, profesor experto, revisor pedagógico, gestor del proyecto autorizado); el productor multimedia no tiene acceso completo al paquete por defecto. Syllabus solo concede lectura del paquete y de las revisiones que contiene. La granularidad por bloques queda para una evolución posterior (versión menor).

### 5.4 Comandos y autorización

| Operación | Autorización |
| --- | --- |
| `package::adopt($requestitemid, $syllabusrevid, $deliveryid, $reason, $userid)` | Capability de sistema `local/syllabus:adoptpackage`, sin arquetipo por defecto, `doanything = false`, sobre el `userid` que Virtualización informa como actor, con cuenta activa. Corresponde al líder de Mediaciones Virtuales o al gestor de proyectos expresamente autorizado; Virtualización verifica además la autorización del actor sobre el proyecto. Syllabus verifica (S15) que el ítem esté admitido; que la revisión esté aprobada (vigente o histórica) y pertenezca a la misma asignatura; que la entrega, si se indica, esté aprobada y sea de esa asignatura y revisión (sin entrega, la versión nueva conserva los insumos de la anterior); que algo cambie respecto de la última versión; que esa última versión esté íntegra (si su huella no coincide, rechaza con `package` y registra `package_altered` con canal `adopt`); y que haya motivo. Crea la versión siguiente con la revisión adoptada (`syllabusrevid` del DTO) y `traceability.adoption` (quién, cuándo, motivo, origen `real` o `simulated`, versión y revisión de partida, entrega), conserva las anteriores sin cambios, registra la adopción en el historial y emite `package_version_created`. La versión nueva parte de los bloques de la versión íntegra de partida (D-094 a): conserva los contextos de uso, el bloque de la solicitud y el remitente y la fecha del envío (`sentby`, `timesent`); fija de nuevo solo la carta, sus relaciones y su evaluación, la huella y la aprobación de la revisión adoptada, las contribuciones a los RAP sobre esa revisión y, si la hay, la entrega nueva. **Precondición:** se llama fuera de cualquier transacción abierta de Moodle; dentro de una, Syllabus la rechaza con `dml_transaction_exception`, porque su bloqueo solo protege la numeración hasta la confirmación (D-094 d). Si algo falla dentro de la adopción, no queda nada escrito. Devuelve el número de versión. |
| `request::get_admitted`, `request::get_admissions` | **Usuario de servicio** con la capability `local/syllabus:readadmitted` en el contexto de sistema, activo (ni suspendido, ni eliminado, ni invitado, ni con autenticación `nologin`) y evaluado sin `doanything` (concretado en S12, D-090 f): la tarea de Virtualización llama `request::get_admissions($after, $serviceuserid)` para la conciliación incremental (D-091 b) o `request::get_admitted($since, $serviceuserid, $afterid)` para la completa. El administrador del sitio no la obtiene por serlo. Hasta 500 ítems por llamada; `get_admitted` ordena por `timereceived` e `id` y `get_admissions` por `admissioncursor`. |

> Nota (D-066): las etapas de seguimiento (preparación, recibida, en cola, en proceso, entregado) las calcula Syllabus a partir del estado de la solicitud y del `state` que informa Virtualización; no forman parte del contrato ni cambian la versión.

## 6. MVP: proveedor simulado

- Activado con el ajuste `simulatedtracking`. Implementa `project_status_requested` dentro de Syllabus con datos de `local_syllabus_sim_state` y responde siempre `origin = simulated`, con `novelties` (lista, D-053).
- Un usuario con `local/syllabus:simulatetracking` cambia estado, avance, posición y novedades (Q-52). La interfaz rotula todo como «simulado».
- **Adopción simulada (S15, CA-SEG-08.5):** el operador de la simulación registra la adopción en nombre de Virtualización por la misma API, con origen `simulated`; necesita además `local/syllabus:adoptpackage` (sin `doanything`). En la misma transacción, el proveedor simulado resuelve, con la referencia a la revisión adoptada, solo las novedades bloqueantes que la adopción atiende (D-092 b): la que nombra una revisión, si la adoptada es posterior a ella en la secuencia curricular (A…Z, AA…ZZ, y el número de revisión en la misma letra, D-094 e); la que no nombra revisión, si la adopción trae una entrega nueva (CA-SEG-07.3, 07.4). Las demás siguen bloqueando y las no bloqueantes siguen como estaban (D-053). Recepción CREA y el responsable académico no adoptan.
- Sin proveedor, o si un callback falla, Seguimiento muestra «no disponible» y nada se infiere (HU-SEG-03).
- Una asignatura cuenta como virtualizada en el piloto cuando su proyecto simulado llega a `delivered`; en una común, solo para los planes que son contexto de uso (Q-52). Esa marca **no se traslada** a la fase con datos reales (§6.1).

### 6.1 Transición al proveedor real y conciliación (D-054)

1. Al instalar Virtualización se desactiva `simulatedtracking`; `sim_state` queda como antecedente del piloto y se elimina en una versión posterior con su paso de actualización.
2. **Conciliación idempotente** por `requestitemid`: Virtualización recorre `request::get_admitted(0)` (o `request::get_admissions(0)`, 1.3.0) y crea o actualiza sus proyectos; repetirla produce el mismo resultado. Después concilia de forma incremental con el último `admissioncursor` (D-091 b). Los proyectos reales solo nacen de ítems admitidos.
3. Los estados simulados **no se convierten** en reales ni alimentan los indicadores operativos de producción.
4. Un ítem admitido sin proyecto real conciliado muestra «no disponible»; nada se infiere del estado simulado.
5. Los indicadores de virtualización se recalculan con información real. Los antecedentes auténticos de proyectos previos se podrán incorporar después con un procedimiento autorizado (por definir).

## 7. Reglas de articulación pedagógica que Syllabus informa (implementación de Virtualización, D-051)

Syllabus **no implementa ni almacena** lo siguiente; se documenta para que el paquete tenga la información necesaria:

- Cada objetivo esencial genera una ruta de aprendizaje independiente = un módulo o sección del curso Moodle; los transversales no generan módulos y se desarrollan a lo largo de las rutas. Una actividad o evidencia puede contribuir a ambos tipos.
- Tipología de ruta a partir del nivel cognitivo del objetivo esencial: recordar o conocer y comprender → fundamentación; aplicar y analizar → inmersiva; evaluar y crear → activa.
- Dedicación: Syllabus entrega la del curso (créditos, horas de acompañamiento directo, trabajo independiente y total); Virtualización la reparte, con 48 horas por ruta en el escenario estándar, sin bolsas para los transversales.
- Evaluación: 80 % de la calificación final por los objetivos esenciales y 20 % por los transversales, repartido por igual dentro de cada categoría. **Pendiente (Q-55):** tratamiento de cursos sin objetivos transversales.

## 8. Versionado y cambios

- Semver: un campo nuevo opcional sube el menor; quitar o cambiar el sentido de un campo sube el mayor y exige un periodo con ambas versiones.
- `apiversion` viaja en cada evento y en cada DTO.
- Todo cambio de contrato se tramita por el registro de decisiones y el versionado de la API.
- Pruebas de contrato en ambos plugins: Syllabus prueba que su API entrega el paquete esperado para el caso piloto *(ficticio)*, incluidos tipo y nivel de objetivo y `novelties`; Virtualización prueba contra un doble de la API (CA-GEN-08.9).
