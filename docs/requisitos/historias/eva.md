# Historias · HU-EVA · Evaluación curricular

Alcance: apartado 8 de la carta descriptiva (evaluación): horizonte metodológico, estrategias del catálogo institucional, relación estrategia → objetivos (y temática opcional), validación de cobertura, cobertura estrategia → RAP derivada en la vista consolidada (D-040), fijación en la revisión aprobada y frontera con Virtualización (RN-EVA-10, P-07, fuera de alcance de Syllabus).

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-EVA-01 | Registrar el horizonte metodológico de evaluación | Colaborador de cartas | Debe |
| HU-EVA-02 | Mantener el catálogo institucional de estrategias de evaluación | Administrador técnico | Debe |
| HU-EVA-03 | Seleccionar estrategias y relacionarlas con objetivos | Colaborador de cartas | Debe |
| HU-EVA-04 | Validar la cobertura de objetivos y valorar la pertinencia antes de aprobar | Responsable académico | Debe |
| HU-EVA-05 | Mostrar la cobertura estrategia → RAP derivada en la vista consolidada | Responsable académico | Debe |
| HU-EVA-06 | Fijar la evaluación en la revisión aprobada y llevarla al paquete académico | Responsable académico | Debe |
| HU-EVA-07 | Delimitar la evaluación operativa como competencia de Virtualización | Administrador técnico | Debe |

Datos de ejemplo *(ficticio)*: Gestión de proyectos 10106 (Administración de Empresas, unidad 101) con objetivos O1 (esencial) y O2 (complementario), RAP-2 y RAP-3 del plan; Matemáticas básicas 10401 (departamento de Ciencias Básicas, unidad 104), asignatura común. Estrategias del catálogo ficticio (D-005): EST-01 «Estudio de caso», EST-02 «Proyecto aplicado», EST-03 «Prueba escrita». Zona horaria America/Bogota (D-036).

---

### HU-EVA-01 · Registrar el horizonte metodológico de evaluación

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas |
| Historia | Como colaborador de cartas, quiero describir el horizonte metodológico de evaluación de la asignatura, para orientar la evaluación sin diseñar actividades operativas. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EVA-01, RN-CAR-25 |
| Decisiones | — |
| Depende de | HU-CAR-01, HU-CAR-16 |

**Precondiciones:** revisión de trabajo en borrador; colaborador de cartas con asignación vigente sobre la carta o responsable académico de la unidad propietaria.

**Flujo principal:** 1. En el apartado 8 el usuario redacta el horizonte metodológico de evaluación. 2. Guarda el apartado.

**Excepciones:** E1 horizonte vacío: resultado de validación según QN-CAR-1 (propuesta: bloqueante).

**Criterios de aceptación**

- **CA-EVA-01.1** · Dado una revisión en borrador de 10106 *(ficticio)*, cuando se guarda el horizonte metodológico, entonces se persiste como componente de esa revisión y se recupera de forma independiente.
- **CA-EVA-01.2** · Dado el formulario del apartado 8, cuando se inspecciona, entonces no hay campos de actividades, fechas, instrumentos, evidencias, ponderaciones ni porcentajes.
- **CA-EVA-01.3** · Dado una revisión sin horizonte metodológico, cuando se valida, entonces aparece un resultado «horizonte de evaluación ausente» con la clasificación que fije QN-CAR-1.
- **CA-EVA-01.4** · (negativo de permisos) Dado un colaborador de cartas cuya asignación terminó el 2026-12-15 *(ficticio)*, cuando intenta guardar el horizonte el 2026-12-16 a las 00:00:00 America/Bogota, entonces el servidor lo deniega; el 2026-12-15 a las 23:59:59 se admite.
- **CA-EVA-01.5** · (negativo de estado) Dado una revisión pendiente, vigente o histórica, cuando se intenta modificar el horizonte, entonces el servidor lo rechaza.

**Pruebas:** PHPUnit `local_syllabus\carta\evaluacion_test` · Behat `@local_syllabus @eva`

---

### HU-EVA-02 · Mantener el catálogo institucional de estrategias de evaluación

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico |
| Historia | Como administrador técnico, quiero cargar las estrategias de evaluación con clave estable y procedencia, para que las cartas solo usen estrategias del catálogo institucional, verificadas por el gestor curricular. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EVA-02, RN-CAR-08, RN-CAR-30 |
| Decisiones | D-005, D-023 |
| Depende de | HU-PRO (gestión general de catálogos y verificación de respaldo) |

**Precondiciones:** capability de gestión de catálogos para el administrador técnico; capability de verificación para el gestor curricular.

**Flujo principal:** 1. El administrador técnico crea una estrategia con clave estable, nombre, descripción y documento de origen (procedencia). 2. El gestor curricular verifica su respaldo institucional con el documento de origen registrado (D-023). 3. La estrategia queda disponible para selección (alcance de «disponible» antes de la verificación: QN-EVA-1). 4. Una estrategia se puede retirar; las revisiones aprobadas que la usan la conservan.

**Excepciones:** E1 clave duplicada: se rechaza. E2 procedencia ausente: se rechaza.

**Criterios de aceptación**

- **CA-EVA-02.1** · Dado el administrador técnico, cuando crea EST-01 «Estudio de caso» *(ficticio)* con documento de origen, entonces queda registrada con su clave, nombre, procedencia, autor y fecha.
- **CA-EVA-02.2** · (negativo) Dado EST-01 existente, cuando se crea otra estrategia con la clave EST-01 o se intenta cambiar la clave de EST-01, entonces el servidor lo rechaza (clave estable y única).
- **CA-EVA-02.3** · (negativo) Dado una estrategia sin documento de origen, cuando se guarda, entonces se rechaza.
- **CA-EVA-02.4** · Dado EST-01, cuando el gestor curricular registra la verificación de respaldo, entonces queda registrado quién la verificó, cuándo y contra qué documento.
- **CA-EVA-02.5** · Dado la revisión vigente `10106B r2` *(ficticio)* que usa EST-03, cuando se retira EST-03 del catálogo, entonces la revisión sigue mostrando EST-03 con su nombre y procedencia, y EST-03 ya no aparece en el selector de revisiones de trabajo nuevas.
- **CA-EVA-02.6** · (negativo de permisos) Dado un responsable académico o un colaborador de cartas, cuando intenta crear, editar o retirar una estrategia del catálogo, entonces el servidor lo deniega; dado el administrador técnico, cuando intenta registrar la verificación de respaldo, entonces se deniega (corresponde al gestor curricular, D-023).

**Pruebas:** PHPUnit `local_syllabus\catalogo\estrategia_service_test` · Behat `@local_syllabus @eva`

---

### HU-EVA-03 · Seleccionar estrategias y relacionarlas con objetivos

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de cartas |
| Historia | Como colaborador de cartas, quiero seleccionar estrategias del catálogo y relacionar cada una con los objetivos que evalúa, y opcionalmente con temáticas, para declarar cómo se evaluarán los propósitos de la carta sin digitar RAP. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EVA-02, RN-EVA-03, RN-EVA-04 |
| Decisiones | D-040 |
| Depende de | HU-EVA-02, HU-CAR-03, HU-CAR-05 |

**Precondiciones:** revisión de trabajo en borrador con objetivos registrados.

**Flujo principal:** 1. En el apartado 8 selecciona una estrategia del catálogo. 2. La relaciona con uno o varios objetivos (esenciales o complementarios) de la misma revisión. 3. Opcionalmente la relaciona con temáticas. 4. No hay relación directa estrategia → RAP: los RAP se recuperan por las relaciones curriculares (D-040).

**Excepciones:** E1 estrategia sin objetivo: error bloqueante (HU-EVA-04). E2 estrategia retirada del catálogo en una revisión de trabajo: QN-EVA-2.

**Criterios de aceptación**

- **CA-EVA-03.1** · Dado EST-01 *(ficticio)* seleccionada en una revisión de 10106, cuando se relaciona con O1 y O2, entonces se guardan ambas relaciones y se recuperan por estrategia y por objetivo.
- **CA-EVA-03.2** · (negativo) Dado una llamada al servicio con una estrategia que no existe en el catálogo o con texto libre como estrategia, cuando se guarda, entonces se rechaza.
- **CA-EVA-03.3** · Dado EST-02 relacionada con O1 sin ninguna temática, cuando se valida, entonces no aparece ningún resultado sobre temáticas (relación opcional); si se relaciona con la temática «Planeación» *(ficticio)*, la relación se guarda.
- **CA-EVA-03.4** · (negativo) Dado el formulario y el servicio del apartado 8, cuando se inspeccionan, entonces no existe ningún campo para relacionar directamente una estrategia con un RAP, y un parámetro de RAP enviado al servicio se rechaza (D-040).
- **CA-EVA-03.5** · (negativo) Dado un objetivo de otra revisión, cuando se intenta relacionarlo con una estrategia de esta revisión, entonces el servicio lo rechaza (RN-CAR-30).
- **CA-EVA-03.6** · (negativo de permisos) Dado el responsable académico de la unidad 101, cuando intenta relacionar estrategias en la carta de la asignatura común 10401 *(ficticio)*, entonces el servidor lo deniega; el colaborador de cartas asignado por la unidad 104 puede hacerlo.

**Pruebas:** PHPUnit `local_syllabus\carta\evaluacion_test` · Behat `@local_syllabus @eva`

---

### HU-EVA-04 · Validar la cobertura de objetivos y valorar la pertinencia antes de aprobar

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero que Syllabus impida aprobar una carta con objetivos sin estrategia y me presente las estrategias para valorar su pertinencia, para que la cobertura estructural no sustituya mi juicio académico. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-CAR-24, RN-EVA-03, RN-EVA-06, RN-APR-21 |
| Decisiones | D-025 |
| Depende de | HU-EVA-03, HU-CAR-07, HU-CAR-10 |

**Precondiciones:** revisión con evaluación registrada.

**Flujo principal:** 1. Al validar, remitir o aprobar, Syllabus comprueba que cada objetivo (esencial o complementario) tenga al menos una estrategia y que cada estrategia tenga al menos un objetivo. 2. En el formulario de aprobación muestra las estrategias con sus objetivos para que el responsable académico valore su pertinencia. 3. La aprobación sigue siendo una decisión explícita.

**Excepciones:** E1 objetivo sin estrategia o estrategia sin objetivo: se guarda en borrador, no se remite ni se aprueba (CA-06 de contratos).

**Criterios de aceptación**

- **CA-EVA-04.1** · Dado una revisión de 10106 *(ficticio)* donde O2 (complementario) no tiene estrategia, cuando se valida, entonces aparece un error bloqueante que identifica O2; el borrador se guarda y el servidor rechaza remitir y aprobar.
- **CA-EVA-04.2** · Dado una revisión con EST-03 *(ficticio)* seleccionada sin objetivos, cuando se valida, entonces aparece un error bloqueante que identifica EST-03.
- **CA-EVA-04.3** · Dado una revisión con todos los objetivos cubiertos, cuando la validación termina sin bloqueantes, entonces el estado no cambia: la revisión solo queda vigente mediante la aprobación explícita del responsable académico (HU-CAR-10).
- **CA-EVA-04.4** · Dado una revisión pendiente, cuando el responsable académico abre el formulario de aprobación, entonces se listan las estrategias seleccionadas con sus objetivos y temáticas relacionados.
- **CA-EVA-04.5** · (negativo) Dado estrategias sin porcentajes, cuando se valida, entonces no aparece ninguna comprobación de suma de porcentajes (RN-CAR-25).
- **CA-EVA-04.6** · (negativo de permisos) Dado un colaborador de cartas, cuando intenta aprobar una revisión con cobertura completa, entonces el servidor lo deniega.

**Pruebas:** PHPUnit `local_syllabus\carta\validator_test` · Behat `@local_syllabus @eva @apr`

---

### HU-EVA-05 · Mostrar la cobertura estrategia → RAP derivada en la vista consolidada

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero ver qué RAP quedan cubiertos por las estrategias a través de los objetivos, para evidenciar la evaluación de los resultados de aprendizaje sin digitar relaciones adicionales. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-EVA-04, RN-CAR-50, RN-CAR-15, RN-CAR-56, RN-PLA-22 |
| Decisiones | D-040, D-012 |
| Depende de | HU-EVA-03, HU-CAR-04, HU-CAR-15, HU-PLA (contribución receptora de asignaturas comunes, vacío V-04) |

**Precondiciones:** revisión con estrategias relacionadas con objetivos y objetivos relacionados con RAP.

**Flujo principal:** 1. En la vista consolidada (apartado 12) Syllabus calcula, para cada estrategia, los RAP alcanzados por la cadena estrategia → objetivo → RAP. 2. Muestra por RAP las estrategias que lo cubren y los RAP seleccionados sin estrategia. 3. El cálculo es de solo lectura y no crea registros. 4. Para una asignatura común, la cadena usa la contribución a RAP registrada en el plan receptor desde el que se consulta (V-04, bloque PLA).

**Excepciones:** E1 asignatura común consultada desde el departamento: no hay RAP de programa; la cobertura se muestra solo hasta objetivos.

**Criterios de aceptación**

- **CA-EVA-05.1** · Dado EST-01 → O1, EST-02 → O2, O1 → RAP-2 y O2 → RAP-2, RAP-3 *(ficticio)*, cuando se abre la vista consolidada, entonces RAP-2 aparece cubierto por EST-01 y EST-02, y RAP-3 por EST-02.
- **CA-EVA-05.2** · Dado RAP-3 seleccionado sin objetivo relacionado con alguna estrategia, cuando se abre la vista consolidada, entonces RAP-3 aparece como «sin estrategia de evaluación derivada».
- **CA-EVA-05.3** · Dado la vista consolidada, cuando se calcula la cobertura, entonces no se crea ni modifica ningún registro (prueba de conteo de tablas antes y después) y el cambio de una relación objetivo → RAP se refleja en la siguiente consulta sin acción adicional.
- **CA-EVA-05.4** · Dado la carta de 10401 *(ficticio)* consultada desde el plan de Administración de Empresas con contribución receptora O1 → RAP-2, cuando se abre la vista consolidada, entonces RAP-2 aparece cubierto por las estrategias de O1; consultada desde el departamento 104, no aparece cobertura de RAP de programa.
- **CA-EVA-05.5** · Dado una revisión aprobada, cuando se construye el paquete académico, entonces el bloque Evaluación incluye la cobertura estrategia → RAP derivada calculada sobre las relaciones fijadas en esa revisión y en la contribución del contexto de la solicitud.
- **CA-EVA-05.6** · (negativo de permisos) Dado un usuario sin lectura sobre la carta, cuando solicita la cobertura derivada por servicio, entonces se deniega.
- **CA-EVA-05.7** · (D-042) Dada una carta de un programa de formación no formal, cuando se construye la vista consolidada, entonces la cobertura estrategia → RAP muestra «no aplica» y no genera advertencias.

**Pruebas:** PHPUnit `local_syllabus\carta\cobertura_rap_test` · Behat `@local_syllabus @eva`

---

### HU-EVA-06 · Fijar la evaluación en la revisión aprobada y llevarla al paquete académico

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero que el horizonte, las estrategias y sus relaciones queden fijados en la revisión aprobada y se transfieran al paquete académico, para que CREA reciba exactamente lo aprobado. |
| Prioridad | Debe |
| Tipo | Integración |
| RN | RN-EVA-09, RN-CAR-38, RN-CAR-48 |
| Decisiones | D-004, D-014 |
| Depende de | HU-CAR-10, HU-CAR-17, HU-SOL (paquete académico) |

**Precondiciones:** revisión aprobada con evaluación.

**Flujo principal:** 1. Al aprobar, horizonte, estrategias (con clave y procedencia) y relaciones quedan en la revisión inmutable. 2. Al construir el paquete académico de una solicitud, el bloque Evaluación (contratos §05) referencia esos elementos: horizonte y estrategias con objetivos y temáticas asociados, sin ponderaciones.

**Excepciones:** E1 cambio posterior de la evaluación: requiere nueva revisión (HU-CAR-12); el paquete ya fijado no cambia.

**Criterios de aceptación**

- **CA-EVA-06.1** · Dado `10106B r2` *(ficticio)* aprobada con EST-01 → O1, cuando se intenta añadir o quitar una estrategia o una relación sobre esa revisión, entonces el servidor lo rechaza.
- **CA-EVA-06.2** · Dado una solicitud sobre `10106B r2`, cuando se construye el paquete académico, entonces el bloque Evaluación contiene el horizonte, cada estrategia con clave, nombre y procedencia, y sus objetivos y temáticas asociados, y no contiene ponderaciones ni porcentajes.
- **CA-EVA-06.3** · Dado el paquete fijado sobre `10106B r2`, cuando se aprueba `10106C r1` con otra evaluación, entonces el paquete sigue mostrando la evaluación de `10106B r2`.
- **CA-EVA-06.4** · Dado Virtualización consumiendo la API pública de Syllabus, cuando consulta la evaluación de una revisión aprobada, entonces obtiene los mismos datos del bloque Evaluación sin acceder a tablas de Syllabus (D-004; contrato en fase 3).
- **CA-EVA-06.5** · (negativo de permisos) Dado un diseñador instruccional sin proyecto asignado sobre 10106 *(ficticio)*, cuando consulta la evaluación del paquete por servicio, entonces se deniega (D-035).

**Pruebas:** PHPUnit `local_syllabus\paquete\evaluacion_block_test`, `local_syllabus\external\get_evaluacion_test` · Behat `@local_syllabus @eva @sol`

---

### HU-EVA-07 · Delimitar la evaluación operativa como competencia de Virtualización

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico |
| Historia | Como administrador técnico, quiero que Syllabus no implemente actividades evaluativas, tributación, ponderaciones ni el modelo 80/20, para que esa concreción ocurra solo en Virtualización con el profesor. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-EVA-10 (fuera de alcance de Syllabus, P-07), RN-CAR-25 |
| Decisiones | D-003, D-004 |
| Depende de | HU-EVA-06; contrato con Virtualización (fase 3) |

**Precondiciones:** ninguna.

**Flujo principal:** RN-EVA-10 pertenece a Virtualización (P-07). Syllabus solo entrega los referentes de evaluación en el paquete académico (HU-EVA-06). La concreción de actividades con el profesor, su tributación a objetivos y el requisito del modelo 80/20 se implementan en Virtualización y no forman parte de los incrementos de Syllabus.

**Excepciones:** ninguna.

**Criterios de aceptación**

- **CA-EVA-07.1** · (revisión explícita) Dado el modelo de datos (`db/install.xml`), los formularios, los servicios externos y las plantillas de Syllabus, cuando se revisan en la Puerta 3 y en cada PR del bloque, entonces no existen tablas, campos, servicios ni pantallas para actividades evaluativas, evidencias, instrumentos, libro de calificaciones, ponderaciones, porcentajes, matriz de tributación ni modelo 80/20.
- **CA-EVA-07.2** · (negativo) Dado el servicio de la evaluación de la carta, cuando recibe parámetros de actividad, porcentaje o ponderación, entonces los rechaza como parámetros no válidos.
- **CA-EVA-07.3** · (revisión explícita) Dado el contrato con Virtualización (fase 3), cuando se revisa, entonces RN-EVA-10 figura como responsabilidad de Virtualización y Syllabus solo expone la evaluación de la revisión fijada en el paquete.

**Pruebas:** PHPUnit `local_syllabus\external\evaluacion_params_test` · revisión explícita en la Puerta 3 y en `control-calidad`

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

- **QN-EVA-1 · Disponibilidad de estrategias antes de la verificación.** Actor: gestor curricular; administrador técnico. Pregunta: ¿una estrategia cargada por el administrador técnico se puede seleccionar en cartas antes de que el gestor curricular verifique su respaldo institucional (D-023)? Propuesta: no; solo las estrategias verificadas aparecen en el selector. RN: RN-EVA-02, RN-CAR-08; D-023. Criterio de cierre: ampliación de D-023 (aplica también a RAI y tipologías, coordinar con HU-PRO).
- **QN-EVA-2 · Estrategia retirada en una revisión de trabajo.** Actor: responsable académico. Pregunta: si una revisión de trabajo (incluida la copiada de la vigente al abrir una nueva revisión) usa una estrategia que se retiró del catálogo, ¿qué ocurre? Propuesta: error bloqueante para remitir y aprobar, con guardado de borrador permitido; las revisiones aprobadas la conservan. RN: RN-EVA-02, RN-CAR-30, RN-CAR-44. Criterio de cierre: decisión registrada.

## Alertas normativas

> ALERTA NORMATIVA: **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019**, condiciones de calidad sobre resultados de aprendizaje y su evaluación, texto **por verificar**. Estado: la alerta del catálogo sobre RN-EVA-04 (con RN-CAR-24) queda **atendida en el diseño** por D-040: la estrategia se relaciona solo con objetivos y la vista consolidada y el paquete académico muestran la cobertura estrategia → RAP derivada (CA-EVA-05.1 a CA-EVA-05.5), sin digitación adicional. **Decisión requerida:** antes de la Puerta 3, verificar el texto vigente del decreto (y, si aplica, las resoluciones del MEN sobre resultados de aprendizaje) y confirmar que la trazabilidad derivada basta para registro calificado y autoevaluación; si no basta, reabrir D-040.

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-EVA-01 | vigente | HU-EVA-01 | CA-EVA-01.1, CA-EVA-01.2, CA-EVA-01.3 |
| RN-EVA-02 | vigente | HU-EVA-02, HU-EVA-03 | CA-EVA-02.1, CA-EVA-02.2, CA-EVA-02.3, CA-EVA-02.5, CA-EVA-03.2 |
| RN-EVA-03 | vigente | HU-EVA-03, HU-EVA-04 | CA-EVA-03.1, CA-EVA-04.2 |
| RN-EVA-04 | vigente | HU-EVA-03, HU-EVA-05 | CA-EVA-03.3, CA-EVA-03.4, CA-EVA-05.1, CA-EVA-05.4 |
| RN-EVA-05 | fusionada con RN-CAR-24 | → RN-CAR-24 (HU-EVA-04, HU-CAR-07) | → RN canónica: CA-EVA-04.1, CA-CAR-07.1 |
| RN-EVA-06 | vigente | HU-EVA-04 | CA-EVA-04.3, CA-EVA-04.4 |
| RN-EVA-07 | fusionada con RN-CAR-25 | → RN-CAR-25 (HU-EVA-07, HU-CAR-07) | → RN canónica: CA-EVA-07.1, CA-CAR-07.4 |
| RN-EVA-08 | fusionada con RN-CAR-25 | → RN-CAR-25 (HU-EVA-07, HU-EVA-04) | → RN canónica: CA-EVA-04.5, CA-EVA-07.1 |
| RN-EVA-09 | vigente | HU-EVA-06 | CA-EVA-06.1, CA-EVA-06.2, CA-EVA-06.3 |
| RN-EVA-10 | vigente (fuera de alcance de Syllabus: pertenece a Virtualización, P-07) | HU-EVA-07 | CA-EVA-07.1, CA-EVA-07.3 (revisión explícita), CA-EVA-07.2 |
| RN-CAR-23 (fusionada, canónicas en este bloque) | fusionada con RN-EVA-01, RN-EVA-03 y RN-EVA-04 | → RN canónica (HU-EVA-01, HU-EVA-03) | → RN canónica |
