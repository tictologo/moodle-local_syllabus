# Historias · HU-APR · Aprobaciones

Alcance: aprobación explícita del responsable académico sobre el contenido exacto presentado, bandeja, devolución, retiro (D-034), acta del comité curricular (D-016; planes como *D-016 ampliada por Q-32*), aprobación con advertencias (D-025), aprobación agrupada, cola en vacancia (D-017) y suplencia (D-015), concurrencia y trazabilidad íntegra (D-038).

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-APR-01 | Consultar la bandeja de aprobaciones pendientes | Responsable académico | Debe |
| HU-APR-02 | Remitir un registro a revisión y protegerlo | Colaborador de cartas · colaborador de insumos · responsable académico | Debe |
| HU-APR-03 | Aprobar un registro sobre su contenido exacto | Responsable académico | Debe |
| HU-APR-04 | Registrar el acta del comité curricular y la clasificación del cambio al aprobar | Responsable académico | Debe |
| HU-APR-05 | Aprobar con advertencias con acuse explícito y alerta trazable | Responsable académico | Debe |
| HU-APR-06 | Devolver un registro con observaciones | Responsable académico | Debe |
| HU-APR-07 | Retirar un registro pendiente de revisión | Autor con asignación vigente · responsable académico | Debe |
| HU-APR-08 | Aprobar varios registros identificados en una sola operación | Responsable académico | Debería |
| HU-APR-09 | Mantener en cola aprobaciones y envíos sin responsable académico vigente | Sistema | Debe |
| HU-APR-10 | Impedir decisiones concurrentes o sobre contenido modificado | Sistema (técnica) | Debe |
| HU-APR-11 | Conservar íntegro el historial de decisiones | Sistema (seguridad) | Debe |
| HU-APR-12 | Notificar los eventos de aprobación | Sistema (integración Messaging) | Debe |

Datos de ejemplo *(ficticio)*: programa Administración de Empresas (unidad 101), departamento de Ciencias Básicas (unidad 104), Matemáticas básicas 10401, Gestión de proyectos 10106. Laura Gómez, responsable académico de 101; Andrés Ruiz, responsable académico de 104; Carlos Peña, colaborador *(todos ficticios)*. Fechas en America/Bogota (D-036). La autoridad del decisor se evalúa con el servicio de permiso efectivo de HU-EQU-08 en el instante exacto de la decisión (RN-EQU-22).

---

### HU-APR-01 · Consultar la bandeja de aprobaciones pendientes

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero una bandeja centralizada con todo lo pendiente de aprobación en mi unidad, para decidir sin buscar registro por registro. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-APR-01, RN-APR-02, RN-APR-08 |
| Decisiones | D-015, D-017 |
| Depende de | HU-EQU-01, HU-EQU-08, HU-APR-02 |

**Precondiciones:** asignación activa de responsable académico o de suplente en la unidad.

**Flujo principal:** 1. El responsable abre la bandeja. 2. Ve los registros pendientes de todos los componentes (planes, cartas, entregas, solicitudes y demás que requieran aprobación) de su unidad propietaria, con tipo, asignatura, revisión, autor, fecha de remisión y advertencias vigentes. 3. Filtra por componente y ordena por fecha de remisión.

**Excepciones:** E1 registro de una asignatura común incorporada en un plan de 101: aparece solo en la bandeja de 104 (D-001, D-012).

**Criterios de aceptación**

- **CA-APR-01.1** · Dado una carta de 10106, una entrega de 10106 y un plan de 101 en estado pendiente, cuando Laura Gómez abre la bandeja, entonces ve los tres con tipo, revisión, autor, fecha de remisión y número de advertencias (RN-APR-01, RN-APR-08).
- **CA-APR-01.2** · Dado una carta pendiente de 10401 (propietaria 104), cuando Laura Gómez abre su bandeja, entonces no aparece; aparece en la de Andrés Ruiz (RN-APR-02).
- **CA-APR-01.3** · Dado una suplencia activa de Andrés Ruiz en 101, cuando abre la bandeja, entonces ve los pendientes de 101 identificados "en calidad de suplente", y Laura Gómez ve su bandeja sin acciones de decisión (D-015).
- **CA-APR-01.4** · (negativo de permisos) Dado un supervisor académico o un colaborador, cuando solicita la bandeja por URL o servicio, entonces se deniega.
- **CA-APR-01.5** · Dado la bandeja con registros pendientes, cuando se muestra, entonces «Revisar» y «Retirar» aparecen como iconos con color según la guía de diseño y un nombre accesible (tooltip y aria-label); no hay leyenda de convenciones en la parte superior y ninguna acción se distingue solo por color (D-059).

**Pruebas:** PHPUnit `local_syllabus\approval\inbox` · Behat `@local_syllabus @apr`

---

### HU-APR-02 · Remitir un registro a revisión y protegerlo

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas · colaborador de insumos · responsable académico |
| Historia | Como autor, quiero remitir explícitamente un registro a revisión, para que el responsable académico decida sobre un contenido fijo que nadie puede cambiar mientras está pendiente. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-APR-04, RN-APR-09, RN-APR-10 |
| Decisiones | — |
| Depende de | HU-EQU-08 |

**Precondiciones:** registro en borrador; autor con asignación vigente del componente.

**Flujo principal:** 1. El autor elige "Remitir a revisión". 2. El servidor calcula y guarda la huella del contenido presentado (ADR-20) y pasa el registro a pendiente. 3. El registro aparece en la bandeja (HU-APR-01).

**Excepciones:** E1 registro ya pendiente: rechazo.

**Criterios de aceptación**

- **CA-APR-02.1** · Dado una carta en borrador de 10106, cuando Carlos Peña la guarda, la marca como finalizada o completa todos sus apartados, entonces sigue en borrador y no figura como aprobada (RN-APR-04).
- **CA-APR-02.2** · Dado esa carta, cuando Carlos Peña la remite, entonces pasa a pendiente con huella de contenido, autor y fecha de remisión registrados (RN-APR-09).
- **CA-APR-02.3** · (negativo de estado) Dado una carta o entrega pendiente, cuando el autor, el responsable académico o cualquier otro usuario intenta modificar su contenido o sus archivos por formulario, servicio o carga de archivos, entonces el servidor rechaza la operación y la huella no cambia (RN-APR-10).
- **CA-APR-02.4** · (negativo de permisos) Dado Carlos Peña con asignación vencida, cuando intenta remitir un borrador, entonces se deniega.

**Pruebas:** PHPUnit `local_syllabus\approval\submission_service` · Behat `@local_syllabus @apr`

---

### HU-APR-03 · Aprobar un registro sobre su contenido exacto

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero aprobar de forma explícita el contenido exacto que se me presentó, para que la aprobación tenga valor de decisión académica sobre una revisión identificada. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-APR-02, RN-APR-03, RN-APR-09, RN-APR-11, RN-APR-15, RN-APR-20, RN-APR-21, RN-APR-24 |
| Decisiones | D-015, D-021, D-027 |
| Depende de | HU-APR-01, HU-APR-02, HU-EQU-08 |

**Precondiciones:** registro pendiente de la unidad propietaria; decisor con asignación activa de responsable académico o suplente.

**Flujo principal:** 1. El responsable abre el registro desde la bandeja. 2. Ve el contenido presentado, los resultados de la revisión estructural (en cartas: dedicación, cobertura de objetivos por estrategias, relaciones y bibliografía asociada; sin ponderaciones) y los bloqueos o advertencias. 3. Elige "Aprobar" y confirma. 4. El servidor verifica autoridad en ese instante y que la huella coincide, y registra la decisión.

**Excepciones:** E1 bloqueo estructural (p. ej., inconsistencia de 48 horas por crédito, D-021; rúbrica de una entrega sin Suficiente en los cinco criterios, D-027): no se puede aprobar. E2 advertencias vigentes: HU-APR-05. E3 autoaprobación: confirmación adicional.

**Criterios de aceptación**

- **CA-APR-03.1** · Dado una carta pendiente de 10106 sin bloqueos ni advertencias, cuando Laura Gómez aprueba y confirma, entonces la decisión registra autor, fecha y hora, resultado "aprobada", observaciones, registro y revisión exactos, y la huella aprobada es igual a la remitida (RN-APR-09, RN-APR-15).
- **CA-APR-03.2** · Dado una carta pendiente elaborada por la propia Laura Gómez, cuando elige aprobar, entonces el sistema exige una confirmación explícita de autoaprobación y la decisión queda marcada como autoaprobación en el historial (RN-APR-03).
- **CA-APR-03.3** · Dado una carta cuyo panel muestra revisión técnica favorable, indicadores de cumplimiento al 100 % y una sugerencia automática, cuando nadie ejecuta "Aprobar", entonces el registro sigue pendiente (RN-APR-20).
- **CA-APR-03.4** · Dado una carta con dedicación que incumple la regla de 48 horas por crédito, cuando Laura Gómez intenta aprobar, entonces el servidor lo impide e indica el bloqueo; la revisión estructural no evalúa ponderaciones (RN-APR-21, D-021).
- **CA-APR-03.5** · Dado una solicitud admitida por Recepción CREA, cuando se consulta la carta o entrega que la respalda, entonces su estado de aprobación académica es independiente y la admisibilidad no la marca como aprobada (RN-APR-24).
- **CA-APR-03.6** · (negativo de permisos) Dado Andrés Ruiz (responsable de 104, sin suplencia en 101), Carlos Peña (colaborador) o el gestor curricular, cuando invocan aprobar la carta de 10106, entonces el servidor deniega la operación (RN-APR-02).
- **CA-APR-03.7** · (negativo de estado) Dado una carta en borrador o ya vigente, cuando Laura Gómez invoca aprobar, entonces se rechaza: solo se aprueba lo pendiente.
- **CA-APR-03.8** · (negativo de permisos) Dado que la asignación de Laura Gómez vence a las 2027-05-31 23:59:59 con la pantalla de aprobación abierta, cuando confirma a las 2027-06-01 00:00:01, entonces se deniega (RN-EQU-22).

**Pruebas:** PHPUnit `local_syllabus\approval\approval_service` · Behat `@local_syllabus @apr`

---

### HU-APR-04 · Registrar el acta del comité curricular y la clasificación del cambio al aprobar

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero registrar la aprobación de una carta (o de un plan) adjuntando en PDF el acta del comité curricular y la clasificación del cambio, para que nada entre en vigencia sin decisión colectiva respaldada. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-APR-02, RN-APR-15, RN-APR-22 |
| Decisiones | D-016 (ampliada por Q-32) |
| Depende de | HU-APR-03, HU-CAR (versionamiento), HU-PLA (aprobación del plan) |

**Precondiciones:** registro pendiente; para cartas, la clasificación (corrección formal o cambio sustantivo) ya está determinada según RN-CAR-53.

**Flujo principal:** 1. Al aprobar una carta nueva, una nueva versión curricular o una corrección formal, el sistema exige adjuntar el acta en PDF. 2. *D-016 ampliada por Q-32:* lo mismo para un plan de estudios nuevo o un cambio de su estructura. 3. El servidor valida que el archivo sea PDF, lo almacena con File API como evidencia y no revisa su contenido. 4. Se registra la decisión con la clasificación y la revisión exacta.

**Excepciones:** E1 sin acta: no se aprueba. E2 archivo no PDF: rechazo.

**Criterios de aceptación**

- **CA-APR-04.1** · Dado la carta 10106B r1 pendiente como corrección formal, cuando Laura Gómez aprueba adjuntando el acta en PDF, entonces queda vigente 10106B r2, la letra no cambia y la decisión registra clasificación "corrección formal", revisión exacta y referencia al acta (RN-APR-22, D-016).
- **CA-APR-04.2** · Dado una revisión clasificada como cambio sustantivo de 10106B, cuando se aprueba con acta, entonces queda vigente 10106C y la anterior pasa a histórica (RN-APR-22).
- **CA-APR-04.3** · (negativo de estado) Dado una carta nueva, una nueva versión curricular o una corrección formal pendiente, cuando el responsable intenta aprobar sin acta, entonces el servidor lo rechaza y la carta sigue pendiente (D-016).
- **CA-APR-04.4** · (negativo de estado) Dado un archivo .docx o un PDF con extensión cambiada cuyo tipo MIME no es PDF, cuando se adjunta como acta, entonces se rechaza.
- **CA-APR-04.5** · *D-016 ampliada por Q-32:* dado un plan de estudios nuevo de 101 pendiente, cuando Laura Gómez intenta aprobarlo sin el PDF del acta o acto, entonces se rechaza; con el PDF, se aprueba y el archivo queda como evidencia.
- **CA-APR-04.6** · Dado una carta aprobada con acta, cuando cualquier usuario con lectura del registro consulta el historial, entonces puede descargar el acta y nadie, incluido el administrador técnico, puede reemplazarla ni borrarla desde Syllabus (D-016, D-038).

**Pruebas:** PHPUnit `local_syllabus\approval\approval_service`, `local_syllabus\approval\evidence_file` · Behat `@local_syllabus @apr`

---

### HU-APR-05 · Aprobar con advertencias con acuse explícito y alerta trazable

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero aprobar pese a advertencias marcando cada una como revisada, para asumir explícitamente la responsabilidad y dejar constancia ante la decanatura. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-APR-15, RN-APR-21 |
| Decisiones | D-025, D-029 |
| Depende de | HU-APR-03, HU-APR-12 |

**Precondiciones:** registro pendiente con advertencias vigentes y sin bloqueos.

**Flujo principal:** 1. El sistema lista las advertencias vigentes del registro. 2. El responsable marca cada una como revisada. 3. Confirma. 4. Se registra la lista de advertencias, el acuse de cada una, quién y cuándo. 5. Se genera una alerta trazable a la decanatura y al responsable académico del programa (dónde se consulta: QN-APR-1).

**Excepciones:** E1 una advertencia sin marcar: no se habilita la aprobación. E2 advertencias que cambian entre la carga y la confirmación: HU-APR-10.

**Criterios de aceptación**

- **CA-APR-05.1** · Dado una entrega de 10106 con dos advertencias (recursos "pendiente de verificar", D-029, y una bibliografía sin año *(ficticio)*), cuando Laura Gómez marca solo una, entonces el servidor rechaza la aprobación (D-025).
- **CA-APR-05.2** · Dado las dos marcadas, cuando confirma, entonces la decisión registra el texto de cada advertencia, el acuse de cada una, el usuario y la fecha y hora, con resultado "aprobada con advertencias" (RN-APR-15, D-025).
- **CA-APR-05.3** · Dado esa aprobación, cuando se completa, entonces se crea una alerta con referencia a la decisión, dirigida a la decanatura de la unidad y al responsable académico del programa, y queda en el historial del registro (D-025).
- **CA-APR-05.4** · (negativo de estado) Dado un registro con un bloqueo además de advertencias, cuando se marcan todas las advertencias, entonces sigue sin poder aprobarse (RN-APR-21).
- **CA-APR-05.5** · (negativo de permisos) Dado un usuario sin autoridad de aprobación, cuando envía al servicio los acuses de las advertencias, entonces se deniega y no se registra ningún acuse.

**Pruebas:** PHPUnit `local_syllabus\approval\warning_acknowledgement` · Behat `@local_syllabus @apr`

---

### HU-APR-06 · Devolver un registro con observaciones

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero devolver un registro con observaciones obligatorias, para que el autor entienda qué debe ajustar. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-APR-11, RN-APR-12, RN-APR-13, RN-APR-15 |
| Decisiones | D-027 |
| Depende de | HU-APR-01 |

**Precondiciones:** registro pendiente; decisor con autoridad vigente.

**Flujo principal:** 1. El responsable elige "Devolver". 2. Escribe observaciones (y, en entregas, la valoración de la rúbrica y las temáticas afectadas, D-027). 3. Confirma; el registro vuelve a borrador y se notifica al autor.

**Excepciones:** E1 observaciones vacías: rechazo.

**Criterios de aceptación**

- **CA-APR-06.1** · Dado una carta pendiente de 10106, cuando Laura Gómez devuelve con la observación "Reformular el objetivo 2" *(ficticio)*, entonces la carta vuelve a borrador, la decisión registra resultado "devuelta", autor, fecha, observaciones y revisión, y Carlos Peña la puede editar si su asignación está vigente (RN-APR-12, RN-APR-13).
- **CA-APR-06.2** · (negativo de estado) Dado el formulario de devolución con observaciones vacías o solo espacios, cuando confirma, entonces el servidor rechaza la devolución (RN-APR-12).
- **CA-APR-06.3** · (negativo de permisos) Dado un supervisor académico o un revisor disciplinar, cuando invoca devolver, entonces se deniega (RN-APR-11).
- **CA-APR-06.4** · (negativo de estado) Dado un registro ya vigente o en borrador, cuando se invoca devolver, entonces se rechaza.

**Pruebas:** PHPUnit `local_syllabus\approval\approval_service` · Behat `@local_syllabus @apr`

---

### HU-APR-07 · Retirar un registro pendiente de revisión

| Campo | Valor |
| --- | --- |
| Actor | Autor con asignación vigente · responsable académico |
| Historia | Como autor o responsable académico, quiero retirar con motivo un registro que está pendiente, para corregirlo antes de que se decida. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-APR-14 |
| Decisiones | D-034 |
| Depende de | HU-APR-02 |

**Precondiciones:** registro en estado pendiente.

**Flujo principal:** 1. El autor (con asignación vigente) o el responsable elige "Retirar de revisión". 2. Escribe el motivo. 3. Confirma; el registro vuelve a borrador y se registra en el historial.

**Excepciones:** E1 registro aprobado o vigente: no se retira; se modifica con una nueva revisión.

**Criterios de aceptación**

- **CA-APR-07.1** · Dado una entrega pendiente remitida por Carlos Peña con asignación vigente, cuando la retira con motivo "Falta un recurso" *(ficticio)*, entonces vuelve a borrador, sale de la bandeja y el historial registra actor, fecha, motivo y revisión (D-034).
- **CA-APR-07.2** · Dado la misma entrega, cuando Laura Gómez (responsable) la retira con motivo, entonces vuelve a borrador.
- **CA-APR-07.3** · (negativo de permisos) Dado Carlos Peña con asignación vencida, cuando intenta retirar su entrega pendiente, entonces se deniega (RN-APR-14).
- **CA-APR-07.4** · (negativo de permisos) Dado otro colaborador de la misma asignatura que no es el autor, cuando intenta retirarla, entonces se deniega (D-034).
- **CA-APR-07.5** · (negativo de estado) Dado una entrega aprobada, cuando el autor o el responsable intenta retirarla, entonces se rechaza y la aprobación no se reabre (RN-APR-14).
- **CA-APR-07.6** · (negativo de estado) Dado el formulario de retiro sin motivo, cuando se confirma, entonces se rechaza (D-034).

**Pruebas:** PHPUnit `local_syllabus\approval\withdrawal_service` · Behat `@local_syllabus @apr`

---

### HU-APR-08 · Aprobar varios registros identificados en una sola operación

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero aprobar varios registros en una sola operación viendo cada uno, para agilizar decisiones repetitivas sin perder la identificación de lo aprobado. |
| Prioridad | Debería |
| Tipo | Funcional |
| RN | RN-APR-17, RN-APR-26, RN-APR-09, RN-APR-15 |
| Decisiones | D-016, D-025, D-059 |
| Depende de | HU-APR-03, HU-APR-04, HU-APR-05 |

**Precondiciones:** dos o más registros pendientes de la misma unidad.

**Flujo principal:** 1. En la bandeja, el responsable selecciona varios registros. 2. El sistema muestra una lista con cada registro (tipo, asignatura, revisión, autor, advertencias, acta exigida) y enlace a su contenido. 3. El responsable confirma. 4. Se registra una decisión individual por registro, enlazada a la operación agrupada.

**Excepciones:** E1 registro con bloqueo: se excluye y se informa. E2 registro con advertencias o que exige acta: se excluye del lote y se decide uno por uno (D-059, RN-APR-26).

**Criterios de aceptación**

- **CA-APR-08.1** · Dado tres participaciones pendientes del plan de 101 sin advertencias, cuando Laura Gómez las aprueba en grupo, entonces existen tres decisiones individuales, cada una con su registro, revisión y huella, y una referencia común a la operación agrupada (RN-APR-17).
- **CA-APR-08.2** · Dado que la pantalla de confirmación no lista un registro seleccionado, cuando se confirma, entonces ese registro no se aprueba: solo se aprueban los registros enumerados y visibles (RN-APR-17).
- **CA-APR-08.3** · Dado un lote donde un registro cambió de huella o fue retirado entre la selección y la confirmación, cuando se confirma, entonces ese registro se rechaza con motivo y los demás se aprueban; el resultado detalla cada uno (RN-APR-09).
- **CA-APR-08.4** · (negativo de permisos) Dado un lote que incluye un registro de la unidad 104, cuando Laura Gómez confirma, entonces ese registro se deniega y no se aprueba.
- **CA-APR-08.5** · Dado una selección que incluye una carta con advertencias y una participación sin ellas, cuando se confirma el lote, entonces la carta con advertencias se excluye y se informa que se decide individualmente, y la participación se aprueba (RN-APR-26).
- **CA-APR-08.6** · Dado una carta que exige acta del comité curricular, cuando se intenta aprobar en lote, entonces se excluye del lote y su aprobación individual exige el acta en PDF (D-016, RN-APR-26).
- **CA-APR-08.7** · Dado un lote con registros excluidos, cuando termina, entonces el resultado lista cada registro aprobado y cada excluido con su motivo, sin dejar ninguno en estado intermedio.

**Pruebas:** PHPUnit `local_syllabus\approval\bulk_approval` · Behat `@local_syllabus @apr`

---

### HU-APR-09 · Mantener en cola aprobaciones y envíos sin responsable académico vigente

| Campo | Valor |
| --- | --- |
| Actor | Sistema |
| Historia | Como institución, quiero que sin responsable académico vigente no se apruebe ni envíe nada en la unidad, pero que lo pendiente se conserve en cola, para no perder trabajo ni crear decisiones sin autoridad. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-APR-07, RN-APR-16 |
| Decisiones | D-015, D-017 |
| Depende de | HU-EQU-09, HU-EQU-10 |

**Precondiciones:** unidad sin asignación activa de responsable académico ni de suplente.

**Flujo principal:** 1. Los registros remitidos quedan pendientes en cola. 2. Las solicitudes listas para envío quedan en espera de envío. 3. Cuando el gestor curricular registra un responsable o suplente, la cola aparece en su bandeja y decide registro por registro.

**Excepciones:** E1 nada se aprueba ni se envía de forma automática al asignarse la nueva autoridad (QN-APR-2).

**Criterios de aceptación**

- **CA-APR-09.1** · Dado la unidad 101 en vacancia desde el 2027-06-01 00:00:00, cuando cualquier usuario invoca aprobar un registro o enviar una solicitud de 101, entonces el servidor lo rechaza indicando "sin responsable académico vigente" y el registro sigue pendiente (D-017).
- **CA-APR-09.2** · Dado esa vacancia, cuando un colaborador con asignación vigente remite una carta, entonces queda pendiente y en la cola (D-017).
- **CA-APR-09.3** · Dado que el gestor curricular registra a la decana *(ficticio)* como responsable de 101 el 2027-06-10, cuando ella abre la bandeja, entonces ve todos los pendientes acumulados por fecha de remisión y ninguno figura como aprobado ni enviado.
- **CA-APR-09.4** · Dado decisiones tomadas por Laura Gómez antes de la vacancia, cuando la nueva responsable consulta el historial, entonces siguen intactas con su autor original (RN-APR-07, RN-APR-16).
- **CA-APR-09.5** · Dado una suplencia activa, cuando el suplente aprueba, entonces la decisión figura "en calidad de suplente" y el principal no puede aprobar (D-015, RN-APR-07).

**Pruebas:** PHPUnit `local_syllabus\approval\approval_service` (reloj simulado) · Behat `@local_syllabus @apr`

---

### HU-APR-10 · Impedir decisiones concurrentes o sobre contenido modificado

| Campo | Valor |
| --- | --- |
| Actor | Sistema |
| Historia | Como sistema, quiero ejecutar aprobaciones, devoluciones y retiros como operaciones atómicas con control de concurrencia, para que nunca existan decisiones contradictorias ni dos revisiones vigentes. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-APR-09, RN-APR-19 |
| Decisiones | D-015 |
| Depende de | HU-APR-03, HU-APR-06, HU-APR-07 |

**Precondiciones:** cada decisión envía la huella y la versión del registro que el decisor vio.

**Flujo principal:** 1. El servidor abre una transacción y bloquea el registro. 2. Comprueba estado pendiente, huella y versión. 3. Registra la decisión y la transición; si algo no coincide, revierte.

**Excepciones:** E1 conflicto: se informa al decisor y se le pide recargar.

**Criterios de aceptación**

- **CA-APR-10.1** · Dado dos solicitudes simultáneas sobre la misma revisión pendiente (aprobar desde dos sesiones, o aprobar y devolver), cuando se procesan, entonces exactamente una se acepta, la otra recibe conflicto y existe una sola decisión (RN-APR-19, escenario CA-18).
- **CA-APR-10.2** · Dado dos aprobaciones concurrentes de revisiones distintas de 10106, cuando ambas terminan, entonces solo hay una revisión vigente de 10106 (escenario CA-18).
- **CA-APR-10.3** · Dado que Laura Gómez cargó la revisión r1 y, antes de confirmar, el autor la retiró, editó y volvió a remitir (nueva huella), cuando Laura Gómez confirma con la huella antigua, entonces el servidor rechaza la aprobación (RN-APR-09).
- **CA-APR-10.4** · Dado un retiro y una aprobación simultáneos, cuando se procesan, entonces solo uno tiene efecto y el estado final es coherente con él.
- **CA-APR-10.5** · Dado una advertencia nueva que aparece entre la carga y la confirmación, cuando el responsable confirma con los acuses anteriores, entonces se rechaza y se pide revisar la lista actualizada (D-025).

**Pruebas:** PHPUnit `local_syllabus\approval\approval_service` (pruebas de concurrencia con transacciones y versión) · Behat `@local_syllabus @apr`

---

### HU-APR-11 · Conservar íntegro el historial de decisiones

| Campo | Valor |
| --- | --- |
| Actor | Sistema |
| Historia | Como institución, quiero que cada decisión de aprobación, devolución o retiro se conserve íntegra con su autoría, para responder a reclamaciones o auditorías. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-APR-15, RN-APR-16 |
| Decisiones | D-038, D-016 |
| Depende de | HU-APR-03, HU-GEN (Privacy API) |

**Precondiciones:** decisiones registradas.

**Flujo principal:** 1. Las decisiones se guardan en un registro de solo inserción. 2. El proveedor de privacidad las exporta y no las borra ni seudonimiza (D-038).

**Excepciones:** E1 solicitud de borrado de datos personales: se borran solo datos que no son evidencia.

**Criterios de aceptación**

- **CA-APR-11.1** · Dado una carta aprobada en r1 y luego una nueva revisión r2 aprobada, cuando se consulta el historial, entonces ambas decisiones existen sin cambios en autor, fecha, resultado, observaciones, revisión y acta (RN-APR-16).
- **CA-APR-11.2** · Dado una solicitud de borrado del proveedor de privacidad para Laura Gómez, cuando se ejecuta, entonces sus decisiones, acuses y actas se conservan con su nombre, y sus preferencias y notificaciones se borran (D-038).
- **CA-APR-11.3** · Dado la exportación de datos de Laura Gómez, cuando se genera, entonces incluye sus decisiones de aprobación (D-038).
- **CA-APR-11.4** · Revisión explícita: ningún servicio, formulario ni tarea del plugin expone actualización o borrado de filas de decisiones; la revisión de código lo constata (RN-APR-16).

**Pruebas:** PHPUnit `local_syllabus\privacy\provider_test`, `local_syllabus\approval\decision_log` · Behat `@local_syllabus @apr`

---

### HU-APR-12 · Notificar los eventos de aprobación

| Campo | Valor |
| --- | --- |
| Actor | Sistema |
| Historia | Como integrante del equipo académico, quiero ser notificado de las remisiones, aprobaciones, devoluciones, retiros y alertas que requieren mi atención, para actuar a tiempo. |
| Prioridad | Debe |
| Tipo | Integración |
| RN | RN-APR-18 |
| Decisiones | D-025, D-017 |
| Depende de | HU-GEN (catálogo de notificaciones, V-07) |

**Precondiciones:** proveedores de mensajes del plugin declarados.

**Flujo principal:** 1. Cada evento de Syllabus (remitido, aprobado, aprobado con advertencias, devuelto, retirado) dispara un evento de Moodle y una notificación a sus destinatarios.

**Excepciones:** E1 destinatario sin asignación vigente: no se le envía.

**Criterios de aceptación**

- **CA-APR-12.1** · Dado una carta remitida por Carlos Peña, cuando se remite, entonces Laura Gómez (o el suplente activo) recibe una notificación; cuando se aprueba o devuelve, Carlos Peña recibe la notificación con el resultado y, si se devuelve, las observaciones (RN-APR-18).
- **CA-APR-12.2** · Dado una aprobación con advertencias, cuando se completa, entonces se notifica a la decanatura y al responsable académico del programa (D-025, destinatarios concretos según QN-APR-1).
- **CA-APR-12.3** · Dado un retiro hecho por el responsable académico, cuando se completa, entonces el autor recibe la notificación con el motivo.
- **CA-APR-12.4** · Dado cada evento anterior, cuando ocurre, entonces se registra el evento de Moodle correspondiente con el identificador del registro y la revisión (consumible por Virtualización, D-004).

**Pruebas:** PHPUnit `local_syllabus\event\*`, `local_syllabus\notification\approval_notifier` (sink de mensajes) · Behat `@local_syllabus @apr`

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

- **QN-APR-1 · Dónde se consulta la alerta de aprobación con advertencias y quién la recibe (pendiente de D-025).** Actor: decanatura; responsable académico; gestor curricular. Propuesta: (a) notificación por Messaging API; (b) un apartado "Alertas de aprobación" en la vista de la unidad, con lista filtrable por fecha y componente, enlazada a la decisión; (c) la decanatura accede mediante una asignación de lectura de alertas por unidad que registra el gestor curricular (la decanatura no es hoy un rol con asignación en Syllabus); (d) "responsable académico del programa": el de la unidad propietaria y, si el registro es de una asignatura común de un departamento, también los responsables académicos de los programas cuyos planes la incorporan. Impacto: HU-APR-05, HU-APR-12, HU-EQU (nueva asignación de decanatura), V-07. Criterio de cierre: ampliación de D-025.
- **QN-APR-2 · Qué significa "en cola" durante la vacancia (D-017).** Propuesta: los registros siguen en estado pendiente sin vencimiento y las solicitudes quedan en borrador listo para envío; al asignarse responsable, nada se aprueba ni se envía de forma automática y la nueva autoridad decide uno por uno (o en grupo, HU-APR-08). Impacto: HU-APR-09, HU-SOL de envío. Cierre: ampliación de D-017.
- **QN-APR-3 · Aprobación agrupada con advertencias o con acta.** Cerrada por D-059: el lote solo incluye registros sin advertencias y sin acta; el resto se decide uno por uno.
- **QN-APR-4 · Autoaprobación fuera de cartas y planes (RN-APR-03).** D-016 mitiga la falta de segunda revisión con el acta en cartas (y planes, D-016 ampliada por Q-32), pero no en entregas de insumos ni solicitudes. Propuesta: mantener la confirmación explícita, marcar la decisión como autoaprobación e incluirla en la vista del supervisor académico; sin segunda firma en el MVP. Impacto: HU-APR-03. Cierre: decisión registrada.
- **QN-APR-5 · Vigencia de las advertencias acusadas.** Propuesta: los acuses se atan a la huella del registro; si el registro se devuelve, se retira o cambia, los acuses anteriores no valen para una nueva aprobación. Impacto: HU-APR-05, HU-APR-10. Cierre: ampliación de D-025.

## Alertas normativas

> ALERTA NORMATIVA: Decreto 1075/2015 modificado por el Decreto 1330/2019 (régimen de modificaciones del registro calificado; por verificar qué cambios del plan de estudios —p. ej., créditos o estructura— exigen aprobación o aviso al MEN) y Decreto 0529/2024 (por verificar). Punto: con el *D-016 ampliada por Q-32*, Syllabus aprueba un plan nuevo o un cambio estructural con el acta del comité curricular, pero esa aprobación interna no equivale al trámite ante el MEN. Decisión requerida de Alejandro: si al aprobar un cambio estructural de plan Syllabus debe advertir que puede requerir trámite ante el MEN y registrar la referencia del acto o radicado correspondiente, o si basta con el acto institucional (RN-PLA-03).

> ALERTA NORMATIVA: Ley 30/1992 (autonomía universitaria, art. 28 y 29, por verificar) y estatuto interno de la Universidad. Punto: D-016 y D-017 atribuyen la decisión curricular al comité curricular y, en vacancia, a la decanatura o su delegado; RN-APR-03 permite autoaprobación del responsable académico. Decisión requerida: confirmar con Secretaría General que el responsable académico tiene, según el reglamento vigente, la facultad de registrar la aprobación (y la autoaprobación de insumos y solicitudes, QN-APR-4) y que la delegación de la decanatura está prevista en el estatuto.

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-APR-01 | vigente | HU-APR-01 | CA-APR-01.1, CA-APR-01.5 |
| RN-APR-02 | vigente | HU-APR-01, HU-APR-03, HU-APR-04 | CA-APR-01.2, CA-APR-03.6, CA-APR-04.5 |
| RN-APR-03 | vigente | HU-APR-03 | CA-APR-03.2 |
| RN-APR-04 | vigente | HU-APR-02 | CA-APR-02.1 |
| RN-APR-05 | fusionada con RN-EQU-22 | → RN-EQU-22 (HU-EQU-08; también CA-APR-03.8) | CA-APR-03.8 |
| RN-APR-06 | fusionada con RN-EQU-12 | → RN-EQU-12 (HU-EQU-14) | — |
| RN-APR-07 | ajustada por D-015, D-017 | HU-APR-09 | CA-APR-09.1, CA-APR-09.2, CA-APR-09.3, CA-APR-09.4, CA-APR-09.5 |
| RN-APR-08 | vigente | HU-APR-01 | CA-APR-01.1, CA-APR-01.3 |
| RN-APR-09 | vigente | HU-APR-02, HU-APR-03, HU-APR-08, HU-APR-10 | CA-APR-02.2, CA-APR-03.1, CA-APR-08.3, CA-APR-10.3 |
| RN-APR-10 | vigente | HU-APR-02 | CA-APR-02.3 |
| RN-APR-11 | vigente | HU-APR-03, HU-APR-06 | CA-APR-03.1, CA-APR-06.1, CA-APR-06.3 |
| RN-APR-12 | vigente | HU-APR-06 | CA-APR-06.1, CA-APR-06.2 |
| RN-APR-13 | vigente | HU-APR-06 | CA-APR-06.1 |
| RN-APR-14 | ajustada por D-034 | HU-APR-07 | CA-APR-07.1 a CA-APR-07.6 |
| RN-APR-15 | vigente | HU-APR-03, HU-APR-04, HU-APR-05, HU-APR-11 | CA-APR-03.1, CA-APR-04.1, CA-APR-05.2, CA-APR-11.1 |
| RN-APR-16 | vigente | HU-APR-09, HU-APR-11 | CA-APR-09.4, CA-APR-11.1, CA-APR-11.4 |
| RN-APR-17 | vigente | HU-APR-08 | CA-APR-08.1, CA-APR-08.2 |
| RN-APR-18 | vigente | HU-APR-12 | CA-APR-12.1, CA-APR-12.2, CA-APR-12.3 |
| RN-APR-19 | vigente | HU-APR-10 | CA-APR-10.1, CA-APR-10.2, CA-APR-10.4 |
| RN-APR-20 | vigente | HU-APR-03 | CA-APR-03.3 |
| RN-APR-21 | vigente | HU-APR-03, HU-APR-05 | CA-APR-03.4, CA-APR-05.4 |
| RN-APR-22 | vigente | HU-APR-04 | CA-APR-04.1, CA-APR-04.2 |
| RN-APR-23 | fusionada con RN-INS-45 | → RN-INS-45 (HU-INS) | — |
| RN-APR-24 | vigente | HU-APR-03 | CA-APR-03.5 |
| RN-APR-25 | fusionada con RN-EQU-24 | → RN-EQU-24 (HU-EQU-07) | — |
| RN-APR-26 | nueva por D-059 | HU-APR-08 | CA-APR-08.5, CA-APR-08.6, CA-APR-08.7 |
