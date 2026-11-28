# Historias · HU-SOL · Solicitudes de virtualización y paquete académico

Alcance: preparación, verificación, envío, excepción, admisibilidad y paquete académico de las solicitudes de virtualización hacia CREA. La cola y la priorización viven en Virtualización (D-031); el proyecto y su estado, en HU-SEG.

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-SOL-01 | Crear el borrador de una solicitud por tipo de intervención | Responsable académico | Debe |
| HU-SOL-02 | Fijar la revisión de carta y registrar los contextos de uso | Responsable académico | Debe |
| HU-SOL-03 | Verificar la lista de chequeo según el tipo de intervención | Responsable académico | Debe |
| HU-SOL-04 | Advertir un contexto de uso virtual o híbrido en un programa solo presencial | Responsable académico | Debe |
| HU-SOL-05 | Preparar una solicitud agrupada de la misma unidad propietaria | Responsable académico | Debería |
| HU-SOL-06 | Enviar la solicitud con reverificación en servidor | Responsable académico | Debe |
| HU-SOL-07 | Conceder una excepción manual a la lista de chequeo | Administrador técnico | Debe |
| HU-SOL-08 | Generar el paquete académico fijado sin digitación adicional | Syllabus (técnica) | Debe |
| HU-SOL-09 | Admitir o devolver una solicitud enviada | Recepción CREA | Debe |
| HU-SOL-10 | Registrar la recepción completa y entregar la solicitud a Virtualización | Syllabus (integración) | Debe |
| HU-SOL-11 | Controlar la lectura de solicitudes y paquetes por ámbito | Recepción CREA, diseñador instruccional (DI), supervisor académico | Debe |
| HU-SOL-12 | Consultar el historial y los antecedentes de una solicitud | Responsable académico, supervisor académico | Debe |

Datos de ejemplo *(ficticio)*: programa Administración de Empresas (unidad 101), programa Negocios Internacionales (unidad 103), departamento de Ciencias Básicas (unidad 104); asignatura común Matemáticas básicas 10401 (propietaria 104) incorporada en planes de 101 y 103, con versión curricular vigente 10401B r2 y versión anterior 10401A r1; Estadística descriptiva 10402 (propietaria 104); Gestión de proyectos 10106 (propietaria 101).

---

### HU-SOL-01 · Crear el borrador de una solicitud por tipo de intervención

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero crear una solicitud de virtualización eligiendo el tipo de intervención y recuperando los datos ya registrados, para formular a CREA un requerimiento completo sin volver a digitar información. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SOL-01, RN-SOL-05, RN-SOL-07, RN-SOL-08, RN-SOL-21 |
| Decisiones | D-001, D-012, D-015, D-017, D-020, D-029, D-036 |
| Depende de | HU-GEN (permiso efectivo), HU-CAR (carta vigente), HU-PLA (participación en plan), HU-EQU (asignación de responsable académico) |

**Precondiciones:** el usuario tiene asignación vigente de responsable académico (o de suplente, D-015) de la unidad propietaria de la asignatura; la asignatura tiene carta descriptiva vigente.

**Flujo principal:** 1. El responsable académico abre la asignatura y elige «Nueva solicitud». 2. Elige el tipo de intervención. 3. Syllabus precarga identificación, unidad propietaria, créditos, dedicación, versión curricular y revisión vigentes. 4. El responsable diligencia descripción y alcance, componentes afectados, población cuando sea relevante, duración, requerimientos particulares y entrega requerida. 5. Guarda como borrador.

**Excepciones:** E1 La asignatura es común y el usuario es responsable académico de un programa receptor: se deniega e indica el departamento propietario. E2 Faltan datos: el borrador se guarda igual (D-029) y la lista de chequeo los marca (HU-SOL-03).

**Criterios de aceptación**

- **CA-SOL-01.1** · Dado el responsable académico vigente de Ciencias Básicas (104) y Matemáticas básicas 10401 con carta vigente 10401B r2 *(ficticio)*, cuando crea una solicitud de tipo «virtualización integral», entonces Syllabus crea la solicitud en estado borrador, vinculada a la asignatura 10401 y a la unidad propietaria 104, con código, nombre, créditos, dedicación, versión curricular y revisión precargados desde los registros existentes y no editables en el formulario.
- **CA-SOL-01.2** · Dado el formulario de solicitud, cuando se consulta el selector de tipo de intervención, entonces ofrece exactamente los seis tipos de RN-SOL-21; y cuando el servicio recibe un tipo fuera de esa lista, lo rechaza sin crear registro.
- **CA-SOL-01.3** · Dado un borrador con descripción, alcance o duración vacíos, cuando el responsable académico lo guarda, entonces se guarda en estado borrador y la lista de chequeo muestra esos campos como incumplidos.
- **CA-SOL-01.4** · Dadas dos solicitudes en borrador con fechas de entrega requerida distintas, cuando se consultan sus datos, entonces la entrega requerida se almacena y muestra como «entrega requerida» separada de cualquier fecha de recepción, y no genera orden, prioridad ni compromiso de entrega (RN-SOL-08).
- **CA-SOL-01.5** · (negativo de permisos) Dado un colaborador de cartas o de insumos con asignación vigente sobre 10401, cuando intenta crear una solicitud desde la interfaz o llamando directamente al servicio, entonces Syllabus deniega la operación y no crea registro (RN-SOL-05).
- **CA-SOL-01.6** · (negativo de ámbito) Dado el responsable académico de Administración de Empresas (101), programa receptor de 10401, cuando intenta crear una solicitud para 10401, entonces Syllabus la deniega e indica que la asignatura pertenece al departamento de Ciencias Básicas (D-001, D-012).
- **CA-SOL-01.7** · (negativo de vigencia) Dado un responsable académico cuya asignación termina el 2026-12-10 *(ficticio)*, cuando crea un borrador el 2026-12-10 a las 23:59:59 America/Bogota, entonces se permite; y cuando lo intenta el 2026-12-11 a las 00:00:00, entonces se deniega (D-036).
- **CA-SOL-01.8** · (negativo de estado) Dado que el único plan de estudios en que participa la asignatura está en estado histórico, cuando el responsable académico intenta crear la solicitud, entonces Syllabus la deniega porque no hay contexto curricular admisible (D-020).
- **CA-SOL-01.9** · Dado el listado de solicitudes con una en borrador cuya lista de chequeo cumple 4 de 6 criterios, cuando se consulta, entonces una columna muestra una barra de avance del 67 % con el texto «4 de 6» (no solo color) y el valor sale de la lista de chequeo vigente (RN-SOL-11, D-062).

**Pruebas:** PHPUnit `request_service_test` (creación, tipos, permisos, vigencia) · Behat `@local_syllabus @sol` (crear borrador, denegación al receptor)

---

### HU-SOL-02 · Fijar la revisión de carta y registrar los contextos de uso

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero que la solicitud fije la revisión vigente de la carta y registre como contextos de uso los planes receptores, para que una asignatura común tenga una sola solicitud oficial válida para todos los programas que la incorporan. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SOL-01, RN-SOL-02, RN-SOL-04, RN-SOL-13 |
| Decisiones | D-001, D-012, D-014, D-020 |
| Depende de | HU-SOL-01, HU-PLA (participaciones y verificación de la referencia institucional), HU-INS (entrega aprobada) |

**Precondiciones:** borrador de solicitud creado (HU-SOL-01).

**Flujo principal:** 1. Syllabus propone la revisión vigente de la carta. 2. Lista los planes de estudio vigentes o en transición que incorporan la asignatura. 3. El responsable académico selecciona uno o varios como contextos de uso. 4. Guarda.

**Excepciones:** E1 Se quiere fijar una revisión no vigente: solo si existe entrega aprobada sobre ella y el responsable confirma con motivo (D-014). E2 Plan con referencia institucional sin verificar: se registra pero la lista de chequeo lo marca incumplido (RN-SOL-04).

**Criterios de aceptación**

- **CA-SOL-02.1** · Dada 10401 incorporada en planes vigentes de 101 y 103 *(ficticio)*, cuando el responsable académico de 104 prepara la solicitud, entonces la solicitud propone la revisión vigente 10401B r2 y ofrece ambos planes como contextos de uso seleccionables; al guardar, cada contexto queda registrado con su plan y participación.
- **CA-SOL-02.2** · Dado un plan receptor en estado histórico, cuando se listan los contextos, entonces no aparece; y cuando el servicio recibe ese plan como contexto, lo rechaza. Un plan en transición sí se ofrece (D-020).
- **CA-SOL-02.3** · Dada una revisión de trabajo (borrador o pendiente) de la carta, cuando el responsable intenta fijarla, entonces Syllabus la rechaza: solo una revisión vigente o la revisión no vigente de CA-SOL-02.4 es admisible (RN-SOL-02).
- **CA-SOL-02.4** · Dada una entrega aprobada sobre 10401A r1, cuando el responsable académico fija 10401A r1 y confirma con un motivo no vacío, entonces la solicitud queda con esa revisión y el motivo, autor y fecha se registran en el historial y en el paquete (D-014).
- **CA-SOL-02.5** · (negativo de estado) Dada 10401A r1 sin ninguna entrega aprobada, cuando el responsable intenta fijarla, entonces Syllabus la rechaza e indica que el contexto debe adoptar la revisión vigente (D-014).
- **CA-SOL-02.6** · (negativo) Dada una entrega aprobada sobre 10401A r1, cuando el responsable intenta fijarla con motivo vacío, entonces Syllabus rechaza la operación.
- **CA-SOL-02.7** · Dado un plan receptor cuya referencia institucional no está verificada, cuando se selecciona como contexto, entonces se guarda y la lista de chequeo muestra el criterio «referencia institucional verificada» como incumplido para ese contexto (RN-SOL-04).
- **CA-SOL-02.8** · (negativo de permisos) Dado el responsable académico de un programa receptor (101), cuando intenta añadir, quitar o cambiar contextos de la solicitud de 10401, entonces Syllabus deniega la operación (D-012).

**Pruebas:** PHPUnit `request_context_test` (contextos, revisión fijada, D-014) · Behat `@local_syllabus @sol` (selección de contextos)

---

### HU-SOL-03 · Verificar la lista de chequeo según el tipo de intervención

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero ver en todo momento qué criterios de la lista de chequeo cumple o incumple mi solicitud según su tipo de intervención, para saber qué falta antes de enviarla. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SOL-02, RN-SOL-03, RN-SOL-04, RN-SOL-11, RN-SOL-21 |
| Decisiones | D-014, D-029 |
| Depende de | HU-SOL-01, HU-SOL-02, HU-INS (entregas, recursos «pendiente de verificar») |

**Precondiciones:** solicitud en borrador o devuelta.

**Flujo principal:** 1. Syllabus calcula en servidor la lista de chequeo del tipo de intervención (contratos §04). 2. Muestra cada criterio con «cumple» o «no cumple» y el motivo. 3. El responsable corrige y vuelve a guardar.

**Excepciones:** E1 Tipo parcial sin cambio disciplinar: exige justificación y material existente aplicable en lugar de nuevos insumos.

**Criterios de aceptación**

- **CA-SOL-03.1** · Dada una solicitud de virtualización integral de 10401 sin entrega integral aprobada sobre la revisión fijada, cuando se calcula la lista de chequeo, entonces el criterio «entrega integral aprobada» figura como no cumple, el borrador puede guardarse y el envío queda bloqueado (CA-12 de contratos).
- **CA-SOL-03.2** · Dada una solicitud de rediseño integral, cuando se calcula la lista, entonces exige carta aplicable y entrega integral aprobada, igual que la virtualización integral (RN-SOL-03).
- **CA-SOL-03.3** · Dada una solicitud de actualización parcial o de apoyo didáctico marcada «con cambio disciplinar», cuando se calcula la lista, entonces cada temática afectada sin insumos aprobados figura como no cumple con su nombre.
- **CA-SOL-03.4** · Dada una solicitud de mejora técnica/comunicativa o de reutilización/adaptación sin nuevos insumos, cuando la justificación está vacía o no se referencia material existente aplicable, entonces el criterio figura como no cumple; una casilla marcada sin justificación no lo satisface (contratos §04). Cumplido, el criterio queda rotulado «pendiente de confirmación por Recepción CREA».
- **CA-SOL-03.5** · Dada una solicitud de reutilización/adaptación, cuando se calcula la lista, entonces exige además identificar el material de origen, su correspondencia con la carta y las adaptaciones previstas.
- **CA-SOL-03.6** · Dada una entrega aprobada con un recurso en condición «pendiente de verificar», cuando se calcula la lista, entonces el criterio de recursos figura como no cumple hasta que el recurso se resuelva o se excluya (D-029).
- **CA-SOL-03.7** · Dada una carta fijada con un error bloqueante informado por la validación de cartas, cuando se calcula la lista, entonces el criterio «carta sin errores bloqueantes» figura como no cumple (RN-SOL-02).
- **CA-SOL-03.8** · Dados la lista mostrada en pantalla y la calculada por el servicio de envío para la misma solicitud y el mismo instante, cuando se comparan, entonces son idénticas (un único cálculo en servidor, RN-SOL-11).
- **CA-SOL-03.9** · (negativo de permisos) Dado un supervisor académico de 104, cuando abre la solicitud, entonces ve la lista de chequeo en lectura y cualquier intento de editar la solicitud o la justificación es denegado.

**Pruebas:** PHPUnit `request_checklist_test` (un caso por tipo de intervención) · Behat `@local_syllabus @sol` (lista visible, envío bloqueado)

---

### HU-SOL-04 · Advertir un contexto de uso virtual o híbrido en un programa solo presencial

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero que Syllabus me advierta cuando un contexto de uso virtual o híbrido corresponde a un programa con modalidad autorizada solo presencial y me pida justificarlo, para dejar constancia sin bloquear la solicitud. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SOL-22 |
| Decisiones | D-030 |
| Depende de | HU-SOL-02, HU-PRO (modalidades autorizadas del programa) |

**Precondiciones:** solicitud con al menos un contexto de uso.

**Flujo principal:** 1. El responsable indica el contexto de uso de la experiencia (virtual, apoyo presencial, híbrida u otro autorizado). 2. Syllabus compara con las modalidades autorizadas del programa de cada contexto. 3. Si no coincide, muestra la advertencia y pide justificación. 4. La advertencia y la justificación pasan al paquete.

**Excepciones:** E1 Varios contextos: la advertencia se evalúa por cada programa receptor.

**Criterios de aceptación**

- **CA-SOL-04.1** · Dado Administración de Empresas con modalidad autorizada solo presencial *(ficticio)* y un contexto de uso «virtual», cuando el responsable guarda la solicitud, entonces Syllabus muestra una advertencia visible que nombra el programa y su modalidad autorizada, y el campo de justificación pasa a obligatorio.
- **CA-SOL-04.2** · Dada esa advertencia con justificación no vacía y los demás criterios cumplidos, cuando el responsable envía, entonces el envío procede (la advertencia no bloquea, D-030).
- **CA-SOL-04.3** · (negativo) Dada esa advertencia con justificación vacía, cuando el responsable intenta enviar, entonces el servidor rechaza el envío por falta de justificación.
- **CA-SOL-04.4** · Dado un envío con advertencia justificada, cuando se consulta el paquete académico, entonces registra la modalidad autorizada, el contexto de uso, el texto de la advertencia, la justificación, su autor y fecha.
- **CA-SOL-04.5** · Dado un programa con modalidad virtual autorizada *(ficticio)*, cuando el contexto de uso es «virtual», entonces no se muestra advertencia.
- **CA-SOL-04.6** · Dada 10401 con contextos en 101 (solo presencial) y 103 (presencial y virtual) *(ficticio)*, cuando el contexto de uso es «híbrida», entonces la advertencia aparece solo para el contexto de 101.
- **CA-SOL-04.7** · Dado cualquier envío, cuando se comparan las modalidades autorizadas del programa antes y después, entonces no cambian: la solicitud nunca modifica datos del programa ni del registro calificado (RN-SOL-22).
- **CA-SOL-04.8** · (negativo de permisos) Dado un usuario con capacidad de Recepción CREA, cuando intenta editar la justificación, entonces Syllabus deniega la operación.
- **CA-SOL-04.9** · (D-042) Dado un contexto de uso en un departamento o en un programa de educación continua, cuando se evalúa la advertencia de modalidad, entonces no se genera, porque esas unidades no tienen modalidad autorizada.

**Pruebas:** PHPUnit `request_modality_warning_test` · Behat `@local_syllabus @sol` (advertencia y justificación)

---

### HU-SOL-05 · Preparar una solicitud agrupada de la misma unidad propietaria

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero agrupar en una solicitud varias asignaturas de mi unidad, para coordinar con CREA una virtualización conjunta sin perder la trazabilidad de cada asignatura. |
| Prioridad | Debería |
| Tipo | Funcional |
| RN | RN-SOL-09, RN-SOL-10 |
| Decisiones | D-032 |
| Depende de | HU-SOL-01, HU-SOL-03 |

**Precondiciones:** el responsable académico tiene asignación vigente sobre la unidad propietaria de todas las asignaturas.

**Flujo principal:** 1. El responsable crea una solicitud agrupada. 2. Añade asignaturas de su unidad. 3. Cada asignatura conserva revisión fijada, contextos, alcance y lista de chequeo propios. 4. Guarda como borrador.

**Excepciones:** E1 Se intenta añadir una asignatura de otra unidad propietaria: se rechaza.

**Criterios de aceptación**

- **CA-SOL-05.1** · Dado el responsable académico de 104, cuando agrupa 10401 y 10402 *(ficticio)*, entonces la solicitud agrupada queda en borrador y cada asignatura conserva identificación, revisión fijada, contextos, alcance, lista de chequeo e historial propios.
- **CA-SOL-05.2** · (negativo) Dada una solicitud agrupada de 104, cuando se intenta añadir Gestión de proyectos 10106 (propietaria 101), entonces Syllabus rechaza la operación (D-032), incluso si el usuario también es responsable académico de 101.
- **CA-SOL-05.3** · Dada una solicitud agrupada en que 10402 tiene un criterio incumplido, cuando el responsable intenta enviarla, entonces el servidor rechaza el envío e identifica la asignatura y el criterio incumplido.
- **CA-SOL-05.4** · Dado el envío de una solicitud agrupada, cuando se generan los paquetes, entonces se genera un paquete académico por asignatura, cada uno con sus identificadores y con referencia a la solicitud agrupada.
- **CA-SOL-05.5** · Dada una solicitud individual, cuando se crea, entonces se admite igual que una agrupada de una sola asignatura (RN-SOL-09).
- **CA-SOL-05.6** · Dada una solicitud agrupada de 10401 (versión B) y 10402 (versión A) al enviarse, entonces cada ítem recibe su propio código, 10401B y 10402A, y la solicitud agrupada no tiene un código único de proyecto (RN-SOL-31, D-032).
- **CA-SOL-05.7** · (negativo de estado) Dada 10401 con una solicitud activa, cuando el responsable intenta incluirla en una solicitud agrupada, entonces se rechaza con remisión a la solicitud existente (RN-SOL-13, D-062).

**Pruebas:** PHPUnit `request_group_test` · Behat `@local_syllabus @sol` (agrupar y rechazo entre unidades)

---

### HU-SOL-06 · Enviar la solicitud con reverificación en servidor

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero enviar a CREA la solicitud que cumple su lista de chequeo, con una verificación final en servidor, para que CREA reciba solo solicitudes completas y fijadas. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-SOL-05, RN-SOL-11, RN-SOL-12, RN-SOL-13, RN-SOL-16 |
| Decisiones | D-001, D-012, D-015, D-017, D-029, D-031, D-036 |
| Depende de | HU-SOL-03, HU-SOL-08, HU-GEN (permiso efectivo, eventos), HU-EQU (suplencia y vacancia) |

**Precondiciones:** solicitud en borrador o devuelta; todos los criterios cumplidos o excepción vigente (HU-SOL-07).

**Flujo principal:** 1. El responsable académico pulsa «Enviar» y confirma. 2. El servidor reevalúa permiso efectivo y lista de chequeo completa. 3. Si todo cumple, fija revisión, contextos, referentes, alcance e insumos (o justificación), genera el paquete (HU-SOL-08), cambia el estado a enviada, registra el historial, emite el evento y notifica a Recepción CREA.

**Excepciones:** E1 Un requisito dejó de cumplirse entre la carga de la pantalla y el envío: se rechaza y se listan los criterios. E2 Envíos concurrentes de la misma solicitud. E3 Unidad sin responsable académico (D-017).

**Criterios de aceptación**

- **CA-SOL-06.1** · Dada una solicitud en borrador de 10401 con todos los criterios cumplidos, cuando el responsable académico de 104 la envía, entonces el estado pasa a enviada, quedan fijadas la revisión 10401B r2, los contextos, referentes, alcance e insumos aprobados (o la justificación), se genera el paquete, se registra la entrada en el historial y Recepción CREA recibe una notificación.
- **CA-SOL-06.2** · Dada una solicitud cuya lista de chequeo cumplía al cargar la pantalla, cuando antes de pulsar «Enviar» la entrega aprobada se reemplaza por una nueva revisión en borrador, entonces el servidor rechaza el envío, la solicitud sigue en borrador y se muestran los criterios ahora incumplidos (RN-SOL-11).
- **CA-SOL-06.3** · Dada una suplencia vigente del 2026-12-01 al 2026-12-05 *(ficticio)*, cuando el suplente envía el 2026-12-05 a las 23:59:59 America/Bogota, entonces el envío procede y el historial lo registra «en calidad de suplente»; cuando el principal intenta enviar en ese intervalo, se deniega; y el 2026-12-06 a las 00:00:00 el suplente es denegado y el principal puede enviar (D-015, D-036).
- **CA-SOL-06.4** · (negativo de estado) Dada una unidad sin responsable académico asignado, cuando cualquier usuario intenta enviar una solicitud de esa unidad, entonces se deniega, la solicitud permanece en borrador y el equipo académico de la unidad ve la alerta de vacancia (D-017).
- **CA-SOL-06.5** · (negativo) Dada una solicitud enviada o admitida de virtualización integral de 10401 con contexto en el plan de 101, cuando se intenta enviar otra solicitud de virtualización integral de 10401 con ese mismo contexto, entonces el servidor la rechaza por duplicado activo con alcance incompatible (RN-SOL-13; definición completa de «incompatible» en QN-SOL-3).
- **CA-SOL-06.6** · (concurrencia) Dadas dos peticiones de envío simultáneas de la misma solicitud, cuando ambas se procesan, entonces solo una cambia el estado a enviada, se genera un único paquete y la otra recibe un error de estado sin efectos.
- **CA-SOL-06.7** · Dada una solicitud devuelta y corregida, cuando el responsable la reenvía, entonces Syllabus exige una nueva confirmación explícita, repite la verificación completa y registra el nuevo envío como un evento distinto en el historial (RN-SOL-16).
- **CA-SOL-06.8** · (negativo de estado) Dada una solicitud enviada o admitida, cuando cualquier usuario intenta modificar sus campos por la interfaz o por un servicio, entonces Syllabus rechaza la operación.
- **CA-SOL-06.9** · (negativo de permisos) Dados un colaborador de insumos, un supervisor académico, un gestor curricular y un administrador técnico sin asignación de responsable académico de 104, cuando cada uno invoca el envío por interfaz, AJAX o servicio web, entonces se deniega a todos (RN-SOL-05).
- **CA-SOL-06.10** · Dada 10401 con la revisión fijada 10401B r1, cuando se envía por primera vez, entonces el ítem recibe el código 10401B y lo conserva si se devuelve y se reenvía con la misma letra (RN-SOL-31).
- **CA-SOL-06.11** · Dada una corrección formal que lleva la carta a 10401B r2, cuando se envía una nueva solicitud con esa revisión, entonces el código base sigue siendo 10401B, la revisión r2 consta en el paquete y, si ya existía otra solicitud cancelada con 10401B, la nueva lleva consecutivo (10401B-2) (D-062).
- **CA-SOL-06.12** · (concurrencia) Dados dos envíos simultáneos para 10401B, cuando ambos se confirman, entonces los códigos son distintos y ninguno se repite (RN-SOL-31).
- **CA-SOL-06.13** · (negativo de estado) Dada 10106 con una solicitud activa sobre 10106B, cuando el responsable pulsa «Nueva solicitud» para esa asignatura y versión, entonces se bloquea y se ofrece «Retomar» la existente (RN-SOL-13, D-062).
- **CA-SOL-06.14** · Dada una solicitud 10106B cancelada con motivo, cuando el responsable abre una nueva sobre 10106B, entonces la anterior conserva su historial y la nueva se codifica 10106B-2; con la letra C el código es 10106C (RN-SOL-31).

**Pruebas:** PHPUnit `request_submit_test` (reverificación, duplicado, concurrencia, suplencia en fronteras) · Behat `@local_syllabus @sol` (enviar y reenviar)

---

### HU-SOL-07 · Conceder una excepción manual a la lista de chequeo

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico |
| Historia | Como administrador técnico con la capacidad de excepción, quiero autorizar manualmente el envío de un borrador que no cumple todos los criterios, con motivo registrado y visible en el paquete, para atender casos excepcionales sin asumir autoridad académica. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-SOL-11, RN-SOL-24 |
| Decisiones | D-029 (ampliada por Q-34) |
| Depende de | HU-SOL-03, HU-SOL-06, HU-SOL-08, HU-GEN (notificaciones) |

**Precondiciones:** solicitud en borrador o devuelta con al menos un criterio incumplido; el usuario tiene la capacidad propia de excepción.

**Flujo principal:** 1. El administrador técnico abre la solicitud y elige «Conceder excepción». 2. Syllabus muestra los criterios incumplidos. 3. El administrador registra el motivo. 4. La excepción queda en el historial. 5. El responsable académico envía la solicitud (HU-SOL-06). 6. El paquete muestra la marca de excepción y Recepción CREA recibe aviso con el motivo (D-029 ampliada por Q-34).

**Excepciones:** E1 Motivo vacío. E2 Usuario sin la capacidad.

**Criterios de aceptación**

- **CA-SOL-07.1** · Dado un borrador de 10401 con el criterio «entrega integral aprobada» incumplido, cuando el administrador técnico con la capacidad de excepción la concede con un motivo no vacío, entonces el historial registra autor, fecha, motivo y la lista de criterios incumplidos cubiertos, y la solicitud sigue en borrador.
- **CA-SOL-07.2** · Dada esa excepción, cuando el responsable académico envía la solicitud, entonces el envío procede y la decisión de enviar sigue siendo del responsable académico (RN-SOL-05).
- **CA-SOL-07.3** · (negativo) Dado el administrador técnico con la capacidad, cuando intenta conceder la excepción con motivo vacío, entonces Syllabus rechaza la operación.
- **CA-SOL-07.4** · (negativo de permisos) Dados el responsable académico, el gestor curricular, un usuario con capacidad de Recepción CREA y un administrador técnico sin la capacidad propia, cuando intentan conceder la excepción, entonces se deniega a todos.
- **CA-SOL-07.5** · Dada una solicitud enviada por excepción, cuando se consulta el paquete académico, entonces muestra de forma visible la marca «enviada por excepción», el motivo, el autor y los criterios incumplidos (D-029).
- **CA-SOL-07.6** · *(D-029 ampliada por Q-34)* Dada una solicitud enviada por excepción, cuando se completa el envío, entonces los usuarios con capacidad de Recepción CREA reciben una notificación que incluye el motivo y los criterios incumplidos.
- **CA-SOL-07.7** · (negativo de autoridad) Dado el administrador técnico que concedió la excepción, cuando intenta editar el contenido de la solicitud, enviarla o admitirla, entonces se deniega: la excepción no le da autoridad académica (D-029).

**Pruebas:** PHPUnit `request_exception_test` · Behat `@local_syllabus @sol` (conceder excepción, marca en paquete)

---

### HU-SOL-08 · Generar el paquete académico fijado sin digitación adicional

| Campo | Valor |
| --- | --- |
| Actor | Syllabus (técnica) |
| Historia | Como Recepción CREA, quiero recibir un paquete académico generado a partir de los registros aprobados y fijado en el momento del envío, para trabajar sobre una base estable sin pedir al programa que vuelva a digitar información. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-SOL-12, RN-SOL-20, RN-SOL-24, RN-SOL-25 |
| Decisiones | D-012, D-014, D-029, D-030 |
| Depende de | HU-SOL-06, HU-CAR, HU-EVA, HU-INS |

**Precondiciones:** envío válido (HU-SOL-06).

**Flujo principal:** 1. Al enviar, Syllabus construye el paquete con los bloques de contratos §05 (contexto, carta, relaciones, evaluación, insumos, solicitud, trazabilidad) a partir de identificadores y revisiones fijados. 2. Las referencias a archivos quedan disponibles históricamente. 3. El paquete no se modifica después.

**Excepciones:** E1 Cambios posteriores en carta o insumos: no alteran el paquete; solo una adopción explícita genera una versión nueva (HU-SEG-08).

**Criterios de aceptación**

- **CA-SOL-08.1** · Dado un envío de 10401, cuando se genera el paquete, entonces contiene los siete bloques de contratos §05 con todos sus datos tomados de los registros existentes; la prueba verifica cada bloque contra su registro de origen.
- **CA-SOL-08.2** · (revisión explícita) Dado el flujo de envío, cuando se revisan sus pantallas, entonces ninguna pide digitar contenido del paquete distinto de los campos propios de la solicitud (RN-SOL-24).
- **CA-SOL-08.3** · Dado un paquete fijado en 10401B r2, cuando después se aprueba 10401B r3 y se reemplaza un archivo de la entrega, entonces el paquete sigue mostrando r2 y el archivo original sigue descargable para quien tiene acceso (CA-14 de contratos, RN-SOL-25).
- **CA-SOL-08.4** · Dada una solicitud de asignatura común con contextos en 101 y 103, cuando se genera el paquete, entonces el bloque de contexto lista cada plan receptor con su programa, plan, participación y RAP aplicables.
- **CA-SOL-08.5** · Dada una solicitud con justificación de no nuevos insumos, motivo de revisión no vigente (D-014), advertencia de modalidad (D-030) o excepción (D-029), cuando se genera el paquete, entonces cada elemento aplicable aparece en el bloque correspondiente.
- **CA-SOL-08.6** · Dado el bloque de evaluación del paquete, cuando se consulta, entonces muestra horizonte y estrategias con sus objetivos y temáticas asociados, sin ponderaciones.
- **CA-SOL-08.7** · (negativo de estado) Dado un paquete fijado, cuando cualquier usuario, incluido el administrador técnico, intenta modificarlo por interfaz o servicio, entonces se rechaza; la única vía de cambio es la adopción explícita, que crea una versión nueva y conserva la anterior (RN-SOL-20).
- **CA-SOL-08.8** · Dado el bloque Carta del paquete de 10401 *(ficticio)*, cuando se consulta, entonces cada objetivo trae su `logicalkey`, su tipo (`essential` o `transversal`), su enunciado y su nivel cognitivo de Bloom, o «sin clasificar» si la revisión es anterior a D-049; las relaciones de ambos tipos de objetivo con temáticas, fuentes y estrategias se entregan completas (D-049, D-050, D-051).

**Pruebas:** PHPUnit `package_builder_test` (bloques, fijación, inmutabilidad, archivos históricos) · Behat `@local_syllabus @sol` (ver paquete)

---

### HU-SOL-09 · Admitir o devolver una solicitud enviada

| Campo | Valor |
| --- | --- |
| Actor | Recepción CREA |
| Historia | Como Recepción CREA, quiero verificar la suficiencia, el alcance y la viabilidad de una solicitud enviada y admitirla o devolverla con motivo, para que solo entren al proceso de virtualización solicitudes completas. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SOL-03, RN-SOL-14, RN-SOL-16, RN-SOL-29 |
| Decisiones | D-002, D-031 |
| Depende de | HU-SOL-06, HU-SOL-08, HU-GEN (notificaciones) |

**Precondiciones:** solicitud en estado enviada; el usuario tiene capacidad de Recepción CREA.

**Flujo principal:** 1. Recepción CREA abre el paquete. 2. Verifica suficiencia, alcance, viabilidad, condiciones especiales, capacidad y disponibilidad de materiales. 3. Confirma o rechaza la justificación de no nuevos insumos cuando aplica. 4. Admite, o devuelve con motivo. 5. Syllabus registra la decisión y notifica al responsable académico.

**Excepciones:** E1 Devolución sin motivo. E2 Decisiones concurrentes.

**Criterios de aceptación**

- **CA-SOL-09.1** · Dada una solicitud enviada de 10401, cuando un usuario con capacidad de Recepción CREA la admite registrando la verificación de suficiencia, alcance, viabilidad, condiciones especiales, capacidad y materiales, entonces el estado pasa a admitida y el historial registra quién, cuándo y cada verificación (RN-SOL-29).
- **CA-SOL-09.2** · Dada una solicitud enviada, cuando Recepción CREA la devuelve con motivo no vacío, entonces el estado pasa a devuelta, el motivo queda en el historial y el responsable académico propietario recibe una notificación con el motivo (RN-SOL-14).
- **CA-SOL-09.3** · (negativo) Dada una solicitud enviada, cuando Recepción CREA intenta devolverla con motivo vacío, entonces Syllabus rechaza la operación.
- **CA-SOL-09.4** · Dada una solicitud de mejora técnica/comunicativa con justificación de no nuevos insumos, cuando Recepción CREA intenta admitirla sin confirmar explícitamente la justificación, entonces se rechaza; con la confirmación registrada, se admite (RN-SOL-03, contratos §04).
- **CA-SOL-09.5** · (negativo de permisos) Dados el responsable académico, el diseñador instruccional y el administrador técnico sin capacidad de Recepción CREA, cuando intentan admitir o devolver, entonces se deniega.
- **CA-SOL-09.6** · (negativo de estado) Dada una solicitud en borrador, devuelta o ya admitida, cuando Recepción CREA intenta admitirla o devolverla, entonces Syllabus rechaza la operación.
- **CA-SOL-09.7** · (concurrencia) Dados dos usuarios de Recepción CREA que deciden la misma solicitud a la vez, cuando ambas decisiones se procesan, entonces solo una se registra y la otra recibe error de estado.
- **CA-SOL-09.8** · Dada una solicitud admitida, cuando se consulta su estado, entonces se muestra «admitida» y no «en producción»: la admisión no implica inicio efectivo (RN-SOL-29).
- **CA-SOL-09.9** · (D-069) Dada una solicitud admitida con código 10106B, cuando Recepción CREA la cierra con motivo, entonces pasa a cancelada, se conserva el historial, se emite `request_cancelled` y puede abrirse una nueva (10106B-2); el responsable académico y el administrador técnico no pueden cerrarla.

**Pruebas:** PHPUnit `request_reception_test` · Behat `@local_syllabus @sol` (admitir, devolver con motivo)

---

### HU-SOL-10 · Registrar la recepción completa y entregar la solicitud a Virtualización

| Campo | Valor |
| --- | --- |
| Actor | Syllabus (integración) |
| Historia | Como Recepción CREA, quiero que Syllabus registre la fecha y hora de recepción completa de cada solicitud admitida y la entregue a Virtualización, para que la cola se ordene allí por llegada sin que Syllabus duplique la priorización. |
| Prioridad | Debe |
| Tipo | Integración |
| RN | RN-SOL-08, RN-SOL-16, RN-SOL-17, RN-SOL-26, RN-SOL-27, RN-SOL-28, RN-SOL-30 |
| Decisiones | D-003, D-004, D-031, D-036 |
| Depende de | HU-SOL-09, HU-SEG-02 (proveedor de estados), HU-GEN (API pública y eventos) |

**Precondiciones:** solicitud admitida (HU-SOL-09).

**Flujo principal:** 1. Al admitir, Syllabus fija como fecha de recepción completa el instante del envío completo que se admite. 2. Emite el evento de solicitud admitida y expone por API pública la solicitud, el paquete y la fecha. 3. Virtualización (en el MVP, el proveedor simulado) asocia el proyecto y gestiona la cola.

**Excepciones:** E1 Solicitud devuelta por falta de requisitos indispensables y reenviada: la fecha es la del nuevo envío completo. E2 Devolución por motivo no indispensable: QN-SOL-2.

**Criterios de aceptación**

- **CA-SOL-10.1** · Dadas S1 enviada completa el 2026-12-03 09:00 y S2 el 2026-12-03 10:00 America/Bogota *(ficticio)*, cuando Recepción CREA admite primero S2 y después S1, entonces la fecha de recepción completa de S1 es 09:00 y la de S2 10:00, y la demora interna de revisión no las altera (RN-SOL-26, CA-13 de contratos).
- **CA-SOL-10.2** · Dada una solicitud devuelta por falta de un requisito indispensable, cuando se reenvía completa el 2026-12-07 08:00, entonces su fecha de recepción completa es la del 2026-12-07 08:00 y no conserva la del primer envío: una solicitud incompleta no reserva turno (RN-SOL-16, RN-SOL-27).
- **CA-SOL-10.3** · Dado un envío el 2026-12-03 a las 23:59:59 America/Bogota, cuando se muestra la fecha de recepción completa, entonces aparece 2026-12-03 23:59:59 en la zona America/Bogota aunque el instante almacenado corresponda al 2026-12-04 en UTC (D-036).
- **CA-SOL-10.4** · (revisión explícita y PHPUnit) Dado el modelo de datos de Syllabus, cuando se revisa, entonces no existe campo de posición, prioridad ni desempate de cola; la posición que se muestre en Seguimiento proviene del proveedor de estados (D-031).
- **CA-SOL-10.5** · Dada una solicitud admitida, cuando se completa la admisión, entonces Syllabus emite un evento con los identificadores de solicitud, paquete y la fecha de recepción completa, y ofrece esos datos por API pública; Syllabus no escribe en tablas de Virtualización ni crea ni vincula cursos de Moodle (RN-SOL-17, D-004).
- **CA-SOL-10.6** · Dados el ítem de una solicitud en borrador, enviada o devuelta y el ítem de una admitida, cuando Virtualización consulta la API pública para crear proyectos, entonces solo recibe el ítem admitido, y Virtualización verifica esa admisibilidad antes de crear el proyecto; Syllabus no guarda ninguna asociación proyecto–ítem y la clave de integración es `requestitemid`, único en Virtualización (RN-SOL-17, D-048).
- **CA-SOL-10.7** · Dada una solicitud con proyecto, cuando se consulta, entonces muestra por separado entrega requerida, recepción completa, admisión, inicio de producción y entrega comprometida; las dos últimas, en el MVP, rotuladas como simuladas o «no disponible» (RN-SOL-28, D-003).
- **CA-SOL-10.8** · Dadas dos solicitudes con distinto porcentaje de avance previo de insumos y la misma entrega requerida, cuando se admiten, entonces ningún dato de avance ni de planificación anticipada se registra como prioridad, y el formulario de solicitud no exige planificación anticipada (RN-SOL-30, RN-SOL-08).
- **CA-SOL-10.9** · (negativo de permisos) Dado cualquier usuario, incluidos Recepción CREA y el administrador técnico, cuando intenta modificar la fecha de recepción completa por interfaz o servicio, entonces se rechaza.
- **CA-SOL-10.10** · Dada una solicitud admitida con código 10401B, cuando Virtualización consulta la API, entonces `requestcode` viaja en el resumen, el detalle y el paquete junto a `requestitemid`, y la clave de integración sigue siendo `requestitemid` (D-048, D-062).

**Pruebas:** PHPUnit `request_reception_date_test`, `request_events_test`, `external_api_test` · Behat `@local_syllabus @sol` (fechas separadas)

---

### HU-SOL-11 · Controlar la lectura de solicitudes y paquetes por ámbito

| Campo | Valor |
| --- | --- |
| Actor | Recepción CREA, diseñador instruccional (DI), supervisor académico |
| Historia | Como Recepción CREA, quiero consultar en lectura borradores y avance de todas las unidades, y como diseñador instruccional solo los paquetes de mis proyectos, para preparar el trabajo sin acceder a lo que no me corresponde. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-SOL-05, RN-SOL-14 |
| Decisiones | D-002, D-012, D-035 |
| Depende de | HU-GEN (permiso efectivo, File API), HU-SOL-08, HU-SEG-02 |

**Precondiciones:** solicitudes y paquetes existentes en varias unidades.

**Flujo principal:** 1. El usuario abre una solicitud o un paquete, por interfaz, enlace directo, servicio o descarga de archivo. 2. El servidor evalúa permiso efectivo y ámbito. 3. Concede lectura o deniega.

**Excepciones:** E1 Enlace directo o descarga fuera de ámbito: denegado.

**Criterios de aceptación**

- **CA-SOL-11.1** · Dado un usuario con capacidad de Recepción CREA, cuando consulta solicitudes en borrador y el avance de planes, cartas e insumos de 101 y 104, entonces los ve en lectura (D-002).
- **CA-SOL-11.2** · (negativo de estado) Dado un usuario con capacidad de Recepción CREA ante una solicitud en borrador, cuando intenta admitirla, devolverla o comentarla como decisión, entonces Syllabus lo deniega: la lectura transversal no implica decidir (RN-SOL-14).
- **CA-SOL-11.3** · Dado un diseñador instruccional asignado al proyecto de 10401 *(ficticio)*, cuando abre su paquete y descarga un archivo de la entrega, entonces se permite; y cuando abre por URL directa el paquete o un archivo del proyecto de 10402, al que no está asignado, entonces se deniega (D-035).
- **CA-SOL-11.4** · (negativo) Dado un diseñador instruccional sin proyecto asignado, cuando intenta consultar borradores de solicitudes, cartas o insumos, entonces se deniega (D-035).
- **CA-SOL-11.5** · Dado un supervisor académico de 104, cuando consulta solicitudes, entonces ve las de 104 en lectura; y cuando intenta abrir una solicitud de 101, se deniega.
- **CA-SOL-11.6** · (negativo de permisos) Dados un colaborador de cartas y un colaborador de insumos con asignación vigente sobre 10401, cuando intentan abrir la solicitud o el paquete de 10401, entonces se deniega (RN-SOL-05).
- **CA-SOL-11.7** · Dado cada caso de denegación anterior, cuando se repite por AJAX, servicio web y `pluginfile`, entonces el resultado es el mismo que por la interfaz (contratos §02).

**Pruebas:** PHPUnit `request_access_test` (matriz actor × operación × canal) · Behat `@local_syllabus @sol @seguridad`

---

### HU-SOL-12 · Consultar el historial y los antecedentes de una solicitud

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico, supervisor académico |
| Historia | Como responsable académico, quiero consultar el historial completo de una solicitud y los antecedentes de virtualizaciones previas de la asignatura, para justificar decisiones y no perder la memoria de lo ya hecho. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-SOL-18, RN-SOL-19, RN-SOL-20 |
| Decisiones | D-015, D-036, D-038 |
| Depende de | HU-SOL-06, HU-SOL-09, HU-SEG-10 |

**Precondiciones:** solicitud con al menos un evento registrado.

**Flujo principal:** 1. El usuario abre la pestaña «Historial». 2. Syllabus muestra estados, envíos, excepciones, decisiones y observaciones en orden cronológico. 3. En solicitudes de actualización o rediseño muestra los antecedentes de la asignatura.

**Excepciones:** E1 Solicitud de borrado de datos personales: no elimina el historial (D-038).

**Criterios de aceptación**

- **CA-SOL-12.1** · Dada una solicitud creada, enviada, devuelta, reenviada y admitida, cuando se abre el historial, entonces muestra los cinco eventos en orden cronológico con autor, fecha y hora America/Bogota, estado anterior y nuevo, motivo u observación y la marca «en calidad de suplente» cuando aplica.
- **CA-SOL-12.2** · Dada una solicitud de rediseño integral de 10401 creada cuando ya existe un proyecto anterior de virtualización integral, cuando se abre la solicitud, entonces muestra como antecedentes las solicitudes, paquetes y proyectos previos, y estos conservan intactos sus datos (RN-SOL-19).
- **CA-SOL-12.3** · (negativo de estado) Dado cualquier usuario, incluido el administrador técnico, cuando intenta editar o eliminar una entrada del historial o un antecedente, entonces no existe operación que lo permita y el servicio rechaza la petición directa.
- **CA-SOL-12.4** · Dada una solicitud de borrado de datos de privacidad del autor de un envío, cuando se ejecuta el proveedor de privacidad, entonces las entradas del historial y el paquete se conservan íntegros con su autoría (D-038).
- **CA-SOL-12.5** · (negativo de permisos) Dado un colaborador de insumos de 10401, cuando intenta consultar el historial de la solicitud, entonces se deniega.

**Pruebas:** PHPUnit `request_history_test`, `privacy_provider_test` · Behat `@local_syllabus @sol` (historial y antecedentes)

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

### QN-SOL-1 · Retiro o cancelación de una solicitud antes de la admisión (vacío V-18)
- **Actor:** responsable académico; Recepción CREA.
- **Pregunta:** ¿Puede el responsable académico retirar una solicitud enviada que Recepción CREA todavía no ha decidido, o cancelar una solicitud que ya no necesita?
- **Propuesta recomendada:** dos operaciones. (a) **Retirar**: solo el responsable académico (o el suplente vigente), solo en estado enviada, con motivo obligatorio. La solicitud vuelve a borrador, el paquete generado queda como histórico y un nuevo envío fija una nueva fecha de recepción completa (como D-034). (b) **Cancelar**: en borrador o devuelta, con motivo obligatorio. Pasa al estado «cancelada», de solo lectura, conserva el historial y no se borra (D-038). Una vez admitida, el retiro se tramita en Virtualización (D-031).
- **RN afectadas:** RN-SOL-16, RN-SOL-18, RN-SOL-26, RN-SOL-27; D-031, D-034.
- **Impacto:** nueva historia HU-SOL-13; estados de la solicitud (contratos §01); notificación a Recepción CREA.
- **Criterio de cierre:** decisión registrada (D-nueva) y estados de la solicitud actualizados en el catálogo.

### QN-SOL-2 · Fecha de recepción completa tras una devolución por motivo no indispensable
- **Actor:** Recepción CREA.
- **Pregunta:** RN-SOL-16 solo reinicia el orden si faltaban requisitos indispensables. Si la devolución se debe a un ajuste no indispensable, ¿se conserva la fecha de recepción completa del primer envío?
- **Propuesta recomendada:** sí. Al devolver, Recepción CREA clasifica el motivo como «falta un requisito indispensable» (al reenviar, la fecha se reinicia) o «ajuste no indispensable» (al reenviar, se conserva la fecha del envío original). La clasificación queda en el historial y en el paquete.
- **RN afectadas:** RN-SOL-14, RN-SOL-16, RN-SOL-26, RN-SOL-27.
- **Impacto:** HU-SOL-09 (campo de clasificación) y HU-SOL-10 (cálculo de la fecha).
- **Criterio de cierre:** decisión registrada y criterio añadido a CA-SOL-10.

### QN-SOL-3 · Qué es una solicitud «activa» con «alcance incompatible» (RN-SOL-13)
- **Actor:** responsable académico.
- **Pregunta:** ¿Qué estados cuentan como activos y qué combinaciones de tipo y alcance son incompatibles para la misma asignatura y el mismo contexto?
- **Propuesta recomendada:** activa = enviada, admitida o con proyecto no finalizado. Incompatibles: dos integrales (virtualización o rediseño), una integral y una parcial, o dos parciales con temáticas afectadas en común. Dos borradores duplicados se permiten con advertencia.
- **RN afectadas:** RN-SOL-13.
- **Impacto:** HU-SOL-06 (CA-SOL-06.5 se amplía con un caso por combinación).
- **Criterio de cierre:** decisión registrada con la tabla de compatibilidad.

### QN-SOL-4 · Alcance y momento de la excepción manual (D-029)
- **Actor:** administrador técnico; Recepción CREA.
- **Pregunta:** (a) Si después de conceder la excepción aparece un criterio incumplido nuevo, ¿la excepción lo cubre? (b) ¿El aviso a Recepción CREA (D-029 ampliada por Q-34) se envía al conceder la excepción o al enviar la solicitud?
- **Propuesta recomendada:** (a) no: la excepción cubre solo los criterios que enumera, y un criterio nuevo bloquea el envío hasta que se cumpla o se conceda otra excepción. (b) al enviar, porque antes Recepción CREA no tiene nada que recibir. La concesión queda en el historial.
- **RN afectadas:** RN-SOL-11, RN-SOL-24; D-029.
- **Impacto:** HU-SOL-07 (criterio adicional) y catálogo de notificaciones.
- **Criterio de cierre:** ampliación de D-029 registrada.

### QN-SOL-5 · Decisión de admisibilidad en una solicitud agrupada
- **Actor:** Recepción CREA.
- **Pregunta:** En una solicitud agrupada, ¿Recepción CREA admite o devuelve cada asignatura por separado o el grupo completo?
- **Propuesta recomendada:** por asignatura. Cada una tiene su propia decisión, su fecha de recepción completa y su paquete (RN-SOL-10). El grupo es solo una agrupación de coordinación.
- **RN afectadas:** RN-SOL-09, RN-SOL-10, RN-SOL-14, RN-SOL-26.
- **Impacto:** HU-SOL-05 y HU-SOL-09.
- **Criterio de cierre:** decisión registrada.

### QN-SOL-6 · Aviso al plan receptor que tiene adoptada una revisión distinta de la fijada (pendiente de D-012)
- **Actor:** responsable académico del departamento; responsable académico del programa receptor.
- **Pregunta:** Cuando la solicitud fija la revisión vigente (D-012) y un plan receptor tiene adoptada una revisión anterior, ¿qué hace Syllabus?
- **Propuesta recomendada:** advertencia, sin bloqueo, en el contexto afectado de la solicitud y notificación al responsable académico del programa receptor, que decide la adopción por el flujo de PLA (RN-PLA-23). Se coordina con el bloque PLA.
- **RN afectadas:** RN-SOL-01, RN-SOL-02, RN-PLA-23; D-012, D-014.
- **Impacto:** HU-SOL-02 (criterio de advertencia) y HU-PLA (adopción).
- **Criterio de cierre:** decisión registrada (cierre del pendiente de D-012).

## Alertas normativas

> ALERTA NORMATIVA: **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019** y **Decreto 0529 de 2024** (modalidad autorizada en el registro calificado), **por verificar**. HU-SOL-04 aplica D-030: un contexto de uso virtual o híbrido en un programa con modalidad autorizada solo presencial genera advertencia con justificación obligatoria y no bloquea el envío. Falta verificar qué grado de mediación virtual admite un programa presencial sin que se entienda como oferta en otra modalidad. **Decisión requerida:** revisar D-030 cuando se verifique el texto vigente de ambos decretos y, si procede, cambiar la advertencia por un bloqueo o por un umbral (p. ej., por proporción de créditos del plan con contexto virtual).

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-SOL-01 | ajustada por D-001 | HU-SOL-01, HU-SOL-02 | CA-SOL-01.1, CA-SOL-01.6, CA-SOL-02.1, CA-SOL-02.8 |
| RN-SOL-02 | vigente | HU-SOL-02, HU-SOL-03 | CA-SOL-02.3, CA-SOL-02.4, CA-SOL-02.5, CA-SOL-03.7 |
| RN-SOL-03 | vigente | HU-SOL-03, HU-SOL-09 | CA-SOL-03.1 a CA-SOL-03.5, CA-SOL-09.4 |
| RN-SOL-04 | vigente | HU-SOL-02 | CA-SOL-02.7 |
| RN-SOL-05 | ajustada por D-001 | HU-SOL-01, HU-SOL-06, HU-SOL-07, HU-SOL-11 | CA-SOL-01.5, CA-SOL-06.9, CA-SOL-07.2, CA-SOL-11.6 |
| RN-SOL-06 | fusionada con RN-SOL-05 | → RN-SOL-05 | → RN-SOL-05 |
| RN-SOL-07 | vigente | HU-SOL-01 | CA-SOL-01.1, CA-SOL-01.3 |
| RN-SOL-08 | ajustada por D-031 | HU-SOL-01, HU-SOL-10 | CA-SOL-01.4, CA-SOL-10.8 |
| RN-SOL-09 | vigente | HU-SOL-05 | CA-SOL-05.1, CA-SOL-05.5 |
| RN-SOL-10 | vigente | HU-SOL-05 | CA-SOL-05.1, CA-SOL-05.3, CA-SOL-05.4 |
| RN-SOL-11 | vigente | HU-SOL-03, HU-SOL-06, HU-SOL-07 | CA-SOL-03.8, CA-SOL-06.2, CA-SOL-07.1 |
| RN-SOL-12 | vigente | HU-SOL-06, HU-SOL-08 | CA-SOL-06.1, CA-SOL-08.1, CA-SOL-08.5 |
| RN-SOL-13 | ajustada por D-001 | HU-SOL-06 | CA-SOL-06.5 |
| RN-SOL-14 | ajustada por D-002 | HU-SOL-09, HU-SOL-11 | CA-SOL-09.1, CA-SOL-09.2, CA-SOL-09.3, CA-SOL-11.1, CA-SOL-11.2 |
| RN-SOL-15 | fusionada con RN-SOL-14 | → RN-SOL-14 | → RN-SOL-14 |
| RN-SOL-16 | vigente | HU-SOL-06, HU-SOL-10 | CA-SOL-06.7, CA-SOL-10.2 |
| RN-SOL-17 | vigente | HU-SOL-10 | CA-SOL-10.5, CA-SOL-10.6 |
| RN-SOL-18 | vigente | HU-SOL-12 | CA-SOL-12.1, CA-SOL-12.3 |
| RN-SOL-19 | vigente | HU-SOL-12 | CA-SOL-12.2 |
| RN-SOL-20 | vigente | HU-SOL-08, HU-SOL-12 | CA-SOL-08.3, CA-SOL-08.7 |
| RN-SOL-21 | vigente | HU-SOL-01, HU-SOL-03 | CA-SOL-01.2, CA-SOL-03.1 a CA-SOL-03.5 |
| RN-SOL-22 | vigente | HU-SOL-04 | CA-SOL-04.1 a CA-SOL-04.8 |
| RN-SOL-23 | fusionada con RN-SOL-03 | → RN-SOL-03 | → RN-SOL-03 |
| RN-SOL-24 | vigente | HU-SOL-07, HU-SOL-08 | CA-SOL-07.5, CA-SOL-08.1, CA-SOL-08.2 |
| RN-SOL-25 | vigente | HU-SOL-08 | CA-SOL-08.3 |
| RN-SOL-26 | vigente | HU-SOL-10 | CA-SOL-10.1, CA-SOL-10.3, CA-SOL-10.9 |
| RN-SOL-27 | ajustada por D-031 | HU-SOL-10 | CA-SOL-10.2, CA-SOL-10.4 |
| RN-SOL-28 | vigente | HU-SOL-10 | CA-SOL-10.7 |
| RN-SOL-29 | vigente | HU-SOL-09 | CA-SOL-09.1, CA-SOL-09.8 |
| RN-SOL-30 | vigente | HU-SOL-10 | CA-SOL-10.8 |
| RN-SOL-31 | nueva por D-062 | HU-SOL-05, HU-SOL-06, HU-SOL-09, HU-SOL-10 | CA-SOL-05.6, CA-SOL-06.10, CA-SOL-06.11, CA-SOL-06.12, CA-SOL-06.14, CA-SOL-09.9, CA-SOL-10.10 |
