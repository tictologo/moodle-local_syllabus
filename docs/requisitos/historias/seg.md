# Historias · HU-SEG · Seguimiento

Alcance: consulta del estado de los proyectos de virtualización desde Syllabus. En el MVP los estados son simulados y no hay aceptación final real (D-003). La producción, la cola y la complementación se tramitan en Virtualización (D-031, D-033).

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-SEG-01 | Consultar el seguimiento de las asignaturas de la unidad | Responsable académico, supervisor académico | Debe |
| HU-SEG-02 | Obtener los estados de proyecto de un proveedor simulado sustituible | Syllabus (técnica) | Debe |
| HU-SEG-03 | Mostrar estados simulados o no disponibles sin inferir avance | Responsable académico, supervisor académico | Debe |
| HU-SEG-04 | Seguir en lectura la virtualización de asignaturas comunes desde el programa receptor | Responsable académico del programa receptor | Debe |
| HU-SEG-05 | Comparar la revisión del proyecto, la adoptada por el plan y la vigente | Responsable académico | Debe |
| HU-SEG-06 | Registrar observaciones de seguimiento | Responsable académico | Debe |
| HU-SEG-07 | Ver el bloqueo simulado por novedad académica y resolverlo por el flujo normal de revisión | Responsable académico | Debe |
| HU-SEG-08 | Registrar la adopción explícita de un paquete actualizado | Syllabus (integración) | Debería |
| HU-SEG-09 | Ver por plan de estudios qué cursos están virtualizados | Responsable académico, supervisor académico | Debería |
| HU-SEG-10 | Conservar el historial de proyectos y registrar hallazgos posteriores | Responsable académico | Debe |
| HU-SEG-11 | Impedir la aceptación final y la apertura del curso en el MVP | Syllabus (seguridad) | Debe |
| HU-SEG-12 | Aceptar académicamente la entrega final del proyecto | Responsable académico | Posterior |
| HU-SEG-13 | Consultar indicadores operativos de solicitudes | Responsable académico, Recepción CREA | Podría |

Datos de ejemplo *(ficticio)*: programa Administración de Empresas (unidad 101), programa Negocios Internacionales (unidad 103), departamento de Ciencias Básicas (unidad 104); asignatura común Matemáticas básicas 10401 (propietaria 104), con proyecto simulado sobre 10401B r2; Gestión de proyectos 10106 (propietaria 101), sin proyecto.

---

### HU-SEG-01 · Consultar el seguimiento de las asignaturas de la unidad

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico, supervisor académico |
| Historia | Como responsable académico o supervisor académico, quiero ver todas las asignaturas autorizadas de mi unidad con su solicitud y proyecto, si los tienen, para saber en qué punto está cada una. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SEG-01, RN-SEG-03, RN-SEG-04, RN-SEG-06, RN-SEG-07, RN-SEG-10, RN-SEG-19 |
| Decisiones | D-003, D-031, D-035, D-036 |
| Depende de | HU-SEG-02, HU-SOL-10, HU-GEN (permiso efectivo) |

**Precondiciones:** el usuario tiene asignación vigente de responsable académico o de supervisor académico de la unidad.

**Flujo principal:** 1. El usuario abre Seguimiento. 2. Syllabus lista las asignaturas autorizadas de la unidad. 3. Para cada una muestra la etapa de seguimiento (preparación, recibida, en cola, en proceso, entregado; D-066) y, si hay proyecto, los datos que informa el proveedor de estados.

**Excepciones:** E1 Asignatura sin solicitud ni proyecto: aparece igualmente, «sin proyecto». E2 Proveedor no disponible: HU-SEG-03.

**Criterios de aceptación**

- **CA-SEG-01.1** · Dado el responsable académico de 104 con 10401 (proyecto simulado) y 10402 (sin solicitud) *(ficticio)*, cuando abre Seguimiento, entonces ve ambas asignaturas: 10401 con sus datos de proyecto y 10402 rotulada «sin proyecto» (RN-SEG-01).
- **CA-SEG-01.2** · Dada una asignatura en cada etapa (sin solicitud o solicitud en borrador o devuelta; enviada; admitida en espera; proyecto con trabajo iniciado; proyecto entregado), cuando se consulta Seguimiento, entonces se rotulan «preparación», «recibida», «en cola», «en proceso» y «entregado» respectivamente, y el control de producción no se replica en Syllabus (RN-SEG-04, D-066).
- **CA-SEG-01.3** · Dado el proyecto de 10401, cuando se abre su ficha, entonces muestra responsables, fechas de recepción, admisión, inicio y entrega comprometida, fase, estado, posición o estado de cola, paquete académico, contexto, versión curricular y revisión de carta e insumos, y la justificación cuando no hubo nuevos insumos; los datos no informados se muestran «no disponible» (RN-SEG-06, RN-SEG-07, RN-SEG-19).
- **CA-SEG-01.4** · Dada 10401 con un proyecto anterior finalizado y uno vigente, cuando se abre la ficha, entonces se listan ambos proyectos con su paquete y fechas (RN-SEG-03).
- **CA-SEG-01.5** · (negativo de ámbito) Dado el supervisor académico de 104, cuando consulta Seguimiento, entonces no aparece ninguna asignatura, solicitud ni posición de cola de otras unidades, y abrir por URL directa el proyecto de 10106 (101) se deniega (RN-SEG-19).
- **CA-SEG-01.6** · (negativo de permisos) Dado un colaborador de insumos con asignación vigente sobre 10401, cuando intenta abrir Seguimiento o la ficha del proyecto por interfaz, URL o servicio, entonces se deniega (RN-SEG-10).
- **CA-SEG-01.7** · Dado un supervisor académico cuya asignación termina el 2026-12-10 *(ficticio)*, cuando consulta el 2026-12-10 a las 23:59:59 America/Bogota, entonces accede; y el 2026-12-11 a las 00:00:00, se deniega (D-036).
- **CA-SEG-01.8** · Dada una solicitud cuya entrega comprometida por CREA es el 2026-12-10 y cuya entrega requerida es el 2026-12-15, cuando se consulta la lista, entonces muestra una bandera verde con texto accesible; si la comprometida fuera el 2026-12-20, muestra un reloj naranja y la entrega requerida al pasar el cursor; ninguno altera la cola ni la prioridad (D-031, D-065).
- **CA-SEG-01.9** · Dado un proyecto simulado con una novedad bloqueante en «en proceso», cuando se consulta, entonces la etapa sigue siendo «en proceso» con la marca de bloqueo; y dado un proyecto simulado «entregado», entonces se rotula como simulado y no aparece aceptación final ni apertura del curso (RN-SEG-04, D-003, D-066).

**Pruebas:** PHPUnit `tracking_service_test` · Behat `@local_syllabus @seg` (lista por unidad, denegaciones)

---

### HU-SEG-02 · Obtener los estados de proyecto de un proveedor simulado sustituible

| Campo | Valor |
| --- | --- |
| Actor | Syllabus (técnica) |
| Historia | Como equipo de desarrollo, quiero que Seguimiento lea los estados de proyecto a través de un contrato de proveedor con una implementación simulada en el MVP, para sustituirla por Virtualización sin cambiar las pantallas ni las reglas. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-SEG-04, RN-SEG-06, RN-SEG-12, RN-SEG-18 |
| Decisiones | D-003, D-004, D-031, D-033 |
| Depende de | HU-SOL-10, HU-GEN (API pública y eventos); fuente de los estados: QN-SEG-1 |

**Precondiciones:** contrato del proveedor definido en fase 3 (ADR); proveedor simulado activo en el MVP.

**Flujo principal:** 1. Seguimiento pide al proveedor configurado el estado de un proyecto por identificador de solicitud. 2. El proveedor devuelve estado, fase, porcentaje de avance, posición de cola, fechas, responsables, bloqueo y origen («simulado» o «real»). 3. Syllabus muestra lo recibido sin calcularlo ni completarlo.

**Excepciones:** E1 El proveedor no responde o no conoce el proyecto: «no disponible» (HU-SEG-03).

**Criterios de aceptación**

- **CA-SEG-02.1** · Dado el contrato del proveedor, cuando se revisa, entonces define como mínimo los estados de contratos §01 (espera, inicio, mediación, publicación, validación, entrega), el estado «bloqueado por novedad académica» (D-033), el porcentaje de avance de 0 a 100, la posición o estado de cola, las fechas de RN-SOL-28 y el origen del dato (revisión explícita del ADR en fase 3 y PHPUnit sobre la interfaz).
- **CA-SEG-02.2** · Dada una implementación de prueba del contrato distinta de la simulada, cuando se configura como proveedor, entonces Seguimiento la usa sin cambios en pantallas ni servicios (PHPUnit con doble de prueba).
- **CA-SEG-02.3** · Dado el proveedor simulado, cuando devuelve un estado, entonces el origen es siempre «simulado»; y el proveedor rechaza un estado fuera del contrato o un porcentaje fuera de 0 a 100.
- **CA-SEG-02.4** · (negativo de permisos) Dados el responsable académico, el supervisor académico y Recepción CREA, cuando intentan cambiar el estado, el porcentaje o la fase de un proyecto desde Syllabus por interfaz o servicio, entonces se deniega: la unidad no modifica el avance (RN-SEG-12).
- **CA-SEG-02.5** · (negativo de estado) Dado el proveedor simulado, cuando intenta registrar un estado para una solicitud no admitida, entonces se rechaza (RN-SOL-17).
- **CA-SEG-02.6** · Dado que el proveedor simulado cambia un estado, cuando se registra, entonces Syllabus guarda en el historial del proyecto el estado anterior, el nuevo, la fecha y el origen «simulado».
- **CA-SEG-02.7** · Dado un sitio con Virtualización instalada y el ajuste `simulatedtracking` desactivado, cuando se muestra Seguimiento, entonces solo se consulta al proveedor real: un ítem admitido sin proyecto real conciliado aparece «no disponible», y ningún estado simulado se convierte en real ni alimenta los indicadores de producción (D-054, RN-SEG-25).
- **CA-SEG-02.8** · Dado un lote de ítems admitidos, cuando Virtualización lo concilia dos veces por `requestitemid`, entonces el resultado es el mismo (idempotente), los proyectos reales solo nacen de ítems admitidos y los registros de `sim_state` se conservan como antecedente del piloto (D-054).

**Pruebas:** PHPUnit `project_status_provider_test`, `simulated_provider_test` · Behat `@local_syllabus @seg` (estado simulado visible)

---

### HU-SEG-03 · Mostrar estados simulados o no disponibles sin inferir avance

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico, supervisor académico |
| Historia | Como responsable académico, quiero distinguir sin ambigüedad un estado simulado de uno real y ver «no disponible» cuando no hay dato, para no tomar decisiones sobre un avance inventado. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SEG-18, RN-SEG-12 |
| Decisiones | D-003 |
| Depende de | HU-SEG-02 |

**Precondiciones:** proyecto asociado a una solicitud admitida.

**Flujo principal:** 1. Seguimiento consulta al proveedor. 2. Si responde, muestra el dato con su rótulo de origen. 3. Si no, muestra «no disponible».

**Excepciones:** ninguna.

**Criterios de aceptación**

- **CA-SEG-03.1** · Dado un estado devuelto por el proveedor simulado, cuando se muestra en la lista, en la ficha y en las exportaciones, entonces lleva siempre el rótulo visible «simulado» junto al estado y al porcentaje.
- **CA-SEG-03.2** · Dado que el proveedor lanza un error o no conoce el proyecto, cuando se abre la ficha, entonces estado, fase, porcentaje y fechas de producción se muestran «no disponible» y no se muestra ningún valor anterior en caché como actual (CA-16 de contratos).
- **CA-SEG-03.3** · Dado un proyecto sin dato de porcentaje, cuando se muestra, entonces Syllabus no lo calcula a partir del avance de insumos ni del estado: muestra «no disponible» (RN-SEG-18).
- **CA-SEG-03.4** · (revisión explícita) Dadas las plantillas de Seguimiento, cuando se revisan, entonces ningún estado simulado se presenta con el mismo estilo que un estado real sin el rótulo.

**Pruebas:** PHPUnit `tracking_presenter_test` · Behat `@local_syllabus @seg` (rótulos «simulado» y «no disponible»)

---

### HU-SEG-04 · Seguir en lectura la virtualización de asignaturas comunes desde el programa receptor

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico del programa receptor |
| Historia | Como responsable académico de un programa que incorpora asignaturas comunes, quiero ver en lectura el estado y el porcentaje de avance de su virtualización, para planear la virtualización de mi programa completo sin intervenir en asignaturas que no gestiono. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SEG-01, RN-SEG-19 (y RN nueva propuesta en QN-SEG-2) |
| Decisiones | D-001, D-012 |
| Depende de | HU-SEG-02, HU-SOL-02 (contextos de uso), HU-PLA (participaciones) |

**Precondiciones:** la asignatura común participa en un plan de estudios del programa receptor.

**Flujo principal:** 1. El responsable académico de 101 abre Seguimiento. 2. Además de sus asignaturas propias, ve una sección «Asignaturas comunes» con las que incorporan sus planes. 3. Para cada una ve estado y porcentaje de avance, sin acciones.

**Excepciones:** E1 La asignatura común no tiene solicitud: «sin proyecto».

**Criterios de aceptación**

- **CA-SEG-04.1** · Dada 10401 (propietaria 104) incorporada en el plan de 101, con proyecto simulado en «mediación» y 40 % *(ficticio)*, cuando el responsable académico de 101 abre Seguimiento, entonces ve 10401 en «Asignaturas comunes» con unidad propietaria, estado «mediación», 40 % y el rótulo «simulado».
- **CA-SEG-04.2** · (negativo de permisos) Dado el responsable académico de 101, cuando intenta registrar una observación, editar la solicitud o cambiar el estado de 10401 por interfaz o servicio, entonces se deniega (D-012).
- **CA-SEG-04.3** · (negativo de ámbito) Dada 10402, asignatura común de 104 no incorporada en ningún plan de 101, cuando el responsable académico de 101 consulta Seguimiento o la abre por URL directa, entonces no aparece y la URL se deniega.
- **CA-SEG-04.4** · Dado el responsable académico de 101, cuando consulta 10401, entonces no ve borradores de la carta, insumos, observaciones de la unidad propietaria ni el paquete académico, (RN-SEG-24, D-065).

**Pruebas:** PHPUnit `tracking_receiver_access_test` · Behat `@local_syllabus @seg` (sección «Asignaturas comunes»)

---

### HU-SEG-05 · Comparar la revisión del proyecto, la adoptada por el plan y la vigente

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero ver las diferencias entre la revisión que usa el proyecto, la adoptada por el plan y la vigente, distinguiendo corrección formal de cambio sustantivo, para decidir si hace falta actualizar la experiencia virtual. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SEG-07, RN-SEG-08, RN-SEG-09 |
| Decisiones | D-012, D-024 |
| Depende de | HU-SEG-01, HU-CAR (versionamiento), HU-PLA (adopción) |

**Precondiciones:** proyecto con paquete fijado.

**Flujo principal:** 1. La ficha del proyecto muestra las tres revisiones. 2. Si difieren, indica si la diferencia es corrección formal o cambio sustantivo.

**Excepciones:** ninguna.

**Criterios de aceptación**

- **CA-SEG-05.1** · Dado un proyecto sobre 10401B r1, un plan de 101 que adoptó 10401B r2 y vigente 10401B r2, cuando se abre la ficha, entonces muestra las tres revisiones y rotula la diferencia «corrección formal» (CA-11 de contratos).
- **CA-SEG-05.2** · Dado un proyecto sobre 10401B r2 y vigente 10401C r1, cuando se abre la ficha, entonces rotula la diferencia «cambio sustantivo (nueva versión curricular)».
- **CA-SEG-05.3** · Dado ese cambio sustantivo, cuando se consulta el estado del proyecto, entonces no cambia, no se marca como «desactualizado» y no se crea ninguna solicitud ni tarea automática (RN-SEG-09).
- **CA-SEG-05.4** · Dado un proyecto en que las tres revisiones coinciden, cuando se abre la ficha, entonces no se muestra diferencia.

**Pruebas:** PHPUnit `revision_comparison_test` · Behat `@local_syllabus @seg` (rótulos de diferencia)

---

### HU-SEG-06 · Registrar observaciones de seguimiento

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero registrar observaciones sobre los proyectos de mi unidad y ver su estado y su atención, para dejar constancia de lo que pido a CREA. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SEG-10, RN-SEG-11 |
| Decisiones | D-015, D-036, D-038 |
| Depende de | HU-SEG-01; quién responde y qué estados tiene una observación: QN-SEG-5 |

**Precondiciones:** proyecto de la unidad propietaria.

**Flujo principal:** 1. El responsable académico escribe una observación en la ficha del proyecto. 2. Syllabus registra autor, fecha y estado inicial. 3. La respuesta o atención se registra cuando llega y queda ligada a la observación.

**Excepciones:** E1 Texto vacío: se rechaza.

**Criterios de aceptación**

- **CA-SEG-06.1** · Dado el responsable académico de 104 y el proyecto de 10401, cuando registra una observación no vacía, entonces queda guardada con autor, fecha y hora America/Bogota, estado inicial y la marca «en calidad de suplente» si aplica.
- **CA-SEG-06.2** · Dada una observación, cuando se registra su respuesta o atención, entonces la observación muestra quién respondió, cuándo y el nuevo estado, y conserva el texto original sin cambios (RN-SEG-11).
- **CA-SEG-06.3** · (negativo de permisos) Dado el supervisor académico de 104, cuando intenta registrar o editar una observación, entonces se deniega; sí la ve en lectura (RN-SEG-10).
- **CA-SEG-06.4** · (negativo de permisos) Dados un colaborador de cartas y un colaborador de insumos de 10401, cuando intentan registrar una observación por interfaz o servicio, entonces se deniega (RN-SEG-10).
- **CA-SEG-06.5** · (negativo de vigencia) Dado un responsable académico cuya asignación terminó el 2026-12-10, cuando intenta registrar una observación el 2026-12-11 a las 00:00:00 America/Bogota, entonces se deniega (D-036).
- **CA-SEG-06.6** · (negativo) Dada una observación registrada, cuando cualquier usuario intenta eliminarla o cambiar su autor o fecha, entonces se rechaza; una solicitud de borrado de privacidad no la elimina (D-038).
- **CA-SEG-06.7** · Dada una observación abierta, cuando CREA registra su respuesta, entonces pasa a «atendida» con la respuesta ligada, el texto original intacto, y no existe un estado «cerrada» (RN-SEG-11, D-065).

**Pruebas:** PHPUnit `tracking_observation_test` · Behat `@local_syllabus @seg` (registrar observación)

---

### HU-SEG-07 · Ver el bloqueo simulado por novedad académica y resolverlo por el flujo normal de revisión

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero ver cuándo un proyecto está «bloqueado por novedad académica», con el elemento y el motivo, para resolverlo por el flujo normal de revisión de cartas o insumos. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SEG-20, RN-SEG-21, RN-SEG-22 |
| Decisiones | D-003, D-033, D-013, D-024 |
| Depende de | HU-SEG-02, HU-SEG-08, HU-CAR (nueva revisión), HU-INS (nueva entrega), HU-EQU (asignación temporal de colaborador) |

**Precondiciones:** proyecto asociado a una solicitud admitida; el proveedor simulado registra una novedad.

**Flujo principal:** 1. El proveedor simulado registra el bloqueo con elemento, motivo, responsable, estado y versión. 2. Seguimiento lo muestra a la unidad propietaria y a los receptores (estado). 3. El responsable académico lo atiende directamente o asigna temporalmente a un colaborador. 4. Se aprueba la nueva revisión de carta o la nueva entrega por el flujo normal. 5. La adopción explícita (HU-SEG-08) incorpora la nueva base y el bloqueo se levanta.

**Excepciones:** E1 La novedad es una decisión de mediación sin cambio curricular: no bloquea ni exige actualizar la carta (RN-SEG-22).

**Criterios de aceptación**

- **CA-SEG-07.1** · Dado que el proveedor simulado registra para 10401 una novedad sobre la temática «Funciones lineales» de 10401B r2 *(ficticio)*, cuando el responsable académico de 104 abre Seguimiento, entonces el proyecto aparece «bloqueado por novedad académica (simulado)» con elemento, motivo, responsable, estado y versión (RN-SEG-20).
- **CA-SEG-07.2** · Dado ese bloqueo, cuando el responsable académico de 101 (receptor) consulta 10401, entonces ve el estado «bloqueado por novedad académica» sin el detalle ni acciones (D-012, D-033).
- **CA-SEG-07.3** · Dado ese bloqueo, cuando el responsable académico intenta levantarlo manualmente desde Syllabus, entonces no existe esa acción y el servicio la rechaza; el bloqueo solo se levanta tras aprobarse la nueva revisión o entrega y registrarse la adopción explícita (D-033, RN-SEG-21).
- **CA-SEG-07.4** · Dado ese bloqueo, cuando se aprueba 10401B r3 y se registra su adopción, entonces el proyecto queda con el paquete actualizado, conserva el anterior en su historial y el bloqueo pasa a «resuelto» con la referencia a r3.
- **CA-SEG-07.5** · Dado ese bloqueo, cuando el responsable académico asigna temporalmente a un colaborador de insumos para atenderlo, entonces la asignación sigue las reglas del bloque EQU y el colaborador no obtiene acceso a Seguimiento (RN-SEG-10, RN-SEG-20).
- **CA-SEG-07.6** · Dada una novedad de tipo «decisión de mediación sin cambio curricular», cuando el proveedor la registra, entonces se muestra como informativa, el proyecto no queda bloqueado y no se crea ninguna revisión de carta (RN-SEG-22).
- **CA-SEG-07.7** · (negativo de permisos) Dados el responsable académico y el supervisor académico, cuando intentan crear un bloqueo desde Syllabus, entonces se deniega: solo el proveedor de estados lo registra.
- **CA-SEG-07.8** · Dado un ítem con dos novedades simultáneas, una bloqueante sobre una temática y otra no bloqueante sobre un recurso, cuando se consulta el estado, entonces `novelties` lista ambas con identidad, elemento, clave lógica, revisión, motivo, responsable, estado y carácter bloqueante, y `blocked` es verdadero mientras la bloqueante esté activa; al resolverse esa, `blocked` pasa a falso aunque la otra siga activa (D-053).
- **CA-SEG-07.9** · Dadas varias novedades activas, cuando se consulta el campo de compatibilidad `novelty`, entonces devuelve de forma determinista la novedad activa bloqueante más antigua (o, si ninguna bloquea, la activa más antigua), con desempate por identificador menor, y no se pierde ninguna en `novelties` (D-053).

**Pruebas:** PHPUnit `academic_block_test` · Behat `@local_syllabus @seg` (bloqueo visible y resolución)

---

### HU-SEG-08 · Registrar la adopción explícita de un paquete actualizado

| Campo | Valor |
| --- | --- |
| Actor | Syllabus (integración) |
| Historia | Como Recepción CREA, quiero que la incorporación de una nueva revisión al proyecto quede registrada como adopción explícita con una nueva versión del paquete, para conservar la base anterior y no alterar retroactivamente lo aceptado. |
| Prioridad | Debería |
| Tipo | Integración |
| RN | RN-SEG-21, RN-SOL-20 |
| Decisiones | D-004, D-033 |
| Depende de | HU-SOL-08, HU-SEG-02; quién registra la adopción en el MVP: QN-SEG-4 |

**Precondiciones:** proyecto con paquete fijado y nueva revisión de carta o nueva entrega aprobada.

**Flujo principal:** 1. Por la API pública, Virtualización (en el MVP, el actor de QN-SEG-4) pide adoptar la nueva revisión. 2. Syllabus verifica que está aprobada. 3. Genera una nueva versión del paquete ligada al proyecto y conserva la anterior. 4. Registra quién, cuándo y por qué.

**Excepciones:** E1 La revisión no está aprobada: se rechaza.

**Criterios de aceptación**

- **CA-SEG-08.1** · Dado el proyecto de 10401 con paquete sobre 10401B r2 y 10401B r3 aprobada, cuando se registra la adopción con motivo, entonces se crea la versión 2 del paquete sobre r3, la versión 1 sigue consultable sin cambios y el historial registra autor, fecha y motivo.
- **CA-SEG-08.2** · (negativo de estado) Dada una revisión en borrador o pendiente, cuando se pide su adopción, entonces Syllabus la rechaza.
- **CA-SEG-08.3** · Dado un proyecto sin adopción registrada, cuando se aprueba una nueva revisión de la carta, entonces el paquete del proyecto no cambia (RN-SOL-20).
- **CA-SEG-08.4** · (negativo de permisos) Dados el responsable académico, el supervisor académico y un usuario sin la capability `local/syllabus:adoptpackage`, cuando invocan la adopción por servicio, entonces se deniega; la capability se evalúa con `doanything = false`, de modo que el administrador del sitio tampoco adopta sin ella (D-052).
- **CA-SEG-08.5** · Dado el MVP sin Virtualización, cuando se adopta una revisión, entonces el proveedor simulado lo registra mediante la API como adoptante rotulado «simulado», y Recepción CREA y el responsable académico no pueden registrarla (RN-SEG-21, D-052, D-065).

**Pruebas:** PHPUnit `package_adoption_test`, `external_api_test` · Behat `@local_syllabus @seg` (versiones del paquete)

---

### HU-SEG-09 · Ver por plan de estudios qué cursos están virtualizados

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico, supervisor académico |
| Historia | Como responsable académico de un programa, quiero ver para cada plan de estudios, antiguo o nuevo, qué asignaturas tienen virtualización y en qué estado, para conocer la situación real de cada plan. |
| Prioridad | Debería |
| Tipo | Funcional |
| RN | RN-SEG-01, RN-SEG-03, RN-SEG-19 |
| Decisiones | D-022, D-012 |
| Depende de | HU-SEG-02, HU-SEG-04, HU-PLA (vista del plan, coordinada con el bloque PLA) |

**Precondiciones:** plan de estudios con participaciones.

**Flujo principal:** 1. El usuario abre la vista del plan. 2. Syllabus lista sus asignaturas con la última virtualización: estado, revisión usada y rótulo de origen. 3. Solo es una referencia: no gestiona transiciones ni homologaciones (D-022).

**Excepciones:** E1 Asignatura sin proyecto: «sin virtualización».

**Criterios de aceptación**

- **CA-SEG-09.1** · Dados el plan 2018 (histórico) y el plan 2024 (vigente) de 101 *(ficticio)*, cuando el responsable académico de 101 abre la vista de cada plan, entonces ve por asignatura si tiene proyecto finalizado, en curso o «sin virtualización», con la revisión usada y el rótulo «simulado».
- **CA-SEG-09.2** · Dada 10401 en el plan 2024 de 101, cuando se muestra, entonces aparece con su estado de virtualización y la indicación «asignatura común · propietaria 104», sin acciones.
- **CA-SEG-09.3** · (revisión explícita) Dada la vista por plan, cuando se revisa, entonces no ofrece operaciones de transición, homologación ni equivalencia entre planes (D-022).
- **CA-SEG-09.4** · (negativo de ámbito) Dado el supervisor académico de 104, cuando intenta abrir la vista de un plan de 101, entonces se deniega.

**Pruebas:** PHPUnit `plan_virtualization_view_test` · Behat `@local_syllabus @seg @pla`

---

### HU-SEG-10 · Conservar el historial de proyectos y registrar hallazgos posteriores

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero conservar el historial de proyectos de cada asignatura con sus bases curriculares y registrar hallazgos posteriores a la entrega, para usarlos como antecedentes de mejora o rediseño. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SEG-03, RN-SEG-17, RN-SEG-23 |
| Decisiones | D-038 |
| Depende de | HU-SEG-01, HU-SOL-12 |

**Precondiciones:** asignatura con al menos un proyecto.

**Flujo principal:** 1. La ficha de la asignatura lista sus proyectos con paquete, revisión y estados. 2. Sobre un proyecto finalizado, el responsable académico registra un hallazgo. 3. El hallazgo aparece como antecedente al preparar una solicitud de actualización o rediseño.

**Excepciones:** E1 Proyecto no finalizado: el hallazgo posterior no aplica; se usa una observación (HU-SEG-06).

**Criterios de aceptación**

- **CA-SEG-10.1** · Dada 10401 con un proyecto finalizado sobre 10401A r1 y otro sobre 10401B r2, cuando se abre su historial, entonces muestra ambos con su paquete, versión curricular, revisión e historial de estados (RN-SEG-03, RN-SEG-17).
- **CA-SEG-10.2** · Dado el proyecto finalizado sobre 10401A r1, cuando el responsable académico de 104 registra un hallazgo no vacío, entonces queda con autor y fecha y aparece como antecedente en una nueva solicitud de rediseño de 10401 (RN-SEG-23, RN-SOL-19).
- **CA-SEG-10.3** · (negativo de estado) Dado un proyecto no finalizado, cuando se intenta registrar un hallazgo posterior, entonces se rechaza.
- **CA-SEG-10.4** · (negativo de permisos) Dados el supervisor académico y el responsable académico de un programa receptor, cuando intentan registrar un hallazgo sobre 10401, entonces se deniega.
- **CA-SEG-10.5** · (revisión explícita) Dada la ficha de la asignatura, cuando se revisa, entonces no incluye analítica de aprendizaje avanzada (RN-SEG-23).
- **CA-SEG-10.6** · Dado cualquier usuario, cuando intenta eliminar un proyecto histórico o un hallazgo, entonces no existe operación que lo permita (D-038).

**Pruebas:** PHPUnit `project_history_test` · Behat `@local_syllabus @seg` (historial y hallazgo)

---

### HU-SEG-11 · Impedir la aceptación final y la apertura del curso en el MVP

| Campo | Valor |
| --- | --- |
| Actor | Syllabus (seguridad) |
| Historia | Como responsable académico, quiero que el estado simulado «entrega» no equivalga a una aceptación final ni abra el curso a estudiantes, para que nada del MVP tenga efectos académicos reales. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-SEG-13, RN-SEG-14, RN-SEG-15, RN-SEG-16 |
| Decisiones | D-003 |
| Depende de | HU-SEG-02 |

**Precondiciones:** proveedor simulado activo.

**Flujo principal:** 1. El proveedor simulado lleva un proyecto a «entrega». 2. Syllabus lo muestra rotulado «simulado» y sin acción de aceptación. 3. Ningún curso de Moodle cambia.

**Excepciones:** ninguna.

**Criterios de aceptación**

- **CA-SEG-11.1** · (revisión explícita y PHPUnit) Dado el MVP, cuando se revisan las capabilities, servicios y pantallas, entonces no existe operación de aceptación final de la experiencia virtual (D-003).
- **CA-SEG-11.2** · Dado un proyecto simulado en «entrega» vinculado a un curso de Moodle de prueba, cuando se registra ese estado, entonces la visibilidad del curso, sus matriculaciones y sus fechas no cambian (RN-SEG-16, CA-16 de contratos).
- **CA-SEG-11.3** · Dado un proyecto simulado en «entrega», cuando se muestra, entonces se rotula «entrega (simulado) · sin aceptación académica».

**Pruebas:** PHPUnit `no_final_acceptance_test` · Behat `@local_syllabus @seg`

---

### HU-SEG-12 · Aceptar académicamente la entrega final del proyecto

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero aceptar académicamente la entrega final de un proyecto cuando se cumplan las validaciones, para cerrar formalmente la virtualización. |
| Prioridad | Posterior |
| Tipo | Funcional |
| RN | RN-SEG-13, RN-SEG-14, RN-SEG-15, RN-SEG-16 |
| Decisiones | D-003, D-004 |
| Depende de | Contrato de estados con Virtualización (QN-SEG-1), HU-SEG-02 |

**Precondiciones:** Virtualización informa una entrega real (fuera del MVP).

**Flujo principal:** 1. Virtualización informa la entrega con validaciones y observaciones. 2. El responsable académico revisa la entrega concreta. 3. Acepta o devuelve.

**Excepciones:** E1 Observaciones bloqueantes abiertas: no se acepta.

**Criterios de aceptación**

- **CA-SEG-12.1** · Dada una entrega real con todas las validaciones cumplidas y sin observaciones bloqueantes, cuando el responsable académico de la unidad propietaria la acepta, entonces la aceptación queda ligada al identificador de esa entrega específica (RN-SEG-13, RN-SEG-15).
- **CA-SEG-12.2** · (negativo de estado) Dada una entrega con una observación bloqueante abierta, cuando el responsable intenta aceptarla, entonces se rechaza (RN-SEG-13).
- **CA-SEG-12.3** · (negativo de permisos) Dados el responsable académico de un programa receptor, el supervisor académico y Recepción CREA, cuando intentan aceptar, entonces se deniega (RN-SEG-14).
- **CA-SEG-12.4** · Dada una entrega aceptada, cuando se consulta el curso de Moodle asociado, entonces su visibilidad para estudiantes no cambia por la aceptación (RN-SEG-16).

**Pruebas:** PHPUnit `final_acceptance_test` (posterior al MVP) · Behat `@local_syllabus @seg`

---

### HU-SEG-13 · Consultar indicadores operativos de solicitudes

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico, Recepción CREA |
| Historia | Como Recepción CREA o responsable académico, quiero consultar indicadores de tiempo de preparación, tiempo de admisibilidad y devoluciones, para mejorar el proceso sin confundir avance con calidad. |
| Prioridad | Podría |
| Tipo | Funcional |
| RN | — (vacío V-17; alcance en QN-SEG-3) |
| Decisiones | D-002, D-027, D-031 |
| Depende de | HU-SOL-09, HU-SOL-10, HU-SOL-12, HU-SEG-02 |

**Precondiciones:** solicitudes con historial.

**Flujo principal:** 1. El usuario abre «Indicadores». 2. Syllabus calcula a partir del historial los indicadores propios; los de cola y producción los toma del proveedor. 3. Filtra por unidad dentro del ámbito.

**Excepciones:** E1 Indicador de cola o producción sin dato del proveedor: «no disponible».

**Criterios de aceptación**

- **CA-SEG-13.1** · Dadas solicitudes con fechas de creación, envío y admisión conocidas *(ficticio)*, cuando se calculan, entonces el tiempo de preparación (creación → primer envío) y el tiempo de admisibilidad (envío → decisión de Recepción CREA) coinciden con los valores esperados en días calendario America/Bogota.
- **CA-SEG-13.2** · Dadas devoluciones con causa de insuficiencia en criterios críticos de la rúbrica (D-027), cuando se calcula la tasa, entonces se informa separada de las demás devoluciones.
- **CA-SEG-13.3** · Dado el proveedor simulado, cuando se muestran espera en cola y tiempo de producción, entonces se rotulan «simulado» o «no disponible» y Syllabus no los calcula por su cuenta (D-031).
- **CA-SEG-13.4** · (negativo de ámbito) Dado el responsable académico de 104, cuando consulta indicadores, entonces solo ve datos de 104; Recepción CREA ve todas las unidades (D-002).

**Pruebas:** PHPUnit `indicators_test` · Behat `@local_syllabus @seg`

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

### QN-SEG-1 · Fuente de los estados simulados y contrato de estados con Virtualización (V-03, P-11)
- **Actor:** administrador técnico; Recepción CREA; equipo de Virtualización.
- **Pregunta:** En el MVP, ¿quién alimenta los estados simulados de los proyectos? ¿Qué contiene el contrato de estados que luego implementará Virtualización?
- **Propuesta recomendada:** un contrato de proveedor de estados (HU-SEG-02) con dos implementaciones: (a) **simulada** en el MVP, alimentada solo por el administrador técnico con una capacidad propia de simulación, desde una pantalla que se activa con un ajuste del plugin (desactivado por defecto en producción), y por un generador de datos de prueba para PHPUnit y Behat; (b) **Virtualización**, por API pública y eventos (D-004). El contrato incluye los estados de contratos §01, «bloqueado por novedad académica» (D-033), porcentaje de 0 a 100, posición de cola (D-031), las fechas de RN-SOL-28, los responsables y el origen del dato. La unidad nunca alimenta estados (RN-SEG-12).
- **RN afectadas:** RN-SEG-04, RN-SEG-06, RN-SEG-12, RN-SEG-18, RN-SEG-19; D-003, D-004, D-033.
- **Impacto:** HU-SEG-02, HU-SEG-07, HU-SEG-11; ADR de integración y contrato con Virtualización (fase 3).
- **Criterio de cierre:** decisión registrada sobre el actor de la simulación y ADR del contrato aprobado en la Puerta 3.

### QN-SEG-2 · Texto de la RN nueva de seguimiento por el programa receptor (pendiente de D-012) — cerrada por D-065 (RN-SEG-24)
- **Actor:** responsable académico del programa receptor; supervisor académico del programa receptor.
- **Pregunta:** ¿Se aprueba este texto como RN nueva del bloque SEG?
- **Propuesta recomendada (texto de la RN):** «El responsable académico y el supervisor académico de un programa receptor consultan en lectura, para cada asignatura común incorporada en sus planes de estudio, la unidad propietaria, el estado del proyecto de virtualización, su porcentaje de avance y, si existe, el bloqueo por novedad académica, tal como los informa Virtualización (simulados en el MVP y rotulados así). No acceden a borradores, insumos, observaciones ni al paquete académico de la unidad propietaria, ni ejecutan acciones sobre la asignatura, su solicitud o su proyecto.»
- **RN afectadas:** RN-SEG-01, RN-SEG-19; D-012.
- **Impacto:** HU-SEG-04, HU-SEG-07 (CA-SEG-07.2), HU-SEG-09; catálogo SEG (RN nueva).
- **Criterio de cierre:** RN nueva incorporada al catálogo depurado con ID asignado.

### QN-SEG-3 · Alcance de los indicadores operativos del maestro §02 (V-17)
- **Actor:** Recepción CREA; responsable académico; gestor curricular.
- **Pregunta:** ¿Qué indicadores calcula Syllabus en el MVP y quién los consulta?
- **Propuesta recomendada:** Syllabus calcula los que dependen de sus datos: tiempo de preparación, tiempo de revisión de admisibilidad y tasa de devoluciones (separando las de insuficiencia por criterio crítico, D-027). Espera en cola, tiempo de producción, incidencias de complementación y porcentaje aceptado sin reproceso los calcula Virtualización (D-031, D-033) y Syllabus solo los muestra. Prioridad «Podría» (HU-SEG-13). Los consultan Recepción CREA (todas las unidades) y el responsable y el supervisor académicos (su unidad).
- **RN afectadas:** ninguna existente; RN nueva si se aprueba.
- **Impacto:** HU-SEG-13; eventos y API con Virtualización.
- **Criterio de cierre:** decisión registrada sobre el alcance y la prioridad.

### QN-SEG-4 · Quién registra la adopción explícita de un paquete actualizado en el MVP (RN-SEG-21, RN-SOL-20) — cerrada por D-065: la registra Virtualización por la API (simulada en el MVP); la propuesta escrita queda sustituida
- **Actor:** Recepción CREA; responsable académico; administrador técnico.
- **Pregunta:** Sin Virtualización, ¿quién registra en el MVP la adopción explícita que crea una nueva versión del paquete y levanta el bloqueo simulado?
- **Propuesta recomendada:** Recepción CREA, con una capacidad propia de adopción, a petición documentada de la unidad propietaria. Cuando exista Virtualización, la adopción entrará por la API pública. El responsable académico propone la adopción, pero no la registra, porque el proyecto pertenece a CREA.
- **RN afectadas:** RN-SEG-21, RN-SOL-20; D-033.
- **Impacto:** HU-SEG-07, HU-SEG-08.
- **Criterio de cierre:** decisión registrada.

### QN-SEG-5 · Ciclo de vida y destinatario de las observaciones de seguimiento (RN-SEG-11) — cerrada por D-065: dos estados, abierta y atendida; la propuesta escrita queda sustituida
- **Actor:** responsable académico; Recepción CREA.
- **Pregunta:** ¿Qué estados tiene una observación y quién registra su respuesta o atención?
- **Propuesta recomendada:** estados abierta → atendida → cerrada. Recepción CREA (o, más adelante, Virtualización por API) registra la respuesta y pasa la observación a «atendida»; el responsable académico la cierra o la reabre con comentario.
- **RN afectadas:** RN-SEG-10, RN-SEG-11.
- **Impacto:** HU-SEG-06 (CA-SEG-06.2 se concreta).
- **Criterio de cierre:** decisión registrada.

## Alertas normativas

> ALERTA NORMATIVA: **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019** y **Decreto 0529 de 2024** (modalidad autorizada del programa), **por verificar**. HU-SEG-09 muestra por plan de estudios qué cursos están virtualizados (D-022) y HU-SEG-04 muestra su avance. Si un programa con modalidad autorizada solo presencial acumula muchas asignaturas con contexto virtual, la vista podría evidenciar una oferta distinta de la autorizada. Falta verificar si la normativa fija algún umbral. **Decisión requerida:** decidir, junto con la revisión de D-030, si la vista por plan debe mostrar un resumen de créditos con contexto virtual frente a la modalidad autorizada. Syllabus no certifica modalidad.

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-SEG-01 | vigente | HU-SEG-01, HU-SEG-04, HU-SEG-09 | CA-SEG-01.1, CA-SEG-04.1, CA-SEG-09.1 |
| RN-SEG-02 | fusionada con RN-SOL-17 | → RN-SOL-17 (HU-SOL-10) | → CA-SOL-10.5, CA-SOL-10.6 |
| RN-SEG-03 | vigente | HU-SEG-01, HU-SEG-10 | CA-SEG-01.4, CA-SEG-10.1 |
| RN-SEG-04 | ajustada por D-003, D-066 | HU-SEG-01, HU-SEG-02 | CA-SEG-01.2, CA-SEG-01.9, CA-SEG-02.1, CA-SEG-02.3 |
| RN-SEG-05 | fusionada con RN-SEG-04 | → RN-SEG-04 | → RN-SEG-04 |
| RN-SEG-06 | vigente | HU-SEG-01, HU-SEG-02 | CA-SEG-01.3, CA-SEG-02.1 |
| RN-SEG-07 | vigente | HU-SEG-01, HU-SEG-05 | CA-SEG-01.3, CA-SEG-05.1 |
| RN-SEG-08 | vigente | HU-SEG-05 | CA-SEG-05.1, CA-SEG-05.2, CA-SEG-05.4 |
| RN-SEG-09 | vigente | HU-SEG-05 | CA-SEG-05.3 |
| RN-SEG-10 | vigente | HU-SEG-01, HU-SEG-06 | CA-SEG-01.6, CA-SEG-06.1, CA-SEG-06.3, CA-SEG-06.4 |
| RN-SEG-11 | ajustada por D-065 | HU-SEG-06 | CA-SEG-06.1, CA-SEG-06.2, CA-SEG-06.6, CA-SEG-06.7 |
| RN-SEG-12 | vigente | HU-SEG-02, HU-SEG-03 | CA-SEG-02.4, CA-SEG-03.3 |
| RN-SEG-13 | ajustada por D-003 | HU-SEG-11, HU-SEG-12 | CA-SEG-11.1, CA-SEG-12.1, CA-SEG-12.2 |
| RN-SEG-14 | ajustada por D-003 | HU-SEG-11, HU-SEG-12 | CA-SEG-11.1, CA-SEG-12.3 |
| RN-SEG-15 | ajustada por D-003 | HU-SEG-11, HU-SEG-12 | CA-SEG-11.1, CA-SEG-12.1 |
| RN-SEG-16 | vigente | HU-SEG-11, HU-SEG-12 | CA-SEG-11.2, CA-SEG-12.4 |
| RN-SEG-17 | vigente | HU-SEG-10 | CA-SEG-10.1, CA-SEG-10.6 |
| RN-SEG-18 | ajustada por D-003 | HU-SEG-03 | CA-SEG-03.1, CA-SEG-03.2, CA-SEG-03.3 |
| RN-SEG-19 | vigente | HU-SEG-01, HU-SEG-04 | CA-SEG-01.3, CA-SEG-01.5, CA-SEG-04.3 |
| RN-SEG-20 | ajustada por D-033 | HU-SEG-07 | CA-SEG-07.1, CA-SEG-07.5, CA-SEG-07.8, CA-SEG-07.9 |
| RN-SEG-21 | ajustada por D-065 | HU-SEG-07, HU-SEG-08 | CA-SEG-07.3, CA-SEG-07.4, CA-SEG-08.1, CA-SEG-08.5 |
| RN-SEG-22 | vigente | HU-SEG-07 | CA-SEG-07.6 |
| RN-SEG-23 | vigente | HU-SEG-10 | CA-SEG-10.2, CA-SEG-10.5 |
| RN-SEG-25 | nueva por D-054 | HU-SEG-02 | CA-SEG-02.7, CA-SEG-02.8 |
