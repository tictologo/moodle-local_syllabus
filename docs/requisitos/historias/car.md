# Historias · HU-CAR · Cartas descriptivas y versionamiento

Alcance: elaboración de la carta descriptiva en el editor de 12 apartados, validaciones, remisión, devolución, aprobación con acta del comité curricular, versionamiento por versión curricular (letra) y revisión (número), comparación, duplicación como base de un curso nuevo y permisos efectivos sobre la carta, incluidas las asignaturas comunes del departamento. La evaluación de la carta (horizonte, estrategias, cobertura) se detalla en `eva.md`.

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-CAR-01 | Crear la carta descriptiva de una asignatura en el editor de 12 apartados | Responsable académico | Debe |
| HU-CAR-02 | Mostrar la identificación y la dedicación autorizada sin permitir su edición | Colaborador de cartas | Debe |
| HU-CAR-03 | Registrar justificación, objetivos y competencias | Colaborador de cartas | Debe |
| HU-CAR-04 | Seleccionar RAI y RAP por referencia y relacionarlos con objetivos y competencias | Colaborador de cartas | Debe |
| HU-CAR-05 | Construir la estructura temática jerárquica | Colaborador de cartas | Debe |
| HU-CAR-06 | Registrar metodología, condiciones especiales y bibliografía | Colaborador de cartas | Debe |
| HU-CAR-07 | Ejecutar las validaciones estructurales de la carta | Colaborador de cartas | Debe |
| HU-CAR-08 | Remitir y retirar la revisión de trabajo | Colaborador de cartas | Debe |
| HU-CAR-09 | Devolver la revisión de trabajo con observaciones | Responsable académico | Debe |
| HU-CAR-10 | Aprobar una revisión con el acta del comité curricular y establecerla como vigente | Responsable académico | Debe |
| HU-CAR-11 | Aprobar con advertencias con acuse explícito y alerta trazable | Responsable académico | Debe |
| HU-CAR-12 | Abrir una nueva revisión clasificada como corrección formal o cambio sustantivo | Responsable académico | Debe |
| HU-CAR-13 | Comparar revisiones y señalar efectos sin cambios automáticos | Responsable académico | Debería |
| HU-CAR-14 | Duplicar una carta como base de un curso nuevo | Responsable académico | Debería |
| HU-CAR-15 | Consultar la vista consolidada y el resumen de alineación | Responsable académico | Debe |
| HU-CAR-16 | Aplicar el permiso efectivo sobre la carta, incluidas las asignaturas comunes | Responsable académico | Debe |
| HU-CAR-17 | Persistir la carta por componentes, inmutable, con historial, huella y eventos | Administrador técnico | Debe |

Datos de ejemplo *(ficticio)* usados en todo el archivo: programa Administración de Empresas (unidad 101) con la asignatura propia Gestión de proyectos 10106; departamento de Ciencias Básicas (unidad 104) con la asignatura común Matemáticas básicas 10401, incorporada por referencia en el plan de Administración de Empresas. Asignación ficticia de colaborador de cartas: del 2026-12-01 al 2026-12-15, America/Bogota (D-036).

---

### HU-CAR-01 · Crear la carta descriptiva de una asignatura en el editor de 12 apartados

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero crear la carta descriptiva de una asignatura desde cero en un editor de 12 apartados, para elaborar su contenido microcurricular de forma estructurada. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-01, RN-CAR-04, RN-CAR-06, RN-CAR-07, RN-CAR-33, RN-CAR-45 |
| Decisiones | D-001, D-010, D-011, D-018 |
| Depende de | HU-PLA (identidad de asignatura), HU-EQU (asignación de responsable académico), HU-CAR-16 |

**Precondiciones:** la asignatura existe con unidad propietaria, código de 5 dígitos y dedicación autorizada (bloque PLA); el usuario tiene asignación vigente de responsable académico en esa unidad; la asignatura no tiene carta.

**Flujo principal:** 1. El responsable académico abre la asignatura y elige «Crear carta desde cero». 2. Syllabus crea la carta vinculada a la identidad de la asignatura y su primera revisión de trabajo en borrador, con identificador provisional `<código>A r1`. 3. El editor presenta los 12 apartados en cuatro grupos (contratos §03): Identificación (1 datos de asignatura); Propósitos formativos (2 justificación, 3 objetivos, 4 competencias, 5 resultados de aprendizaje RAI/RAP); Contenidos y estrategias (6 estructura temática, 7 metodología y condiciones especiales, 8 evaluación, 9 bibliografía); Revisión curricular (10 resumen y alineación, 11 historial y aprobación, 12 vista consolidada). 4. Cada apartado se guarda por separado.

**Excepciones:** E1 la asignatura ya tiene carta: se ofrece abrir su revisión de trabajo o una nueva revisión (HU-CAR-12). E2 la asignatura es común y el usuario es responsable académico de un programa receptor: se deniega (HU-CAR-16). E3 reutilizar una carta existente: ver HU-CAR-14.

**Criterios de aceptación**

- **CA-CAR-01.1** · Dado la asignatura Gestión de proyectos 10106 *(ficticio)* sin carta y un responsable académico vigente de la unidad 101, cuando crea la carta desde cero, entonces existe una sola carta ligada al identificador de la asignatura (no a un plan) y una revisión de trabajo en estado borrador con identificador provisional `10106A r1`.
- **CA-CAR-01.2** · Dado una revisión en borrador, cuando se abre el editor, entonces muestra exactamente los 12 apartados en los cuatro grupos de contratos §03, en el orden indicado en el flujo principal.
- **CA-CAR-01.3** · Dado una revisión en borrador, cuando se guarda solo el apartado «justificación», entonces ese apartado se persiste y se recupera de forma independiente (lectura por servicio del componente) sin alterar los demás apartados.
- **CA-CAR-01.4** · Dado una revisión en borrador con errores bloqueantes (p. ej., sin objetivo esencial), cuando se guarda, entonces el borrador se guarda y los errores quedan listados, sin bloquear el guardado.
- **CA-CAR-01.5** · (negativo de estado) Dado que la asignatura 10106 *(ficticio)* ya tiene carta, cuando se invoca la creación de una segunda carta para la misma asignatura (interfaz o servicio), entonces Syllabus la rechaza y no crea registros.
- **CA-CAR-01.6** · (negativo de permisos) Dado un supervisor académico, un gestor curricular o un administrador técnico sin asignación de responsable académico en la unidad 101, cuando intenta crear la carta de 10106 *(ficticio)*, entonces el servidor deniega la operación y no crea registros.

**Pruebas:** PHPUnit `local_syllabus\carta\carta_service_test` · Behat `@local_syllabus @car`

---

### HU-CAR-02 · Mostrar la identificación y la dedicación autorizada sin permitir su edición

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas |
| Historia | Como colaborador de cartas, quiero ver en la identificación los datos de la asignatura y su dedicación autorizada tomados de su identidad, para elaborar la carta sin digitar ni alterar créditos u horas. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-02, RN-CAR-03, RN-CAR-55, RN-CAR-57 |
| Decisiones | D-010, D-011, D-021 |
| Depende de | HU-PLA (identidad, dedicación y participación), HU-CAR-01 |

**Precondiciones:** la carta tiene una revisión de trabajo; la identidad de la asignatura registra créditos, horas de acompañamiento directo y de trabajo independiente.

**Flujo principal:** 1. El colaborador abre el apartado 1 (Identificación). 2. Syllabus muestra código, unidad propietaria, contexto (plan y participación aplicables), créditos, horas de acompañamiento directo, de trabajo independiente y total, todo en solo lectura y recuperado de la identidad y de la participación. 3. Muestra además, en solo lectura, el perfil de egreso y los referentes aplicables como contexto.

**Excepciones:** E1 la dedicación necesita cambiar: no se hace en la carta; por D-011 otro creditaje implica una asignatura nueva con código y carta propios (bloque PLA). E2 la identidad tiene una inconsistencia de 48 horas por crédito: la carta se puede guardar en borrador, pero la aprobación queda bloqueada (D-021, HU-CAR-07).

**Criterios de aceptación**

- **CA-CAR-02.1** · Dado la asignatura 10106 *(ficticio)* con 3 créditos, 48 horas de acompañamiento directo y 96 de trabajo independiente en su identidad, cuando se abre la identificación de su carta, entonces se muestran 3, 48, 96 y total 144 sin campos editables y con los valores leídos de la identidad (no almacenados de nuevo en la carta).
- **CA-CAR-02.2** · (negativo de permisos) Dado una revisión en borrador, cuando un colaborador de cartas o el responsable académico envía al servicio de la carta un valor de créditos u horas, entonces el servidor ignora o rechaza el campo y la dedicación de la identidad no cambia.
- **CA-CAR-02.3** · Dado una identidad con inconsistencia créditos × 48 (p. ej., 3 créditos con 48 + 80 horas), cuando se valida la carta, entonces aparece un error bloqueante de dedicación que impide remitir y aprobar, y el borrador se puede guardar (D-021).
- **CA-CAR-02.4** · Dado la revisión 10106A r1 *(ficticio)* aprobada, cuando se consulta como histórica después de aprobarse otra revisión, entonces muestra la misma identificación, dedicación, referencias curriculares y contexto que tenía al aprobarse.
- **CA-CAR-02.5** · Dado la carta de 10401 *(ficticio)* consultada desde el plan de Administración de Empresas, cuando se abre la identificación, entonces se muestra en solo lectura el perfil de egreso de ese plan receptor y sus referentes aplicables; consultada desde el departamento 104, no se muestra perfil de egreso de programa.
- **CA-CAR-02.6** · (D-058) Dada la carta de una asignatura virtual de 3 créditos con 48 horas de acompañamiento directo desglosadas en 20 sincrónicas y 28 asincrónicas *(ficticio)*, cuando se abre la identificación, entonces se muestran el acompañamiento directo con su desglose y el trabajo independiente en solo lectura desde la identidad, y en una asignatura no virtual no aparece el desglose.

**Pruebas:** PHPUnit `local_syllabus\carta\identificacion_test` · Behat `@local_syllabus @car`

---

### HU-CAR-03 · Registrar justificación, objetivos y competencias

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas |
| Historia | Como colaborador de cartas, quiero registrar la justificación, los objetivos esenciales o transversales, con su nivel cognitivo, y las competencias tipificadas, para expresar los propósitos formativos de la asignatura. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-08, RN-CAR-09, RN-CAR-10, RN-CAR-11, RN-CAR-12, RN-CAR-58 |
| Decisiones | D-023, D-049, D-050 |
| Depende de | HU-CAR-01, HU-CAR-16, HU-PRO (catálogos de tipologías) |

**Precondiciones:** revisión de trabajo en borrador; el colaborador de cartas tiene asignación vigente sobre la carta de la asignatura; existen tipologías configuradas de objetivos y competencias.

**Flujo principal:** 1. Registra la justificación académica. 2. Agrega objetivos, cada uno clasificado como esencial o transversal y con su nivel cognitivo de Bloom. 3. Agrega competencias, una por registro, con su tipología institucional.

**Excepciones:** E1 tipología inexistente o retirada: no se admite. E2 objetivo con relaciones activas que se quiere eliminar: ver HU-CAR-05 (RN-CAR-29).

**Criterios de aceptación**

- **CA-CAR-03.1** · Dado una revisión en borrador, cuando se agrega un objetivo sin indicar «esencial» o «transversal», entonces el servidor no lo guarda e informa el campo faltante.
- **CA-CAR-03.2** · Dado una revisión con dos objetivos transversales y ninguno esencial, cuando se valida, entonces aparece el error bloqueante «sin objetivo esencial».
- **CA-CAR-03.3** · Dado una revisión sin justificación, cuando se valida, entonces aparece un error bloqueante de justificación ausente.
- **CA-CAR-03.4** · Dado una competencia, cuando se guarda, entonces queda como registro individual con una tipología de la lista configurada; una tipología que no está en la lista se rechaza.
- **CA-CAR-03.5** · Dado un administrador técnico que agrega una tipología de competencia, cuando un colaborador abre el selector, entonces la nueva tipología está disponible sin cambiar código (catálogo configurable).
- **CA-CAR-03.7** · Dado un objetivo esencial y uno transversal, cuando se guardan, entonces cada uno admite elegir un nivel cognitivo de los seis de la clasificación controlada (recordar o conocer, comprender, aplicar, analizar, evaluar, crear); un valor fuera de la lista se rechaza y el servidor no lo infiere del enunciado.
- **CA-CAR-03.8** · Dada una revisión en borrador con un objetivo sin nivel cognitivo, cuando se guarda, entonces se admite; cuando se valida, remite o aprueba, entonces aparece el error bloqueante «objetivo sin nivel cognitivo» que lo identifica (RN-CAR-58).
- **CA-CAR-03.9** · Dadas una carta vigente y revisiones históricas anteriores a D-049 con objetivos sin nivel, cuando se activa la funcionalidad, entonces esas revisiones y los paquetes ya fijados no cambian, ningún objetivo recibe nivel automático y el paquete los entrega como «sin clasificar».
- **CA-CAR-03.10** · Dada una nueva revisión abierta desde una carta con objetivos sin nivel, cuando se copian los objetivos, entonces conservan su `logicalkey`, el nivel sigue vacío y no se puede remitir hasta clasificarlos; clasificar sin cambiar la redacción se registra en el historial y en la comparación de revisiones (Q-56).
- **CA-CAR-03.11** · Dada una carta con dos objetivos esenciales con nivel de Bloom y ningún objetivo transversal, cuando se valida, entonces pasa; el paquete indica «sin transversales» y el 100 % de la evaluación recae en los esenciales (RN-CAR-11, D-069).
- **CA-CAR-03.12** · Dado un objetivo de una carta vigente 10401B r1 *(ficticio)* sin nivel de Bloom, cuando se le asigna un nivel sin cambiar su redacción, entonces es una corrección formal: la revisión pasa a 10401B r2, la letra no cambia y su aprobación exige acta (D-016, D-069).
- **CA-CAR-03.6** · (negativo de permisos) Dado un colaborador de cartas cuya asignación terminó el 2026-12-15 *(ficticio)*, cuando intenta agregar un objetivo el 2026-12-16 a las 00:00:00 America/Bogota, entonces el servidor deniega la operación; el mismo intento el 2026-12-15 a las 23:59:59 se admite.

**Pruebas:** PHPUnit `local_syllabus\carta\propositos_test` · Behat `@local_syllabus @car`

---

### HU-CAR-04 · Seleccionar RAI y RAP por referencia y relacionarlos con objetivos y competencias

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas |
| Historia | Como colaborador de cartas, quiero seleccionar RAI y RAP autorizados y relacionarlos con objetivos y competencias, para declarar la contribución curricular sin crear resultados de aprendizaje propios. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-13, RN-CAR-14, RN-CAR-15, RN-CAR-16, RN-CAR-30, RN-CAR-56, RN-PLA-22 |
| Decisiones | D-001, D-012, D-023 |
| Depende de | HU-PRO (RAI, RAP y correspondencias), HU-PLA (contribución receptora de asignaturas comunes, vacío V-04), HU-CAR-03 |

**Precondiciones:** revisión de trabajo en borrador; RAI en el catálogo institucional y RAP aprobados por el responsable académico del programa (D-023).

**Flujo principal:** 1. En el apartado 5 el colaborador selecciona RAI del catálogo y RAP de los referentes autorizados del programa y del plan aplicables. 2. Relaciona objetivos con RAP (N:M) y, si corresponde, competencias con RAP (N:M). 3. Syllabus fija cada referencia a su identificador y revisión autorizados.

**Excepciones:** E1 carta de un departamento (asignatura común): el apartado 5 no ofrece RAP de programa; la contribución a RAP del plan receptor se registra en el plan receptor (RN-PLA-22). Quién relaciona los objetivos departamentales con los RAP receptores y cómo se revalidan al adoptar una nueva revisión es el vacío V-04, tratado en HU-PLA; aquí no se duplica. E2 un RAP referenciado se reemplaza en el programa: la revisión conserva la referencia fijada.

**Criterios de aceptación**

- **CA-CAR-04.1** · Dado el apartado 5 de una revisión en borrador, cuando se inspecciona el formulario y el servicio, entonces no existe ningún campo para crear, editar o renombrar un RAI, un RAP ni un resultado de aprendizaje de curso (RAC); solo hay selección de referentes autorizados (C-14).
- **CA-CAR-04.2** · (negativo) Dado una llamada al servicio con un identificador de RAP que no pertenece a los referentes autorizados del programa o plan aplicable, cuando se guarda, entonces se rechaza.
- **CA-CAR-04.3** · Dado dos objetivos y tres RAP seleccionados, cuando se relaciona cada objetivo con dos RAP, entonces se guardan las cuatro relaciones N:M y cada una se recupera por objetivo y por RAP.
- **CA-CAR-04.4** · Dado una competencia y un RAP seleccionado, cuando se relacionan, entonces la relación se guarda; dejar una competencia sin RAP no genera error.
- **CA-CAR-04.5** · Dado un RAP seleccionado en la carta de 10106 *(ficticio)* sin ningún objetivo ni competencia relacionado, cuando se valida, entonces la validación lo señala como contribución faltante, con la clasificación que fije QN-CAR-1.
- **CA-CAR-04.6** · Dado la carta de 10401 *(ficticio)* del departamento 104, cuando se valida, entonces no se exige ningún RAP de programa; consultada desde el plan de Administración de Empresas, la contribución receptora se muestra en solo lectura, sin controles de edición en la carta.
- **CA-CAR-04.7** · Dado una revisión aprobada que referencia el RAP «RAP-3 *(ficticio)*» en su revisión 1, cuando el programa aprueba una revisión 2 de ese RAP, entonces la revisión de carta aprobada sigue mostrando RAP-3 revisión 1.
- **CA-CAR-04.8** · (negativo de permisos) Dado el responsable académico de la unidad 101, cuando intenta guardar relaciones objetivo → RAP en la carta de 10401 *(ficticio)*, entonces el servidor deniega la operación.
- **CA-CAR-04.9** · (D-042) Dada la carta de una asignatura de un departamento sin plan receptor o de un programa de educación continua, cuando se diligencia el apartado de resultados de aprendizaje, entonces no se exige ni se ofrece RAP y la validación no falla ni advierte por su ausencia; los RAI siguen disponibles por referencia *(D-043, programa no formal)*.

**Pruebas:** PHPUnit `local_syllabus\carta\referentes_test` · Behat `@local_syllabus @car`

---

### HU-CAR-05 · Construir la estructura temática jerárquica

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas |
| Historia | Como colaborador de cartas, quiero organizar temas y subtemas y relacionarlos con objetivos y referentes, para que cada contenido responda a un propósito de la carta. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-17, RN-CAR-18, RN-CAR-19, RN-CAR-20, RN-CAR-21, RN-CAR-29 |
| Decisiones | D-024 |
| Depende de | HU-CAR-03, HU-CAR-04 |

**Precondiciones:** revisión de trabajo en borrador con al menos un objetivo.

**Flujo principal:** 1. En el apartado 6 crea temas y subtemas. 2. Mueve nodos dentro del árbol. 3. Relaciona cada temática final con uno o varios objetivos y, opcionalmente, con referentes de resultados autorizados.

**Excepciones:** E1 mover un tema bajo uno de sus descendientes: se rechaza. E2 eliminar un componente con relaciones activas: se exige retirar o reasignar antes.

**Criterios de aceptación**

- **CA-CAR-05.1** · Dado un tema «Planeación» con subtema «Cronograma» *(ficticio)*, cuando se consulta el árbol, entonces el subtema aparece como hijo y «Cronograma» es temática final.
- **CA-CAR-05.2** · (negativo) Dado el árbol anterior, cuando se intenta mover «Planeación» bajo «Cronograma» por interfaz o por servicio, entonces el servidor rechaza el movimiento por ciclo y el árbol no cambia.
- **CA-CAR-05.3** · Dado una temática final sin objetivo relacionado, cuando se valida, entonces aparece un error bloqueante que la identifica.
- **CA-CAR-05.4** · Dado un objetivo esencial sin temática final que lo respalde, cuando se valida, entonces aparece un error bloqueante que identifica el objetivo.
- **CA-CAR-05.5** · Dado una temática final y un RAP seleccionado en la revisión, cuando se relacionan, entonces la relación se guarda; una temática sin RAP no genera error.
- **CA-CAR-05.6** · (negativo de estado) Dado un objetivo relacionado con dos temáticas, cuando se intenta eliminarlo, entonces Syllabus lo impide y lista las relaciones activas; tras retirarlas o reasignarlas, la eliminación se admite.

**Pruebas:** PHPUnit `local_syllabus\carta\tematica_tree_test` · Behat `@local_syllabus @car`

---

### HU-CAR-06 · Registrar metodología, condiciones especiales y bibliografía

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas |
| Historia | Como colaborador de cartas, quiero registrar la metodología, las condiciones especiales y la bibliografía asociada a temáticas, para fundamentar la enseñanza y anticipar a CREA lo que la asignatura requiere. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-22, RN-CAR-26, RN-CAR-27, RN-CAR-28, RN-CAR-29, RN-CAR-47, RN-CAR-54 |
| Decisiones | — |
| Depende de | HU-CAR-05; HU-SOL (transferencia de condiciones especiales a la solicitud) |

**Precondiciones:** revisión de trabajo en borrador; tipologías de bibliografía configuradas.

**Flujo principal:** 1. En el apartado 7 registra la metodología y las condiciones especiales (prácticas, laboratorios, interacción obligatoria, recursos especializados, restricciones) o declara expresamente que no hay. 2. En el apartado 9 registra referencias bibliográficas clasificadas como básicas o complementarias. 3. Asocia cada referencia con una o varias temáticas, con localizadores opcionales (capítulos, páginas, apartados, observaciones).

**Excepciones:** E1 referencia sin temática: error bloqueante. E2 temática sin fuente: advertencia. E3 eliminar una referencia asociada: se exige retirar o reasignar las asociaciones.

**Criterios de aceptación**

- **CA-CAR-06.1** · Dado una revisión sin metodología, cuando se valida, entonces aparece un error bloqueante de metodología ausente.
- **CA-CAR-06.2** · Dado una revisión en la que no se registró ninguna condición especial ni se marcó «sin condiciones especiales», cuando se valida, entonces aparece un error bloqueante; con la ausencia declarada, la validación pasa.
- **CA-CAR-06.3** · Dado una revisión aprobada con la condición especial «laboratorio de cómputo» *(ficticio)*, cuando se construye el paquete académico de una solicitud sobre esa revisión, entonces la condición aparece en el bloque Carta del paquete (contratos §05).
- **CA-CAR-06.4** · Dado una revisión sin referencias bibliográficas, cuando se valida, entonces aparece un error bloqueante; una referencia sin clasificación básica o complementaria no se guarda.
- **CA-CAR-06.5** · Dado una referencia asociada a dos temáticas y una temática asociada a dos referencias, cuando se guardan, entonces las cuatro asociaciones se recuperan y cada una conserva sus capítulos, páginas, apartados y observaciones.
- **CA-CAR-06.6** · Dado una referencia que no fundamenta ninguna temática, cuando se valida, entonces aparece un error bloqueante; dado una temática final sin fuente, aparece una advertencia (no bloqueante).
- **CA-CAR-06.7** · (negativo de estado) Dado una referencia asociada a una temática, cuando se intenta eliminar, entonces Syllabus lo impide hasta retirar o reasignar la asociación.
- **CA-CAR-06.8** · (negativo de permisos) Dado un supervisor académico de la unidad 101, cuando intenta guardar la metodología de la carta de 10106 *(ficticio)*, entonces el servidor deniega la operación.

**Pruebas:** PHPUnit `local_syllabus\carta\metodologia_bibliografia_test` · Behat `@local_syllabus @car`

---

### HU-CAR-07 · Ejecutar las validaciones estructurales de la carta

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas |
| Historia | Como colaborador de cartas, quiero ver los errores bloqueantes, advertencias y recomendaciones de la carta, para saber qué impide remitirla o aprobarla. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-11, RN-CAR-24, RN-CAR-25, RN-CAR-43, RN-CAR-44, RN-CAR-45, RN-CAR-47, RN-CAR-48, RN-CAR-49 |
| Decisiones | D-021, D-040 |
| Depende de | HU-CAR-02 a HU-CAR-06, HU-EVA-03 |

**Precondiciones:** revisión de trabajo en borrador o pendiente.

**Flujo principal:** 1. El usuario ejecuta «Validar» o Syllabus valida al remitir y al aprobar. 2. Syllabus calcula los resultados sobre el contenido exacto de la revisión y los agrupa en errores bloqueantes, advertencias y recomendaciones. 3. Cada resultado enlaza al apartado y elemento afectado.

Clasificación usada en este archivo (las RN que la fijan expresamente se citan; el resto es la propuesta de QN-CAR-1):

| Comprobación | Clasificación | Fuente |
| --- | --- | --- |
| Sin objetivo esencial | Bloqueante | RN-CAR-11 |
| Objetivo sin cobertura de estrategia; estrategia sin objetivo | Bloqueante | RN-CAR-24, RN-EVA-03 |
| Referencia sin temática | Bloqueante | RN-CAR-47 |
| Temática final sin fuente | Advertencia | RN-CAR-47 |
| Inconsistencia créditos × 48 en la identidad | Bloqueante para aprobar | D-021 |
| Justificación, metodología, condiciones especiales, bibliografía u horizonte de evaluación ausentes; temática final sin objetivo; objetivo esencial sin temática; RAP sin contribución | Propuesta: bloqueante salvo RAP sin contribución (advertencia) | QN-CAR-1 |

**Excepciones:** E1 el contenido cambió después de la última validación: el resultado anterior se marca obsoleto.

**Criterios de aceptación**

- **CA-CAR-07.1** · Dado una revisión con un objetivo esencial sin estrategia de evaluación, cuando se valida, entonces aparece un error bloqueante que identifica el objetivo; la revisión se puede guardar en borrador, pero «Remitir» y «Aprobar» son rechazados por el servidor.
- **CA-CAR-07.2** · Dado una revisión con solo advertencias y recomendaciones, cuando se remite, entonces el servidor la admite.
- **CA-CAR-07.3** · Dado una revisión validada con huella de contenido H1, cuando se modifica cualquier apartado, entonces el resultado de validación asociado a H1 se marca obsoleto y no puede usarse para remitir ni aprobar.
- **CA-CAR-07.4** · Dado una carta cuyas estrategias no tienen porcentajes, ponderaciones, actividades, evidencias ni instrumentos, cuando se valida, entonces no aparece ningún resultado sobre esos elementos y no existe comprobación de suma de porcentajes.
- **CA-CAR-07.5** · Dado los resultados de una validación, cuando se consultan, entonces cada resultado indica su tipo (bloqueante, advertencia o recomendación), el apartado y el elemento afectado.
- **CA-CAR-07.6** · (revisión explícita) Dado el código del MVP, cuando se revisa antes de la Puerta 3 y en cada PR del bloque, entonces no hay validaciones cualitativas con IA ni envío de contenido de la carta a servicios externos; si una decisión posterior las incorpora, se muestran como recomendaciones y nunca como bloqueantes.
- **CA-CAR-07.7** · (negativo de permisos) Dado un usuario sin lectura sobre la carta de 10106 *(ficticio)*, cuando invoca el servicio de validación de esa revisión, entonces el servidor deniega la operación y no devuelve resultados.

**Pruebas:** PHPUnit `local_syllabus\carta\validator_test` · Behat `@local_syllabus @car`

---

### HU-CAR-08 · Remitir y retirar la revisión de trabajo

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas |
| Historia | Como colaborador de cartas con asignación vigente, quiero remitir la revisión de trabajo al responsable académico y, si hace falta, retirarla mientras está pendiente, para que se decida sobre un contenido terminado. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-33, RN-CAR-45, RN-APR-10, RN-APR-14, RN-EQU-21, RN-EQU-22 |
| Decisiones | D-017, D-034, D-036 |
| Depende de | HU-CAR-07, HU-EQU (asignaciones y vigencia), HU-APR (bandeja de aprobaciones) |

**Precondiciones:** revisión de trabajo en borrador sin errores bloqueantes; el usuario es colaborador de cartas con asignación vigente sobre esa carta o es el responsable académico de la unidad propietaria.

**Flujo principal:** 1. El usuario pulsa «Remitir». 2. Syllabus valida, registra la huella del contenido remitido y pasa la revisión a pendiente. 3. Notifica al responsable académico y la revisión aparece en Aprobaciones. 4. Mientras está pendiente nadie la edita. 5. Opcionalmente, el autor con asignación vigente o el responsable académico la retira con motivo y vuelve a borrador (D-034).

**Excepciones:** E1 errores bloqueantes: no se remite. E2 la unidad no tiene responsable académico vigente: la remisión se registra y la aprobación queda en cola con alerta al equipo académico (D-017, RN-APR-07).

**Criterios de aceptación**

- **CA-CAR-08.1** · Dado la revisión `10106A r1` *(ficticio)* en borrador sin bloqueantes y un colaborador con asignación vigente, cuando remite, entonces el estado pasa a pendiente, se guarda la huella del contenido y el responsable académico de la unidad 101 recibe una notificación.
- **CA-CAR-08.2** · (negativo de estado) Dado una revisión pendiente, cuando cualquier usuario intenta modificar un apartado (interfaz, AJAX o servicio), entonces el servidor lo rechaza.
- **CA-CAR-08.3** · Dado una revisión pendiente, cuando su autor con asignación vigente la retira con motivo, entonces vuelve a borrador y el historial registra autor, fecha America/Bogota y motivo; sin motivo, el retiro se rechaza.
- **CA-CAR-08.4** · (negativo de estado) Dado una revisión vigente o histórica, cuando se intenta retirarla, entonces el servidor lo rechaza.
- **CA-CAR-08.5** · (negativo de permisos) Dado un colaborador de cartas con asignación del 2026-12-01 al 2026-12-15 *(ficticio)*, cuando intenta remitir el 2026-11-30 a las 23:59:59 o el 2026-12-16 a las 00:00:00 America/Bogota, entonces se deniega; el 2026-12-01 a las 00:00:00 y el 2026-12-15 a las 23:59:59 se admite.
- **CA-CAR-08.6** · (negativo de permisos) Dado un colaborador de cartas asignado a 10106 *(ficticio)*, cuando intenta remitir la carta de otra asignatura, entonces el servidor deniega la operación.
- **CA-CAR-08.7** · (negativo de estado) Dado una carta que ya tiene una revisión de trabajo pendiente, cuando se intenta crear otra revisión de trabajo, entonces el servidor lo rechaza (una sola revisión de trabajo por carta).

**Pruebas:** PHPUnit `local_syllabus\carta\workflow_test` · Behat `@local_syllabus @car`

---

### HU-CAR-09 · Devolver la revisión de trabajo con observaciones

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero devolver una revisión pendiente con observaciones, para que el colaborador de cartas la ajuste. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-33, RN-APR-12, RN-APR-15, RN-APR-19, RN-EQU-24 |
| Decisiones | D-015, D-017 |
| Depende de | HU-CAR-08, HU-EQU |

**Precondiciones:** revisión en estado pendiente; el usuario es responsable académico (o suplente vigente, D-015) de la unidad propietaria.

**Flujo principal:** 1. El responsable académico abre la revisión pendiente desde Aprobaciones. 2. Escribe las observaciones. 3. Pulsa «Devolver». 4. La revisión vuelve a borrador y el autor recibe una notificación con las observaciones.

**Excepciones:** E1 la asignación del autor venció durante la revisión: para ajustar la revisión devuelta se requiere nueva asignación vigente o reasignación (RN-EQU-24, CA-17). E2 decisión simultánea sobre la misma revisión: solo una prospera.

**Criterios de aceptación**

- **CA-CAR-09.1** · Dado la revisión pendiente `10106A r1` *(ficticio)*, cuando el responsable académico la devuelve con observaciones, entonces el estado pasa a borrador, el historial registra quién, cuándo (America/Bogota), resultado y observaciones, y el autor recibe notificación.
- **CA-CAR-09.2** · (negativo) Dado una devolución sin observaciones, cuando se envía, entonces el servidor la rechaza y el estado sigue pendiente.
- **CA-CAR-09.3** · Dado un colaborador cuya asignación venció mientras la revisión estaba pendiente, cuando se devuelve, entonces ese colaborador no puede editarla hasta tener una nueva asignación vigente o ampliación, y el responsable académico sí puede editarla o reasignarla.
- **CA-CAR-09.4** · (concurrencia) Dado dos solicitudes simultáneas, una de devolver y otra de aprobar la misma revisión, cuando se procesan, entonces solo una se aplica y la otra recibe un error de estado sin efectos.
- **CA-CAR-09.5** · (negativo de permisos) Dado un colaborador de cartas o un supervisor académico, cuando intenta devolver la revisión, entonces el servidor deniega la operación.
- **CA-CAR-09.6** · (negativo de permisos) Dado un responsable académico principal durante la suplencia vigente de otra persona (D-015), cuando intenta devolver, entonces se deniega; el suplente sí puede y la decisión queda registrada «en calidad de suplente».

**Pruebas:** PHPUnit `local_syllabus\carta\workflow_test` · Behat `@local_syllabus @car`

---

### HU-CAR-10 · Aprobar una revisión con el acta del comité curricular y establecerla como vigente

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero aprobar la revisión pendiente adjuntando en PDF el acta del comité curricular que la respalda, para que quede vigente con evidencia de la decisión colectiva. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-32, RN-CAR-35, RN-CAR-36, RN-CAR-37, RN-CAR-38, RN-CAR-39, RN-CAR-48, RN-APR-09, RN-APR-15, RN-APR-19, RN-GEN-05 |
| Decisiones | D-001, D-012, D-015, D-016, D-017, D-018 |
| Depende de | HU-CAR-08, HU-CAR-11, HU-CAR-12, HU-EQU, HU-PLA (aviso a planes receptores, RN-PLA-23) |

**Precondiciones:** revisión pendiente sin errores bloqueantes; responsable académico (o suplente) vigente de la unidad propietaria en el instante de la aprobación.

**Flujo principal:** 1. El responsable académico revisa la revisión pendiente, la clasificación y el motivo (HU-CAR-12). 2. Adjunta el acta del comité curricular en PDF. 3. Si hay advertencias, las acusa (HU-CAR-11). 4. Confirma «Aprobar». 5. En una sola transacción Syllabus verifica la huella, asigna el identificador definitivo (letra y revisión), marca la revisión como vigente y la anterior vigente como histórica, registra la decisión y emite el evento de revisión aprobada. 6. Los planes receptores de una asignatura común reciben aviso (bloque PLA); ninguna adopción cambia sola.

**Excepciones:** E1 sin acta o archivo que no es PDF: no se aprueba. E2 huella distinta a la remitida: no se aprueba. E3 unidad sin responsable académico vigente: no hay aprobación; queda en cola (D-017).

**Criterios de aceptación**

- **CA-CAR-10.1** · Dado la revisión pendiente `10106B r2` *(ficticio)* y `10106B r1` vigente, cuando el responsable académico la aprueba con un acta PDF, entonces `10106B r2` queda vigente, `10106B r1` queda histórica y existe exactamente una revisión vigente para 10106.
- **CA-CAR-10.2** · (negativo) Dado una carta nueva (`A r1`), una nueva versión curricular (`C r1`) o una corrección formal (`B r2`) pendientes, cuando se intenta aprobar sin acta, entonces el servidor rechaza la aprobación y la revisión sigue pendiente.
- **CA-CAR-10.3** · (negativo) Dado un archivo con extensión distinta de `.pdf` o con tipo MIME distinto de `application/pdf`, cuando se adjunta como acta, entonces se rechaza.
- **CA-CAR-10.4** · Dado un PDF válido cualquiera, cuando se adjunta como acta, entonces Syllabus lo acepta sin extraer, interpretar ni validar su contenido, y lo conserva ligado a la decisión; la descarga posterior exige permiso efectivo de lectura sobre la carta.
- **CA-CAR-10.5** · Dado una aprobación, cuando se consulta el historial, entonces registra quién aprobó, fecha y hora America/Bogota, resultado, clasificación, motivo, huella del contenido aprobado, acta adjunta y, si aplica, «en calidad de suplente».
- **CA-CAR-10.6** · (negativo) Dado una revisión pendiente cuya huella actual no coincide con la registrada al remitir, cuando se intenta aprobar, entonces el servidor lo rechaza.
- **CA-CAR-10.7** · (concurrencia, CA-18) Dado dos aprobaciones simultáneas de la misma revisión, o de dos revisiones de la misma carta, cuando se procesan, entonces solo una queda vigente y no se generan dos identificadores iguales.
- **CA-CAR-10.8** · Dado que `10106C r1` *(ficticio)* está en borrador, cuando un plan, una entrega o una solicitud consultan la revisión vigente, entonces obtienen `10106B r2`; la revisión de trabajo no altera la vigente.
- **CA-CAR-10.9** · Dado una participación que adoptó `10106B r1` *(ficticio)*, cuando se aprueba `10106B r2`, entonces la participación sigue referenciando `10106B r1` hasta una adopción explícita (bloque PLA).
- **CA-CAR-10.10** · (negativo de permisos) Dado la carta común 10401 *(ficticio)*, cuando el responsable académico de la unidad 101 intenta aprobarla, entonces se deniega; solo el responsable académico de la unidad 104 puede.
- **CA-CAR-10.11** · (negativo de permisos) Dado la unidad 101 sin responsable académico vigente (D-017), cuando un gestor curricular o una decanatura sin asignación registrada intenta aprobar, entonces se deniega y la revisión sigue pendiente con la alerta al equipo académico.
- **CA-CAR-10.12** · (negativo de permisos) Dado un responsable académico cuya asignación vence el 2026-12-15 *(ficticio)*, cuando confirma la aprobación el 2026-12-16 a las 00:00:00 America/Bogota, entonces se deniega aunque haya abierto el formulario antes del vencimiento.

**Pruebas:** PHPUnit `local_syllabus\carta\approval_service_test` · Behat `@local_syllabus @car @apr`

---

### HU-CAR-11 · Aprobar con advertencias con acuse explícito y alerta trazable

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero aprobar una revisión que tiene advertencias marcando cada una como revisada, para asumir de forma trazable la decisión y que la decanatura y el responsable académico del programa queden alertados. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-44, RN-CAR-46, RN-CAR-47, RN-APR-15 |
| Decisiones | D-025 |
| Depende de | HU-CAR-07, HU-CAR-10, HU-GEN (notificaciones) |

**Precondiciones:** revisión pendiente sin bloqueantes y con al menos una advertencia vigente.

**Flujo principal:** 1. El formulario de aprobación lista todas las advertencias vigentes del contenido exacto. 2. El responsable académico marca cada una como revisada. 3. Aprueba (HU-CAR-10). 4. Syllabus registra la lista de advertencias, el acuse de cada una, quién y cuándo, y genera una alerta trazable a la decanatura y al responsable académico del programa.

**Excepciones:** E1 falta el acuse de alguna advertencia: no se aprueba. E2 las advertencias cambiaron desde que se abrió el formulario: se vuelve a pedir el acuse.

**Criterios de aceptación**

- **CA-CAR-11.1** · Dado una revisión con dos advertencias (temáticas sin fuente), cuando el responsable académico acusa solo una e intenta aprobar, entonces el servidor rechaza la aprobación.
- **CA-CAR-11.2** · Dado las dos advertencias acusadas y un acta PDF, cuando aprueba, entonces la decisión guarda la lista de advertencias, el acuse de cada una, el usuario y la fecha y hora America/Bogota.
- **CA-CAR-11.3** · Dado la aprobación anterior de la carta de 10106 *(ficticio)*, cuando se confirma, entonces se crea una alerta trazable con referencia a la decisión y se notifica a la decanatura de la unidad 101 y al responsable académico del programa (destinatario para asignaturas comunes según QN-CAR-2).
- **CA-CAR-11.4** · Dado una revisión sin advertencias, cuando se aprueba, entonces no se pide acuse ni se genera alerta.
- **CA-CAR-11.5** · (negativo) Dado un acuse enviado para una lista de advertencias que ya no coincide con la del contenido actual, cuando se aprueba, entonces el servidor lo rechaza y pide un acuse nuevo.
- **CA-CAR-11.6** · (negativo de permisos) Dado un supervisor académico, cuando intenta registrar el acuse de advertencias, entonces el servidor deniega la operación.

**Pruebas:** PHPUnit `local_syllabus\carta\approval_warnings_test` · Behat `@local_syllabus @car @apr`

---

### HU-CAR-12 · Abrir una nueva revisión clasificada como corrección formal o cambio sustantivo

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero abrir una revisión de trabajo sobre la carta vigente con motivo y clasificación, para que Syllabus le asigne la versión curricular y la revisión correctas. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-31, RN-CAR-33, RN-CAR-34, RN-CAR-38, RN-CAR-51, RN-CAR-52, RN-CAR-53 |
| Decisiones | D-011, D-016, D-018, D-024 |
| Depende de | HU-CAR-10 |

**Precondiciones:** la carta tiene revisión vigente y no tiene revisión de trabajo.

**Flujo principal:** 1. El responsable académico pulsa «Nueva revisión». 2. Registra el motivo y la clasificación: corrección formal (sin cambio de sentido académico, p. ej., ortografía, presentación o redacción de una temática, D-024) o cambio sustantivo (cambio de sentido académico en objetivos, contenidos, RAP, metodología o evaluación; bibliografía y reformulaciones según su impacto). 3. Syllabus copia el contenido vigente a la revisión de trabajo y muestra el identificador provisional. 4. La clasificación y el motivo se confirman al aprobar (HU-CAR-10). Un cambio de dedicación no se hace por esta vía (D-011).

**Excepciones:** E1 ya existe revisión de trabajo. E2 se agotan las letras de una sola posición.

**Criterios de aceptación**

- **CA-CAR-12.1** · Dado `10106B r1` *(ficticio)* vigente, cuando se abre una corrección formal y se aprueba, entonces el identificador es `10106B r2`.
- **CA-CAR-12.2** · Dado `10106B r2` *(ficticio)* vigente, cuando se abre un cambio sustantivo y se aprueba, entonces el identificador es `10106C r1`.
- **CA-CAR-12.3** · Dado una carta cuya versión vigente es la letra N, cuando se aprueba un cambio sustantivo, entonces la nueva letra es O (sin Ñ); dado la letra Z, la siguiente es AA; dado AA, la siguiente es AB.
- **CA-CAR-12.4** · (negativo) Dado la interfaz, las exportaciones, las notificaciones y los eventos, cuando se muestra un identificador de revisión, entonces sigue el formato `<código><letra> r<n>` y ninguna cadena de `lang/en` ni `lang/es` usa «v2.0» ni «versión 2.0» (prueba de cadenas y Behat).
- **CA-CAR-12.5** · (negativo) Dado una solicitud de nueva revisión sin motivo o sin clasificación, cuando se envía, entonces el servidor la rechaza.
- **CA-CAR-12.6** · Dado una revisión de trabajo clasificada como corrección formal, cuando el responsable académico la reclasifica como cambio sustantivo antes de aprobar, entonces el identificador provisional cambia de `B r2` a `C r1` y el historial registra ambas clasificaciones.
- **CA-CAR-12.7** · Dado una corrección formal pendiente, cuando se abre el formulario de aprobación, entonces exige confirmar explícitamente que el cambio no modifica el sentido académico; sin esa confirmación, la aprobación se rechaza.
- **CA-CAR-12.8** · Dado la revisión de trabajo, cuando se aprueba, entonces `10106B r1` y las demás revisiones anteriores siguen consultables como históricas sin cambios.
- **CA-CAR-12.9** · (negativo de estado) Dado una carta con revisión de trabajo en borrador, cuando se pide otra nueva revisión, entonces el servidor lo rechaza.
- **CA-CAR-12.10** · (negativo de permisos) Dado un colaborador de cartas, un supervisor académico o el responsable académico de un programa receptor de 10401 *(ficticio)*, cuando intenta abrir una nueva revisión, entonces el servidor deniega la operación (ver QN-CAR-3 para el colaborador).

**Pruebas:** PHPUnit `local_syllabus\carta\version_code_test`, `local_syllabus\carta\revision_service_test` · Behat `@local_syllabus @car`

---

### HU-CAR-13 · Comparar revisiones y señalar efectos sin cambios automáticos

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero comparar dos revisiones y ver qué desarrollos y adopciones podrían requerir actualización, para decidir sin que nada cambie automáticamente. |
| Prioridad | Debería |
| Tipo | Funcional |
| RN | RN-CAR-40, RN-CAR-41, RN-CAR-42 |
| Decisiones | D-013, D-014 |
| Depende de | HU-CAR-12, HU-INS (migración de desarrollos temáticos, D-013), HU-PLA (adopción) |

**Precondiciones:** la carta tiene al menos dos revisiones; el usuario tiene lectura sobre ambas.

**Flujo principal:** 1. Elige dos revisiones. 2. Syllabus muestra las diferencias por apartado y los cambios estructurales (temáticas, objetivos, RAP y estrategias agregados, eliminados o movidos). 3. Señala las temáticas cuyos desarrollos de insumos requieren confirmación o actualización. 4. Muestra la alerta de necesidad de actualización de la vigente, si existe.

**Excepciones:** E1 corrección formal sobre una entrega existente: la correspondencia la confirma el responsable académico (D-013, bloque INS).

**Criterios de aceptación**

- **CA-CAR-13.1** · Dado `10106B r2` y `10106C r1` *(ficticio)*, donde C agrega la temática «Gestión de riesgos» y elimina «Cronograma», cuando se comparan, entonces la comparación lista la temática agregada y la eliminada por apartado y las marca como cambios estructurales.
- **CA-CAR-13.2** · Dado una entrega de insumos ligada a `10106B r2` con desarrollo en «Cronograma», cuando se aprueba `10106C r1`, entonces la entrega sigue ligada a `10106B r2` sin cambios y la comparación señala «Cronograma» como desarrollo afectado.
- **CA-CAR-13.3** · Dado la aprobación de una nueva revisión, cuando se consultan las adopciones de los planes receptores y los proyectos fijados, entonces ninguno cambió su revisión referenciada.
- **CA-CAR-13.4** · Dado una carta vigente con alerta de necesidad de actualización registrada, cuando se consulta, entonces sigue vigente y la alerta es visible con motivo, autor y fecha (quién la registra: QN-CAR-4).
- **CA-CAR-13.5** · (negativo de permisos) Dado un usuario sin lectura sobre una de las dos revisiones, cuando pide la comparación, entonces el servidor la deniega.

**Pruebas:** PHPUnit `local_syllabus\carta\revision_diff_test` · Behat `@local_syllabus @car`

---

### HU-CAR-14 · Duplicar una carta como base de un curso nuevo

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero duplicar una carta que puedo leer como base de la carta de un curso nuevo, para cambiar solo algunos elementos sin reescribirla. |
| Prioridad | Debería |
| Tipo | Funcional |
| RN | RN-CAR-04, RN-CAR-05 |
| Decisiones | D-010, D-011, D-026, D-039 |
| Depende de | HU-PLA (crear la asignatura nueva con su código), HU-CAR-01, HU-CAR-16 |

**Precondiciones:** la asignatura destino ya existe en la unidad del usuario, con su propio código y dedicación, y no tiene carta; la carta origen está dentro del ámbito de lectura del usuario.

**Flujo principal:** 1. Desde la asignatura destino elige «Crear carta a partir de otra». 2. Selecciona la carta y la revisión origen entre las que puede leer. 3. Syllabus crea la carta destino con su revisión de trabajo `<código destino>A r1`, copia los componentes propios (justificación, objetivos, competencias, temáticas, metodología, evaluación, bibliografía y sus relaciones internas) y registra la procedencia (asignatura, versión curricular y revisión origen). 4. La identificación se toma de la identidad destino.

**Excepciones:** E1 referencias externas (RAI, RAP) no válidas en el contexto destino: tratamiento en QN-CAR-5. E2 origen fuera del ámbito de lectura: se deniega. E3 no es una importación de cartas externas (fuera del MVP, D-039).

**Criterios de aceptación**

- **CA-CAR-14.1** · Dado la carta vigente `10106B r2` *(ficticio)* y una asignatura destino 10120 *(ficticio)* de la unidad 101 sin carta, cuando el responsable académico la duplica, entonces 10120 tiene una carta nueva con revisión de trabajo `10120A r1` en borrador, con los componentes propios copiados y la procedencia «10106B r2» registrada y visible.
- **CA-CAR-14.2** · Dado la copia anterior, cuando se modifica un objetivo de `10120A r1`, entonces `10106B r2` no cambia (revisión independiente).
- **CA-CAR-14.3** · Dado la copia, cuando se abre la identificación de 10120, entonces muestra la dedicación de la identidad de 10120, no la de 10106.
- **CA-CAR-14.4** · Dado la copia de la carta de la asignatura común 10401 *(ficticio)* hecha por el departamento 104 para su asignatura nueva 10405 *(ficticio)*, cuando se consulta 10405, entonces su propietaria es la unidad 104 y la copia no convierte en común ninguna asignatura ni crea vínculo de propiedad con 10401.
- **CA-CAR-14.5** · Dado la incorporación por referencia de 10401 *(ficticio)* al plan de Administración de Empresas, cuando se completa, entonces no se crea ninguna carta ni revisión nueva (bloque PLA).
- **CA-CAR-14.6** · (negativo de permisos) Dado una carta origen de una unidad en la que el usuario no tiene lectura, cuando intenta duplicarla por interfaz o por servicio con su identificador, entonces el servidor deniega la operación y no crea registros.
- **CA-CAR-14.7** · (negativo de estado) Dado una asignatura destino que ya tiene carta, cuando se intenta duplicar sobre ella, entonces el servidor lo rechaza.

**Pruebas:** PHPUnit `local_syllabus\carta\carta_copy_test` · Behat `@local_syllabus @car`

---

### HU-CAR-15 · Consultar la vista consolidada y el resumen de alineación

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero una vista consolidada de la carta y un resumen de su alineación curricular, para revisarla completa antes de decidir. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-50, RN-CAR-56, RN-CAR-57 |
| Decisiones | D-040, D-012 |
| Depende de | HU-CAR-02 a HU-CAR-07, HU-EVA-05 |

**Precondiciones:** el usuario tiene lectura sobre la revisión.

**Flujo principal:** 1. Abre los apartados 10 (resumen y alineación) y 12 (vista consolidada). 2. Syllabus presenta todos los apartados de la revisión en solo lectura y un resumen de relaciones: objetivos ↔ temáticas, objetivos ↔ RAP, competencias ↔ RAP, estrategias ↔ objetivos y la cobertura estrategia → RAP derivada (HU-EVA-05). 3. Para una asignatura común consultada desde un plan receptor, muestra la contribución receptora y el perfil de egreso de ese plan.

**Excepciones:** E1 asignatura común consultada desde el departamento: no se muestra contribución a RAP de programa.

**Criterios de aceptación**

- **CA-CAR-15.1** · Dado `10106B r2` *(ficticio)*, cuando se abre la vista consolidada, entonces contiene los apartados 1 a 9 con el contenido exacto de esa revisión y ningún control de edición.
- **CA-CAR-15.2** · Dado la misma revisión, cuando se abre el resumen de alineación, entonces muestra el número y la lista de relaciones objetivo ↔ temática, objetivo ↔ RAP y competencia ↔ RAP, y los objetivos sin temática o sin RAP.
- **CA-CAR-15.3** · Dado la carta de 10401 *(ficticio)* consultada desde el plan de Administración de Empresas, cuando se abre la vista consolidada, entonces muestra en solo lectura la contribución a RAP registrada en ese plan y su perfil de egreso; consultada desde el departamento 104, no muestra RAP de programa.
- **CA-CAR-15.4** · (negativo de permisos) Dado un diseñador instruccional sin proyecto asignado sobre 10106 *(ficticio)*, cuando abre la vista consolidada por enlace directo, entonces se deniega (D-035).

**Pruebas:** PHPUnit `local_syllabus\output\vista_consolidada_test` · Behat `@local_syllabus @car`

---

### HU-CAR-16 · Aplicar el permiso efectivo sobre la carta, incluidas las asignaturas comunes

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero que cada operación sobre la carta compruebe en servidor el permiso efectivo, para que solo la unidad propietaria la gestione y nadie fuera de su ámbito la lea o la modifique. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-CAR-01, RN-CAR-36, RN-EQU-22, RN-PLA-20 |
| Decisiones | D-001, D-002, D-012, D-015, D-035 |
| Depende de | HU-GEN (permiso efectivo), HU-EQU |

**Precondiciones:** capabilities y asignaciones configuradas (fase 3).

**Flujo principal:** en cada consulta, edición, descarga, remisión, devolución, aprobación y duplicación, el servidor evalúa usuario activo + capability + asignación vigente + ámbito + acción + estado del registro (contratos §02), también en AJAX, servicios web, descarga de archivos y enlaces directos.

Matriz esperada sobre la carta de una asignatura:

| Actor | Leer vigente/histórica | Leer borrador | Editar borrador | Remitir | Devolver/aprobar |
| --- | --- | --- | --- | --- | --- |
| Responsable académico de la unidad propietaria | Sí | Sí | Sí | Sí | Sí |
| Colaborador de cartas con asignación vigente sobre la carta | Sí | Sí | Sí | Sí | No |
| Supervisor académico de la unidad propietaria | Sí | Sí | No | No | No |
| Recepción CREA | Sí | Sí (D-002) | No | No | No |
| Responsable académico de un programa receptor (asignatura común) | Revisión adoptada y vigente | QN-CAR-6 | No | No | No |
| Diseñador instruccional | Solo paquete de sus proyectos (D-035) | No | No | No | No |
| Gestor curricular, administrador técnico | Según capability de lectura | Según capability | No | No | No |

**Excepciones:** E1 usuario suspendido o eliminado: no opera.

**Criterios de aceptación**

- **CA-CAR-16.1** · Dado la matriz anterior, cuando cada actor ejecuta cada acción sobre la carta de 10106 *(ficticio)* por servicio, entonces el resultado coincide con la matriz (prueba parametrizada; las celdas pendientes de QN-CAR-6 se excluyen hasta su cierre).
- **CA-CAR-16.2** · (negativo de permisos) Dado el responsable académico de la unidad 101, cuando intenta editar, remitir, devolver o aprobar la carta de la asignatura común 10401 *(ficticio)*, entonces el servidor deniega cada operación; el responsable académico de la unidad 104 puede ejecutarlas.
- **CA-CAR-16.3** · (negativo de permisos) Dado un usuario suspendido con asignación vigente de responsable académico, cuando intenta cualquier operación de escritura, entonces el servidor la deniega.
- **CA-CAR-16.4** · (negativo de permisos) Dado un colaborador de cartas sin asignación vigente, cuando descarga un archivo de la carta o accede por enlace directo a su revisión de trabajo, entonces se deniega.
- **CA-CAR-16.5** · Dado Recepción CREA, cuando consulta una revisión en borrador de cualquier unidad, entonces la lee sin controles de edición y cualquier intento de escritura por servicio se deniega.

**Pruebas:** PHPUnit `local_syllabus\access\carta_permission_test` · Behat `@local_syllabus @car @seguridad`

---

### HU-CAR-17 · Persistir la carta por componentes, inmutable, con historial, huella y eventos

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico |
| Historia | Como administrador técnico, quiero que la carta se guarde por componentes, con revisiones aprobadas inmutables, historial completo, huella de contenido y eventos públicos, para reproducir lo aprobado e integrarse con Virtualización sin lecturas de tablas. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-CAR-03, RN-CAR-07, RN-CAR-30, RN-CAR-38, RN-CAR-39, RN-CAR-48, RN-GEN-07 |
| Decisiones | D-004, D-038 |
| Depende de | HU-GEN (auditoría, privacidad, integración); fase 3 (ADR-11, ADR-20, modelo de datos) |

**Precondiciones:** modelo de datos aprobado en la Puerta 3.

**Flujo principal:** 1. Cada componente (objetivo, competencia, temática, referencia, estrategia, relación) es un registro con identificador propio ligado a una revisión. 2. Las relaciones entre componentes propios solo unen elementos de la misma revisión; las referencias externas guardan identificador y revisión. 3. Toda transición registra historial. 4. Se emiten eventos de Moodle de creación, remisión, retiro, devolución y aprobación de revisión, consumibles por Virtualización (D-004).

**Excepciones:** E1 intento de escritura sobre una revisión vigente o histórica: se rechaza en la capa de servicio.

**Criterios de aceptación**

- **CA-CAR-17.1** · (negativo) Dado una relación objetivo ↔ temática cuyos extremos pertenecen a revisiones distintas, cuando se intenta guardar, entonces el servicio la rechaza.
- **CA-CAR-17.2** · (negativo de estado) Dado una revisión vigente o histórica, cuando cualquier servicio, tarea o AJAX intenta modificar un componente, entonces se rechaza y el contenido no cambia.
- **CA-CAR-17.3** · Dado una revisión aprobada, cuando se recalcula la huella de su contenido, entonces coincide con la registrada en la decisión.
- **CA-CAR-17.4** · Dado una carta con tres revisiones, cuando se consulta el historial, entonces cada versión curricular y revisión muestra autores, fechas, motivo, clasificación, diferencias respecto de la anterior y decisiones.
- **CA-CAR-17.5** · Dado una aprobación, cuando se completa, entonces se emite un evento de Moodle de revisión aprobada con identificador de carta, asignatura, letra y revisión, consultable por la API pública de Syllabus (nombres definitivos en fase 3).
- **CA-CAR-17.6** · Dado una solicitud de borrado de datos personales de un colaborador autor de una revisión aprobada, cuando la procesa el proveedor de privacidad, entonces la autoría y el historial de la revisión se conservan íntegros (D-038).

**Pruebas:** PHPUnit `local_syllabus\carta\revision_repository_test`, `local_syllabus\event\carta_events_test`, `local_syllabus\privacy\provider_test` · Behat no aplica (técnica)

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

- **QN-CAR-1 · Clasificación de las validaciones no fijadas por RN.** Actor: responsable académico. Pregunta: ¿qué tipo (bloqueante, advertencia, recomendación) tienen justificación, metodología, condiciones especiales, bibliografía u horizonte de evaluación ausentes, temática final sin objetivo, objetivo esencial sin temática y RAP seleccionado sin contribución? Propuesta: todas bloqueantes (las RN usan «toda carta», «cada») salvo RAP sin contribución, que sería advertencia porque RN-CAR-14 dice «cuando corresponda». RN: RN-CAR-09, 14, 19, 20, 22, 26, 44, 54; RN-EVA-01. Criterio de cierre: tabla aprobada en el registro de decisiones.
- **QN-CAR-2 · Destinatario y consulta de la alerta de aprobación con advertencias.** Actor: decanatura; responsable académico. Pregunta: para una asignatura común del departamento, ¿quién es «el responsable académico del programa» de D-025 (el del departamento, el de cada plan receptor o ambos) y dónde se consulta la alerta (pendiente de D-025)? Propuesta: la decanatura de la unidad propietaria y el responsable académico de la unidad propietaria; para asignaturas comunes, además, los responsables académicos de los planes receptores que tengan adoptada la revisión anterior; consulta en Aprobaciones, filtro «Aprobadas con advertencias». RN: RN-CAR-46, RN-APR-15. Criterio de cierre: ampliación de D-025.
- **QN-CAR-3 · Quién abre una nueva revisión de una carta vigente.** Actor: colaborador de cartas. Pregunta: ¿puede el colaborador de cartas con asignación vigente abrir la revisión de trabajo sobre una carta vigente o solo el responsable académico? Propuesta: solo el responsable académico, que fija motivo y clasificación (RN-CAR-34); el colaborador edita después. RN: RN-CAR-33, RN-CAR-34. Criterio de cierre: decisión registrada.
- **QN-CAR-4 · Origen de la alerta de necesidad de actualización.** Actor: responsable académico. Pregunta: ¿quién registra la alerta de RN-CAR-41 y si Syllabus la genera sola (p. ej., cuando se reemplaza un RAP o RAI referenciado)? Propuesta: la registra el responsable académico con motivo; además se genera automáticamente cuando cambia un referente externo fijado; no bloquea solicitudes mientras P-05 siga abierta. RN: RN-CAR-41; P-05. Criterio de cierre: decisión registrada.
- **QN-CAR-5 · Referencias externas al duplicar una carta.** Actor: responsable académico. Pregunta: al duplicar una carta hacia otro contexto, ¿qué pasa con los RAI, RAP y estrategias referenciados y con las relaciones a ellos? ¿Se puede duplicar desde una revisión en borrador o solo desde revisiones aprobadas? ¿Puede un programa duplicar la carta de una asignatura común del departamento para un curso propio, a la luz de D-011? Propuesta: se copian solo las referencias válidas en el contexto destino y las demás se omiten con aviso listado; solo revisiones aprobadas (vigente o histórica) como origen; un programa puede duplicar una carta común para un curso propio solo si la nueva asignatura no es de área común, y queda registrada la procedencia visible para el departamento. RN: RN-CAR-04, RN-CAR-05; D-011, D-026. Criterio de cierre: ampliación de D-026.
- **QN-CAR-6 · Lectura de borradores de una asignatura común por el plan receptor.** Actor: responsable académico del programa receptor. Pregunta: ¿el programa receptor lee la revisión de trabajo del departamento o solo revisiones aprobadas? Propuesta: solo revisiones aprobadas (vigente y la adoptada); D-012 le da seguimiento del estado y avance de virtualización, no de la elaboración de la carta. RN: RN-CAR-56, RN-PLA-20; D-012. Criterio de cierre: decisión registrada.
- **QN-CAR-7 · Advertencia por clasificación posiblemente incorrecta.** Actor: responsable académico. Pregunta: ¿debe Syllabus advertir cuando una revisión clasificada como corrección formal contiene cambios estructurales (alta o baja de objetivos, temáticas, RAP o estrategias)? Propuesta: sí, como advertencia que exige acuse (D-025); la decisión sigue siendo del responsable académico. RN: RN-CAR-34, RN-CAR-40, RN-CAR-53; D-024. Criterio de cierre: decisión registrada.
- **QN-CAR-8 · Metadatos y tamaño del acta.** Actor: responsable académico. Pregunta: ¿se registran número y fecha del acta además del PDF, y qué tamaño máximo admite? Propuesta: número y fecha opcionales; tamaño máximo según la configuración de carga del sitio de Moodle. RN: RN-CAR-36; D-016. Criterio de cierre: ampliación de D-016.

## Alertas normativas

> ALERTA NORMATIVA: **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019**, régimen de modificaciones del registro calificado (cambios en el plan de estudios o en créditos), texto **por verificar**. Estado: la alerta del catálogo sobre RN-CAR-53 queda mitigada en estas historias porque la carta nunca edita la dedicación (CA-CAR-02.1, CA-CAR-02.2) y, por D-011 (Q-07 a), otro creditaje crea una asignatura nueva gestionada en el bloque PLA. **Decisión requerida:** confirmar, tras verificar el texto vigente, si la creación de una asignatura nueva con otro creditaje dentro de un plan vigente exige un acto del plan (RN-PLA-03) o aviso al MEN antes de que su carta pueda quedar vigente en Syllabus.

> ALERTA NORMATIVA: **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019**, condiciones de calidad sobre aspectos curriculares y órganos de decisión, texto **por verificar**. D-016 hace del acta del comité curricular un requisito de vigencia, pero Syllabus no revisa su contenido (CA-CAR-10.4). **Decisión requerida:** confirmar que conservar el PDF sin verificar su contenido basta como evidencia para autoevaluación y registro calificado, o si se requiere al menos registrar número y fecha del acta (QN-CAR-8).

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-CAR-01 | vigente | HU-CAR-01, HU-CAR-16 | CA-CAR-01.1, CA-CAR-16.2 |
| RN-CAR-02 | vigente | HU-CAR-02 | CA-CAR-02.1, CA-CAR-02.2 |
| RN-CAR-03 | vigente | HU-CAR-02, HU-CAR-17 | CA-CAR-02.4, CA-CAR-17.3 |
| RN-CAR-04 | vigente | HU-CAR-01, HU-CAR-14 | CA-CAR-01.1, CA-CAR-14.1 |
| RN-CAR-05 | vigente | HU-CAR-14 | CA-CAR-14.1, CA-CAR-14.2, CA-CAR-14.4, CA-CAR-14.5 |
| RN-CAR-06 | vigente | HU-CAR-01 | CA-CAR-01.2 |
| RN-CAR-07 | vigente | HU-CAR-01, HU-CAR-17 | CA-CAR-01.3, CA-CAR-17.1 |
| RN-CAR-08 | vigente | HU-CAR-03, HU-EVA-02 | CA-CAR-03.4, CA-CAR-03.5, CA-EVA-02.1 |
| RN-CAR-09 | vigente | HU-CAR-03 | CA-CAR-03.3 |
| RN-CAR-10 | ajustada por D-050 | HU-CAR-03 | CA-CAR-03.1 |
| RN-CAR-11 | vigente | HU-CAR-03, HU-CAR-07 | CA-CAR-03.2, CA-CAR-03.11 |
| RN-CAR-12 | vigente | HU-CAR-03 | CA-CAR-03.4 |
| RN-CAR-13 | vigente | HU-CAR-04 | CA-CAR-04.1, CA-CAR-04.2 |
| RN-CAR-14 | vigente | HU-CAR-04 | CA-CAR-04.5, CA-CAR-04.6 |
| RN-CAR-15 | vigente | HU-CAR-04 | CA-CAR-04.3, CA-CAR-04.6, CA-CAR-04.8 |
| RN-CAR-16 | vigente | HU-CAR-04 | CA-CAR-04.4 |
| RN-CAR-17 | vigente | HU-CAR-05 | CA-CAR-05.1 |
| RN-CAR-18 | vigente | HU-CAR-05 | CA-CAR-05.2 |
| RN-CAR-19 | vigente | HU-CAR-05 | CA-CAR-05.3 |
| RN-CAR-20 | vigente | HU-CAR-05 | CA-CAR-05.4 |
| RN-CAR-21 | vigente | HU-CAR-05 | CA-CAR-05.5 |
| RN-CAR-22 | vigente | HU-CAR-06 | CA-CAR-06.1 |
| RN-CAR-23 | fusionada con RN-EVA-01, RN-EVA-03 y RN-EVA-04 | → RN canónica (ver `eva.md`) | → RN canónica |
| RN-CAR-24 | vigente | HU-CAR-07, HU-EVA-04 | CA-CAR-07.1, CA-EVA-04.1 |
| RN-CAR-25 | vigente | HU-CAR-07, HU-EVA-07 | CA-CAR-07.4, CA-EVA-07.1 |
| RN-CAR-26 | vigente | HU-CAR-06 | CA-CAR-06.4 |
| RN-CAR-27 | vigente | HU-CAR-06 | CA-CAR-06.5 |
| RN-CAR-28 | vigente | HU-CAR-06 | CA-CAR-06.5 |
| RN-CAR-29 | vigente | HU-CAR-05, HU-CAR-06 | CA-CAR-05.6, CA-CAR-06.7 |
| RN-CAR-30 | vigente | HU-CAR-04, HU-CAR-17 | CA-CAR-04.7, CA-CAR-17.1 |
| RN-CAR-31 | vigente | HU-CAR-12 | CA-CAR-12.8 |
| RN-CAR-32 | vigente | HU-CAR-10 | CA-CAR-10.1, CA-CAR-10.7, CA-CAR-10.9 |
| RN-CAR-33 | vigente | HU-CAR-08, HU-CAR-12 | CA-CAR-08.7, CA-CAR-12.9 |
| RN-CAR-34 | vigente | HU-CAR-12 | CA-CAR-12.5, CA-CAR-12.6 |
| RN-CAR-35 | vigente | HU-CAR-10 | CA-CAR-10.8 |
| RN-CAR-36 | ajustada por D-016 | HU-CAR-10, HU-CAR-16 | CA-CAR-10.2, CA-CAR-10.3, CA-CAR-10.4, CA-CAR-10.10, CA-CAR-16.2 |
| RN-CAR-37 | vigente | HU-CAR-03, HU-CAR-10, HU-CAR-12 | CA-CAR-03.12, CA-CAR-10.1, CA-CAR-12.1 |
| RN-CAR-38 | vigente | HU-CAR-12, HU-CAR-17 | CA-CAR-12.1, CA-CAR-12.2, CA-CAR-17.2 |
| RN-CAR-39 | vigente | HU-CAR-10, HU-CAR-17 | CA-CAR-10.5, CA-CAR-17.4 |
| RN-CAR-40 | vigente | HU-CAR-13 | CA-CAR-13.1, CA-CAR-13.2 |
| RN-CAR-41 | vigente | HU-CAR-13 | CA-CAR-13.4 |
| RN-CAR-42 | vigente | HU-CAR-10, HU-CAR-13 | CA-CAR-10.9, CA-CAR-13.2, CA-CAR-13.3 |
| RN-CAR-43 | vigente | HU-CAR-07 | CA-CAR-07.1, CA-CAR-07.5 |
| RN-CAR-44 | vigente | HU-CAR-07, HU-CAR-11 | CA-CAR-07.2, CA-CAR-07.5 |
| RN-CAR-45 | vigente | HU-CAR-01, HU-CAR-07 | CA-CAR-01.4, CA-CAR-07.1 |
| RN-CAR-46 | vigente | HU-CAR-11 | CA-CAR-11.1, CA-CAR-11.2, CA-CAR-11.3 |
| RN-CAR-47 | vigente | HU-CAR-06, HU-CAR-11 | CA-CAR-06.6, CA-CAR-11.1 |
| RN-CAR-48 | vigente | HU-CAR-07, HU-CAR-10, HU-CAR-17 | CA-CAR-07.3, CA-CAR-10.6, CA-CAR-17.3 |
| RN-CAR-49 | vigente | HU-CAR-07 | CA-CAR-07.6 (revisión explícita) |
| RN-CAR-50 | vigente | HU-CAR-15 | CA-CAR-15.1, CA-CAR-15.2 |
| RN-CAR-51 | ajustada por D-018 | HU-CAR-12 | CA-CAR-12.1, CA-CAR-12.2, CA-CAR-12.3, CA-CAR-12.4 |
| RN-CAR-52 | vigente | HU-CAR-12 | CA-CAR-12.7, CA-CAR-12.8 |
| RN-CAR-53 | vigente | HU-CAR-12, HU-CAR-02 | CA-CAR-12.2, CA-CAR-12.6, CA-CAR-02.2 |
| RN-CAR-54 | vigente | HU-CAR-06 | CA-CAR-06.2, CA-CAR-06.3 |
| RN-CAR-55 | vigente | HU-CAR-02 | CA-CAR-02.1, CA-CAR-02.6 |
| RN-CAR-56 | vigente | HU-CAR-04, HU-CAR-15 | CA-CAR-04.6, CA-CAR-15.3 |
| RN-CAR-57 | vigente | HU-CAR-02, HU-CAR-15 | CA-CAR-02.5, CA-CAR-15.3 |
| RN-CAR-58 | nueva por D-049 | HU-CAR-03 | CA-CAR-03.7 a CA-CAR-03.10 |
