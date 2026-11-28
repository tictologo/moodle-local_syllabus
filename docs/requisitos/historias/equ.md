# Historias · HU-EQU · Equipo académico, asignaciones y suplencias

Alcance: asignaciones (usuario, rol, ámbito, componente y vigencia) de responsables académicos, supervisores académicos, colaboradores de cartas, colaboradores de insumos y revisores disciplinares; ciclo programada → activa → vencida / retirada; suplencia (D-015) y vacancia (D-017); recordatorios (D-036); lectura transversal de Recepción CREA (D-002) y del DI (D-035); permiso efectivo en servidor.

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-EQU-01 | Asignar el responsable académico de una unidad | Gestor curricular | Debe |
| HU-EQU-02 | Asignar supervisores académicos de una unidad | Gestor curricular | Debe |
| HU-EQU-03 | Consultar la unidad en solo lectura como supervisor académico | Supervisor académico | Debe |
| HU-EQU-04 | Asignar colaboradores de cartas y de insumos por asignatura | Responsable académico | Debe |
| HU-EQU-05 | Asignar un revisor disciplinar a una entrega | Responsable académico | Debe |
| HU-EQU-06 | Calcular el estado de vigencia de cada asignación | Sistema (técnica) | Debe |
| HU-EQU-07 | Ampliar el plazo o retirar una asignación | Responsable académico · Gestor curricular | Debe |
| HU-EQU-08 | Evaluar el permiso efectivo en servidor en cada operación | Sistema (seguridad) | Debe |
| HU-EQU-09 | Registrar una suplencia temporal del responsable académico | Gestor curricular | Debe |
| HU-EQU-10 | Registrar la responsabilidad en vacancia y alertar al equipo académico | Gestor curricular | Debe |
| HU-EQU-11 | Notificar asignaciones, inicios y vencimientos próximos | Sistema (integración Messaging) | Debe |
| HU-EQU-12 | Gestionar el equipo académico desde la cabecera y ver solo módulos autorizados | Responsable académico · colaboradores | Debe |
| HU-EQU-13 | Leer borradores y avance de todas las unidades como Recepción CREA | Recepción CREA · DI | Debe |
| HU-EQU-14 | Impedir autoridad académica derivada de roles técnicos o de Moodle | Sistema (seguridad) | Debe |

Datos de ejemplo *(ficticio)*: programa Administración de Empresas (unidad 101), departamento de Ciencias Básicas (unidad 104), asignatura común Matemáticas básicas 10401, asignatura Gestión de proyectos 10106. Personas: Laura Gómez, responsable académico de 101; Andrés Ruiz, responsable académico de 104; Marta Díaz, supervisora académica de 101; Carlos Peña, colaborador; Sofía Ríos, gestora curricular *(todos ficticios)*. Fechas en America/Bogota (D-036).

---

### HU-EQU-01 · Asignar el responsable académico de una unidad

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero asignar explícitamente el responsable académico principal de cada unidad, para que exista una única fuente de autoridad académica en Syllabus. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EQU-01, RN-EQU-02, RN-EQU-03, RN-EQU-12, RN-EQU-15, RN-EQU-16, RN-EQU-20, RN-EQU-28 |
| Decisiones | D-015, D-017, D-036 |
| Depende de | HU-PRO (alta de unidades), HU-EQU-06 |

**Precondiciones:** la unidad existe y está activa; el gestor curricular tiene la capability institucional de gestión de asignaciones; el usuario a asignar es un usuario activo de Moodle.

**Flujo principal:** 1. El gestor curricular abre la unidad 101 *(ficticio)* y elige "Asignar responsable académico". 2. Busca un usuario activo de Moodle; el sistema puede sugerir candidatos por categoría o rol de Moodle, marcados como sugerencia. 3. Indica fecha inicial (obligatoria) y fecha final (opcional). 4. Confirma; el sistema registra usuario, rol, ámbito, inicio, fin, estado, otorgante y trazabilidad. 5. Si había un principal activo, el sistema exige cerrar o reemplazar su asignación en la misma operación.

**Excepciones:** E1 usuario suspendido o eliminado: rechazo. E2 intervalo que se superpone con otro principal activo de la misma unidad: rechazo con mensaje. E3 fecha final anterior a la inicial: rechazo.

**Criterios de aceptación**

- **CA-EQU-01.1** · Dado un gestor curricular con la capability y la unidad 101 sin principal, cuando asigna a Laura Gómez con inicio 2027-01-15 y sin fecha final, entonces la asignación queda registrada con usuario, rol "responsable académico", ámbito unidad 101, inicio, fin vacío, estado, otorgante y fecha de registro, y Laura Gómez es la única principal de 101.
- **CA-EQU-01.2** · Dado que Laura Gómez tiene una asignación activa de principal en 101, cuando el gestor curricular intenta registrar otro principal con intervalo superpuesto sin cerrar la anterior, entonces el servidor rechaza la operación y no existen dos principales activos en ningún instante (RN-EQU-16).
- **CA-EQU-01.3** · Dado un usuario de Moodle con la categoría o rol "Editing teacher" en la categoría del programa, cuando no tiene asignación explícita en Syllabus, entonces no puede aprobar ni enviar en la unidad 101, aunque aparezca como sugerencia en el selector (RN-EQU-03).
- **CA-EQU-01.4** · (negativo de permisos) Dado un responsable académico de 101 sin la capability institucional, cuando intenta asignarse o asignar a otro como responsable académico de 101 o de 104 (por formulario o llamando al servicio directamente), entonces el servidor deniega la operación y no se crea registro (RN-EQU-28, sin autoasignación).
- **CA-EQU-01.5** · (negativo de estado) Dado un usuario suspendido en Moodle, cuando el gestor curricular intenta asignarlo, entonces el servidor rechaza la asignación (RN-EQU-01).

**Pruebas:** PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ`

---

### HU-EQU-02 · Asignar supervisores académicos de una unidad

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero asignar uno o varios supervisores académicos por unidad, para que puedan hacer seguimiento completo sin intervenir en el contenido. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EQU-04, RN-EQU-07, RN-EQU-15, RN-EQU-20, RN-EQU-28 |
| Decisiones | D-036 |
| Depende de | HU-EQU-06 |

**Precondiciones:** unidad activa; gestor curricular con capability; usuario activo.

**Flujo principal:** 1. El gestor curricular abre la unidad y elige "Asignar supervisor académico". 2. Selecciona uno o varios usuarios, fecha inicial obligatoria y final opcional. 3. Confirma; se crea una asignación por persona.

**Excepciones:** E1 mismo usuario con asignación de supervisor activa y superpuesta en la misma unidad: rechazo por duplicado.

**Criterios de aceptación**

- **CA-EQU-02.1** · Dado el gestor curricular, cuando asigna a Marta Díaz como supervisora académica de 101 y de 104 y a otro usuario como supervisor de 101, entonces existen tres asignaciones independientes y la unidad 101 tiene dos supervisores activos (RN-EQU-04, RN-EQU-07).
- **CA-EQU-02.2** · Dado que la fecha final es opcional para supervisores, cuando el gestor curricular guarda sin fecha final, entonces la asignación queda activa indefinidamente desde el inicio (RN-EQU-20).
- **CA-EQU-02.3** · (negativo de permisos) Dado el responsable académico de 101, cuando intenta asignar un supervisor académico en 101, entonces el servidor deniega la operación (RN-EQU-28).

**Pruebas:** PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ`

---

### HU-EQU-03 · Consultar la unidad en solo lectura como supervisor académico

| Campo | Valor |
| --- | --- |
| Actor | Supervisor académico |
| Historia | Como supervisor académico, quiero leer planes, cartas, insumos, solicitudes, historial y seguimiento de mi unidad, para supervisar el avance sin modificarlo. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EQU-17, RN-EQU-27 |
| Decisiones | — |
| Depende de | HU-EQU-02, HU-EQU-08 |

**Precondiciones:** asignación de supervisor académico activa en la unidad.

**Flujo principal:** 1. El supervisor abre Syllabus. 2. Ve solo las unidades donde tiene asignación vigente. 3. Consulta borradores, historial y seguimiento sin botones de acción.

**Excepciones:** E1 acceso por URL directa a una acción de edición: denegado en servidor.

**Criterios de aceptación**

- **CA-EQU-03.1** · Dado Marta Díaz supervisora activa de 101, cuando abre la carta en borrador de Gestión de proyectos 10106 *(ficticio)*, su historial, las solicitudes y el seguimiento de 101, entonces los consulta y la interfaz no muestra acciones de editar, aprobar, devolver, asignar ni solicitar.
- **CA-EQU-03.2** · (negativo de permisos) Dado Marta Díaz supervisora de 101, cuando invoca directamente el servicio de edición, aprobación, asignación o envío de solicitud sobre un registro de 101, entonces el servidor deniega cada operación (RN-EQU-17).
- **CA-EQU-03.3** · (negativo de ámbito) Dado Marta Díaz supervisora solo de 101, cuando intenta leer una carta de la unidad 102 *(ficticio)* por enlace directo, entonces el servidor deniega el acceso.

**Pruebas:** PHPUnit `local_syllabus\access\effective_permission` · Behat `@local_syllabus @equ`

---

### HU-EQU-04 · Asignar colaboradores de cartas y de insumos por asignatura

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero asignar colaboradores de cartas y de insumos a asignaturas concretas de mi unidad, de forma individual o masiva y con fechas, para delegar la elaboración sin ceder la aprobación. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EQU-05, RN-EQU-06, RN-EQU-07, RN-EQU-08, RN-EQU-09, RN-EQU-10, RN-EQU-18, RN-EQU-20, RN-EQU-28 |
| Decisiones | D-001, D-012, D-036 |
| Depende de | HU-EQU-01, HU-EQU-06 |

**Precondiciones:** el actor tiene asignación activa de responsable académico de la unidad propietaria de la asignatura.

**Flujo principal:** 1. El responsable académico abre Equipo académico. 2. Elige una o varias asignaturas propias y uno o varios usuarios activos. 3. Elige componente: cartas, insumos o ambos. 4. Indica fecha inicial y final (obligatorias). 5. Confirma; se crea una asignación por usuario, asignatura y componente.

**Excepciones:** E1 asignatura de otra unidad propietaria (incluida una asignatura común incorporada en un plan de 101): rechazo (D-001, D-012). E2 sin fecha final: rechazo. E3 en la asignación masiva, una fila inválida: se informa cuál y no se crea ninguna asignación del lote.

**Criterios de aceptación**

- **CA-EQU-04.1** · Dado Andrés Ruiz responsable de 104, cuando asigna a Carlos Peña como colaborador de cartas y de insumos de 10401 del 2027-02-01 al 2027-03-31, entonces se crean dos asignaciones (componente cartas y componente insumos) vinculadas a la identidad de 10401, acumulables (RN-EQU-06, RN-EQU-18).
- **CA-EQU-04.2** · Dado que Carlos Peña tiene asignación de insumos activa en 10401, cuando abre la carta vigente de 10401, entonces la lee completa sin poder editarla, y no ve borradores de carta de otros colaboradores (RN-EQU-18).
- **CA-EQU-04.3** · Dado que Carlos Peña colabora en 10401 (unidad 104) y en 10106 (unidad 101) con componentes distintos, cuando consulta cada asignatura, entonces solo dispone de las acciones del componente asignado en cada una y no accede a otras asignaturas de 104 ni de 101 (RN-EQU-07, RN-EQU-08).
- **CA-EQU-04.4** · Dado un experto temático o secretario *(ficticio)* asignado como colaborador de insumos en dos asignaturas, cuando intenta acceder a una tercera asignatura de la unidad, entonces el servidor deniega el acceso; no existe permiso por cargo (RN-EQU-10).
- **CA-EQU-04.5** · Dado un colaborador de cartas activo, cuando invoca la aprobación de la carta que elaboró, entonces el servidor la deniega (RN-EQU-09).
- **CA-EQU-04.6** · Dado una asignación masiva de 5 asignaturas por 2 usuarios con una asignatura de otra unidad, cuando el responsable confirma, entonces el sistema identifica la fila inválida y no crea ninguna de las 10 asignaciones.
- **CA-EQU-04.7** · (negativo de permisos) Dado Laura Gómez responsable de 101, cuando intenta asignar colaboradores a 10401 (propietaria 104), aunque 10401 participe en un plan de 101, entonces el servidor deniega la operación (RN-EQU-28, D-012).
- **CA-EQU-04.8** · (negativo de permisos) Dado Carlos Peña colaborador activo, cuando intenta asignarse a sí mismo o a otro en cualquier asignatura, entonces el servidor deniega la operación (RN-EQU-28).
- **CA-EQU-04.9** · (negativo de estado) Dado el formulario sin fecha final, cuando el responsable confirma, entonces el servidor rechaza la asignación (RN-EQU-06).

**Pruebas:** PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ`

---

### HU-EQU-05 · Asignar un revisor disciplinar a una entrega

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero asignar un revisor disciplinar a una entrega concreta de insumos, para recibir sus comentarios sin que edite ni decida. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EQU-05, RN-EQU-06, RN-EQU-09 (y RN-INS-46 del bloque INS) |
| Decisiones | D-028, D-036 |
| Depende de | HU-EQU-04, HU-INS (entregas) |

**Precondiciones:** responsable académico activo de la unidad propietaria; entrega existente.

**Flujo principal:** 1. Desde la entrega, el responsable elige "Asignar revisor disciplinar". 2. Selecciona usuario activo y fechas inicial y final. 3. Confirma; se crea la asignación con ámbito = esa entrega.

**Excepciones:** E1 entrega de otra unidad: rechazo.

**Criterios de aceptación**

- **CA-EQU-05.1** · Dado un revisor disciplinar activo sobre la entrega E-1 de 10401 *(ficticio)*, cuando la abre, entonces lee sus insumos y la carta aplicable y puede registrar comentarios.
- **CA-EQU-05.2** · (negativo de permisos) Dado el mismo revisor, cuando invoca editar la entrega, valorar la rúbrica, aprobar, devolver o abrir otra entrega de 10401, entonces el servidor deniega cada operación (D-028).
- **CA-EQU-05.3** · (negativo de estado) Dado la asignación de revisor sin fecha final, cuando el responsable confirma, entonces se rechaza (asignación temporal, D-028). *Duración y cierre al decidir la entrega: QN-EQU-4.*

**Pruebas:** PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ`

---

### HU-EQU-06 · Calcular el estado de vigencia de cada asignación

| Campo | Valor |
| --- | --- |
| Actor | Sistema |
| Historia | Como sistema, quiero derivar el estado programada, activa, vencida o retirada de cada asignación con el reloj del servidor en America/Bogota, para que el acceso empiece y termine exactamente en las fechas registradas. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-EQU-13, RN-EQU-21, RN-EQU-22 |
| Decisiones | D-036 |
| Depende de | — |

**Precondiciones:** zona horaria institucional configurada (por defecto America/Bogota).

**Flujo principal:** 1. En cada comprobación de permiso, el servicio calcula el estado a partir de inicio, fin, revocación y la hora del servidor convertida a la zona institucional. 2. El estado calculado no depende del cron ni de la sesión.

**Excepciones:** E1 zona horaria del usuario distinta: no altera el cálculo.

**Criterios de aceptación**

- **CA-EQU-06.1** · Dado una asignación de Carlos Peña del 2027-02-01 al 2027-03-31, cuando se evalúa a las 2027-01-31 23:59:59 America/Bogota, entonces está programada y no da acceso (RN-EQU-21).
- **CA-EQU-06.2** · Dado la misma asignación, cuando se evalúa a las 2027-02-01 00:00:00 y a las 2027-03-31 23:59:59 America/Bogota, entonces está activa en ambos instantes (intervalo inclusivo).
- **CA-EQU-06.3** · Dado la misma asignación, cuando se evalúa a las 2027-04-01 00:00:00 America/Bogota (2027-04-01 05:00:00 UTC), entonces está vencida y no da acceso, con independencia de la zona horaria del perfil del usuario o del servidor PHP.
- **CA-EQU-06.4** · Dado una asignación activa revocada a las 10:00, cuando se evalúa a las 10:00:01 del mismo día, entonces está retirada y no da acceso (RN-EQU-13).
- **CA-EQU-06.5** · Dado que el administrador técnico cambia la zona institucional en la configuración, cuando se recalcula, entonces se usa la zona configurada (D-036) y el cambio queda en el registro de configuración.

**Pruebas:** PHPUnit `local_syllabus\assignment\validity_calculator` (reloj simulado) · Behat `@local_syllabus @equ`

---

### HU-EQU-07 · Ampliar el plazo o retirar una asignación

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico (colaboradores y revisores) · Gestor curricular (responsables y supervisores) |
| Historia | Como otorgante de una asignación, quiero ampliar su plazo o retirarla conservando el historial, para ajustar el equipo sin perder trazabilidad ni aportes. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EQU-13, RN-EQU-23, RN-EQU-24, RN-EQU-28 |
| Decisiones | D-038 |
| Depende de | HU-EQU-04, HU-EQU-06 |

**Precondiciones:** asignación existente; actor con autoridad para ese rol según RN-EQU-28.

**Flujo principal:** 1. El otorgante abre la asignación. 2. Elige "Ampliar" (nueva fecha final posterior) o "Retirar" (con motivo). 3. Confirma; se registra un evento de historial con valor anterior, nuevo, actor y fecha.

**Excepciones:** E1 ampliar una asignación retirada: rechazo; se crea una nueva. E2 nueva fecha final anterior a la actual: se trata como acortamiento y exige motivo.

**Criterios de aceptación**

- **CA-EQU-07.1** · Dado una asignación de Carlos Peña que vence el 2027-03-31, cuando Andrés Ruiz la amplía al 2027-04-30, entonces el historial conserva la fecha anterior, la nueva, el actor y la fecha, y Carlos Peña opera el 2027-04-15 (RN-EQU-23).
- **CA-EQU-07.2** · Dado una asignación retirada o vencida, cuando se consulta la carta o la entrega elaborada por Carlos Peña, entonces sus aportes, la asignación y el historial siguen visibles para quien tiene lectura (RN-EQU-13).
- **CA-EQU-07.3** · Dado que la asignación de Carlos Peña vence con un borrador incompleto, cuando el responsable académico abre la asignatura, entonces ve el borrador y puede reasignarlo a otro colaborador (RN-EQU-23).
- **CA-EQU-07.4** · Dado una entrega remitida por Carlos Peña cuya asignación vence mientras está pendiente, cuando el responsable académico decide, entonces puede aprobarla o devolverla, verificándose su propia autoridad en ese instante (RN-EQU-24).
- **CA-EQU-07.5** · (negativo de estado) Dado esa entrega devuelta a borrador con la asignación de Carlos Peña vencida, cuando Carlos Peña intenta editarla, entonces el servidor la deniega hasta que exista ampliación o nueva asignación (RN-EQU-24).
- **CA-EQU-07.6** · (negativo de permisos) Dado el supervisor académico o un colaborador, cuando intenta ampliar o retirar una asignación, entonces el servidor deniega la operación (RN-EQU-28).
- **CA-EQU-07.7** · (negativo de estado) Dado una asignación retirada, cuando el otorgante intenta ampliarla, entonces se rechaza y se le indica crear una nueva.

**Pruebas:** PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ`

---

### HU-EQU-08 · Evaluar el permiso efectivo en servidor en cada operación

| Campo | Valor |
| --- | --- |
| Actor | Sistema |
| Historia | Como sistema, quiero evaluar usuario activo + capability + asignación vigente + ámbito + acción + estado del registro en cada operación protegida, para que ninguna vía (página, AJAX, servicio web, descarga, enlace directo) eluda la autorización. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-EQU-01, RN-EQU-08, RN-EQU-13, RN-EQU-15, RN-EQU-22 |
| Decisiones | D-036 |
| Depende de | HU-EQU-06 |

**Precondiciones:** servicio único de permiso efectivo usado por todas las entradas.

**Flujo principal:** 1. Cada operación (consultar, editar, descargar, remitir, aprobar, enviar) llama al servicio. 2. El servicio devuelve permitido o denegado con motivo para el registro.

**Excepciones:** E1 asignación vencida durante una sesión abierta: la siguiente operación se deniega.

**Criterios de aceptación**

- **CA-EQU-08.1** · Dado Carlos Peña con sesión abierta y asignación que vence a las 2027-03-31 23:59:59, cuando guarda a las 2027-04-01 00:00:05 desde el formulario ya cargado, entonces el servidor rechaza el guardado (RN-EQU-22, escenario CA-08).
- **CA-EQU-08.2** · Dado un usuario con asignación activa suspendido en Moodle, cuando hace cualquier operación protegida, entonces se deniega (RN-EQU-22).
- **CA-EQU-08.3** · Dado un colaborador vencido, cuando intenta descargar por URL directa un archivo de pluginfile de la entrega que elaboró, entonces el servidor deniega la descarga (escenario CA-08).
- **CA-EQU-08.4** · Revisión explícita: cada servicio externo, endpoint AJAX y callback de pluginfile del plugin invoca el servicio de permiso efectivo; la revisión de código lo constata con una lista de puntos de entrada (RN-EQU-15, RN-EQU-22).
- **CA-EQU-08.5** · (negativo de ámbito) Dado un colaborador de insumos activo en 10401, cuando solicita por servicio web la carta en borrador de 10402 *(ficticio)*, entonces se deniega (RN-EQU-08).

**Pruebas:** PHPUnit `local_syllabus\access\effective_permission` (proveedor de datos con todas las combinaciones) · Behat `@local_syllabus @equ @security`

---

### HU-EQU-09 · Registrar una suplencia temporal del responsable académico

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero registrar una suplencia con fechas inicial y final obligatorias, para que durante ese intervalo una sola persona apruebe y envíe y la autoridad vuelva sola al principal. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EQU-16, RN-EQU-20, RN-EQU-21 (y RN-APR-07 del bloque APR) |
| Decisiones | D-015, D-036 |
| Depende de | HU-EQU-01, HU-EQU-06 |

**Precondiciones:** la unidad tiene principal; gestor curricular con capability; suplente usuario activo.

**Flujo principal:** 1. El gestor curricular abre la asignación del principal y elige "Registrar suplencia". 2. Selecciona suplente, fecha inicial y final (obligatorias). 3. Confirma. 4. Durante el intervalo, el suplente aprueba y envía; sus decisiones quedan marcadas "en calidad de suplente". 5. Al terminar, la autoridad vuelve al principal sin intervención.

**Excepciones:** E1 suplencia superpuesta con otra en la misma unidad: rechazo. E2 sin fecha final: rechazo.

**Criterios de aceptación**

- **CA-EQU-09.1** · Dado una suplencia de Andrés Ruiz (suplente) para la unidad 101 del 2027-02-01 al 2027-02-15, cuando se evalúa a las 2027-01-31 23:59:59 America/Bogota, entonces aprueba Laura Gómez y Andrés Ruiz no.
- **CA-EQU-09.2** · Dado la misma suplencia, cuando se evalúa a las 2027-02-01 00:00:00 y a las 2027-02-15 23:59:59, entonces Andrés Ruiz puede aprobar y enviar en 101 y Laura Gómez conserva la lectura pero el servidor le deniega aprobar y enviar (D-015).
- **CA-EQU-09.3** · Dado la misma suplencia, cuando se evalúa a las 2027-02-16 00:00:00, entonces Laura Gómez vuelve a aprobar y enviar y Andrés Ruiz no, sin que nadie ejecute una acción ni dependa del cron (D-015).
- **CA-EQU-09.4** · Dado una aprobación hecha por Andrés Ruiz el 2027-02-10, cuando se consulta el historial, entonces la decisión figura "en calidad de suplente" con el nombre del principal sustituido y sigue así después del retorno.
- **CA-EQU-09.5** · (negativo de estado) Dado el formulario de suplencia sin fecha final, cuando el gestor curricular confirma, entonces se rechaza (D-015).
- **CA-EQU-09.6** · (negativo de permisos) Dado Laura Gómez (principal), cuando intenta registrar su propio suplente, entonces el servidor deniega la operación (D-015, RN-EQU-28).
- **CA-EQU-09.7** · Dado dos sesiones, una de cada persona, abiertas el 2027-02-15 23:59:50, cuando ambas intentan aprobar el mismo registro a las 2027-02-16 00:00:01, entonces solo la de Laura Gómez se acepta (RN-EQU-16).

**Pruebas:** PHPUnit `local_syllabus\assignment\substitution_service` (reloj simulado, fronteras) · Behat `@local_syllabus @equ`

---

### HU-EQU-10 · Registrar la responsabilidad en vacancia y alertar al equipo académico

| Campo | Valor |
| --- | --- |
| Actor | Gestor curricular |
| Historia | Como gestor curricular, quiero registrar a la decanatura o a su delegado como responsable o suplente cuando una unidad queda sin responsable académico, para que la unidad recupere su autoridad sin perder el trabajo en curso. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EQU-13, RN-EQU-16, RN-EQU-23 (y RN-APR-07 del bloque APR) |
| Decisiones | D-015, D-017 |
| Depende de | HU-EQU-01, HU-EQU-09, HU-APR-09 |

**Precondiciones:** unidad sin asignación de principal activa (por vencimiento, retiro o inexistencia).

**Flujo principal:** 1. Al quedar la unidad sin responsable, el sistema marca la unidad "sin responsable académico" y muestra una alerta al equipo académico (supervisores, colaboradores con asignación vigente) y al gestor curricular. 2. Los colaboradores siguen trabajando hasta su fecha final. 3. Las aprobaciones y envíos quedan en cola (HU-APR-09). 4. El gestor curricular registra a la decanatura o a su delegado como responsable académico o como suplente (D-015). 5. La alerta desaparece y la cola queda disponible para la nueva autoridad.

**Excepciones:** E1 delegado registrado como suplente sin fecha final: rechazo (D-015).

**Criterios de aceptación**

- **CA-EQU-10.1** · Dado que la asignación de Laura Gómez en 101 vence el 2027-05-31 sin reemplazo, cuando un colaborador activo o el supervisor abre Syllabus el 2027-06-01 00:00:00, entonces ve la alerta "unidad sin responsable académico" (D-017).
- **CA-EQU-10.2** · Dado esa vacancia, cuando Carlos Peña, colaborador de cartas con asignación hasta el 2027-06-30, edita y remite el borrador de 10106, entonces el sistema lo permite y el registro queda pendiente en cola (D-017).
- **CA-EQU-10.3** · Dado esa vacancia, cuando el 2027-07-01 Carlos Peña intenta editar, entonces se deniega: la vacancia no amplía asignaciones (D-017, RN-EQU-13).
- **CA-EQU-10.4** · Dado esa vacancia, cuando el gestor curricular registra a la decana *(ficticio)* de la facultad como responsable académico de 101, entonces la alerta desaparece y la decana ve en su bandeja los registros en cola; las decisiones anteriores de Laura Gómez permanecen en el historial.
- **CA-EQU-10.5** · (negativo de permisos) Dado la decanatura sin asignación en Syllabus, cuando intenta aprobar en 101, entonces el servidor lo deniega: la decanatura actúa solo mediante asignación registrada por el gestor curricular (D-017).

**Pruebas:** PHPUnit `local_syllabus\assignment\vacancy_service` · Behat `@local_syllabus @equ`

---

### HU-EQU-11 · Notificar asignaciones, inicios y vencimientos próximos

| Campo | Valor |
| --- | --- |
| Actor | Sistema |
| Historia | Como integrante del equipo académico, quiero recibir aviso de mi asignación, de su inicio próximo y de su vencimiento próximo, para organizar mi trabajo dentro del plazo. |
| Prioridad | Debe |
| Tipo | Integración |
| RN | RN-EQU-25 |
| Decisiones | D-036 |
| Depende de | HU-EQU-06, HU-GEN (catálogo de notificaciones, V-07) |

**Precondiciones:** proveedores de mensajes del plugin declarados en Messaging API; tarea programada activa.

**Flujo principal:** 1. Al crear, ampliar o retirar una asignación se notifica al asignado. 2. Una tarea programada envía recordatorios de inicio y de vencimiento a los días configurados (por defecto 7 y 1, D-036).

**Excepciones:** E1 asignación ampliada después de enviado el recordatorio: los recordatorios se recalculan con la nueva fecha.

**Criterios de aceptación**

- **CA-EQU-11.1** · Dado una asignación que vence el 2027-03-31 y los valores por defecto, cuando la tarea se ejecuta el 2027-03-24 y el 2027-03-30 (America/Bogota), entonces Carlos Peña recibe un recordatorio cada día y no recibe duplicados si la tarea se ejecuta dos veces el mismo día.
- **CA-EQU-11.2** · Dado que el administrador técnico configura recordatorios a 10 y 3 días, cuando se ejecuta la tarea, entonces se envían a 10 y 3 días (D-036).
- **CA-EQU-11.3** · Dado un recordatorio no leído, cuando la asignación vence, entonces el acceso termina igual: la notificación no sustituye la revocación (RN-EQU-25).
- **CA-EQU-11.4** · (negativo de permisos) Dado un colaborador, cuando intenta cambiar los días de recordatorio institucionales, entonces se deniega (solo administrador técnico).

**Pruebas:** PHPUnit `local_syllabus\task\assignment_reminders` · Behat `@local_syllabus @equ`

---

### HU-EQU-12 · Gestionar el equipo académico desde la cabecera y ver solo módulos autorizados

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico · colaborador de cartas · colaborador de insumos · supervisor académico |
| Historia | Como responsable académico, quiero un botón destacado "Equipo académico" que centralice integrantes, cartas e insumos, y como integrante quiero ver solo los módulos que mi asignación autoriza, para orientarme sin ofertas de acciones que no puedo hacer. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EQU-26, RN-EQU-27 |
| Decisiones | — |
| Depende de | HU-EQU-04, HU-EQU-08 |

**Precondiciones:** asignaciones vigentes.

**Flujo principal:** 1. El responsable académico ve el botón en la cabecera. 2. Abre la vista con integrantes, asignaturas, componentes, fechas y estado; desde ella asigna, amplía y retira (HU-EQU-04, HU-EQU-07).

**Excepciones:** E1 la ocultación en interfaz no sustituye la comprobación en servidor (HU-EQU-08).

**Criterios de aceptación**

- **CA-EQU-12.1** · Dado Laura Gómez responsable activa de 101, cuando abre Syllabus, entonces ve el botón "Equipo académico" en la cabecera y en la vista los integrantes de 101 con asignatura, componente, fechas y estado (escenario CA-02).
- **CA-EQU-12.2** · Dado Carlos Peña con solo insumos en 10401, cuando abre Syllabus, entonces la navegación muestra Insumos y la consulta de Cartas de 10401, y no muestra Equipo académico, Programas ni Seguimiento (RN-EQU-27, RN-EQU-19).
- **CA-EQU-12.3** · Dado un colaborador de cartas, cuando abre Syllabus, entonces la navegación muestra Cartas y no Insumos ni Seguimiento.
- **CA-EQU-12.4** · Dado Marta Díaz supervisora, cuando abre Syllabus, entonces ve los módulos de su unidad sin el botón Equipo académico ni acciones de edición.

**Pruebas:** Behat `@local_syllabus @equ @navigation`

---

### HU-EQU-13 · Leer borradores y avance de todas las unidades como Recepción CREA

| Campo | Valor |
| --- | --- |
| Actor | Recepción CREA · Diseñador instruccional (DI) |
| Historia | Como Recepción CREA, quiero leer borradores y avance de planes, cartas e insumos de todas las unidades, para anticipar la carga de virtualización; y como DI, quiero ver solo el paquete académico de mis proyectos. |
| Prioridad | Debe |
| Tipo | Integración |
| RN | RN-EQU-11, RN-EQU-19 (RN nueva propuesta en QN-EQU-1) |
| Decisiones | D-002, D-004, D-035 |
| Depende de | HU-EQU-08, HU-SOL (paquete académico), HU-GEN (API con Virtualización) |

**Precondiciones:** capability específica de Recepción CREA asignada por el administrador técnico; para el DI, asignación al proyecto informada por Virtualización mediante la API pública (D-004).

**Flujo principal:** 1. Recepción CREA abre la vista transversal. 2. Consulta, por unidad, planes, cartas e insumos en borrador y su avance, en solo lectura. 3. El DI consulta el paquete académico autorizado solo de sus proyectos, a través de Virtualización.

**Excepciones:** E1 DI sin proyecto asignado: sin acceso.

**Criterios de aceptación**

- **CA-EQU-13.1** · Dado un usuario con la capability de Recepción CREA, cuando consulta el borrador de la carta de 10106 (unidad 101) y la entrega en borrador de 10401 (unidad 104), entonces los lee con su avance, sin acciones de edición, aprobación ni comentario (D-002, supuesto de redacción QN-EQU-1).
- **CA-EQU-13.2** · (negativo de permisos) Dado el mismo usuario, cuando invoca editar, aprobar o devolver un registro de unidad, entonces el servidor lo deniega; la capability de Recepción CREA solo admite o devuelve solicitudes (RN-EQU-11).
- **CA-EQU-13.3** · (negativo de permisos) Dado un DI asignado solo al proyecto de 10401, cuando solicita el borrador de 10106 o el paquete de otro proyecto, entonces se deniega (D-035).
- **CA-EQU-13.4** · Dado un DI asignado al proyecto de 10401, cuando solicita su paquete académico por la API pública, entonces lo recibe con las referencias fijadas (RN-EQU-11).
- **CA-EQU-13.5** · (negativo de permisos) Dado un colaborador de cartas o de insumos, cuando intenta abrir Seguimiento por enlace directo, entonces se deniega (RN-EQU-19).

**Pruebas:** PHPUnit `local_syllabus\access\crea_reader`, `local_syllabus\external\get_package` · Behat `@local_syllabus @equ @crea`

---

### HU-EQU-14 · Impedir autoridad académica derivada de roles técnicos o de Moodle

| Campo | Valor |
| --- | --- |
| Actor | Sistema |
| Historia | Como institución, quiero que ni el administrador técnico, ni el gestor curricular, ni un rol o categoría de Moodle otorguen aprobación académica, para que la autoridad provenga solo de asignaciones explícitas. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-EQU-03, RN-EQU-12, RN-EQU-15 |
| Decisiones | D-023, D-029 |
| Depende de | HU-EQU-08 |

**Precondiciones:** capabilities del plugin definidas en `db/access.php`.

**Flujo principal:** 1. La aprobación, devolución y envío exigen asignación vigente de responsable académico (o suplente) además de la capability. 2. El gestor curricular y el administrador técnico se autorizan solo por capabilities para sus funciones.

**Excepciones:** E1 excepción operativa de D-029: el administrador técnico autoriza un borrador incompleto sin adquirir autoridad académica.

**Criterios de aceptación**

- **CA-EQU-14.1** · (negativo de permisos) Dado un administrador del sitio Moodle (con todas las capabilities) sin asignación curricular, cuando invoca aprobar una carta de 101, entonces el servidor lo deniega (RN-EQU-12).
- **CA-EQU-14.2** · (negativo de permisos) Dado Sofía Ríos gestora curricular sin asignación de responsable, cuando invoca aprobar o devolver un registro, entonces se deniega (RN-EQU-12).
- **CA-EQU-14.3** · Revisión explícita: `db/access.php` no asigna por arquetipo ninguna capability de aprobación que baste por sí sola; la comprobación de aprobación exige asignación vigente (RN-EQU-15).

**Pruebas:** PHPUnit `local_syllabus\access\effective_permission` · Behat `@local_syllabus @equ @security`

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

- **QN-EQU-1 · Texto de la RN nueva de lectura transversal de Recepción CREA (vacío V-01).** Actor: Recepción CREA; gestor curricular. Propuesta de texto: «**RN-EQU-29** · Quien tiene la capacidad de Recepción CREA consulta en solo lectura los borradores, las revisiones de trabajo y el avance de planes de estudio, cartas descriptivas e insumos de todas las unidades, incluidos sus archivos adjuntos. Esa lectura no permite editar, comentar, aprobar, devolver ni asignar, no se extiende al diseñador instruccional (D-035) y cada consulta queda en el registro de Moodle.» Impacto: RN-EQU-11, RN-SOL-14, HU-EQU-13. Criterio de cierre: Alejandro aprueba el texto y su ID en el catálogo depurado. Punto a confirmar: si incluye descarga de adjuntos (propuesta: sí, registrada).
- **QN-EQU-2 · Facultades del principal durante la suplencia.** D-015 solo prohíbe aprobar y enviar. Propuesta: durante la suplencia el principal tampoco asigna, amplía ni retira colaboradores; esas acciones pasan al suplente, para evitar autoridad contradictoria (RN-EQU-16). Impacto: HU-EQU-04, HU-EQU-07, HU-EQU-09. Cierre: ampliación de D-015.
- **QN-EQU-3 · Terminación anticipada de una suplencia.** Propuesta: el gestor curricular puede retirarla antes de la fecha final, con motivo obligatorio; la autoridad vuelve al principal en ese instante y se registra en el historial. Impacto: HU-EQU-07, HU-EQU-09. Cierre: ampliación de D-015.
- **QN-EQU-4 · Duración de la asignación de revisor disciplinar.** Propuesta: fechas inicial y final obligatorias; la lectura y los comentarios terminan en la fecha final o cuando la entrega se aprueba o se devuelve, lo que ocurra primero; los comentarios se conservan. Impacto: HU-EQU-05, HU-INS de revisión. Cierre: ampliación de D-028.
- **QN-EQU-5 · Destinatarios de la alerta de vacancia y de los recordatorios.** Propuesta: la alerta de vacancia la ven supervisores, colaboradores y revisores con asignación vigente en la unidad y el gestor curricular, y se notifica al gestor curricular; los recordatorios de vencimiento llegan al asignado y a su otorgante. Impacto: HU-EQU-10, HU-EQU-11, catálogo V-07. Cierre: decisión registrada.
- **QN-EQU-6 · Ampliación de asignaciones durante la vacancia.** D-017 deja trabajar a los colaboradores hasta su fecha final, pero nadie con autoridad puede ampliarla. Propuesta: el gestor curricular no amplía colaboradores (RN-EQU-28); si hace falta, primero registra a la decanatura o a su delegado (HU-EQU-10). Impacto: HU-EQU-07, HU-EQU-10. Cierre: ampliación de D-017.

## Alertas normativas

Sin alertas nuevas en este bloque. Las reglas de suplencia y vacancia (D-015, D-017) dependen del estatuto y la estructura orgánica de la Universidad, no de la normativa del MEN; su correspondencia con el estatuto interno queda por verificar con Secretaría General, sin que se haya detectado una desalineación con la Ley 30/1992 ni con el Decreto 1075/2015 modificado por el 1330/2019.

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-EQU-01 | vigente | HU-EQU-01, HU-EQU-08 | CA-EQU-01.5, CA-EQU-08.2 |
| RN-EQU-02 | vigente | HU-EQU-01 | CA-EQU-01.1 |
| RN-EQU-03 | vigente | HU-EQU-01, HU-EQU-14 | CA-EQU-01.3, CA-EQU-14.1 |
| RN-EQU-04 | vigente | HU-EQU-02 | CA-EQU-02.1 |
| RN-EQU-05 | vigente | HU-EQU-04, HU-EQU-05 | CA-EQU-04.1, CA-EQU-05.1 |
| RN-EQU-06 | vigente | HU-EQU-04, HU-EQU-05 | CA-EQU-04.1, CA-EQU-04.6, CA-EQU-04.9, CA-EQU-05.3 |
| RN-EQU-07 | vigente | HU-EQU-02, HU-EQU-04 | CA-EQU-02.1, CA-EQU-04.3 |
| RN-EQU-08 | vigente | HU-EQU-04, HU-EQU-08 | CA-EQU-04.3, CA-EQU-08.5 |
| RN-EQU-09 | vigente | HU-EQU-04, HU-EQU-05 | CA-EQU-04.5, CA-EQU-05.2 |
| RN-EQU-10 | vigente | HU-EQU-04 | CA-EQU-04.4 |
| RN-EQU-11 | ajustada por D-002 | HU-EQU-13 | CA-EQU-13.1, CA-EQU-13.2, CA-EQU-13.3, CA-EQU-13.4 |
| RN-EQU-12 | vigente | HU-EQU-14 | CA-EQU-14.1, CA-EQU-14.2 |
| RN-EQU-13 | vigente | HU-EQU-06, HU-EQU-07, HU-EQU-10 | CA-EQU-06.4, CA-EQU-07.2, CA-EQU-10.3 |
| RN-EQU-14 | fusionada con RN-APR-07 | → RN-APR-07 (HU-APR-09) | — |
| RN-EQU-15 | vigente | HU-EQU-08, HU-EQU-14 | CA-EQU-08.4, CA-EQU-14.3 |
| RN-EQU-16 | ajustada por D-015, D-017 | HU-EQU-01, HU-EQU-09, HU-EQU-10 | CA-EQU-01.2, CA-EQU-09.2, CA-EQU-09.3, CA-EQU-09.7, CA-EQU-10.4 |
| RN-EQU-17 | vigente | HU-EQU-03 | CA-EQU-03.1, CA-EQU-03.2 |
| RN-EQU-18 | vigente | HU-EQU-04 | CA-EQU-04.1, CA-EQU-04.2 |
| RN-EQU-19 | vigente | HU-EQU-12, HU-EQU-13 | CA-EQU-12.2, CA-EQU-13.5 |
| RN-EQU-20 | vigente | HU-EQU-01, HU-EQU-02, HU-EQU-09 | CA-EQU-01.1, CA-EQU-02.2, CA-EQU-09.5 |
| RN-EQU-21 | vigente | HU-EQU-06, HU-EQU-09 | CA-EQU-06.1, CA-EQU-06.2, CA-EQU-06.3, CA-EQU-09.1 |
| RN-EQU-22 | vigente (absorbe RN-APR-05) | HU-EQU-06, HU-EQU-08 | CA-EQU-06.3, CA-EQU-08.1, CA-EQU-08.2, CA-EQU-08.4 |
| RN-EQU-23 | vigente | HU-EQU-07 | CA-EQU-07.1, CA-EQU-07.3 |
| RN-EQU-24 | vigente (absorbe RN-APR-25) | HU-EQU-07 | CA-EQU-07.4, CA-EQU-07.5 |
| RN-EQU-25 | vigente | HU-EQU-11 | CA-EQU-11.1, CA-EQU-11.2, CA-EQU-11.3 |
| RN-EQU-26 | vigente | HU-EQU-12 | CA-EQU-12.1 |
| RN-EQU-27 | vigente | HU-EQU-03, HU-EQU-12 | CA-EQU-03.1, CA-EQU-12.2, CA-EQU-12.3, CA-EQU-12.4 |
| RN-EQU-28 | vigente | HU-EQU-01, HU-EQU-02, HU-EQU-04, HU-EQU-07 | CA-EQU-01.4, CA-EQU-02.3, CA-EQU-04.7, CA-EQU-04.8, CA-EQU-07.6 |
