# Historias · HU-PRO · Programas y departamentos, catálogos y referentes

Alcance: registro y mantenimiento de unidades (programas y departamentos) por el gestor curricular, codificación de unidades, datos de registro calificado como referencia, catálogos institucionales (carga y verificación), referentes del programa (perfil de egreso, propósito, documento curricular, RAP y correspondencias RAI-RAP) y navegación de Programas según el ámbito.

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-PRO-01 | Registrar un programa con SNIES, tipo de programa académico, modalidades y lugares | Gestor curricular | Debe |
| HU-PRO-02 | Registrar un departamento sin SNIES ni planes de estudio | Gestor curricular | Debe |
| HU-PRO-03 | Generar el código de unidad de forma atómica | Gestor curricular (técnica) | Debe |
| HU-PRO-04 | Modificar los datos de una unidad preservando referencias | Gestor curricular | Debe |
| HU-PRO-05 | Archivar o eliminar una unidad según sus dependencias | Gestor curricular | Debe |
| HU-PRO-06 | Registrar el registro calificado como referencia | Gestor curricular | Debe |
| HU-PRO-07 | Cargar catálogos institucionales con identificadores estables | Administrador técnico | Debe |
| HU-PRO-08 | Verificar el respaldo institucional de los catálogos | Gestor curricular | Debe |
| HU-PRO-09 | Registrar los referentes curriculares del programa | Responsable académico | Debe |
| HU-PRO-10 | Registrar y aprobar los RAP del programa | Responsable académico | Debe |
| HU-PRO-11 | Registrar las correspondencias RAI-RAP | Responsable académico | Debe |
| HU-PRO-12 | Mostrar Programas según el ámbito del usuario | Gestor curricular, supervisor académico, responsable académico | Debe |
| HU-PRO-13 | Asignar supervisores académicos de forma masiva | Gestor curricular | Debería |
| HU-PRO-14 | Vincular una unidad con categorías Moodle | Gestor curricular | Podría (MVP) |
| HU-PRO-15 | Alertar el vencimiento próximo del registro calificado | Gestor curricular, responsable académico | Podría (MVP) |
| HU-PRO-16 | Registrar un programa de educación continua | Gestor curricular | Debe |

---

### HU-PRO-01 · Registrar un programa con SNIES, tipo de programa académico, modalidades y lugares

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero registrar un programa con su nombre oficial, un único SNIES, unidad académica, tipo de programa académico, modalidades y lugares de desarrollo, para que Syllabus tenga la unidad sobre la que se organizan planes, cartas y solicitudes. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-01, RN-PRO-02, RN-PRO-05, RN-PRO-06, RN-PRO-07, RN-PRO-08, RN-PRO-09 |
| Decisiones | D-022, D-037, D-005, D-055 |
| Depende de | HU-PRO-03, HU-PRO-07 |

**Precondiciones:** catálogos de sedes, unidades académicas, modalidades y tipo de programa académico cargados (HU-PRO-07).

**Flujo principal:** 1. El gestor curricular elige "Nuevo programa". 2. Diligencia nombre oficial, código SNIES, unidad académica, tipo de programa académico, modalidades (selección múltiple), sede administrativa y lugares de desarrollo (selección múltiple) y, si no todas las modalidades se ofrecen en todos los lugares, la correspondencia modalidad-lugar. 3. Syllabus muestra pregrado o posgrado derivado del tipo, sin campo editable. 4. Al guardar, se asigna el código de unidad (HU-PRO-03) y se registra en el historial.

**Excepciones:** E1 SNIES ya usado por otro programa: no se guarda (D-022). E2 Solo modalidad virtual: no se exige lugar físico de desarrollo. E3 Elemento de catálogo archivado: no seleccionable.

**Criterios de aceptación**

- **CA-PRO-01.1** · Dado el gestor curricular, cuando registra Administración de Empresas *(ficticio)* con SNIES 000000 *(ficticio)*, tipo "profesional universitario", modalidades presencial y virtual y dos lugares de desarrollo, entonces el programa queda creado con código 101 *(ficticio)* y la ficha muestra "pregrado".
- **CA-PRO-01.2** · Dado el tipo de programa académico "especialización", cuando se guarda, entonces la ficha muestra "posgrado"; y el formulario no contiene ningún campo de nivel editable aparte del tipo (D-037).
- **CA-PRO-01.3** · (negativo, SNIES duplicado) Dado un programa existente con SNIES 000000 *(ficticio)*, cuando el gestor intenta registrar otro programa con ese SNIES, entonces no se guarda y se indica que otro SNIES corresponde a otro programa y que un programa no acumula varios.
- **CA-PRO-01.4** · Dado un programa con modalidades presencial y virtual y lugares A y B *(ficticio)*, cuando el gestor indica que la virtual no se ofrece en B, entonces la correspondencia queda registrada y se muestra en la ficha.
- **CA-PRO-01.5** · Dado un programa solo virtual, cuando se guarda sin lugar de desarrollo físico, entonces se acepta; y la sede administrativa sigue siendo obligatoria.
- **CA-PRO-01.6** · (negativo, permisos) Dados un responsable académico, un supervisor académico o un administrador técnico sin la capability de gestión de unidades, cuando intentan crear un programa por la interfaz o el servicio web, entonces se deniega.
- **CA-PRO-01.7** · (negativo, catálogo) Dado un elemento de catálogo archivado o sin verificar (HU-PRO-08), cuando se busca en el selector de modalidades, sedes o tipo, entonces no aparece.
- **CA-PRO-01.8** · (D-042) Dado el formulario de unidad, cuando el gestor curricular elige el tipo de unidad, entonces SNIES, registro calificado, tipo de programa académico, modalidades autorizadas, perfil de egreso, propósito formativo, documento curricular de referencia y RAP solo se muestran y se exigen para «programa académico»; el servidor rechaza esos datos si llegan para otro tipo de unidad.
- **CA-PRO-01.9** · (D-055) Dado un programa académico con sede administrativa Medellín y lugares de desarrollo en Medellín y Manizales, cuando se guarda, entonces el SNIES se registra una sola vez, la ficha muestra la sede administrativa y los lugares por separado, y la sede administrativa solo puede ser una de las cinco sedes del catálogo; un programa no acumula varias sedes administrativas.

**Pruebas:** PHPUnit `\local_syllabus\local\unit\unit_service_test` · Behat `@local_syllabus @pro @programa`

---

### HU-PRO-02 · Registrar un departamento sin SNIES ni planes de estudio

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero registrar un departamento como unidad sin SNIES, tipo ni modalidad, para que posea asignaturas comunes sin crear planes de estudio ficticios. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-01, RN-PRO-02, RN-PRO-05, RN-PRO-08 |
| Decisiones | D-001, D-012, D-055 |
| Depende de | HU-PRO-03 |

**Precondiciones:** catálogo de unidades académicas cargado.

**Flujo principal:** 1. El gestor elige "Nuevo departamento". 2. Diligencia nombre y unidad académica. 3. Al guardar se asigna el código de unidad; el departamento queda administrado desde la sede central.

**Excepciones:** E1 Se intenta crear un plan de estudios para un departamento: no se ofrece.

**Criterios de aceptación**

- **CA-PRO-02.1** · Dado el gestor curricular, cuando registra el departamento de Ciencias Básicas *(ficticio)* sin SNIES, tipo ni modalidad, entonces queda creado con código de unidad propio (104 en los datos ficticios) y tipo de unidad "departamento".
- **CA-PRO-02.2** · Dado un departamento, cuando se abre su ficha, entonces ofrece "Asignaturas comunes" y no ofrece "Planes de estudio"; y el servicio de planes rechaza crear un plan con un departamento como unidad (RN-PRO-01).
- **CA-PRO-02.3** · (negativo, permisos) Dado un responsable académico del departamento, cuando intenta crear otro departamento, entonces se deniega.
- **CA-PRO-02.4** · (D-042) Dado un departamento, cuando se consultan sus referentes, entonces no se le piden perfil de egreso, propósito formativo, documento curricular de referencia ni RAP, y ninguna validación de cartas, evaluación o solicitudes de sus asignaturas falla o advierte por esa ausencia.
- **CA-PRO-02.5** · (D-055) Dado el formulario de departamento, cuando el gestor curricular lo guarda, entonces no se le pide elegir sede ni lugares de desarrollo, modalidades ni SNIES, y la ficha lo muestra administrado desde la sede central (Medellín); el servidor rechaza una sede administrativa distinta si llega para un departamento.

**Pruebas:** PHPUnit `\local_syllabus\local\unit\unit_service_test` · Behat `@local_syllabus @pro @departamento`

---

### HU-PRO-03 · Generar el código de unidad de forma atómica

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular (historia técnica) |
| Historia | Como gestor curricular, quiero que cada unidad reciba un código Syllabus único, automático o manual autorizado, sin duplicados ni reutilización, para que los códigos de asignatura derivados sean confiables. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-PRO-03, RN-PRO-04 |
| Decisiones | D-018 |
| Depende de | — |

**Precondiciones:** parámetros de consecutivo (base 100, primer automático 101) configurados por el administrador técnico.

**Flujo principal:** 1. Al guardar una unidad sin código manual, el servidor asigna el siguiente libre a partir de 101 dentro de una transacción con bloqueo. 2. Con código manual autorizado, valida formato (supuesto QN-PRO-1: numérico de 3 dígitos) y unicidad. 3. El código queda como atributo funcional, distinto de la clave primaria y del SNIES.

**Excepciones:** E1 Código manual ya usado o retirado: rechazo. E2 El siguiente automático coincide con uno manual previo: se salta. E3 Unidad que agota sus 99 consecutivos de asignatura (D-018): ver QN-PRO-2.

**Criterios de aceptación**

- **CA-PRO-03.1** · Dada una instalación sin unidades, cuando se crean dos unidades sin código manual, entonces reciben 101 y 102.
- **CA-PRO-03.2** · (concurrencia, CA-18) Dadas dos creaciones simultáneas de unidad, cuando ambas confirman, entonces los códigos son distintos y consecutivos y ninguna falla por duplicado.
- **CA-PRO-03.3** · (negativo, reutilización) Dada la unidad 103 eliminada o archivada *(ficticio)*, cuando se crea una unidad nueva o se pide manualmente el 103, entonces el 103 no se asigna.
- **CA-PRO-03.4** · Dado el código manual 104 libre, cuando el gestor con la capability de código manual lo asigna, entonces se acepta; y la siguiente unidad automática salta el 104.
- **CA-PRO-03.5** · (negativo, formato, supuesto QN-PRO-1) Dado el código manual "10A", "99" o "1000", cuando se intenta guardar, entonces se rechaza con error de formato.
- **CA-PRO-03.6** · (negativo, permisos) Dado un gestor curricular sin la capability de código manual o un responsable académico, cuando intenta asignar un código manual, entonces se deniega.
- **CA-PRO-03.7** · Dada una unidad, cuando se consulta su registro, entonces el código Syllabus, la clave primaria y el SNIES son campos distintos y el código no se usa como clave foránea.

**Pruebas:** PHPUnit `\local_syllabus\local\unit\code_generator_test` (incluida prueba de concurrencia con dos conexiones) · Behat `@local_syllabus @pro @codigo`

---

### HU-PRO-04 · Modificar los datos de una unidad preservando referencias

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero corregir los datos de una unidad sin alterar las referencias históricas de catálogo, para mantener la ficha al día sin romper cartas, planes ni paquetes anteriores. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-02, RN-PRO-09, RN-PRO-11 |
| Decisiones | D-022 |
| Depende de | HU-PRO-01, HU-PRO-02 |

**Precondiciones:** unidad activa.

**Flujo principal:** 1. El gestor edita la ficha. 2. Cambia nombre, modalidades, lugares o estado de gestión. 3. Se guarda con entrada de historial (valor anterior y nuevo).

**Excepciones:** E1 Cambio de SNIES en un programa con planes de estudio: ver QN-PRO-3. E2 Unidad archivada: solo lectura.

**Criterios de aceptación**

- **CA-PRO-04.1** · Dado el programa 101 *(ficticio)*, cuando el gestor cambia su nombre oficial, entonces la ficha muestra el nuevo nombre y el historial registra el anterior y el nuevo.
- **CA-PRO-04.2** · Dado un elemento de catálogo (p. ej., una sede) archivado después de usarse en el programa 101, cuando se consulta la ficha, entonces la referencia histórica se muestra con su nombre y la marca "archivado"; no se pierde ni se reemplaza.
- **CA-PRO-04.3** · Dado el estado de gestión "inactivo en Syllabus" *(ficticio)*, cuando se guarda, entonces el estado SNIES registrado no cambia: son campos distintos (RN-PRO-11).
- **CA-PRO-04.4** · (negativo, permisos) Dado el responsable académico del programa 101, cuando intenta editar los datos de la unidad, entonces se deniega.
- **CA-PRO-04.5** · (negativo, estado) Dada una unidad archivada, cuando el gestor intenta editarla, entonces se deniega hasta que se reactive (HU-PRO-05).

**Pruebas:** PHPUnit `\local_syllabus\local\unit\unit_service_test` · Behat `@local_syllabus @pro @programa`

---

### HU-PRO-05 · Archivar o eliminar una unidad según sus dependencias

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero eliminar solo las unidades sin dependencias ni historial y archivar las demás, para depurar errores de registro sin perder evidencia. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-02, RN-PRO-04, RN-PRO-11 |
| Decisiones | D-038 |
| Depende de | HU-PRO-01, HU-PRO-02 |

**Precondiciones:** unidad existente.

**Flujo principal:** 1. El gestor pide eliminar. 2. El servidor comprueba dependencias (planes, asignaturas, asignaciones, referentes, solicitudes, historial distinto de su propia creación). 3. Sin dependencias: elimina y conserva su código como retirado. 4. Con dependencias: ofrece archivar; la unidad archivada queda en solo lectura.

**Excepciones:** E1 Reactivación de una unidad archivada: solo el gestor curricular, con motivo.

**Criterios de aceptación**

- **CA-PRO-05.1** · Dada una unidad recién creada por error, sin dependencias, cuando el gestor la elimina, entonces desaparece del listado y su código queda retirado (no reutilizable, CA-PRO-03.3).
- **CA-PRO-05.2** · (negativo, estado) Dado el programa 101 con un plan de estudios *(ficticio)*, cuando el gestor intenta eliminarlo, entonces se deniega y se ofrece archivar, listando las dependencias encontradas.
- **CA-PRO-05.3** · Dado el programa 101 archivado, cuando un supervisor académico lo consulta, entonces ve todos sus datos e historial en lectura; y ningún actor puede crear planes, asignaturas ni solicitudes en él.
- **CA-PRO-05.4** · (negativo, permisos) Dado un responsable académico o un administrador técnico sin la capability de gestión de unidades, cuando intenta archivar o eliminar, entonces se deniega.
- **CA-PRO-05.5** · Dada una reactivación con motivo, cuando el gestor la confirma, entonces la unidad vuelve a activa y el historial registra el motivo.

**Pruebas:** PHPUnit `\local_syllabus\local\unit\unit_lifecycle_test` · Behat `@local_syllabus @pro @archivo`

---

### HU-PRO-06 · Registrar el registro calificado como referencia

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero registrar la resolución de registro calificado, su vigencia, el estado SNIES, el título y observaciones, para que el programa tenga su referencia oficial visible sin que Syllabus la presente como verificada por el Ministerio. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-10, RN-PRO-11 |
| Decisiones | D-022, D-036 |
| Depende de | HU-PRO-01 |

**Precondiciones:** programa registrado.

**Flujo principal:** 1. El gestor diligencia número y fecha de resolución, fecha inicial y final de vigencia, estado SNIES, título que otorga y observaciones. 2. Se guarda con historial. 3. La ficha muestra la leyenda "dato de referencia registrado en Syllabus; no verificado con el Ministerio de Educación Nacional".

**Excepciones:** E1 Fecha final anterior a la inicial: no se guarda.

**Criterios de aceptación**

- **CA-PRO-06.1** · Dado el programa 101, cuando el gestor registra una resolución con vigencia 2024-06-01 a 2031-05-31 *(ficticio)*, entonces la ficha muestra los datos y la leyenda de referencia no verificada.
- **CA-PRO-06.2** · (frontera de fecha) Dada esa vigencia, cuando se consulta la ficha a las 23:59:59 del 2031-05-31 America/Bogota, entonces se muestra "vigente"; a las 00:00:00 del 2031-06-01, "vencida según el dato registrado". El cambio no altera ningún otro registro.
- **CA-PRO-06.3** · (negativo, validación) Dada una fecha final anterior a la inicial, cuando se guarda, entonces se rechaza.
- **CA-PRO-06.4** · (negativo, permisos) Dado el responsable académico del programa, cuando intenta modificar estos datos, entonces se deniega; y puede consultarlos.
- **CA-PRO-06.5** · (revisión explícita) Dado el código, cuando se revisa, entonces no hay ninguna consulta a servicios del MEN ni del SNIES (RN-PRO-10).

**Pruebas:** PHPUnit `\local_syllabus\local\unit\accreditation_test` · Behat `@local_syllabus @pro @registro`

---

### HU-PRO-07 · Cargar catálogos institucionales con identificadores estables

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico |
| Historia | Como administrador técnico, quiero cargar y mantener los catálogos institucionales (RAI, estrategias de evaluación, tipologías, sedes, unidades académicas, modalidades y tipo de programa académico) con identificadores estables y documento de origen, para que unidades, cartas y referentes los usen por referencia. |
| Prioridad | Debe |
| Tipo | Funcional · Técnica |
| RN | RN-PRO-09, RN-PRO-13 |
| Decisiones | D-023, D-037, D-005 |
| Depende de | — |

**Precondiciones:** capability de gestión de catálogos asignada al administrador técnico. Mientras lleguen los catálogos oficiales (P-03) se usan datos ficticios marcados (D-005).

**Flujo principal:** 1. El administrador técnico crea un elemento (código, nombre, descripción, documento de origen) o lo carga por lotes. 2. El elemento queda "sin verificar" hasta HU-PRO-08. 3. Puede archivar un elemento; nunca reescribir el texto de uno ya usado: crea una nueva revisión del elemento.

**Excepciones:** E1 Código duplicado dentro del catálogo: rechazo. E2 Elemento en uso: no se elimina, solo se archiva.

**Criterios de aceptación**

- **CA-PRO-07.1** · Dado el catálogo de tipo de programa académico, cuando se instala el plugin, entonces contiene técnica, tecnología, profesional universitario, especialización, maestría y doctorado, cada uno con su derivación pregrado o posgrado configurable (D-037).
- **CA-PRO-07.2** · Dado un RAI *(ficticio)* creado por el administrador técnico con su documento de origen, cuando se guarda, entonces queda con identificador estable, revisión 1 y estado "sin verificar".
- **CA-PRO-07.3** · Dado un RAI usado por una carta aprobada, cuando el administrador técnico corrige su texto, entonces se crea la revisión 2 y la carta sigue mostrando la revisión 1 (RN-PRO-16).
- **CA-PRO-07.4** · (negativo, estado) Dado un elemento en uso, cuando se intenta eliminar, entonces se deniega y se ofrece archivar.
- **CA-PRO-07.5** · (negativo, permisos) Dados un gestor curricular, un responsable académico o un supervisor académico, cuando intentan crear o modificar elementos de catálogo, entonces se deniega (D-023).
- **CA-PRO-07.6** · (revisión explícita) Dado el catálogo de RAI, cuando se revisan formularios de carta y de programa, entonces ninguno permite redactar un RAI: solo seleccionarlo (RN-PRO-13).
- **CA-PRO-07.7** · Dados los catálogos de modalidades y sedes, cuando se instala el plugin, entonces las modalidades son presencial, virtual, híbrida, a distancia y dual, y las sedes Medellín, Bogotá, Manizales, Apartadó y Montería; el administrador técnico puede agregar otro elemento sin alterar los datos existentes (D-063, D-069, RN-PRO-09).
- **CA-PRO-07.8** · (D-069) Dado un programa con modalidad «híbrida», cuando se registra, entonces debe indicar qué modalidades combina (p. ej., presencial y virtual); sin ellas no se guarda (RN-PRO-09).

**Pruebas:** PHPUnit `\local_syllabus\local\catalogue\catalogue_service_test` · Behat `@local_syllabus @pro @catalogos`

---

### HU-PRO-08 · Verificar el respaldo institucional de los catálogos

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero verificar cada elemento de catálogo contra su documento de origen, para que solo se use contenido con respaldo institucional. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-09, RN-PRO-13 |
| Decisiones | D-023 |
| Depende de | HU-PRO-07 |

**Precondiciones:** elemento "sin verificar" con documento de origen registrado.

**Flujo principal:** 1. El gestor abre la lista de elementos sin verificar. 2. Consulta el documento de origen. 3. Marca "verificado" o lo devuelve al administrador técnico con observación. 4. Se registra en el historial.

**Excepciones:** E1 Elemento sin documento de origen: no se puede verificar.

**Criterios de aceptación**

- **CA-PRO-08.1** · Dado un RAI sin verificar con documento de origen, cuando el gestor lo verifica, entonces pasa a "verificado", el historial registra quién y cuándo, y aparece en los selectores (supuesto QN-PRO-4).
- **CA-PRO-08.2** · (negativo, estado) Dado un elemento sin documento de origen, cuando el gestor intenta verificarlo, entonces se deniega.
- **CA-PRO-08.3** · (negativo, permisos) Dado el administrador técnico que cargó el elemento, cuando intenta verificarlo, entonces se deniega: carga y verificación son actores distintos (D-023).
- **CA-PRO-08.4** · Dado un elemento devuelto con observación, cuando el administrador técnico lo consulta, entonces ve la observación y el elemento sigue sin verificar.

**Pruebas:** PHPUnit `\local_syllabus\local\catalogue\catalogue_verification_test` · Behat `@local_syllabus @pro @catalogos`

---

### HU-PRO-09 · Registrar los referentes curriculares del programa

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero registrar el perfil de egreso, el propósito formativo y el documento curricular de referencia de mi programa, con su procedencia y aplicabilidad, para que cartas y paquetes académicos los citen por referencia. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-12, RN-PRO-15, RN-PRO-16 |
| Decisiones | D-023 |
| Depende de | HU-PRO-01 |

**Precondiciones:** asignación vigente de responsable académico sobre el programa.

**Flujo principal:** 1. Abre "Referentes" desde la cabecera del programa. 2. Registra perfil de egreso, propósito formativo y documento curricular de referencia (nombre, fecha, procedencia, planes a los que aplica). 3. Cada actualización crea una revisión nueva; las revisiones usadas se conservan.

**Excepciones:** E1 Departamento: no tiene perfil de egreso (RN-PRO-05); la sección no se ofrece.

**Criterios de aceptación**

- **CA-PRO-09.1** · Dado el responsable académico del programa 101 *(ficticio)*, cuando registra perfil de egreso, propósito y documento de referencia con procedencia, entonces quedan como revisión 1 aplicable a los planes indicados.
- **CA-PRO-09.2** · Dado un paquete académico enviado que fijó la revisión 1 del perfil de egreso, cuando el responsable registra la revisión 2, entonces el paquete sigue mostrando la revisión 1 (RN-PRO-16).
- **CA-PRO-09.3** · (negativo, ámbito) Dado el responsable académico del programa 101, cuando intenta modificar referentes de otro programa, entonces se deniega.
- **CA-PRO-09.4** · (negativo, permisos) Dados un supervisor académico del programa 101 y un colaborador de cartas, cuando intentan modificar referentes, entonces se deniega; ambos pueden consultarlos en su ámbito.

**Pruebas:** PHPUnit `\local_syllabus\local\referent\referent_service_test` · Behat `@local_syllabus @pro @referentes`

---

### HU-PRO-10 · Registrar y aprobar los RAP del programa

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero registrar una sola vez los RAP de mi programa, con código, texto, fuente y revisión aprobada, y vincularlos a los planes donde aplican, para que las cartas los seleccionen sin reescribirlos. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-14, RN-PRO-15, RN-PRO-16 |
| Decisiones | D-023 |
| Depende de | HU-PRO-09 |

**Precondiciones:** documento curricular de referencia registrado (HU-PRO-09).

**Flujo principal:** 1. El responsable registra un RAP (código, texto) citando el documento curricular de referencia. 2. Lo aprueba (supuesto QN-PRO-5 sobre evidencia). 3. Lo vincula a uno o varios planes. 4. Para cambiar un RAP aprobado se crea y aprueba una nueva revisión; las cartas y participaciones conservan la que usaron.

**Excepciones:** E1 RAP sin documento citado: no se aprueba. E2 RAP en borrador: no seleccionable en cartas.

**Criterios de aceptación**

- **CA-PRO-10.1** · Dado el responsable académico del programa 101, cuando registra RAP-01 *(ficticio)* citando el documento curricular y lo aprueba, entonces queda con revisión 1 aprobada, autor y fecha en el historial, y seleccionable en las cartas de los planes vinculados.
- **CA-PRO-10.2** · (negativo, estado) Dado un RAP en borrador o sin documento curricular citado, cuando se intenta aprobarlo o seleccionarlo en una carta, entonces se deniega.
- **CA-PRO-10.3** · Dada una carta aprobada que usa RAP-01 revisión 1, cuando se aprueba la revisión 2, entonces la carta sigue mostrando la revisión 1 y ofrece la nueva solo por adopción explícita en una nueva revisión de la carta.
- **CA-PRO-10.4** · (revisión explícita) Dado el editor de carta, cuando se revisa, entonces no permite editar el texto de un RAP ni crear RAC (C-14, RN-PRO-14).
- **CA-PRO-10.5** · (negativo, permisos) Dados el gestor curricular, el administrador técnico, un supervisor académico o el responsable académico de otro programa, cuando intentan registrar o aprobar RAP del programa 101, entonces se deniega (D-023).
- **CA-PRO-10.6** · (negativo, unicidad) Dado RAP-01 en el programa 101, cuando se intenta crear otro RAP con el mismo código en el mismo programa, entonces se rechaza.

**Pruebas:** PHPUnit `\local_syllabus\local\referent\rap_service_test` · Behat `@local_syllabus @pro @rap`

---

### HU-PRO-11 · Registrar las correspondencias RAI-RAP

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero registrar y aprobar qué RAI respalda cada RAP de mi programa, citando el documento curricular, para que la alineación institucional quede trazable sin alterar los RAI. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-13, RN-PRO-15, RN-PRO-16 |
| Decisiones | D-023 |
| Depende de | HU-PRO-08, HU-PRO-10 |

**Precondiciones:** RAI verificados (HU-PRO-08) y RAP aprobados (HU-PRO-10).

**Flujo principal:** 1. El responsable selecciona un RAP y uno o varios RAI verificados. 2. Cita el documento curricular de referencia. 3. Aprueba la correspondencia, que queda ligada a las revisiones exactas de ambos.

**Excepciones:** E1 RAI archivado o sin verificar: no seleccionable.

**Criterios de aceptación**

- **CA-PRO-11.1** · Dados RAP-01 revisión 1 y un RAI verificado revisión 1 *(ficticio)*, cuando el responsable aprueba la correspondencia citando el documento, entonces queda registrada con ambas revisiones, autor y fecha.
- **CA-PRO-11.2** · (negativo, estado) Dado un RAI sin verificar o archivado, cuando se intenta incluir en una correspondencia, entonces no aparece en el selector y el servicio lo rechaza.
- **CA-PRO-11.3** · Dada una correspondencia aprobada, cuando el RAI pasa a revisión 2, entonces la correspondencia sigue apuntando a la revisión 1 y se marca "RAI con revisión posterior".
- **CA-PRO-11.4** · (negativo, permisos) Dados el gestor curricular, el administrador técnico o un supervisor académico, cuando intentan registrar correspondencias, entonces se deniega; y ninguna operación de esta historia modifica el texto de un RAI.

**Pruebas:** PHPUnit `\local_syllabus\local\referent\rai_rap_mapping_test` · Behat `@local_syllabus @pro @rap`

---

### HU-PRO-12 · Mostrar Programas según el ámbito del usuario

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular, supervisor académico, responsable académico, colaborador de cartas |
| Historia | Como usuario de Syllabus, quiero que Programas aparezca solo cuando gestiono unidades o tengo varias en mi ámbito completo, y que con una sola entre directo a su trabajo, para no atravesar pantallas sin propósito. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-17, RN-PRO-18 |
| Decisiones | — |
| Depende de | HU-GEN-01, HU-GEN-11 |

**Precondiciones:** asignaciones vigentes (HU-EQU).

**Flujo principal:** 1. Al entrar, el servidor calcula las unidades de ámbito completo del usuario. 2. Gestor curricular: ve Programas con CRUD aunque haya un solo registro. 3. Dos o más unidades: ve Programas en lectura. 4. Una sola: abre Planes de estudio (programa) o Asignaturas comunes (departamento), con referentes en la cabecera. 5. Colaboradores: entran por el contexto de sus asignaciones.

**Excepciones:** E1 La segunda asignación vence: en la siguiente entrada se aplica la regla de una sola unidad.

**Criterios de aceptación**

- **CA-PRO-12.1** · Dado el gestor curricular con un solo programa registrado, cuando entra, entonces ve Programas con acciones de crear, editar y archivar.
- **CA-PRO-12.2** · (CA-02) Dado el responsable académico solo del programa 101 *(ficticio)*, cuando entra, entonces se abre Planes de estudio del 101, no ve Programas y ve Equipo académico y los referentes en la cabecera.
- **CA-PRO-12.3** · Dado el responsable académico solo del departamento 104, cuando entra, entonces se abre Asignaturas comunes del 104.
- **CA-PRO-12.4** · (CA-02, negativo de acción) Dado un supervisor académico de las unidades 101 y 104, cuando entra, entonces ve Programas con ambas unidades y sin acciones de crear, editar, archivar ni eliminar; y la llamada directa a esas acciones se deniega.
- **CA-PRO-12.5** · (negativo, ámbito) Dado un colaborador de cartas de 10401, cuando entra o abre la URL de Programas, entonces no ve el catálogo institucional de unidades y solo accede al contexto de su asignación.

**Pruebas:** Behat `@local_syllabus @pro @navegacion` · PHPUnit `\local_syllabus\local\navigation\landing_resolver_test`

---

### HU-PRO-13 · Asignar supervisores académicos de forma masiva

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero asignar un supervisor académico a varias unidades concretas en una sola operación, para ahorrar trabajo sin conceder acceso a unidades futuras. |
| Prioridad | Debería |
| Tipo | Funcional |
| RN | RN-PRO-19 |
| Decisiones | D-036 |
| Depende de | HU-GEN-01; historias de asignaciones de HU-EQU |

**Precondiciones:** unidades activas registradas.

**Flujo principal:** 1. El gestor elige al usuario y marca unidades (o "seleccionar todas las existentes"). 2. Indica vigencia. 3. Syllabus crea una asignación de supervisor por unidad seleccionada y las registra en el historial.

**Excepciones:** E1 Usuario suspendido: no se crea ninguna asignación. E2 Ya existe asignación vigente en una unidad: se omite esa unidad y se informa.

**Criterios de aceptación**

- **CA-PRO-13.1** · Dadas las unidades 101 y 104 *(ficticio)*, cuando el gestor asigna un supervisor a ambas, entonces existen dos asignaciones independientes, una por unidad.
- **CA-PRO-13.2** · Dado que el gestor usó "seleccionar todas las existentes" con 101 y 104, cuando después se crea la unidad 105, entonces el supervisor no tiene acceso a la 105.
- **CA-PRO-13.3** · (negativo, permisos) Dado un responsable académico o un administrador técnico sin la capability de asignar supervisores, cuando intenta la asignación masiva, entonces se deniega y no se crea ninguna asignación.
- **CA-PRO-13.4** · (negativo, estado) Dada una selección que incluye una unidad archivada, cuando se confirma, entonces esa unidad no se ofrece o se rechaza y el resto se asigna.

**Pruebas:** PHPUnit `\local_syllabus\local\assignment\bulk_supervisor_test` · Behat `@local_syllabus @pro @supervisores`

---

### HU-PRO-14 · Vincular una unidad con categorías Moodle

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero vincular opcionalmente una unidad con categorías Moodle de oferta, diseño, semilla o histórico, para facilitar la ubicación de cursos sin que el vínculo conceda autoridad curricular. |
| Prioridad | Podría (MVP) |
| Tipo | Integración |
| RN | RN-GEN-04 |
| Decisiones | — |
| Depende de | HU-PRO-01, HU-PRO-02 |

**Precondiciones:** categorías Moodle existentes. Cuándo "aplica" y quién configura: supuesto QN-PRO-6 (V-11).

**Flujo principal:** 1. El gestor abre la ficha de la unidad. 2. Asocia una categoría por propósito (oferta, diseño, semilla, histórico). 3. Se registra en el historial.

**Excepciones:** E1 Categoría eliminada en Moodle: el vínculo se muestra como "categoría no disponible".

**Criterios de aceptación**

- **CA-PRO-14.1** · Dada una unidad sin vínculos, cuando se crea y opera (planes, cartas), entonces nada exige el vínculo (RN-GEN-04).
- **CA-PRO-14.2** · Dado el gestor, cuando vincula la categoría "Diseño 101" *(ficticio)* como diseño, entonces el vínculo aparece en la ficha y en el historial.
- **CA-PRO-14.3** · (negativo, permisos) Dado un responsable académico, cuando intenta crear o quitar un vínculo, entonces se deniega.
- **CA-PRO-14.4** · Dado un usuario con rol Moodle en la categoría vinculada, cuando entra a Syllabus, entonces no obtiene permisos sobre la unidad (remite a CA-GEN-01.8).

**Pruebas:** PHPUnit `\local_syllabus\local\unit\category_link_test` · Behat `@local_syllabus @pro @categorias`

---

### HU-PRO-15 · Alertar el vencimiento próximo del registro calificado

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular, responsable académico |
| Historia | Como gestor curricular, quiero recibir un aviso cuando la vigencia registrada del registro calificado de un programa esté por vencer, para que el programa prepare su renovación a tiempo. |
| Prioridad | Podría (MVP) |
| Tipo | Funcional |
| RN | RN-PRO-10 |
| Decisiones | D-036 |
| Depende de | HU-PRO-06, HU-GEN-06, HU-GEN-07 |

**Precondiciones:** vigencia registrada (HU-PRO-06). Antelación y destinatarios: supuesto QN-PRO-7 (V-14).

**Flujo principal:** 1. Una tarea programada diaria compara la fecha final registrada con la fecha actual en America/Bogota. 2. Al alcanzar cada antelación configurada, notifica a los destinatarios. 3. La ficha muestra el aviso.

**Excepciones:** E1 Programa archivado: no se notifica.

**Criterios de aceptación**

- **CA-PRO-15.1** · Dada una vigencia que termina el 2031-05-31 *(ficticio)* y una antelación configurada de 365 días (supuesto QN-PRO-7), cuando la tarea se ejecuta el 2030-05-31 America/Bogota, entonces el gestor curricular y el responsable académico del programa reciben un aviso, una sola vez por antelación.
- **CA-PRO-15.2** · Dado el aviso, cuando se consulta su texto, entonces indica que se basa en el dato registrado en Syllabus y no en una consulta al Ministerio.
- **CA-PRO-15.3** · (negativo, estado) Dado un programa archivado, cuando se alcanza la antelación, entonces no se envía aviso.
- **CA-PRO-15.4** · (negativo, permisos) Dado un supervisor académico, cuando intenta cambiar la antelación, entonces se deniega; solo el administrador técnico la configura.

**Pruebas:** PHPUnit `\local_syllabus\task\accreditation_expiry_test` · Behat `@local_syllabus @pro @registro`

---

### HU-PRO-16 · Registrar un programa de educación continua

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero registrar un programa de educación continua (p. ej., una diplomatura o un curso corto) sin SNIES ni datos de programa formal, para gestionar en Syllabus sus cursos, cartas e insumos y solicitar su virtualización a CREA. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PRO-01, RN-PRO-02, RN-PRO-03, RN-PRO-05, RN-PRO-06, RN-PRO-08, RN-PRO-10, RN-PRO-12, RN-PRO-14 |
| Decisiones | D-042, D-055 |
| Depende de | HU-PRO-03 |

**Precondiciones:** el catálogo de tipos de unidad incluye «programa de educación continua».

**Flujo principal:** 1. El gestor elige «Nuevo programa de educación continua». 2. Diligencia nombre, unidad académica, sede administrativa y descripción. 3. Al guardar se asigna el código de unidad y el responsable académico se asigna como en cualquier unidad (HU-EQU-01).

**Excepciones:** E1 Se envían SNIES, registro calificado, tipo de programa académico o RAP para esta unidad: el servidor los rechaza. E2 Qué datos y reglas propios aplican (planes, créditos y 48 h, referentes de la carta, acta, solicitudes): pendiente de Q-54; mientras tanto se aplican las propuestas marcadas D-043.

**Criterios de aceptación**

- **CA-PRO-16.1** · Dado el gestor curricular, cuando registra «Diplomado en Gestión Financiera» *(ficticio)* como programa de educación continua sin SNIES, tipo de programa académico, modalidades autorizadas, perfil de egreso ni RAP, entonces queda creado con código de unidad propio y tipo de unidad «programa de educación continua».
- **CA-PRO-16.2** · (negativo, datos) Dado ese programa, cuando una llamada al servicio intenta guardar un SNIES, una resolución de registro calificado o un RAP, entonces se rechaza con mensaje que indica que el dato aplica solo a programas académicos.
- **CA-PRO-16.3** · Dado ese programa, cuando se lista junto a los programas académicos, entonces se identifica visiblemente como «educación continua» y no muestra estado SNIES ni vigencia de registro calificado (evita presentarlo como programa con registro calificado, A7).
- **CA-PRO-16.4** · Dado una carta de una asignatura de ese programa, cuando se valida para remitir o aprobar, entonces ninguna validación exige RAP ni cobertura estrategia → RAP (D-040), y la advertencia de modalidad de D-030 no se genera.
- **CA-PRO-16.5** · (D-043) Dado ese programa, cuando su responsable académico crea una solicitud de virtualización, entonces Syllabus la admite con el mismo flujo de lista de chequeo, sin criterios que dependan de SNIES, modalidad autorizada ni RAP.
- **CA-PRO-16.6** · (negativo, permisos) Dados un responsable académico, un supervisor académico y el administrador técnico, cuando intentan crear un programa de educación continua, entonces se deniega (RN-PRO-02).
- **CA-PRO-16.7** · (D-055) Dado el formulario de programa de educación continua, cuando se guarda sin sede administrativa, entonces el servidor lo rechaza; con una de las cinco sedes del catálogo (Medellín, Manizales, Apartadó, Montería o Bogotá) se acepta, y no se piden lugares de desarrollo ni modalidades autorizadas.

**Pruebas:** PHPUnit `\local_syllabus\local\unit\unit_service_test` (proveedor de datos por tipo de unidad) · Behat `@local_syllabus @pro @no_formal`

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

- **QN-PRO-1 · Formato del código manual de unidad (pendiente derivado de D-018).** Actor: gestor curricular. Propuesta recomendada: numérico de tres dígitos (100–999), único entre unidades activas, archivadas y retiradas; el automático salta los usados. Impacto: RN-PRO-03, RN-PLA-19 (el código de asignatura de 5 dígitos = unidad + consecutivo). Criterio de cierre: ampliación de D-018.
- **QN-PRO-2 · Programa con más de un código de unidad (D-018, caso extremo).** Actor: gestor curricular. D-018 prevé un nuevo código de unidad "para ese programa" al agotar 10499. Propuesta recomendada: la unidad conserva un código principal y puede tener códigos de continuación, asignados por el gestor curricular, que solo sirven para generar códigos de asignatura; la unidad sigue siendo una (mismo SNIES, mismos planes y responsables). Impacto: RN-PRO-03, RN-PRO-04, RN-PLA-19; modelo de datos. Criterio de cierre: ampliación de D-018.
- **QN-PRO-3 · Corrección del SNIES de un programa ya en uso (D-022).** Actor: gestor curricular. Propuesta recomendada: el SNIES se corrige solo por error de digitación y mientras el programa no tenga planes de estudio aprobados; en otro caso, un SNIES distinto es otro programa (D-022). Toda corrección queda en el historial con motivo. Impacto: RN-PRO-05, HU-PRO-04. Criterio de cierre: decisión registrada.
- **QN-PRO-4 · Efecto de un elemento de catálogo sin verificar y alcance de D-023 a los demás catálogos.** Actor: administrador técnico, gestor curricular. Propuesta recomendada: un elemento sin verificar no es seleccionable; el mismo esquema (carga por el administrador técnico, verificación por el gestor curricular con documento de origen) se aplica a sedes, unidades académicas, modalidades y tipo de programa académico. Impacto: RN-PRO-09, RN-PRO-13, HU-PRO-01, HU-PRO-07, HU-PRO-08. Criterio de cierre: ampliación de D-023.
- **QN-PRO-5 · Evidencia para aprobar RAP y correspondencias RAI-RAP.** Actor: responsable académico. D-016 exige acta para cartas y Q-32 para planes; D-023 solo pide citar el documento curricular. Propuesta recomendada: citar el documento curricular de referencia es obligatorio y suficiente; no se exige acta adicional en PDF salvo que Alejandro decida lo contrario. Impacto: RN-PRO-14, RN-PRO-15, HU-PRO-10, HU-PRO-11. Criterio de cierre: decisión registrada.
- **QN-PRO-6 · Vinculación con categorías Moodle (V-11).** Actor: gestor curricular, administrador técnico. Propuesta recomendada: fuera del MVP; si se incluye, la configura el gestor curricular, es opcional y solo informativa. Impacto: RN-GEN-04, HU-PRO-14. Criterio de cierre: decisión de alcance.
- **QN-PRO-7 · Alerta por vencimiento del registro calificado (V-14, P-05).** Actor: gestor curricular, responsable académico. Propuesta recomendada: avisos configurables por el administrador técnico, por defecto a 18 y 12 meses de la fecha final registrada (por verificar el plazo normativo de solicitud de renovación), dirigidos al gestor curricular y al responsable académico del programa. Impacto: RN-PRO-10, HU-PRO-15, catálogo de notificaciones (QN-GEN-1). Criterio de cierre: decisión registrada y verificación normativa.

## Alertas normativas

> ALERTA NORMATIVA (A7): **Ley 115 de 1994, Ley 1064 de 2006 y Decreto 1075 de 2015 (Parte 6, educación para el trabajo y el desarrollo humano y educación informal)**, parcialmente verificada; resuelta en la denominación por D-047 (educación continua con categorías parametrizables). D-042 permite programas de educación continua sin SNIES ni registro calificado. Si alguno es un programa de educación para el trabajo y el desarrollo humano, su oferta requiere licencia y registro ante la secretaría de educación, no ante el MEN, y no conduce a título; si es educación continua o informal de la IES, solo otorga constancia. Decisión requerida: qué subtipos admite Syllabus y si deben registrar su respaldo (acto interno o registro de la secretaría). Syllabus no los presenta como programas con registro calificado (CA-PRO-16.3).


> ALERTA NORMATIVA: **Decreto 0529 de 2024 y Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019** (registro calificado único, modalidades, lugares de desarrollo). HU-PRO-01 aplica D-022 (un SNIES por programa) y rechaza un SNIES repetido. Sigue por verificar si un registro calificado único con varios lugares o modalidades puede implicar un SNIES compartido o varios SNIES para un mismo programa. **Decisión requerida:** confirmar con Planeación/Registro Académico y el texto vigente antes de la Puerta 3 (pendiente derivado de D-022).

> ALERTA NORMATIVA: **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019** (renovación del registro calificado). HU-PRO-15 propone antelaciones por defecto sin haber verificado el plazo con que debe radicarse la solicitud de renovación antes del vencimiento (por verificar). **Decisión requerida:** fijar las antelaciones de QN-PRO-7 a partir del texto vigente.

> ALERTA NORMATIVA: **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019 y resoluciones del MEN sobre condiciones de calidad del programa** (resultados de aprendizaje). HU-PRO-10 hace que el responsable académico apruebe los RAP citando el documento curricular (D-023); por verificar si la norma o el reglamento institucional exigen que los resultados de aprendizaje del programa estén aprobados por un órgano colegiado. **Decisión requerida:** resolver QN-PRO-5 (acta o solo cita del documento).

La alerta sobre pregrado y posgrado (RN-PRO-06) quedó atendida por D-037; HU-PRO-07 deja la derivación configurable en el catálogo.

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-PRO-01 | ajustada por D-042 | HU-PRO-01, HU-PRO-02, HU-PRO-16 | CA-PRO-01.1, CA-PRO-02.1, CA-PRO-02.2, CA-PRO-16.1 |
| RN-PRO-02 | vigente | HU-PRO-01, HU-PRO-02, HU-PRO-04, HU-PRO-05, HU-PRO-16 | CA-PRO-01.6, CA-PRO-02.3, CA-PRO-04.4, CA-PRO-05.4, CA-PRO-16.1 |
| RN-PRO-03 | vigente | HU-PRO-03, HU-PRO-16 | CA-PRO-03.1, CA-PRO-03.4, CA-PRO-03.5, CA-PRO-03.6, CA-PRO-16.1 |
| RN-PRO-04 | vigente | HU-PRO-03, HU-PRO-05 | CA-PRO-03.2, CA-PRO-03.3, CA-PRO-03.7, CA-PRO-05.1 |
| RN-PRO-05 | ajustada por D-022, D-042 | HU-PRO-01, HU-PRO-02, HU-PRO-16 | CA-PRO-01.1, CA-PRO-01.3, CA-PRO-02.1, CA-PRO-16.1 |
| RN-PRO-06 | ajustada por D-037, D-042 | HU-PRO-01, HU-PRO-07, HU-PRO-16 | CA-PRO-01.1, CA-PRO-01.2, CA-PRO-07.1, CA-PRO-16.1 |
| RN-PRO-07 | vigente | HU-PRO-01 | CA-PRO-01.1, CA-PRO-01.4 |
| RN-PRO-08 | ajustada por D-055 | HU-PRO-01, HU-PRO-02, HU-PRO-16 | CA-PRO-01.3, CA-PRO-01.5, CA-PRO-01.9, CA-PRO-02.5, CA-PRO-16.7 |
| RN-PRO-09 | ajustada por D-063 | HU-PRO-01, HU-PRO-04, HU-PRO-07, HU-PRO-08 | CA-PRO-01.7, CA-PRO-04.2, CA-PRO-07.2, CA-PRO-07.7, CA-PRO-07.8, CA-PRO-08.1 |
| RN-PRO-10 | ajustada por D-042 | HU-PRO-06, HU-PRO-15, HU-PRO-16 | CA-PRO-06.1, CA-PRO-06.2, CA-PRO-06.5, CA-PRO-15.2, CA-PRO-16.1 |
| RN-PRO-11 | vigente | HU-PRO-04, HU-PRO-05 | CA-PRO-04.3, CA-PRO-05.1, CA-PRO-05.2, CA-PRO-05.3 |
| RN-PRO-12 | ajustada por D-042 | HU-PRO-09, HU-PRO-16 | CA-PRO-09.1, CA-PRO-16.1 |
| RN-PRO-13 | vigente | HU-PRO-07, HU-PRO-08, HU-PRO-11 | CA-PRO-07.5, CA-PRO-07.6, CA-PRO-08.3, CA-PRO-11.4 |
| RN-PRO-14 | ajustada por D-042 | HU-PRO-10, HU-PRO-16 | CA-PRO-10.1, CA-PRO-10.4, CA-PRO-10.6, CA-PRO-16.1 |
| RN-PRO-15 | vigente | HU-PRO-09, HU-PRO-10, HU-PRO-11 | CA-PRO-09.3, CA-PRO-10.5, CA-PRO-11.1 |
| RN-PRO-16 | vigente | HU-PRO-07, HU-PRO-09, HU-PRO-10, HU-PRO-11 | CA-PRO-07.3, CA-PRO-09.2, CA-PRO-10.3, CA-PRO-11.3 |
| RN-PRO-17 | vigente | HU-PRO-12 | CA-PRO-12.1, CA-PRO-12.4 |
| RN-PRO-18 | vigente | HU-PRO-12 | CA-PRO-12.2, CA-PRO-12.3, CA-PRO-12.5 |
| RN-PRO-19 | vigente | HU-PRO-13 | CA-PRO-13.1, CA-PRO-13.2 |
