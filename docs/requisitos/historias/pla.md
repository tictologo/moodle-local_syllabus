# Historias · HU-PLA · Planes de estudio, asignaturas y participaciones

Alcance: planes de estudio de cada programa (D-022), sus estados y operaciones (D-020), aprobación y verificación institucional, identidad y codificación de la asignatura (D-010, D-011, D-018), tipo de curso y requisitos opcionales (D-019), participaciones, asignaturas comunes por referencia (D-001, D-012), adopción de revisiones, dedicación de 48 horas por crédito (D-021), incorporación masiva (V-10) y vista del plan de estudios con estados de preparación y virtualización. El MVP no importa planes existentes (D-039).

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-PLA-01 | Registrar un plan de estudios del programa | Responsable académico | Debe |
| HU-PLA-02 | Clasificar el plan y restringir operaciones según su estado | Responsable académico | Debe |
| HU-PLA-03 | Aprobar el plan de estudios con el PDF del acta o acto | Responsable académico | Debe |
| HU-PLA-04 | Verificar institucionalmente la correspondencia del plan | Gestor curricular | Debe |
| HU-PLA-05 | Crear una asignatura con identidad, código y tipo de curso | Responsable académico | Debe |
| HU-PLA-06 | Validar la dedicación de 48 horas por crédito | Responsable académico | Debe |
| HU-PLA-07 | Registrar la participación de una asignatura en el plan | Responsable académico | Debe |
| HU-PLA-08 | Registrar prerrequisitos y correquisitos opcionales | Responsable académico | Debería |
| HU-PLA-09 | Incorporar una asignatura común por referencia | Responsable académico | Debe |
| HU-PLA-10 | Solicitar al departamento una asignatura nueva | Responsable académico | Debería |
| HU-PLA-11 | Relacionar la contribución a RAP del plan receptor | Responsable académico | Debe |
| HU-PLA-12 | Recibir aviso de nueva revisión y adoptarla explícitamente | Responsable académico | Debe |
| HU-PLA-13 | Incorporar asignaturas de forma masiva con validación previa | Responsable académico | Posterior |
| HU-PLA-14 | Consultar el plan de estudios con preparación y virtualización separadas | Responsable académico | Debe |
| HU-PLA-15 | Archivar una asignatura en lugar de eliminarla | Responsable académico | Debe |
| HU-PLA-16 | Evaluar el permiso efectivo en toda operación de planes y asignaturas | Responsable académico | Debe |

Datos de ejemplo usados en todo el archivo *(ficticio)*: programa Administración de Empresas (unidad 101), plan de estudios ADM-P1 y ADM-P2; departamento de Ciencias Básicas (unidad 104) con Matemáticas básicas 10401 y Estadística 10402; asignatura propia Gestión de proyectos 10106 (3 créditos, 48 h de acompañamiento directo + 96 h de trabajo independiente).

---

### HU-PLA-01 · Registrar un plan de estudios del programa

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de un programa, quiero registrar uno o varios planes de estudio con su código, denominación, estructura y acto de respaldo, para organizar las asignaturas del programa sobre una base institucional. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PLA-01, RN-PLA-02, RN-PLA-03, RN-PLA-05, RN-PLA-11 |
| Decisiones | D-022, D-039 |
| Depende de | HU-PRO (programa registrado con SNIES), HU-EQU (asignación de responsable académico) |

**Precondiciones:** el programa existe y está activo; el usuario tiene asignación vigente de responsable académico de ese programa (o de suplente, D-015).

**Flujo principal:** 1. El responsable abre Planes de estudio de su programa. 2. Crea un plan con código, denominación, referencia del acto o documento institucional y estructura (semestres, niveles, periodos u otra estructura del catálogo institucional). 3. Syllabus valida unicidad del código dentro del programa y guarda el plan en borrador. 4. El plan queda listado con su estado de aprobación y su clasificación.

**Excepciones:** E1 código ya usado en el mismo programa: se rechaza. E2 la unidad es un departamento: no se ofrece la opción y el servidor la rechaza. E3 estructura no incluida en el catálogo autorizado: se rechaza (catálogo, P-03). E4 el programa no tiene responsable académico asignado: se muestra la alerta de D-017 y no se habilita el registro.

**Criterios de aceptación**

- **CA-PLA-01.1** · Dado el programa Administración de Empresas (101) *(ficticio)* con el plan ADM-P1, cuando su responsable académico registra el plan ADM-P2 con denominación, referencia del acto y estructura «semestres» del catálogo, entonces el programa queda con dos planes de estudio y ADM-P2 queda en borrador.
- **CA-PLA-01.2** · Dado el plan ADM-P1 en el programa 101, cuando se intenta registrar otro plan con código ADM-P1 en el mismo programa, entonces el servidor lo rechaza con un error de código duplicado; el mismo código en otro programa sí se admite.
- **CA-PLA-01.3** · Dado un plan sin denominación, sin referencia del acto o sin estructura, cuando se intenta guardar, entonces el servidor rechaza el registro e indica el campo faltante.
- **CA-PLA-01.4** · (negativo de ámbito) Dado el departamento de Ciencias Básicas (104) *(ficticio)*, cuando su responsable académico invoca el servicio de creación de plan para la unidad 104, entonces el servidor lo rechaza porque un departamento no tiene planes de estudio.
- **CA-PLA-01.5** · (negativo de permisos) Dado un colaborador de cartas, un colaborador de insumos o un supervisor académico del programa 101, cuando invoca la creación de un plan por la interfaz, por AJAX o por servicio web, entonces recibe denegación de permiso y no se crea ningún registro.
- **CA-PLA-01.6** · (revisión explícita) Dado el alcance del MVP, cuando se revisa la interfaz de Planes de estudio, entonces no existe ninguna opción de importar planes existentes desde el consolidado institucional (D-039).
- **CA-PLA-01.7** · (D-042, D-043) Dado un programa de educación continua, cuando su responsable académico organiza sus cursos, entonces puede registrar un plan de estudios sin acto de registro calificado ni datos SNIES; la regla de 48 h por crédito (D-021) se aplica solo si el plan usa créditos.

**Pruebas:** PHPUnit `plan_service_test` (nombre tentativo) · Behat `@local_syllabus @pla`

---

### HU-PLA-02 · Clasificar el plan y restringir operaciones según su estado

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero clasificar cada plan como vigente, en transición o histórico, para que Syllabus solo permita las operaciones que corresponden a ese estado. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PLA-04, RN-PLA-16 |
| Decisiones | D-020, D-022 |
| Depende de | HU-PLA-01, HU-PLA-03 |

**Precondiciones:** plan aprobado (HU-PLA-03). Quién cambia la clasificación, con qué evidencia y qué transiciones se admiten: QN-PLA-1 (supuesto: el responsable académico, solo en el sentido vigente → en transición → histórico, con motivo).

**Flujo principal:** 1. El responsable cambia la clasificación del plan con motivo. 2. El servidor registra la transición en el historial. 3. Toda operación posterior sobre el plan se evalúa contra la tabla estado × operación.

| Operación | Vigente | En transición | Histórico |
| --- | --- | --- | --- |
| Nueva participación | Sí | No | No |
| Adopción de revisión (HU-PLA-12) | Sí | Sí | No |
| Solicitud de virtualización (HU-SOL) | Sí | Sí | No |
| Lectura | Sí | Sí | Sí |

**Excepciones:** E1 transición no admitida (p. ej., histórico → vigente): se rechaza (supuesto QN-PLA-1). E2 operación no admitida en el estado: se rechaza en servidor aunque la interfaz la muestre por caché.

**Criterios de aceptación**

- **CA-PLA-02.1** · Dado el plan ADM-P1 *(ficticio)* en transición, cuando el responsable académico intenta agregar una nueva participación, entonces el servidor la rechaza; y cuando adopta la revisión vigente de una asignatura ya incorporada, entonces la adopción se registra.
- **CA-PLA-02.2** · Dado el plan ADM-P1 histórico, cuando se intenta cualquier escritura (participación, adopción, contribución RAP, prerrequisito, solicitud de virtualización), entonces el servidor la rechaza y el plan sigue legible para quien tenga lectura.
- **CA-PLA-02.3** · Dado un plan vigente, cuando el responsable lo pasa a en transición con motivo, entonces el historial registra estado anterior, estado nuevo, motivo, usuario y fecha en America/Bogota.
- **CA-PLA-02.4** · (negativo de estado, supuesto QN-PLA-1) Dado un plan histórico, cuando se solicita pasarlo a vigente, entonces el servidor rechaza la transición.
- **CA-PLA-02.5** · (negativo de permisos) Dado un supervisor académico o el gestor curricular sin asignación de responsable, cuando intenta cambiar la clasificación del plan, entonces recibe denegación de permiso.
- **CA-PLA-02.6** · (revisión explícita) Dado el componente de interfaz del plan, cuando se revisa su código, entonces la disponibilidad de cada operación proviene del servidor y no de la lectura de botones visibles (contratos §01).

**Pruebas:** PHPUnit `plan_state_test` (matriz estado × operación, proveedor de datos) · Behat `@local_syllabus @pla`

---

### HU-PLA-03 · Aprobar el plan de estudios con el PDF del acta o acto

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero confirmar explícitamente el plan de estudios adjuntando el PDF del acta o acto que lo respalda, para que quede aprobado con evidencia ante reclamaciones o auditorías. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PLA-12, RN-PLA-03, RN-PLA-26, RN-APR-17 |
| Decisiones | D-016 (ampliada por Q-32), D-021, D-015, D-017 |
| Depende de | HU-PLA-01, HU-PLA-06, HU-PLA-07, HU-APR |

**Precondiciones:** plan en borrador con al menos una participación; usuario con asignación vigente de responsable académico (o suplente) del programa.

**Flujo principal:** 1. El responsable revisa el plan y sus participaciones. 2. Adjunta el PDF del acta del comité curricular o del acto que respalda el plan (*D-016 ampliada por Q-32*). 3. Confirma. 4. El servidor valida dedicación de todas las asignaturas propias del plan (HU-PLA-06) y la presencia del PDF. 5. El plan queda aprobado y clasificado como vigente (supuesto QN-PLA-1); la decisión registra usuario, calidad (principal o suplente), fecha y archivo.

**Excepciones:** E1 sin PDF o archivo que no es PDF: se rechaza. E2 alguna asignatura propia con dedicación inconsistente: bloquea la aprobación, el borrador se conserva. E3 unidad sin responsable académico: la aprobación queda en cola (D-017). E4 cambio estructural posterior a la aprobación: ver QN-PLA-2.

**Criterios de aceptación**

- **CA-PLA-03.1** · Dado el plan ADM-P2 *(ficticio)* en borrador con todas sus asignaturas propias consistentes, cuando el responsable adjunta un PDF y confirma, entonces el plan queda aprobado y el PDF queda guardado en el área de archivos de evidencia del plan, descargable solo por quien tiene lectura del plan.
- **CA-PLA-03.2** · Dado el plan en borrador, cuando el responsable confirma sin adjuntar PDF o adjunta un archivo de otro tipo, entonces el servidor rechaza la aprobación y el plan sigue en borrador (*D-016 ampliada por Q-32*).
- **CA-PLA-03.3** · Dado un plan que incluye Gestión de proyectos 10106 *(ficticio)* con 3 créditos y 48 + 80 horas, cuando se confirma la aprobación, entonces el servidor la bloquea indicando la asignatura inconsistente, y el plan sigue editable en borrador (D-021).
- **CA-PLA-03.4** · (revisión explícita) Dado un plan aprobado, cuando se revisa la decisión registrada, entonces Syllabus no muestra ninguna validación del contenido del PDF: solo conserva el archivo, su nombre, su tamaño, quién lo adjuntó y cuándo (D-016).
- **CA-PLA-03.5** · Dado un suplente del responsable académico con asignación cuyo primer día es hoy en America/Bogota, cuando aprueba a las 00:00:00 de ese día, entonces la aprobación queda registrada «en calidad de suplente»; y dado el día siguiente a la fecha final de la suplencia, cuando el mismo usuario intenta aprobar, entonces recibe denegación (D-015).
- **CA-PLA-03.6** · (negativo de permisos) Dado el responsable académico principal durante una suplencia vigente, un colaborador de cartas o el gestor curricular, cuando intenta aprobar el plan, entonces el servidor lo deniega.
- **CA-PLA-03.7** · Dado que el responsable aprueba de forma agrupada dos planes, cuando se confirma, entonces cada plan conserva su propia decisión identificada y su propio PDF, y el rechazo de uno por inconsistencia no aprueba parcialmente al otro sin su propia confirmación (RN-APR-17).
- **CA-PLA-03.8** · (concurrencia) Dadas dos confirmaciones simultáneas del mismo plan, cuando ambas llegan al servidor, entonces solo una queda registrada como aprobación y la otra recibe un error de estado.

**Pruebas:** PHPUnit `plan_approval_test` · Behat `@local_syllabus @pla @_file_upload`

---

### HU-PLA-04 · Verificar institucionalmente la correspondencia del plan

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero verificar que el plan registrado corresponde con el plan oficialmente aprobado, para que esa verificación quede independiente de la aprobación académica y habilite las solicitudes que la exigen. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PLA-15, RN-PLA-12 |
| Decisiones | D-022 |
| Depende de | HU-PLA-03 |

**Precondiciones:** plan aprobado. Estados de la verificación y efecto de un cambio posterior: QN-PLA-11 (supuesto: sin verificar · verificada · con observaciones; un cambio estructural vuelve a «sin verificar»).

**Flujo principal:** 1. El gestor curricular abre el plan aprobado. 2. Compara con el acto registrado. 3. Marca «verificada» o «con observaciones» con texto obligatorio en el segundo caso. 4. El historial registra la verificación.

**Excepciones:** E1 plan en borrador: no se admite verificación. E2 observaciones sin texto: se rechaza.

**Criterios de aceptación**

- **CA-PLA-04.1** · Dado el plan ADM-P2 *(ficticio)* aprobado y sin verificar, cuando el gestor curricular lo marca como verificado, entonces la verificación queda registrada con usuario y fecha, y la aprobación académica no cambia.
- **CA-PLA-04.2** · Dado un plan aprobado, cuando el gestor curricular lo marca «con observaciones» sin texto, entonces el servidor lo rechaza.
- **CA-PLA-04.3** · Dado un plan verificado, cuando se consulta desde el flujo de solicitud de virtualización, entonces el servicio expone el estado de verificación para la validación de RN-SOL-04.
- **CA-PLA-04.4** · (negativo de estado) Dado un plan en borrador, cuando el gestor curricular intenta verificarlo, entonces el servidor lo rechaza.
- **CA-PLA-04.5** · (negativo de permisos) Dado el responsable académico del programa, cuando intenta marcar la verificación institucional de su propio plan, entonces recibe denegación; y dado el gestor curricular, cuando intenta aprobar el plan, entonces también recibe denegación (sin aprobación académica por defecto).

**Pruebas:** PHPUnit `plan_verification_test` · Behat `@local_syllabus @pla`

---

### HU-PLA-05 · Crear una asignatura con identidad, código y tipo de curso

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero crear una asignatura con identidad estable, código generado y tipo de curso, para que cada curso distinto tenga un solo código y un solo propietario en todos los planes donde aparezca. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PLA-06, RN-PLA-07, RN-PLA-10, RN-PLA-19, RN-PLA-11, RN-PLA-30 |
| Decisiones | D-010, D-011, D-018, D-019 (a), D-056 |
| Depende de | HU-PRO (unidad con código), catálogo de tipo de curso (HU-PRO o administración) |

**Precondiciones:** unidad propietaria activa (programa o departamento) con código de tres dígitos; catálogo de tipo de curso cargado.

**Flujo principal:** 1. El responsable registra nombre, Código SUI (obligatorio), créditos, horas de acompañamiento directo, horas de trabajo independiente y tipo de curso. 2. El servidor asigna el siguiente consecutivo de dos dígitos de la unidad (p. ej., 10106) de forma atómica. 3. La asignatura queda en borrador, sin nivel ni carácter (que pertenecen a la participación). 4. La confirmación de la identidad sigue la validación de HU-PLA-06.

**Excepciones:** E1 sin tipo de curso: se rechaza (D-019). E2 la unidad agotó el consecutivo 99: la creación se bloquea con aviso de que el gestor curricular debe asignar un nuevo código de unidad (D-018; ver QN-PLA-8). E3 se pretende «una variante» con otro creditaje: no existe esa opción; se crea otra asignatura (D-011).

**Criterios de aceptación**

- **CA-PLA-05.1** · Dada la unidad 101 *(ficticio)* con último consecutivo 10105, cuando el responsable crea Gestión de proyectos con tipo de curso «regular», entonces recibe el código 10106 y la asignatura no tiene nivel ni carácter propios.
- **CA-PLA-05.2** · Dada una asignatura sin tipo de curso o con un tipo inexistente en el catálogo, cuando se guarda, entonces el servidor la rechaza.
- **CA-PLA-05.3** · (concurrencia) Dadas dos creaciones simultáneas en la unidad 101, cuando ambas se confirman, entonces reciben códigos distintos y consecutivos y ninguno se repite (CA-18 de contratos).
- **CA-PLA-05.4** · Dada la unidad 104 con el consecutivo 10499 usado, cuando se intenta crear otra asignatura en 104, entonces el servidor bloquea la creación con el aviso de agotamiento y no genera 104100 ni ningún código de seis dígitos.
- **CA-PLA-05.5** · Dada Gestión de proyectos 10106 participando en ADM-P1 y ADM-P2, cuando se consulta la asignatura, entonces existe un único registro de identidad con un único código y una única unidad propietaria, con dos participaciones (D-010).
- **CA-PLA-05.6** · Dada una asignatura existente, cuando el responsable necesita otros créditos o propósitos, entonces la interfaz y el servicio no ofrecen variante: la única vía es crear una asignatura nueva con código propio; el servicio rechaza cambiar los créditos de una asignatura ya confirmada que tenga cartas aprobadas (D-011).
- **CA-PLA-05.7** · (negativo de permisos) Dado el responsable académico del programa 101, cuando intenta crear una asignatura con unidad propietaria 104, entonces el servidor lo rechaza por estar fuera de su ámbito.
- **CA-PLA-05.8** · (negativo de permisos) Dado un colaborador de cartas con asignación vigente sobre 10106, cuando intenta crear o editar la identidad de una asignatura, entonces recibe denegación (RN-PLA-11).
- **CA-PLA-05.9** · (D-056) Dado el formulario de creación de asignatura, cuando el responsable intenta guardar Gestión de proyectos sin Código SUI, entonces el servidor la rechaza e informa el campo faltante; con el Código SUI «PSM 033» *(ficticio)* se crea con el código de asignatura 10106; la misma exigencia rige al crear la asignatura desde una nueva malla o plan y al atender una solicitud de asignatura nueva (HU-PLA-10).
- **CA-PLA-05.10** · (D-056) Dada la asignatura 10106 con Código SUI «PSM 033» *(ficticio)*, cuando el responsable lo cambia, entonces el código 10106 no cambia, no se crea versión curricular ni revisión de carta y el cambio queda en el historial con su autor; si intenta dejarlo vacío, se rechaza. El valor se guarda normalizado (mayúsculas, un solo espacio) según Q-57.
- **CA-PLA-05.11** · (D-069) Dado un Código SUI «psm033» *(ficticio)*, cuando se guarda, entonces se normaliza a «PSM 033»; un código «PS 33» o uno ya existente en la unidad guarda la asignatura con un aviso visible, sin bloquear.

**Pruebas:** PHPUnit `course_subject_service_test`, `code_generator_test` (concurrencia) · Behat `@local_syllabus @pla`

---

### HU-PLA-06 · Validar la dedicación de 48 horas por crédito

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero que Syllabus compare créditos × 48 con la suma de horas de acompañamiento directo y de trabajo independiente, para no aprobar ninguna asignatura ni plan con una dedicación inconsistente. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-PLA-26 (absorbe RN-PLA-08), RN-PLA-31 |
| Decisiones | D-021, D-011, D-058 |
| Depende de | HU-PLA-05 |

**Precondiciones:** asignatura con créditos y ambas horas registradas.

**Flujo principal:** 1. Al guardar, el servidor calcula créditos × 48 y la suma de horas. 2. Si no coinciden, guarda el borrador y muestra la inconsistencia. 3. Al confirmar la asignatura o aprobar un plan que la contenga, una inconsistencia bloquea.

**Excepciones:** E1 cualquier intento de marcar «no aplica»: no existe la opción (D-021).

**Criterios de aceptación**

- **CA-PLA-06.1** · Dada una asignatura de 3 créditos *(ficticio)* con 48 + 96 horas, cuando se valida, entonces pasa (144 = 3 × 48).
- **CA-PLA-06.2** · Dada una asignatura de 3 créditos con 72 + 72 horas, cuando se valida, entonces pasa: no se impone proporción 2:1.
- **CA-PLA-06.3** · Dada una asignatura de 3 créditos con 48 + 80 horas, cuando se guarda, entonces queda en borrador con la inconsistencia visible; y cuando se intenta confirmarla, entonces el servidor bloquea la confirmación.
- **CA-PLA-06.4** · (negativo) Dado el formulario y el servicio de asignatura, cuando se busca un campo o parámetro para exceptuar la regla, entonces no existe; enviar un parámetro desconocido de excepción no altera la validación.
- **CA-PLA-06.5** · (revisión explícita) Dada la carta descriptiva de la asignatura, cuando se revisa su apartado de identificación, entonces créditos y horas se muestran en solo lectura desde la identidad (RN-CAR-55) y la carta no puede modificarlos.
- **CA-PLA-06.6** · (D-058) Dada una asignatura virtual de 3 créditos con 48 + 96 horas *(ficticio)*, cuando se guarda con 20 horas sincrónicas y 28 asincrónicas, entonces pasa (20 + 28 = 48); con 20 + 20 queda en borrador con la inconsistencia visible y el servidor bloquea la confirmación y la aprobación del plan que la contiene.
- **CA-PLA-06.7** · (D-058) Dada una asignatura presencial, cuando se guarda, entonces no se piden ni se admiten horas sincrónicas y asincrónicas; cuando se cambia su modalidad a virtual, entonces el desglose pasa a ser obligatorio para confirmarla (modalidad de la asignatura: Q-58).
- **CA-PLA-06.8** · (D-058) Dada una asignatura virtual, cuando se calcula créditos × 48 y la proporción de referencia del programa (D-044 a), entonces se usa el total de acompañamiento directo; el desglose en sincrónicas y asincrónicas no cambia ninguno de los dos cálculos.
- **CA-PLA-06.9** · (revisión explícita) Dado el formulario de la asignatura y su ayuda, cuando se revisa, entonces el acompañamiento directo se describe como tiempo del profesor con los estudiantes ligado a su dedicación contractual al curso, y no existe ningún campo, validación ni cálculo de contrato, pago ni carga docente en Syllabus.
- **CA-PLA-06.10** · (D-069) Dada una asignatura virtual con 48 horas de acompañamiento directo, cuando se registran 20 sincrónicas y 28 asincrónicas, entonces las 28 asincrónicas cuentan como acompañamiento directo; con modalidad híbrida no se pide el desglose por ahora (Q-58, A8).

**Pruebas:** PHPUnit `dedication_validator_test` (proveedor de datos con los casos de CA-05 de contratos) · Behat `@local_syllabus @pla`

---

### HU-PLA-07 · Registrar la participación de una asignatura en el plan

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico del programa, quiero registrar cada asignatura en el plan con su nivel, su carácter obligatorio o electivo y su revisión adoptada, para que el plan describa el contexto curricular sin alterar la identidad de la asignatura. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PLA-21, RN-PLA-06, RN-PLA-09 |
| Decisiones | D-019 (ampliada por Q-33), D-020, D-014 |
| Depende de | HU-PLA-01, HU-PLA-05 |

**Precondiciones:** plan vigente o en borrador; asignatura propia del programa o común del departamento (HU-PLA-09).

**Flujo principal:** 1. El responsable elige la asignatura. 2. Indica nivel según la estructura del plan y carácter obligatorio o electivo. 3. Si la asignatura tiene carta vigente, la participación adopta esa revisión; si no, queda sin revisión adoptada. 4. El servidor guarda la participación.

**Excepciones:** E1 la asignatura ya participa en el plan: se rechaza (RN-PLA-09; excepciones institucionales en QN-PLA-9). E2 nivel fuera de la estructura del plan: se rechaza. E3 plan en transición o histórico: se rechaza (D-020).

**Criterios de aceptación**

- **CA-PLA-07.1** · Dado ADM-P2 *(ficticio)* vigente, cuando el responsable incorpora 10106 en el semestre 5 como obligatoria, entonces la participación registra plan, asignatura, nivel 5, carácter obligatorio y la revisión vigente adoptada, y la identidad de 10106 no cambia.
- **CA-PLA-07.2** · Dada 10106 obligatoria en ADM-P1, cuando se incorpora como electiva en ADM-P2, entonces cada participación conserva su propio carácter y la asignatura conserva un único tipo de curso (*D-019 ampliada por Q-33*).
- **CA-PLA-07.3** · Dada 10106 ya incorporada en ADM-P2, cuando se intenta incorporarla de nuevo, entonces el servidor la rechaza por código duplicado en el plan.
- **CA-PLA-07.4** · Dado un plan de 10 semestres, cuando se indica el nivel 11, entonces el servidor lo rechaza.
- **CA-PLA-07.5** · (negativo de estado) Dado ADM-P1 en transición, cuando se intenta incorporar una asignatura, entonces el servidor la rechaza (D-020).
- **CA-PLA-07.6** · (negativo de permisos) Dado el supervisor académico del programa 101 o un colaborador de insumos de 10106, cuando intenta crear, editar o retirar una participación, entonces recibe denegación.

**Pruebas:** PHPUnit `participation_service_test` · Behat `@local_syllabus @pla`

---

### HU-PLA-08 · Registrar prerrequisitos y correquisitos opcionales

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero registrar por excepción prerrequisitos o correquisitos entre asignaturas del mismo plan con un selector con buscador, para reflejar las pocas dependencias que la estructura curricular contempla. |
| Prioridad | Debería |
| Tipo | Funcional |
| RN | RN-PLA-21 (RN nuevas propuestas en QN-PLA-3) |
| Decisiones | D-019 (b), D-020 |
| Depende de | HU-PLA-07 |

**Precondiciones:** ambas asignaturas tienen participación en el mismo plan.

**Flujo principal:** 1. En la participación, el responsable abre «Requisitos». 2. El selector con buscador lista solo asignaturas con participación en ese plan. 3. Elige tipo (prerrequisito o correquisito). 4. El servidor valida y guarda.

**Excepciones:** E1 asignatura de otro plan o inexistente: se rechaza. E2 relación consigo misma: se rechaza. E3 ciclo de prerrequisitos: se rechaza (propuesta QN-PLA-3). E4 retirar una participación que es requisito de otra: se exige retirar antes la relación (propuesta QN-PLA-3).

**Criterios de aceptación**

- **CA-PLA-08.1** · Dado ADM-P2 *(ficticio)* con 10401 y 10402, cuando el responsable registra 10401 como prerrequisito de 10402, entonces la relación queda guardada solo en ADM-P2 y no aparece en ADM-P1.
- **CA-PLA-08.2** · Dada una participación sin requisitos, cuando se aprueba el plan, entonces la ausencia de requisitos no genera error ni advertencia (opcionales).
- **CA-PLA-08.3** · Dado el selector de ADM-P2, cuando se busca «Estad», entonces solo aparecen asignaturas con participación en ADM-P2; y cuando se envía al servicio el identificador de una asignatura que no participa en ADM-P2, entonces el servidor lo rechaza.
- **CA-PLA-08.4** · Dado 10401 como prerrequisito de 10402, cuando se intenta registrar 10402 como prerrequisito de 10401, o una asignatura como requisito de sí misma, entonces el servidor lo rechaza (propuesta QN-PLA-3).
- **CA-PLA-08.5** · (negativo de estado) Dado ADM-P1 histórico, cuando se intenta agregar o quitar un requisito, entonces el servidor lo rechaza.
- **CA-PLA-08.6** · (negativo de permisos) Dado el responsable académico de otro programa, cuando intenta registrar un requisito en ADM-P2, entonces recibe denegación por ámbito.

**Pruebas:** PHPUnit `requisite_service_test` · Behat `@local_syllabus @pla @javascript`

---

### HU-PLA-09 · Incorporar una asignatura común por referencia

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de un programa, quiero incorporar a mi plan una asignatura común del departamento por referencia, para usarla con su mismo código sin asumir autoridad sobre su carta, sus insumos ni su solicitud de virtualización. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PLA-20, RN-PLA-10, RN-PLA-22 |
| Decisiones | D-001, D-010, D-012 |
| Depende de | HU-PLA-05 (asignatura del departamento), HU-PLA-07 |

**Precondiciones:** la asignatura común existe en el catálogo del departamento y está activa.

**Flujo principal:** 1. El responsable del programa busca en el catálogo de asignaturas comunes. 2. Elige Matemáticas básicas 10401 *(ficticio)*. 3. Registra la participación (HU-PLA-07). 4. La participación adopta la revisión vigente de su carta, si existe.

**Excepciones:** E1 asignatura archivada: no se ofrece. E2 intento de editar identidad, carta, insumos o solicitud de la asignatura común desde el programa: se rechaza.

**Criterios de aceptación**

- **CA-PLA-09.1** · Dada 10401 del departamento 104, cuando el responsable de 101 la incorpora a ADM-P2, entonces la participación referencia la misma identidad 10401, con unidad propietaria 104 y sin crear ni recodificar asignatura.
- **CA-PLA-09.2** · Dada 10401 incorporada en ADM-P2, cuando el responsable de 101 abre la carta, entonces la ve en solo lectura y puede editar únicamente nivel, carácter y contribución a RAP de su participación.
- **CA-PLA-09.3** · (negativo de permisos) Dado el responsable de 101, cuando invoca por servicio la edición de la carta, de los insumos, de la identidad o de una solicitud de virtualización de 10401, entonces el servidor lo deniega (D-001, D-012).
- **CA-PLA-09.4** · Dada 10401 incorporada en dos programas, cuando el departamento consulta la asignatura, entonces ve la lista de planes receptores con su revisión adoptada.
- **CA-PLA-09.5** · (negativo de estado) Dado un plan en transición, cuando se intenta incorporar 10401, entonces el servidor lo rechaza (D-020).

**Pruebas:** PHPUnit `common_subject_incorporation_test` · Behat `@local_syllabus @pla` (CA-04 de contratos)

---

### HU-PLA-10 · Solicitar al departamento una asignatura nueva

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de un programa, quiero solicitar al departamento una asignatura común con otros créditos, horas o propósitos, para que el departamento la cree como asignatura nueva sin que yo edite la existente. |
| Prioridad | Debería |
| Tipo | Funcional |
| RN | RN-PLA-25, RN-PLA-10 |
| Decisiones | D-011, D-001, D-012 |
| Depende de | HU-PLA-05, HU-PLA-09 |

**Precondiciones:** registro y estados de la solicitud y vínculo de procedencia pendientes de definir (D-011, pendiente derivado): se aplica la propuesta de QN-PLA-5.

**Flujo principal (propuesta QN-PLA-5):** 1. El responsable del programa crea una solicitud al departamento con motivo, créditos, horas y propósitos deseados y, opcionalmente, la asignatura de procedencia. 2. La envía; el responsable académico del departamento recibe notificación. 3. El departamento la atiende creando una asignatura nueva (HU-PLA-05) con vínculo «procede de» opcional, o la rechaza con motivo. 4. El programa recibe la respuesta y puede incorporar la nueva asignatura (HU-PLA-09).

**Excepciones:** E1 rechazo sin motivo: se rechaza. E2 la asignatura de procedencia es de otro departamento: el vínculo se admite solo como referencia de lectura.

**Criterios de aceptación**

- **CA-PLA-10.1** · Dada 10401 *(ficticio)* de 3 créditos, cuando el responsable de 101 solicita una versión de 4 créditos con procedencia 10401, entonces la solicitud queda enviada al departamento 104 y 10401 no cambia.
- **CA-PLA-10.2** · Dada la solicitud atendida, cuando el departamento crea la asignatura, entonces recibe un código nuevo de la unidad 104 (p. ej., 10403) y el vínculo «procede de 10401», sin carta ni participaciones ni contribuciones copiadas; el departamento crea luego su carta desde cero o a partir de otra (HU-CAR-14) (ajustado por D-093 c).
- **CA-PLA-10.3** · Dada una solicitud sin asignatura de procedencia, cuando se atiende, entonces la asignatura nueva se crea sin vínculo y la solicitud queda cerrada como atendida.
- **CA-PLA-10.4** · (negativo de permisos) Dado el responsable de 101, cuando intenta crear la asignatura nueva con unidad propietaria 104 o cerrar como atendida su propia solicitud, entonces el servidor lo deniega (D-011).
- **CA-PLA-10.5** · (negativo) Dado el responsable de 104, cuando rechaza una solicitud sin motivo, entonces el servidor lo impide.

**Pruebas:** PHPUnit `subject_request_service_test` · Behat `@local_syllabus @pla`

---

### HU-PLA-11 · Relacionar la contribución a RAP del plan receptor

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico del plan receptor, quiero relacionar los objetivos de la revisión adoptada de una asignatura con los RAP de mi programa, para registrar su contribución y consultar la matriz de articulación sin tocar la carta del propietario. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PLA-22, RN-PLA-24 |
| Decisiones | D-001, D-012, D-023 |
| Depende de | HU-PLA-07, HU-PLA-09, HU-PRO (RAP aprobados), HU-CAR (objetivos) |

**Precondiciones:** participación con revisión adoptada; RAP del programa aprobados. Quién relaciona y cómo se revalida (vacío V-04): se aplica la propuesta de QN-PLA-6.

**Flujo principal:** 1. En la participación, el responsable del receptor ve los objetivos de la revisión adoptada en solo lectura. 2. Relaciona cada objetivo con uno o más RAP del programa receptor. 3. Confirma la contribución. 4. La matriz de articulación se deriva de esas relaciones.

**Excepciones:** E1 RAP de otro programa o no aprobado: se rechaza. E2 participación sin revisión adoptada: no se admite contribución hasta adoptar.

**Criterios de aceptación**

- **CA-PLA-11.1** · Dada 10401 *(ficticio)* adoptada en ADM-P2 con revisión 10401A r1, cuando el responsable de 101 relaciona el objetivo 1 con el RAP 3 de Administración de Empresas y confirma, entonces la relación pertenece a la participación de ADM-P2 y no se ve en otros planes receptores.
- **CA-PLA-11.2** · Dadas contribuciones confirmadas, cuando se consulta la matriz de articulación del plan, entonces muestra la cobertura por RAP y por asignatura derivada de las relaciones, sin pedir niveles Introduce/Desarrolla/Consolida.
- **CA-PLA-11.3** · Dado el selector de RAP, cuando se envía un RAP de otro programa, entonces el servidor lo rechaza.
- **CA-PLA-11.4** · (negativo de permisos) Dado el responsable académico del departamento 104, cuando intenta registrar o confirmar la contribución de 10401 a los RAP de 101, entonces recibe denegación (RN-PLA-22).
- **CA-PLA-11.5** · (negativo de permisos) Dado el responsable de 101, cuando intenta modificar el texto de un objetivo de 10401, entonces recibe denegación.
- **CA-PLA-11.6** · (negativo de estado) Dado ADM-P1 histórico, cuando se intenta cambiar una contribución, entonces el servidor la rechaza.

**Pruebas:** PHPUnit `rap_contribution_service_test`, `articulation_matrix_test` · Behat `@local_syllabus @pla`

---

### HU-PLA-12 · Recibir aviso de nueva revisión y adoptarla explícitamente

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de un plan receptor, quiero recibir aviso cuando el departamento aprueba una nueva revisión de una asignatura común y adoptarla solo por decisión explícita, para mantener mi plan alineado sin cambios automáticos ni efectos sobre proyectos pasados. |
| Prioridad | Debe |
| Tipo | Integración |
| RN | RN-PLA-23, RN-PLA-22 |
| Decisiones | D-012, D-014, D-020, D-013 |
| Depende de | HU-PLA-09, HU-PLA-11, HU-CAR (aprobación de revisión), HU-GEN (notificaciones) |

**Precondiciones:** participación con una revisión adoptada anterior a la vigente.

**Flujo principal:** 1. Al aprobarse la nueva revisión vigente, Syllabus emite un evento y notifica a los responsables de los planes receptores con revisión anterior (D-012). 2. La participación muestra «revisión nueva disponible». 3. El responsable revisa las diferencias y confirma su aplicabilidad. 4. La participación pasa a la nueva revisión; las contribuciones RAP se tratan según QN-PLA-6. 5. Las solicitudes y proyectos ya fijados no cambian.

**Excepciones:** E1 adoptar una revisión no vigente: se rechaza (D-014). E2 plan histórico: se rechaza. E3 el receptor no adopta: conserva la anterior y queda fuera de la solicitud única del departamento hasta adoptar (D-012; ver HU-SOL).

**Criterios de aceptación**

- **CA-PLA-12.1** · Dada 10401 *(ficticio)* adoptada en ADM-P2 con 10401A r1, cuando el departamento aprueba 10401A r2 como vigente, entonces el responsable de 101 recibe una notificación por la Messaging API y la participación muestra el aviso; la revisión adoptada sigue siendo r1.
- **CA-PLA-12.2** · Dado el aviso, cuando el responsable confirma la aplicabilidad y adopta r2, entonces la participación registra r2, quién adoptó, cuándo (America/Bogota) y la revisión anterior en el historial.
- **CA-PLA-12.3** · Dado un proyecto o solicitud que fijó 10401A r1, cuando ADM-P2 adopta r2, entonces la referencia fijada del proyecto o solicitud sigue siendo r1.
- **CA-PLA-12.4** · (negativo de estado) Dada una revisión que ya no es vigente, cuando se intenta adoptarla, entonces el servidor lo rechaza; y dado ADM-P1 histórico, cuando se intenta adoptar cualquier revisión, entonces también lo rechaza.
- **CA-PLA-12.5** · Dado ADM-P1 en transición, cuando su responsable adopta la revisión vigente, entonces la adopción se registra (D-020).
- **CA-PLA-12.6** · (negativo de permisos) Dado el responsable del departamento 104, cuando intenta adoptar r2 en nombre de ADM-P2, entonces recibe denegación.
- **CA-PLA-12.7** · (técnico) Dada la aprobación de una revisión, cuando se ejecuta, entonces se dispara un evento de Syllabus de nueva revisión vigente con identificadores de asignatura y revisión, consumible por Virtualización sin leer tablas (D-004).

**Pruebas:** PHPUnit `revision_adoption_test`, `revision_notification_test` (sink de mensajes y eventos) · Behat `@local_syllabus @pla`

---

### HU-PLA-13 · Incorporar asignaturas de forma masiva con validación previa

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero cargar un archivo con varias asignaturas y participaciones y ver su validación antes de confirmar, para construir un plan sin errores ni cargas parciales. |
| Prioridad | Posterior (D-039 deja la captura del piloto a mano; confirmar en QN-PLA-7) |
| Tipo | Funcional |
| RN | RN-PLA-13, RN-PLA-26, RN-PLA-09, RN-PLA-19 |
| Decisiones | D-039, D-019, D-021 |
| Depende de | HU-PLA-05, HU-PLA-06, HU-PLA-07, HU-PLA-09 |

**Precondiciones:** plan vigente o en borrador. Formato, validaciones y reversión (vacío V-10): se aplica la propuesta de QN-PLA-7.

**Flujo principal (propuesta QN-PLA-7):** 1. El responsable descarga la plantilla CSV (UTF-8). 2. Sube el archivo. 3. Syllabus muestra una vista previa fila a fila con errores y advertencias, sin escribir nada. 4. Si no hay errores, el responsable confirma y todo se guarda en una sola transacción, en borrador. 5. Hasta que se apruebe el plan, el lote completo puede revertirse como unidad.

**Excepciones:** E1 alguna fila con error: no se permite confirmar. E2 asignatura común referenciada por código inexistente: error de fila. E3 fallo durante la escritura: se revierte todo.

**Criterios de aceptación**

- **CA-PLA-13.1** · Dado un CSV *(ficticio)* con 5 filas válidas, cuando se sube, entonces la vista previa muestra 5 filas válidas y la base de datos no cambia hasta la confirmación.
- **CA-PLA-13.2** · Dado un CSV con una fila de 3 créditos y 48 + 80 horas, una fila sin tipo de curso y una fila que repite un código ya presente en el plan, cuando se valida, entonces cada fila muestra su error y la confirmación queda deshabilitada en servidor.
- **CA-PLA-13.3** · Dado un fallo simulado en la fila 4 durante la confirmación, cuando se ejecuta, entonces no queda ninguna de las 5 filas guardada.
- **CA-PLA-13.4** · Dado un lote confirmado y el plan aún en borrador, cuando el responsable revierte el lote, entonces se eliminan las asignaturas y participaciones creadas por él, y las asignaturas comunes referenciadas no cambian.
- **CA-PLA-13.5** · (negativo de estado) Dado un plan en transición o histórico, cuando se sube un lote, entonces el servidor rechaza la operación.
- **CA-PLA-13.6** · (negativo de permisos) Dado un supervisor académico, cuando intenta subir o confirmar un lote, entonces recibe denegación.

**Pruebas:** PHPUnit `bulk_incorporation_test` · Behat `@local_syllabus @pla @_file_upload`

---

### HU-PLA-14 · Consultar el plan de estudios con preparación y virtualización separadas

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico (o supervisor académico) de un programa, quiero ver la malla del plan con el estado de preparación curricular y el de virtualización de cada asignatura por separado e indicadores sobre asignaturas únicas, para saber qué cursos tiene realmente virtualizados cada plan, antiguo o nuevo. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-PLA-17, RN-PLA-18, RN-PLA-24, RN-PLA-27, RN-PLA-30 |
| Decisiones | D-022, D-003, D-012, D-002, D-031, D-056, D-057 |
| Depende de | HU-PLA-07, HU-PLA-09, HU-SEG (estados simulados), HU-CAR, HU-INS |

**Precondiciones:** plan con participaciones. En el MVP los estados de virtualización son simulados (D-003). Qué cuenta como «virtualizado»: QN-PLA-12.

**Flujo principal:** 1. El usuario abre el plan. 2. Ve por nivel cada asignatura con dos indicadores independientes: preparación (carta, insumos) y virtualización (estado del proyecto simulado o «no disponible»). 3. Ve indicadores del plan: asignaturas únicas, cartas vigentes, entregas aprobadas, asignaturas virtualizadas. 4. Puede filtrar «virtualizadas».

**Excepciones:** E1 estado externo no disponible: se muestra «no disponible», nunca «sin virtualizar».

**Criterios de aceptación**

- **CA-PLA-14.1** · Dada 10106 *(ficticio)* con carta vigente y proyecto simulado en «mediación», cuando se ve ADM-P2, entonces la asignatura muestra preparación «carta vigente» y virtualización «mediación» como dos indicadores separados.
- **CA-PLA-14.2** · Dado ADM-P2 con 10 participaciones de 10 asignaturas únicas, donde 10401 tiene dos proyectos y dos versiones curriculares, cuando se calculan los indicadores, entonces el denominador es 10 y 10401 cuenta una sola vez.
- **CA-PLA-14.3** · Dados ADM-P1 (en transición) y ADM-P2 (vigente), cuando se consulta cada plan, entonces cada uno muestra su propia cuenta y lista de asignaturas virtualizadas según el criterio de QN-PLA-12 (D-022).
- **CA-PLA-14.4** · Dada 10401 incorporada en ADM-P2 y registrada como contexto de uso en la solicitud del departamento, cuando el responsable de 101 consulta el plan, entonces ve en lectura el estado y el porcentaje de avance de su virtualización (D-012), sin acciones sobre la solicitud.
- **CA-PLA-14.5** · Dado que Virtualización no responde, cuando se consulta el plan, entonces el estado de virtualización se muestra «no disponible» y la vista de preparación sigue funcionando.
- **CA-PLA-14.6** · (revisión explícita) Dada la vista del plan, cuando se revisa, entonces no existe ninguna acción de asignar prioridad ni reservar turno de virtualización (RN-PLA-27, D-031).
- **CA-PLA-14.7** · (negativo de ámbito) Dado un supervisor académico del programa 102, cuando abre por enlace directo un plan de 101, entonces recibe denegación; y dado un usuario con capacidad de Recepción CREA, cuando lo abre, entonces lo ve en lectura incluidos borradores (D-002).
- **CA-PLA-14.8** · (D-056) Dada la lista del plan, cuando se consulta, entonces cada asignatura aparece en una sola fila con su código de asignatura y su Código SUI en columnas separadas, junto con tipo de curso, carácter (obligatorio o electivo), nivel, preparación y virtualización, y los niveles se distinguen como bloques separados; el Código SUI no se usa para agrupar ni para calcular indicadores.

**Pruebas:** PHPUnit `plan_indicators_test` · Behat `@local_syllabus @pla`

---

### HU-PLA-15 · Archivar una asignatura en lugar de eliminarla

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero archivar una asignatura que tiene historia curricular, para conservar sus cartas, entregas y proyectos sin que vuelva a ofrecerse en planes nuevos. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-PLA-16 |
| Decisiones | D-020, D-038 |
| Depende de | HU-PLA-05 |

**Precondiciones:** asignatura de la unidad del usuario.

**Flujo principal:** 1. El responsable pide eliminar o archivar. 2. Si la asignatura tiene cartas aprobadas, entregas o proyectos, solo se ofrece archivar, con motivo. 3. Si no tiene nada asociado y está en borrador, puede eliminarse.

**Excepciones:** E1 participación en un plan vigente: ver QN-PLA-13 (supuesto: se exige retirarla antes del plan vigente; las de planes históricos se conservan).

**Criterios de aceptación**

- **CA-PLA-15.1** · Dada 10106 *(ficticio)* con una carta aprobada, cuando se invoca la eliminación por servicio, entonces el servidor la rechaza y ofrece archivar.
- **CA-PLA-15.2** · Dada 10106 archivada, cuando se busca para una nueva participación, entonces no aparece; y sus cartas, entregas, participaciones históricas y proyectos siguen consultables.
- **CA-PLA-15.3** · Dada una asignatura en borrador sin cartas aprobadas, entregas ni proyectos, cuando se elimina, entonces se elimina y el registro de auditoría conserva el evento.
- **CA-PLA-15.4** · Dado el archivo de 10106, cuando se revisa el código asignado, entonces el consecutivo 10106 no se reutiliza para otra asignatura.
- **CA-PLA-15.5** · (negativo de permisos) Dado el responsable de 101, cuando intenta archivar 10401 del departamento 104, entonces recibe denegación.

**Pruebas:** PHPUnit `course_subject_archive_test` · Behat `@local_syllabus @pla`

---

### HU-PLA-16 · Evaluar el permiso efectivo en toda operación de planes y asignaturas

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como institución, queremos que cada operación de planes, asignaturas y participaciones se autorice en servidor por usuario activo, capability, asignación vigente, ámbito, acción y estado, para que solo el responsable académico de la unidad prepare y gestione su estructura. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-PLA-11 |
| Decisiones | D-002, D-015, D-017, D-035 |
| Depende de | HU-GEN (permiso efectivo), HU-EQU |

**Precondiciones:** capabilities del bloque definidas en fase 3.

**Flujo principal:** 1. Toda página, llamada AJAX, servicio web y descarga de archivos del bloque invoca la misma comprobación de permiso efectivo. 2. La comprobación se aplica antes de leer o escribir datos.

**Excepciones:** E1 usuario suspendido: denegado. E2 asignación vencida: denegado desde las 00:00:00 del día siguiente a su fecha final (America/Bogota).

**Criterios de aceptación**

- **CA-PLA-16.1** · Dado un responsable académico con asignación cuya fecha final es hoy, cuando edita una participación a las 23:59:59 America/Bogota, entonces se permite; y cuando lo intenta a las 00:00:00 del día siguiente, entonces se deniega.
- **CA-PLA-16.2** · Dado un usuario Moodle suspendido con asignación vigente de responsable, cuando invoca cualquier servicio de escritura del bloque, entonces se deniega.
- **CA-PLA-16.3** · (negativo de permisos) Dados un colaborador de cartas, un colaborador de insumos, un revisor disciplinar, un supervisor académico, un diseñador instruccional y un usuario de Recepción CREA, cuando cada uno invoca los servicios de escritura de plan, asignatura, participación, requisito y contribución, entonces todos reciben denegación (proveedor de datos).
- **CA-PLA-16.4** · Dado el PDF de aprobación de ADM-P2, cuando un usuario sin lectura del plan pide la URL de pluginfile directamente, entonces se deniega la descarga.
- **CA-PLA-16.5** · Dado el programa 101 sin responsable académico asignado, cuando se abre el plan, entonces el equipo académico ve la alerta de D-017 y la aprobación del plan queda en espera hasta que se registre la asignación.
- **CA-PLA-16.6** · (revisión explícita) Dado el inventario de puntos de entrada del bloque, cuando se revisa, entonces cada uno llama a la comprobación común de permiso efectivo y tiene al menos una prueba negativa.

**Pruebas:** PHPUnit `pla_access_test` (proveedor de datos actor × operación) · Behat `@local_syllabus @pla @security`

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

**QN-PLA-1 · Transiciones de la clasificación del plan.** Actor: responsable académico; gestor curricular. Pregunta: ¿quién cambia un plan de vigente a en transición o histórico, con qué evidencia, y cómo se relaciona con el ciclo borrador → aprobado de contratos §01? Propuesta: al aprobarse, el plan queda vigente; el responsable académico lo pasa a en transición o histórico con motivo y referencia al acto institucional; solo en ese sentido, sin retroceso. Además, completar la tabla de D-020 para operaciones no listadas: en transición se admiten contribuciones RAP de participaciones existentes y requisitos no. Impacto: RN-PLA-04, HU-PLA-02. Cierre: tabla de transiciones aprobada.

**QN-PLA-2 · Cambios en un plan aprobado.** Pregunta: ¿agregar o retirar participaciones, o cambiar nivel o carácter, en un plan vigente ya aprobado exige nueva aprobación con PDF (*D-016 ampliada por Q-32*, «cambio estructural»)? Propuesta: sí; esos cambios abren una revisión de trabajo del plan que se aprueba con PDF, mientras la aprobada sigue rigiendo; contribuciones RAP y adopciones de revisión se confirman sin PDF. Impacto: RN-PLA-12, HU-PLA-03, modelo de datos (revisiones del plan). Cierre: definición de «cambio estructural».

**QN-PLA-3 · Texto propuesto de las RN nuevas que pide D-019.** Propuesta:
- *RN-PLA-28 (tipo de curso):* «Toda asignatura registra obligatoriamente un tipo de curso del catálogo institucional configurable (p. ej., regular, práctica, trabajo de grado). El tipo de curso es atributo de la identidad, se ve en la interfaz y puede usarse en reglas; no sustituye el carácter obligatorio o electivo, que pertenece a la participación.»
- *RN-PLA-29 (prerrequisitos y correquisitos):* «Por excepción, el responsable académico del programa puede registrar prerrequisitos o correquisitos entre asignaturas que participan en el mismo plan de estudios, elegidas con un selector con buscador. La relación es opcional, pertenece al plan, no admite una asignatura como requisito de sí misma ni ciclos de prerrequisitos, y debe retirarse antes de retirar la participación de la que depende.»
- Por confirmar: ¿se prohíben ciclos? ¿un prerrequisito debe estar en un nivel inferior? ¿un correquisito en el mismo nivel? Propuesta: ciclos prohibidos; nivel sin validar (solo advertencia).
- Impacto: HU-PLA-05, HU-PLA-08. Cierre: RN registradas en el catálogo.

**QN-PLA-4 · «Electivo» en el catálogo de tipo de curso.** **Cerrada por D-019 (ampliada por Q-33):** el catálogo de tipo de curso no incluye «electivo»; el carácter va en la participación. Falta solo confirmar la lista inicial del catálogo (ficticia mientras llegan los datos reales, D-005).

**QN-PLA-5 · Solicitud del programa al departamento (pendiente de D-011).** Propuesta: registro con motivo, créditos, horas y propósitos deseados y asignatura de procedencia opcional; estados borrador → enviada → atendida o rechazada (motivo obligatorio); la atiende el responsable académico del departamento; vínculo «procede de» de solo lectura que no copia carta, participaciones ni contribuciones (la copia de carta, si se desea, va por D-026). Impacto: RN-PLA-25, HU-PLA-10. Cierre: ampliación de D-011.

**QN-PLA-6 · Contribución a RAP de una asignatura común (vacío V-04).** Propuesta: la relación objetivo → RAP receptor la registra y confirma el responsable académico del plan receptor sobre la revisión adoptada. Al adoptar una nueva revisión, nada cambia solo: las relaciones con objetivos que siguen iguales se proponen precargadas para confirmar, las de objetivos modificados o eliminados quedan marcadas para revisión, y la adopción no se completa hasta confirmarlas (análogo a D-013). Impacto: RN-PLA-22, RN-PLA-23, RN-CAR-14, HU-PLA-11, HU-PLA-12. Cierre: decisión que cierre V-04.

**QN-PLA-7 · Incorporación masiva (vacío V-10) y su alcance en el MVP.** Pregunta: D-039 excluye importar planes existentes; ¿la incorporación masiva de RN-PLA-13 entra en el MVP? Propuesta: fuera del MVP (prioridad Posterior); cuando entre: plantilla CSV UTF-8 con columnas código (vacío para asignatura nueva propia), nombre, código institucional, créditos, horas de acompañamiento directo, horas de trabajo independiente, tipo de curso, nivel, carácter; las asignaturas comunes solo por código existente; vista previa sin escritura; confirmación todo o nada; reversión del lote completo mientras el plan esté en borrador. Impacto: RN-PLA-13, HU-PLA-13. Cierre: decisión de alcance y formato.

**QN-PLA-8 · Agotamiento del consecutivo de unidad.** Pregunta: cuando una unidad llega al consecutivo 99, ¿quién crea el nuevo código de unidad (D-018) y la creación de asignaturas se bloquea mientras tanto? Propuesta: el gestor curricular registra el nuevo código (formato pendiente en D-018); hasta entonces se bloquea la creación con aviso. Impacto: RN-PLA-19, HU-PLA-05. Cierre: ampliación de D-018.

**QN-PLA-9 · Excepciones a la no duplicación de código en un plan (P-06).** Propuesta: ninguna excepción en el MVP mientras P-06 siga abierta. Impacto: RN-PLA-09, HU-PLA-07, HU-PLA-13. Cierre: respuesta a P-06.

**QN-PLA-10 · Disparador del aviso a receptores.** Pregunta: ¿avisa tanto una nueva revisión (corrección formal) como una nueva versión curricular? Propuesta: sí, ambas; el aviso indica si es corrección formal o cambio sustantivo. Impacto: RN-PLA-23, V-07, HU-PLA-12. Cierre: catálogo de notificaciones.

**QN-PLA-11 · Estados de la verificación institucional.** Propuesta: sin verificar · verificada · con observaciones (texto obligatorio); cualquier cambio estructural aprobado (QN-PLA-2) vuelve a «sin verificar»; «con observaciones» impide las solicitudes que exige RN-SOL-04. Impacto: RN-PLA-15, HU-PLA-04, HU-SOL. Cierre: decisión registrada.

**QN-PLA-12 · Qué cuenta como «virtualizado» en la vista del plan (D-022).** Pregunta: en el MVP no hay aceptación final real (D-003); ¿con qué estado simulado se cuenta una asignatura como virtualizada en un plan? Y para una asignatura común, ¿cuenta si el plan adoptó una revisión distinta de la fijada en el proyecto? Propuesta: virtualizada cuando el proyecto simulado alcanza «entrega»; para una común, cuenta solo si el plan es contexto de uso del proyecto, y se muestra la revisión del proyecto junto a la adoptada. Impacto: RN-PLA-17, RN-PLA-18, HU-PLA-14, contrato con Virtualización. Cierre: definición en el contrato de estados (D-003).

**QN-PLA-13 · Archivar una asignatura con participación en un plan vigente.** Propuesta: exigir retirar antes la participación del plan vigente (lo que es cambio estructural, QN-PLA-2); las participaciones en planes históricos o en transición se conservan. Impacto: RN-PLA-16, HU-PLA-15. Cierre: decisión registrada.

## Alertas normativas

> ALERTA NORMATIVA: **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019 (crédito académico).** D-021 fija 48 horas por crédito sin excepción y sin proporción 2:1 (HU-PLA-06). El artículo exacto y si la norma exige que la institución declare la proporción entre acompañamiento directo y trabajo independiente por nivel o modalidad (p. ej., posgrado) están **por verificar**. Decisión requerida: confirmar, tras verificar el texto vigente, que la validación sin proporción es suficiente o si Syllabus debe registrar la proporción institucional declarada.

> ALERTA NORMATIVA: **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019 (registro calificado y sus modificaciones).** Un cambio del plan de estudios (créditos totales, asignaturas) podría requerir aviso o aprobación ante el MEN según el tipo de modificación; **por verificar**. Syllabus solo conserva el PDF del acta o acto (*D-016 ampliada por Q-32*) y la verificación del gestor curricular (HU-PLA-04), sin validar contra el registro calificado. Decisión requerida: si el plan debe registrar también la referencia de la resolución de registro calificado y su total de créditos, y si la verificación institucional debe comparar ese total.

> ALERTA NORMATIVA: **Decreto 1330 de 2019 y resolución del MEN sobre condiciones de calidad de programa (resultados de aprendizaje).** La contribución de cada asignatura a los RAP del plan receptor y la matriz de articulación (HU-PLA-11) soportan la evidencia de resultados de aprendizaje; el número y texto exacto de la resolución aplicable y si exige niveles de logro por asignatura están **por verificar**. Decisión requerida: confirmar que no exigir niveles Introduce/Desarrolla/Consolida (RN-PLA-24) es compatible con la política institucional y la norma.

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-PLA-01 | vigente | HU-PLA-01 | CA-PLA-01.1, CA-PLA-01.4 |
| RN-PLA-02 | vigente | HU-PLA-01 | CA-PLA-01.2 |
| RN-PLA-03 | vigente | HU-PLA-01, HU-PLA-03 | CA-PLA-01.3, CA-PLA-03.1, CA-PLA-03.2 |
| RN-PLA-04 | vigente | HU-PLA-02 | CA-PLA-02.1 a CA-PLA-02.4 |
| RN-PLA-05 | vigente | HU-PLA-01, HU-PLA-07 | CA-PLA-01.1, CA-PLA-01.3, CA-PLA-07.4 |
| RN-PLA-06 | vigente | HU-PLA-05, HU-PLA-07 | CA-PLA-05.1, CA-PLA-07.1, CA-PLA-07.2 |
| RN-PLA-07 | ajustada por D-056 | HU-PLA-05 | CA-PLA-05.1, CA-PLA-05.5, CA-PLA-05.9 |
| RN-PLA-08 | fusionada con RN-PLA-26 | → RN-PLA-26 | CA-PLA-06.1 a CA-PLA-06.5 |
| RN-PLA-09 | vigente | HU-PLA-07, HU-PLA-13 | CA-PLA-07.3, CA-PLA-13.2 |
| RN-PLA-10 | ajustada por D-010, D-011 | HU-PLA-05, HU-PLA-09, HU-PLA-10 | CA-PLA-05.5, CA-PLA-05.6, CA-PLA-09.1, CA-PLA-10.1, CA-PLA-10.2 |
| RN-PLA-11 | vigente | HU-PLA-16, HU-PLA-01, HU-PLA-05 | CA-PLA-16.1 a CA-PLA-16.3, CA-PLA-01.5, CA-PLA-05.8 |
| RN-PLA-12 | vigente | HU-PLA-03, HU-PLA-04 | CA-PLA-03.1, CA-PLA-03.6, CA-PLA-04.1, CA-PLA-04.5 |
| RN-PLA-13 | vigente | HU-PLA-13 | CA-PLA-13.1 a CA-PLA-13.4 |
| RN-PLA-14 | fusionada con RN-APR-17 | → RN-APR-17 (HU-PLA-03; canónica en HU-APR) | CA-PLA-03.7 |
| RN-PLA-15 | vigente | HU-PLA-04 | CA-PLA-04.1 a CA-PLA-04.5 |
| RN-PLA-16 | vigente | HU-PLA-15, HU-PLA-02 | CA-PLA-15.1 a CA-PLA-15.4, CA-PLA-02.2 |
| RN-PLA-17 | vigente | HU-PLA-14 | CA-PLA-14.1, CA-PLA-14.5 |
| RN-PLA-18 | vigente | HU-PLA-14 | CA-PLA-14.2, CA-PLA-14.3 |
| RN-PLA-19 | ajustada por D-018 | HU-PLA-05 | CA-PLA-05.1, CA-PLA-05.3, CA-PLA-05.4, CA-PLA-15.4 |
| RN-PLA-20 | ajustada por D-001 | HU-PLA-09 | CA-PLA-09.1 a CA-PLA-09.4 |
| RN-PLA-21 | ajustada por D-019 | HU-PLA-07, HU-PLA-08, HU-PLA-05 | CA-PLA-07.1, CA-PLA-07.2, CA-PLA-08.1 a CA-PLA-08.4, CA-PLA-05.2 |
| RN-PLA-22 | ajustada por D-001 | HU-PLA-11, HU-PLA-09 | CA-PLA-11.1, CA-PLA-11.4, CA-PLA-11.5, CA-PLA-09.2 |
| RN-PLA-23 | vigente | HU-PLA-12 | CA-PLA-12.1 a CA-PLA-12.7 |
| RN-PLA-24 | vigente | HU-PLA-11, HU-PLA-14 | CA-PLA-11.2 |
| RN-PLA-25 | ajustada por D-011 | HU-PLA-10 | CA-PLA-10.1 a CA-PLA-10.5 |
| RN-PLA-26 | ajustada por D-021, D-058 | HU-PLA-06, HU-PLA-03, HU-PLA-13 | CA-PLA-06.1 a CA-PLA-06.4, CA-PLA-03.3, CA-PLA-13.2 |
| RN-PLA-27 | vigente | HU-PLA-14 | CA-PLA-14.6 |
| RN-PLA-30 | nueva por D-056 | HU-PLA-05, HU-PLA-10, HU-PLA-14 | CA-PLA-05.9, CA-PLA-05.10, CA-PLA-05.11, CA-PLA-14.8 |
| RN-PLA-31 | nueva por D-058, D-069 | HU-PLA-06 | CA-PLA-06.6 a CA-PLA-06.10 |
