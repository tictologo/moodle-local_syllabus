# Historias · HU-INS · Insumos académicos

Alcance: entregas de insumos (integrales o parciales) ligadas a una revisión exacta de la carta descriptiva, editor temático de tres secciones, recursos, estados de las temáticas finales, remisión, rúbrica de suficiencia, revisor disciplinar, nueva entrega y efectos de los cambios de carta (D-013, D-014). Fuente de RN: `../catalogo-rn/ins.md`.

| HU | Título | Actor | Prioridad |
| --- | --- | --- | --- |
| HU-INS-01 | Iniciar una entrega integral o parcial sobre la revisión vigente | Responsable académico | Debe |
| HU-INS-02 | Consultar la carta completa aplicable sin editarla | Colaborador de insumos | Debe |
| HU-INS-03 | Escribir el desarrollo temático y el contexto y aplicación de una temática final | Colaborador de insumos | Debe |
| HU-INS-04 | Registrar recursos complementarios y fuentes usadas por temática | Colaborador de insumos | Debe |
| HU-INS-05 | Almacenar y descargar archivos de insumos de forma protegida | Colaborador de insumos | Debe |
| HU-INS-06 | Controlar el estado de las temáticas y el avance de la entrega | Colaborador de insumos | Debe |
| HU-INS-07 | Remitir la entrega a revisión | Colaborador de insumos | Debe |
| HU-INS-08 | Valorar la entrega con la rúbrica de suficiencia y aprobarla | Responsable académico | Debe |
| HU-INS-09 | Devolver la entrega con observaciones y causa principal | Responsable académico | Debe |
| HU-INS-10 | Leer y comentar una entrega como revisor disciplinar | Revisor disciplinar | Debe |
| HU-INS-11 | Crear una nueva entrega para modificar una entrega aprobada | Responsable académico | Debe |
| HU-INS-12 | Conservar la entrega ante una nueva revisión de la carta | Responsable académico | Debe |
| HU-INS-13 | Migrar desarrollos temáticos entre versiones curriculares (asistente) | Responsable académico | Debe |
| HU-INS-14 | Evaluar el permiso efectivo en toda operación de insumos | Administrador técnico | Debe |
| HU-INS-15 | Exponer la entrega aprobada al paquete académico y emitir eventos | Administrador técnico | Debe |

Datos de ejemplo usados en todo el archivo *(ficticio)*: departamento de Ciencias Básicas (unidad 104), asignatura común Matemáticas básicas 10401, versión curricular 10401A r1 vigente con seis temáticas finales (1.1 Conjuntos numéricos, 1.2 Operaciones con reales, 1.3 Ecuaciones lineales, 2.1 Funciones lineales, 2.2 Funciones cuadráticas, 2.3 Sistemas de ecuaciones), incorporada por referencia en el plan de Administración de Empresas (unidad 101). Colaboradora de insumos Laura Gómez *(ficticio)* con asignación del 2027-02-01 al 2027-03-15.

---

### HU-INS-01 · Iniciar una entrega integral o parcial sobre la revisión vigente

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero iniciar una entrega integral o parcial ligada a la revisión vigente de la carta, para que los insumos correspondan exactamente al contenido curricular aprobado. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-01, RN-INS-02, RN-INS-03, RN-INS-04, RN-INS-49 |
| Decisiones | D-001, D-012, D-014, D-024 |
| Depende de | HU-CAR (revisión vigente de la carta), HU-EQU (asignación de colaborador de insumos) |

**Precondiciones:** la asignatura tiene una revisión vigente de carta; el actor tiene asignación vigente de responsable académico de la unidad propietaria (para una asignatura común, el departamento, D-001). *Supuesto QN-INS-7*: la entrega la inicia el responsable académico.

**Flujo principal:** 1. El responsable abre Insumos académicos de 10401. 2. Syllabus propone la revisión vigente 10401A r1 como única opción. 3. El responsable elige alcance integral o parcial; en parcial selecciona las temáticas finales que comprende (*supuesto QN-INS-1*). 4. Syllabus crea la entrega en borrador, ligada a 10401A r1 y al alcance, y recupera el árbol temático de esa revisión. 5. Todas las temáticas finales del alcance quedan en estado pendiente.

**Excepciones:** E1 La asignatura no tiene revisión vigente: no se crea la entrega. E2 Ya existe una entrega en borrador o pendiente para el mismo alcance y revisión: se informa y no se duplica (*supuesto QN-INS-7*). E3 Alcance parcial sin temáticas seleccionadas: no se guarda.

**Criterios de aceptación**

- **CA-INS-01.1** · Dado que 10401A r1 es la revisión vigente *(ficticio)*, cuando el responsable académico del departamento de Ciencias Básicas inicia una entrega integral, entonces la entrega queda en borrador, registra el identificador exacto de la revisión 10401A r1 y alcance «integral», y su árbol contiene las seis temáticas finales de esa revisión en estado pendiente.
- **CA-INS-01.2** · Dado que 10401 tiene 10401A r1 histórica y 10401B r1 vigente, cuando se intenta crear una entrega ligada a 10401A r1 (por interfaz o servicio web), entonces el servidor la rechaza con el mensaje «Las entregas nuevas solo se inician sobre la revisión vigente» y no crea registro (D-014).
- **CA-INS-01.3** · Dado que la asignatura no tiene revisión vigente (solo una revisión de trabajo en borrador), cuando el responsable intenta iniciar una entrega, entonces la acción no está disponible y el servidor rechaza la llamada directa.
- **CA-INS-01.4** · Dado un alcance parcial con las temáticas 1.1, 1.2 y 1.3, cuando se crea la entrega, entonces la entrega registra exactamente esas tres temáticas como alcance, se identifica como «parcial» en todas las vistas y nunca se presenta como completa.
- **CA-INS-01.5** · Dada la entrega creada, cuando se consulta su estructura temática, entonces no existe ninguna acción para crear, renombrar, mover o eliminar temáticas, y la llamada directa a esas operaciones sobre la entrega es rechazada; la interfaz remite a «nueva revisión de la carta» (D-024).
- **CA-INS-01.6** · (negativo de permisos) Dado el responsable académico de Administración de Empresas (programa receptor de 10401), cuando intenta iniciar una entrega de 10401, entonces el servidor la rechaza por no ser la unidad propietaria (D-001, D-012) y no se crea registro.
- **CA-INS-01.7** · (negativo de permisos) Dado un colaborador de insumos o un supervisor académico de la unidad 104, cuando intenta iniciar una entrega, entonces el servidor la rechaza (*supuesto QN-INS-7*).

**Pruebas:** PHPUnit `local_syllabus\insumos\delivery_manager` · Behat `@local_syllabus @ins`

---

### HU-INS-02 · Consultar la carta completa aplicable sin editarla

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de insumos |
| Historia | Como colaborador de insumos, quiero leer la carta completa de la revisión a la que se liga mi entrega, con sus referentes y fuentes, para escribir insumos coherentes con ella. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-06, RN-INS-03 |
| Decisiones | D-014, D-036 |
| Depende de | HU-INS-01, HU-EQU (asignación de colaborador de insumos) |

**Precondiciones:** asignación de colaborador de insumos activa sobre la asignatura y la entrega.

**Flujo principal:** 1. El colaborador abre la entrega. 2. Syllabus muestra en lectura los 12 apartados de la revisión exacta ligada, los RAI/RAP autorizados y la bibliografía. 3. El colaborador navega del editor temático a la temática correspondiente de la carta.

**Excepciones:** E1 Asignación vencida o retirada: acceso denegado; los aportes subsisten. E2 La entrega está ligada a una revisión que ya no es vigente (HU-INS-12): se muestra esa revisión exacta con aviso «revisión no vigente».

**Criterios de aceptación**

- **CA-INS-02.1** · Dada Laura Gómez *(ficticio)* con asignación activa sobre la entrega de 10401A r1, cuando abre la carta, entonces ve los 12 apartados de 10401A r1 en solo lectura, incluidos RAI/RAP autorizados y bibliografía, sin controles de edición.
- **CA-INS-02.2** · (negativo de permisos) Dada la misma colaboradora, cuando invoca directamente el servicio de guardado de un apartado de la carta, entonces el servidor rechaza la operación y la revisión no cambia.
- **CA-INS-02.3** · (negativo de ámbito) Dada la misma colaboradora, cuando intenta abrir por enlace directo la carta o los insumos de otra asignatura de la unidad 104, o la vista de Seguimiento, entonces el acceso es denegado (CA-09).
- **CA-INS-02.4** · (frontera de fecha) Dada la asignación con fecha final 2027-03-15, cuando la colaboradora consulta la carta el 2027-03-15 a las 23:59:59 America/Bogota, entonces accede; cuando lo intenta el 2027-03-16 a las 00:00:00 America/Bogota, entonces el acceso es denegado.
- **CA-INS-02.5** · (frontera de fecha) Dada una asignación programada que inicia el 2027-02-01, cuando la colaboradora intenta acceder el 2027-01-31 a las 23:59:59 America/Bogota, entonces es denegado; el 2027-02-01 a las 00:00:00, accede.

**Pruebas:** PHPUnit `local_syllabus\access\effective_permission` · Behat `@local_syllabus @ins`

---

### HU-INS-03 · Escribir el desarrollo temático y el contexto y aplicación de una temática final

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de insumos |
| Historia | Como colaborador de insumos, quiero escribir cada temática final en un editor de tres secciones y guardar avances parciales, para elaborar el contenido académico sin perder trabajo. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-05, RN-INS-07, RN-INS-09, RN-INS-11, RN-INS-12, RN-INS-13, RN-INS-14, RN-INS-15, RN-INS-16, RN-INS-17, RN-INS-18, RN-INS-19, RN-INS-20, RN-INS-50 |
| Decisiones | —, D-060 |
| Depende de | HU-INS-01, HU-INS-02 |

**Precondiciones:** entrega en borrador; asignación activa; temática final dentro del alcance.

**Flujo principal:** 1. El colaborador elige una temática final. 2. Syllabus abre el editor con tres secciones: desarrollo temático (pregunta orientadora y desarrollo disciplinar, obligatorios), contexto y aplicación (contextualización recomendada; ejemplificación y aplicación) y recursos (HU-INS-04). 3. Escribe con el editor enriquecido de Moodle. 4. Guarda un avance parcial y continúa después.

**Excepciones:** E1 Ni ejemplificación ni aplicación: debe registrar una justificación académica de la ausencia para poder marcar desarrollada (*supuesto QN-INS-8*). E2 Edición concurrente: se rechaza el guardado obsoleto. E3 Temática fuera del alcance parcial: visible como contexto en lectura, no editable.

**Criterios de aceptación**

- **CA-INS-03.1** · Dada la temática 1.3 Ecuaciones lineales *(ficticio)*, cuando el colaborador abre el editor, entonces ve las tres secciones (desarrollo temático, contexto y aplicación, recursos) y, en la primera, la pregunta orientadora antes del desarrollo disciplinar, ambas marcadas como obligatorias; la contextualización aparece marcada como recomendada.
- **CA-INS-03.2** · Dado un desarrollo disciplinar escrito a medias y sin pregunta orientadora, cuando el colaborador guarda, entonces el avance se guarda sin error, la temática pasa a «en desarrollo» y, al volver a abrirla, el texto guardado se recupera íntegro.
- **CA-INS-03.3** · Dada una temática guardada, cuando se inspecciona el almacenamiento, entonces pregunta orientadora, desarrollo disciplinar, contextualización, ejemplificación, aplicación y justificación de ausencia se guardan como campos separados (con su formato de texto de Moodle), no como un único bloque.
- **CA-INS-03.4** · Dado un desarrollo disciplinar de 40 palabras, cuando se comprueban los mínimos de escritura, entonces no se emite error ni advertencia por extensión (RN-INS-19).
- **CA-INS-03.5** · Dados los campos de texto del editor, cuando se renderizan, entonces usan el editor enriquecido configurado en Moodle (revisión explícita y Behat sobre el editor por defecto).
- **CA-INS-03.6** · Dada la sección de aplicación, cuando se muestra a cualquier lector, entonces lleva la indicación «Propuesta orientadora para la mediación; no es una secuencia instruccional obligatoria» (RN-INS-20; revisión explícita del texto en `lang/es` y `lang/en`).
- **CA-INS-03.7** · (concurrencia) Dados dos usuarios con la temática 1.3 abierta sobre la misma versión del registro, cuando el segundo guarda después del primero, entonces el servidor rechaza el segundo guardado por versión obsoleta, conserva el del primero e informa al segundo.
- **CA-INS-03.8** · (negativo de estado) Dada la entrega en estado pendiente o aprobada, cuando el colaborador intenta guardar cambios en cualquier campo, entonces el servidor rechaza la operación y el contenido no cambia.
- **CA-INS-03.9** · (negativo de ámbito) Dada una entrega parcial con alcance 1.1–1.3, cuando el colaborador intenta guardar en la temática 2.1, entonces el servidor lo rechaza; 2.1 solo se muestra como contexto en lectura.
- **CA-INS-03.10** · Dada una asignatura sin colaborador de insumos con asignación vigente, cuando el responsable académico de la unidad propietaria abre la entrega en borrador, entonces puede escribir y guardar el desarrollo temático, recursos y fuentes y remitirla (RN-INS-50).
- **CA-INS-03.11** · (negativo de estado) Dada una asignatura con colaborador de insumos de asignación vigente, cuando el responsable académico intenta editar el desarrollo temático, entonces se deniega; sí puede comentar, aprobar o devolver (RN-INS-50).
- **CA-INS-03.12** · Dado que el responsable académico escribió y remitió la entrega sin colaborador, cuando la aprueba, entonces se exige la confirmación explícita y la decisión queda marcada como autoaprobación visible (RN-INS-50, RN-APR-03).

**Pruebas:** PHPUnit `local_syllabus\insumos\topic_development` · Behat `@local_syllabus @ins`

---

### HU-INS-04 · Registrar recursos complementarios y fuentes usadas por temática

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de insumos |
| Historia | Como colaborador de insumos, quiero registrar recursos y fuentes usadas asociados a temáticas, con su procedencia y condición de uso, para que la mediación reciba materiales trazables y utilizables. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-21, RN-INS-22, RN-INS-23, RN-INS-24, RN-INS-25, RN-INS-26, RN-INS-27, RN-INS-28, RN-INS-29, RN-INS-41, RN-INS-42 |
| Decisiones | D-029 |
| Depende de | HU-INS-03, HU-INS-05 |

**Precondiciones:** entrega en borrador; asignación activa.

**Flujo principal:** 1. En la sección de recursos, el colaborador crea un recurso con nombre, tipo, archivo o enlace, autoría o procedencia, condición de uso, intención pedagógica y, opcionalmente, orientaciones de uso. 2. Lo asocia a una o varias temáticas del alcance. 3. Declara por temática las fuentes efectivamente usadas y, si una fuente prevista en la carta no es pertinente, la señala.

**Excepciones:** E1 Recurso sin temática asociada: no se guarda. E2 Recurso «pendiente de verificar»: se guarda con marca visible. E3 Enlace mal formado: no se guarda.

**Criterios de aceptación**

- **CA-INS-04.1** · Dado un recurso sin nombre, tipo, archivo o enlace, autoría o procedencia, condición de uso o intención pedagógica, cuando el colaborador guarda, entonces el servidor rechaza el guardado e identifica cada campo faltante; las orientaciones de uso son opcionales.
- **CA-INS-04.2** · Dado un recurso sin ninguna temática asociada, cuando se guarda, entonces se rechaza; no existe en la interfaz ni en los servicios un repositorio de materiales sin asociación temática (RN-INS-21, RN-INS-22).
- **CA-INS-04.3** · Dado un PDF asociado a las temáticas 1.3 y 2.3, cuando se consultan ambas, entonces el recurso aparece en las dos y en el área de archivos existe un único registro de archivo para ese recurso (RN-INS-23).
- **CA-INS-04.4** · Dado el campo de condición de uso, cuando se despliega, entonces ofrece exactamente: propio, abierto, acceso institucional, uso autorizado, solo consulta y pendiente de verificar; junto al campo se muestra que la etiqueta no sustituye comprobar la licencia o autorización (revisión explícita del texto).
- **CA-INS-04.5** · Dado un recurso con condición «pendiente de verificar», cuando se lista en la temática, en la vista de revisión y en el avance, entonces aparece marcado como pendiente y se contabiliza en un contador de recursos pendientes de la entrega.
- **CA-INS-04.6** · Dada una entrega cuyas temáticas no tienen recursos, cuando se comprueban las condiciones de remisión, entonces la ausencia de recursos no bloquea (RN-INS-29), salvo que la configuración institucional marque un requisito específico, que se valida como condición estructural.
- **CA-INS-04.7** · Dado un recurso bibliográfico nuevo registrado en la entrega, cuando se consulta la bibliografía de la carta 10401A r1, entonces no cambia (RN-INS-27).
- **CA-INS-04.8** · Dada la temática 1.3, cuando el colaborador declara las fuentes efectivamente usadas y marca una fuente de la carta como «no pertinente» con motivo, entonces las fuentes usadas quedan registradas por temática y el señalamiento aparece en la vista de revisión del responsable académico, sin modificar la carta.
- **CA-INS-04.9** · (negativo de estado y permisos) Dada la entrega aprobada, o un colaborador con asignación vencida, cuando se intenta crear, editar, desasociar o eliminar un recurso, entonces el servidor rechaza la operación.

**Pruebas:** PHPUnit `local_syllabus\insumos\resource_manager` · Behat `@local_syllabus @ins`

---

### HU-INS-05 · Almacenar y descargar archivos de insumos de forma protegida

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de insumos |
| Historia | Como colaborador de insumos, quiero que los textos y archivos de la entrega se guarden con la base de datos y la File API de Moodle y se descarguen solo con permiso, para proteger los materiales y su autoría. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-INS-10, RN-INS-23, RN-INS-37 |
| Decisiones | D-002, D-035, D-036, D-038 |
| Depende de | HU-INS-03, HU-INS-14, HU-GEN (privacidad y auditoría) |

**Precondiciones:** recurso con archivo o imagen incrustada en un campo de texto.

**Flujo principal:** 1. El archivo se carga mediante el selector de archivos de Moodle a un área de archivos del componente `local_syllabus` ligada a la entrega. 2. La descarga pasa por la función de servicio de archivos del plugin, que evalúa el permiso efectivo antes de entregar el contenido.

**Excepciones:** E1 Usuario sin permiso o asignación vencida: denegado. E2 Archivo de una entrega aprobada: solo lectura.

**Criterios de aceptación**

- **CA-INS-05.1** · Dado un recurso con archivo, cuando se guarda, entonces el archivo se registra en un área de archivos del componente `local_syllabus` con el identificador de la entrega como `itemid` y no se escribe en ninguna ruta física del plugin (revisión de código y PHPUnit sobre `file_storage`).
- **CA-INS-05.2** · Dada una URL de descarga de un recurso de la entrega, cuando la solicita un usuario con permiso efectivo de lectura (colaborador con asignación activa, responsable académico de la unidad propietaria, supervisor académico de la unidad o Recepción CREA, D-002), entonces el archivo se descarga.
- **CA-INS-05.3** · (negativo de permisos) Dada la misma URL, cuando la solicita un usuario autenticado sin relación con la unidad 104, un diseñador instruccional sin el proyecto asignado (D-035) o un usuario no autenticado, entonces la descarga se deniega sin revelar el nombre ni el tamaño del archivo.
- **CA-INS-05.4** · (frontera de fecha) Dada la colaboradora con asignación hasta el 2027-03-15, cuando solicita la URL el 2027-03-16 a las 00:00:00 America/Bogota, entonces la descarga se deniega y el archivo sigue existiendo en la entrega.
- **CA-INS-05.5** · (negativo de estado) Dada una entrega aprobada, cuando cualquier usuario intenta reemplazar o borrar uno de sus archivos por interfaz o servicio, entonces el servidor lo rechaza y el `contenthash` del archivo no cambia.
- **CA-INS-05.6** · Dada una solicitud de borrado de datos de la colaboradora por la Privacy API, cuando se ejecuta, entonces los archivos y textos de entregas remitidas o aprobadas se conservan con su autoría (D-038) y la exportación de datos de la usuaria los incluye.

**Pruebas:** PHPUnit `local_syllabus\insumos\file_access`, `local_syllabus\privacy\provider` · Behat `@local_syllabus @ins @_file_upload`

---

### HU-INS-06 · Controlar el estado de las temáticas y el avance de la entrega

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de insumos |
| Historia | Como colaborador de insumos, quiero marcar cada temática como desarrollada cuando cumple los mínimos y ver el avance sobre el alcance real, para saber cuánto falta sin confundir elaboración con calidad. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-30, RN-INS-31, RN-INS-32, RN-INS-33, RN-INS-43, RN-INS-49 |
| Decisiones | — |
| Depende de | HU-INS-03 |

**Precondiciones:** entrega en borrador.

**Flujo principal:** 1. Una temática nace pendiente. 2. Al primer guardado con contenido pasa a en desarrollo. 3. El colaborador la marca desarrollada; el servidor comprueba los mínimos. 4. La vista de avance muestra «n de m temáticas desarrolladas» sobre el alcance y, por separado, el estado de aprobación y el resultado de suficiencia.

**Excepciones:** E1 Mínimos incumplidos: no se marca desarrollada y se listan los faltantes. E2 Edición de una temática desarrollada: vuelve a en desarrollo.

**Criterios de aceptación**

- **CA-INS-06.1** · Dada una temática recién incorporada a la entrega, cuando se consulta, entonces está «pendiente»; cuando se guarda por primera vez con algún contenido, entonces pasa a «en desarrollo». No existen otros estados de temática.
- **CA-INS-06.2** · Dada una temática sin pregunta orientadora, o sin desarrollo disciplinar, o sin ejemplificación ni aplicación y sin justificación de ausencia, cuando el colaborador la marca desarrollada, entonces el servidor la rechaza, lista los mínimos faltantes y la temática sigue «en desarrollo».
- **CA-INS-06.3** · Dada una temática con pregunta orientadora, desarrollo disciplinar y al menos una ejemplificación o aplicación (o justificación de ausencia), cuando se marca desarrollada, entonces queda «desarrollada».
- **CA-INS-06.4** · Dada una temática desarrollada, cuando se guarda un cambio en cualquiera de sus campos o recursos asociados, entonces vuelve a «en desarrollo» y debe marcarse de nuevo como desarrollada.
- **CA-INS-06.5** · Dada una entrega parcial con alcance 1.1–1.3 y dos temáticas desarrolladas, cuando se consulta el avance, entonces muestra «2 de 3 temáticas desarrolladas (67 %)», con denominador 3, y las temáticas fuera del alcance no cuentan ni en numerador ni en denominador.
- **CA-INS-06.6** · Dada una entrega al 100 % de elaboración aún en borrador, cuando se consulta el avance, entonces se muestran por separado elaboración (100 %), aprobación («sin aprobar») y suficiencia («sin valorar»), y en ningún lugar se rotula el porcentaje como calidad o suficiencia.
- **CA-INS-06.7** · (negativo de permisos) Dado un supervisor académico de la unidad 104, cuando intenta marcar una temática como desarrollada, entonces el servidor lo rechaza; el supervisor solo ve el avance.

**Pruebas:** PHPUnit `local_syllabus\insumos\topic_state` · Behat `@local_syllabus @ins`

---

### HU-INS-07 · Remitir la entrega a revisión

| Campo | Valor |
| --- | --- |
| Actor | Colaborador de insumos |
| Historia | Como colaborador de insumos, quiero remitir la entrega al responsable académico cuando todas las temáticas del alcance están desarrolladas, para que sea valorada. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-34, RN-APR-10 (absorbe RN-INS-36) |
| Decisiones | D-013, D-034 |
| Depende de | HU-INS-06, HU-APR (bandeja de aprobaciones y retiro, D-034) |

**Precondiciones:** entrega en borrador; asignación activa del colaborador o actor responsable académico de la unidad propietaria.

**Flujo principal:** 1. El colaborador pulsa «Remitir». 2. El servidor comprueba que todas las temáticas del alcance estén desarrolladas y las condiciones estructurales (campos obligatorios de recursos, requisito institucional de recursos si existe). 3. La entrega pasa a pendiente, se protege contra edición y aparece en la bandeja de Aprobaciones del responsable académico.

**Excepciones:** E1 Temáticas no desarrolladas: no se remite y se listan. E2 Retiro de una entrega pendiente por su autor o el responsable académico, con motivo: se gestiona en HU-APR (D-034). E3 La revisión ligada dejó de ser vigente por una nueva versión curricular: no se remite (*supuesto QN-INS-2*, ver HU-INS-12).

**Criterios de aceptación**

- **CA-INS-07.1** · Dada una entrega integral con 6 de 6 temáticas desarrolladas y condiciones estructurales cumplidas, cuando el colaborador la remite, entonces pasa a «pendiente», registra quién y cuándo (America/Bogota) remitió, y aparece en la bandeja de Aprobaciones del responsable académico de la unidad 104.
- **CA-INS-07.2** · (negativo de estado) Dada una entrega con 5 de 6 temáticas desarrolladas, cuando se intenta remitir por interfaz o servicio, entonces el servidor lo rechaza, lista la temática no desarrollada y la entrega sigue en borrador.
- **CA-INS-07.3** · (negativo de estado) Dada una entrega pendiente, cuando el colaborador o el responsable académico intenta editar un texto, recurso o archivo, entonces el servidor lo rechaza (RN-APR-10); solo el retiro de HU-APR la devuelve a borrador.
- **CA-INS-07.4** · (negativo de permisos) Dada la colaboradora con asignación vencida el 2027-03-15, cuando intenta remitir el 2027-03-16 a las 00:00:00 America/Bogota, entonces se rechaza; el 2027-03-15 a las 23:59:59, se admite si se cumplen las condiciones.
- **CA-INS-07.5** · (negativo de estado, *supuesto QN-INS-2*) Dada una entrega en borrador ligada a 10401A r1 cuando ya está vigente 10401B r1, cuando se intenta remitir, entonces el servidor lo rechaza e indica usar el asistente de migración (HU-INS-13).

**Pruebas:** PHPUnit `local_syllabus\insumos\delivery_workflow` · Behat `@local_syllabus @ins`

---

### HU-INS-08 · Valorar la entrega con la rúbrica de suficiencia y aprobarla

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico de la unidad propietaria, quiero valorar la entrega completa con la rúbrica de suficiencia y aprobarla explícitamente, para dejar constancia de que los insumos son académicamente suficientes. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-35, RN-INS-37, RN-INS-40, RN-INS-42, RN-INS-43, RN-INS-44, RN-INS-45, RN-INS-46 |
| Decisiones | D-001, D-015, D-017, D-025, D-027, D-029 |
| Depende de | HU-INS-07, HU-APR (decisión y concurrencia), HU-EQU (suplencia) |

**Precondiciones:** entrega pendiente; actor con autoridad vigente de responsable académico (o suplente, D-015) de la unidad propietaria.

**Flujo principal:** 1. El responsable abre la entrega desde Aprobaciones. 2. Valora los cinco criterios (cobertura y suficiencia disciplinar y rigor y pertinencia disciplinar, críticos; coherencia curricular; intencionalidad pedagógica; fundamentación y recursos) con Suficiente, Parcial o Insuficiente y observaciones. 3. Si hay recursos «pendiente de verificar», Syllabus muestra advertencia. 4. Con los cinco en Suficiente, pulsa «Aprobar» de forma explícita. 5. La entrega queda aprobada y de solo lectura.

**Excepciones:** E1 Algún criterio no Suficiente: «Aprobar» rechazado; procede devolver (HU-INS-09). E2 Unidad sin responsable académico: la aprobación queda en cola (D-017). E3 Aprobación concurrente: solo una prospera.

**Criterios de aceptación**

- **CA-INS-08.1** · Dada la rúbrica, cuando se despliega, entonces presenta exactamente los cinco criterios de RN-INS-44, con los dos primeros rotulados «crítico», cada uno con las opciones Suficiente, Parcial e Insuficiente, y sin ningún cálculo de promedio o puntaje total.
- **CA-INS-08.2** · Dados los cinco criterios en Suficiente, cuando el responsable académico pulsa «Aprobar», entonces la entrega pasa a «aprobada», registra quién, cuándo (America/Bogota), la revisión de carta ligada, el alcance y la rúbrica completa.
- **CA-INS-08.3** · (negativo de estado) Dados cuatro criterios en Suficiente y «intencionalidad pedagógica» en Parcial, cuando se pulsa «Aprobar» o se invoca el servicio, entonces el servidor lo rechaza (D-027).
- **CA-INS-08.4** · Dada una rúbrica con los cinco criterios en Suficiente pero sin pulsar «Aprobar», cuando se consulta el estado, entonces la entrega sigue «pendiente» (RN-INS-46: la rúbrica no sustituye la aprobación explícita).
- **CA-INS-08.5** · Dada una entrega con dos recursos «pendiente de verificar», cuando el responsable abre la decisión, entonces se muestra una advertencia que lista esos dos recursos y la aprobación no se bloquea por ello (D-029); *supuesto QN-INS-3*: la aprobación exige acusar la advertencia como revisada y registra lista, acuse, quién y cuándo (D-025).
- **CA-INS-08.6** · Dada una entrega aprobada, cuando cualquier usuario intenta editar textos, recursos, archivos o la rúbrica, entonces el servidor lo rechaza y todos los contenidos y archivos siguen disponibles en lectura (RN-INS-37).
- **CA-INS-08.7** · Dada una entrega aprobada, cuando se consulta su ficha o se expone al paquete académico, entonces se rotula «Aprobación académica de insumos; no sustituye la validación pedagógica y didáctica de CREA» (RN-INS-40; revisión explícita del texto).
- **CA-INS-08.8** · (negativo de permisos) Dado el responsable académico de Administración de Empresas (receptor), un supervisor académico, un revisor disciplinar, el gestor curricular o el administrador técnico, cuando intentan aprobar la entrega de 10401, entonces el servidor lo rechaza.
- **CA-INS-08.9** · (negativo de permisos, D-015) Dada una suplencia vigente del 2027-03-01 al 2027-03-10, cuando el responsable principal intenta aprobar el 2027-03-05, entonces se rechaza; cuando el suplente aprueba, la decisión queda registrada «en calidad de suplente».
- **CA-INS-08.10** · (concurrencia) Dadas dos solicitudes de aprobación simultáneas sobre la misma entrega pendiente, cuando se procesan, entonces solo una se registra y la otra recibe error de estado; existe una sola decisión.

**Pruebas:** PHPUnit `local_syllabus\insumos\sufficiency_rubric`, `local_syllabus\insumos\delivery_workflow` · Behat `@local_syllabus @ins`

---

### HU-INS-09 · Devolver la entrega con observaciones y causa principal

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero devolver una entrega insuficiente identificando ajustes, temáticas afectadas y la causa principal, para que el colaborador sepa qué corregir y la unidad mida las devoluciones por insuficiencia. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-45, RN-INS-43, RN-INS-35 |
| Decisiones | D-027 |
| Depende de | HU-INS-08, HU-APR (devolución con autor vencido, RN-APR-25), HU-GEN (notificaciones) |

**Precondiciones:** entrega pendiente; rúbrica con al menos un criterio Parcial o Insuficiente.

**Flujo principal:** 1. El responsable registra observaciones por criterio. 2. Si un criterio crítico no es Suficiente, señala las temáticas afectadas (*supuesto QN-INS-1* sobre la granularidad). 3. Pulsa «Devolver». 4. La entrega vuelve a borrador con la rúbrica y observaciones visibles al colaborador; se notifica.

**Excepciones:** E1 Autor con asignación vencida: la devolución exige ampliación o reasignación previa (HU-APR, RN-APR-25). E2 Criterio crítico no Suficiente sin temáticas afectadas: no se devuelve.

**Criterios de aceptación**

- **CA-INS-09.1** · Dado «rigor y pertinencia disciplinar» en Parcial, cuando el responsable intenta devolver sin señalar temáticas afectadas, entonces el servidor lo rechaza y exige al menos una temática del alcance (D-027).
- **CA-INS-09.2** · Dado «rigor y pertinencia disciplinar» en Parcial con la temática 2.2 señalada, cuando se devuelve, entonces la entrega pasa a «borrador», la devolución registra como causa principal «criterio crítico: rigor y pertinencia disciplinar» y la temática 2.2, y la colaboradora recibe notificación con observaciones (CA-10).
- **CA-INS-09.3** · Dado solo «coherencia curricular» en Insuficiente, cuando se devuelve con observaciones, entonces no se exigen temáticas afectadas y la causa principal registrada es ese criterio no crítico.
- **CA-INS-09.4** · Dada una devolución por criterio crítico, cuando se consulta el indicador de devoluciones por insuficiencia de la unidad 104, entonces la devolución se contabiliza bajo el criterio crítico correspondiente; una devolución solo por criterios no críticos se contabiliza por separado.
- **CA-INS-09.5** · Dada una entrega devuelta, cuando la colaboradora la abre, entonces ve la rúbrica, las observaciones y las temáticas afectadas resaltadas, y puede editar de nuevo; las temáticas desarrolladas no cambian de estado por la devolución.
- **CA-INS-09.6** · Dada una entrega con todos los criterios en Suficiente, cuando se intenta devolver sin observación, entonces el servidor exige una observación de motivo.
- **CA-INS-09.7** · (negativo de permisos) Dado un revisor disciplinar o un supervisor académico, cuando intenta devolver la entrega, entonces el servidor lo rechaza.

**Pruebas:** PHPUnit `local_syllabus\insumos\delivery_workflow`, `local_syllabus\insumos\return_indicators` · Behat `@local_syllabus @ins`

---

### HU-INS-10 · Leer y comentar una entrega como revisor disciplinar

| Campo | Valor |
| --- | --- |
| Actor | Revisor disciplinar |
| Historia | Como revisor disciplinar, quiero leer una entrega concreta y dejar comentarios durante mi asignación, para apoyar disciplinarmente la valoración del responsable académico sin decidir por él. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-46 |
| Decisiones | D-028, D-036 |
| Depende de | HU-INS-07, HU-EQU (asignación de revisor disciplinar sobre una entrega) |

**Precondiciones:** el responsable académico de la unidad propietaria creó una asignación temporal de revisor disciplinar sobre una entrega concreta.

**Flujo principal:** 1. El revisor abre la entrega asignada. 2. Lee temáticas, recursos y la revisión de carta ligada. 3. Escribe comentarios por temática o generales. 4. El responsable académico ve los comentarios al valorar.

**Excepciones:** E1 Asignación vencida: sin acceso; los comentarios subsisten. E2 Intento de editar, valorar la rúbrica o decidir: rechazado.

**Criterios de aceptación**

- **CA-INS-10.1** · Dado un revisor disciplinar con asignación activa sobre la entrega integral de 10401A r1 *(ficticio)*, cuando la abre, entonces ve temáticas, recursos, archivos y la carta ligada en solo lectura, y un control para comentar.
- **CA-INS-10.2** · Dado ese revisor, cuando registra un comentario en la temática 2.2, entonces el comentario queda con autor, fecha (America/Bogota) y temática, y es visible para el responsable académico en la vista de valoración (*supuesto QN-INS-9* sobre visibilidad para el colaborador).
- **CA-INS-10.3** · (negativo de permisos) Dado el revisor, cuando invoca guardar texto, recurso, archivo, valoración de rúbrica, aprobar, devolver o retirar, entonces el servidor rechaza cada operación (D-028).
- **CA-INS-10.4** · (negativo de ámbito) Dado el revisor, cuando intenta abrir otra entrega de la misma asignatura o de otra, entonces el acceso es denegado.
- **CA-INS-10.5** · (frontera de fecha) Dada la asignación de revisor con fecha final 2027-03-20, cuando comenta el 2027-03-20 a las 23:59:59 America/Bogota, entonces se admite; el 2027-03-21 a las 00:00:00, se deniega lectura y comentario, y sus comentarios previos se conservan.
- **CA-INS-10.6** · Dada una entrega con comentarios del revisor, cuando el responsable académico aprueba o devuelve, entonces la decisión se registra solo a nombre del responsable académico.

**Pruebas:** PHPUnit `local_syllabus\insumos\disciplinary_review` · Behat `@local_syllabus @ins`

---

### HU-INS-11 · Crear una nueva entrega para modificar una entrega aprobada

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero crear una nueva entrega a partir de una aprobada, para actualizar insumos sin alterar lo ya aprobado ni lo fijado en solicitudes. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-37, RN-INS-38, RN-INS-48 |
| Decisiones | D-014 |
| Depende de | HU-INS-08, HU-INS-13 |

**Precondiciones:** existe una entrega aprobada; la carta tiene revisión vigente.

**Flujo principal:** 1. El responsable elige «Nueva entrega» desde la aprobada. 2. Si la aprobada está ligada a la revisión vigente, Syllabus crea una entrega en borrador sobre esa misma revisión copiando contenidos y recursos. 3. Si está ligada a una versión curricular anterior, la creación pasa por el asistente de migración (HU-INS-13).

**Excepciones:** E1 Ya existe una entrega en borrador o pendiente derivada de la misma: no se crea otra (*supuesto QN-INS-7*).

**Criterios de aceptación**

- **CA-INS-11.1** · Dada la entrega aprobada E1 sobre 10401A r1 vigente, cuando el responsable crea una nueva entrega, entonces se crea E2 en borrador, ligada a 10401A r1, con referencia de procedencia a E1 y copia de textos, recursos y archivos; E1 sigue aprobada y sin cambios.
- **CA-INS-11.2** · Dada E2, cuando se consulta el estado de sus temáticas copiadas, entonces ninguna aparece aprobada: E2 no hereda la aprobación ni la rúbrica de E1 (RN-INS-48).
- **CA-INS-11.3** · Dada E2 editada, cuando se consulta E1 y una solicitud que fijó E1, entonces ambas siguen mostrando el contenido aprobado de E1 sin cambios.
- **CA-INS-11.4** · (negativo de estado) Dada una entrega en borrador o pendiente, cuando se intenta «Nueva entrega» desde ella, entonces el servidor lo rechaza: solo procede desde una aprobada.
- **CA-INS-11.5** · (negativo de permisos) Dado un colaborador de insumos o un responsable académico del programa receptor, cuando intenta crear la nueva entrega, entonces el servidor lo rechaza.

**Pruebas:** PHPUnit `local_syllabus\insumos\delivery_manager` · Behat `@local_syllabus @ins`

---

### HU-INS-12 · Conservar la entrega ante una nueva revisión de la carta

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero que una nueva versión curricular o una corrección formal de la carta no cambie automáticamente las entregas, para decidir con trazabilidad cómo continúa el trabajo de insumos. |
| Prioridad | Debe |
| Tipo | Funcional |
| RN | RN-INS-02, RN-INS-39, RN-INS-48 |
| Decisiones | D-013, D-014, D-024 |
| Depende de | HU-CAR (aprobación de revisión vigente), HU-INS-13, HU-GEN (notificaciones) |

**Precondiciones:** existe una entrega (en borrador, pendiente o aprobada) ligada a una revisión que deja de ser vigente.

**Flujo principal (nueva versión curricular):** 1. Se aprueba 10401B r1 y 10401A r1 pasa a histórica. 2. Las entregas ligadas a 10401A r1 conservan su contenido y su vínculo. 3. Syllabus avisa al responsable académico y a los colaboradores asignados y ofrece el asistente de migración.

**Flujo alterno (corrección formal):** 1. Se aprueba 10401A r2. 2. La entrega sigue ligada a 10401A r1. 3. El responsable académico confirma la correspondencia con r2; la confirmación queda registrada y la entrega pasa a ligarse a r2 (*supuesto QN-INS-4* sobre el momento exigido).

**Excepciones:** E1 Entrega pendiente al aprobarse una nueva versión curricular: no se puede aprobar (*supuesto QN-INS-2*).

**Criterios de aceptación**

- **CA-INS-12.1** · Dada la entrega en borrador E1 ligada a 10401A r1 con 4 temáticas desarrolladas, cuando se aprueba 10401B r1, entonces E1 conserva su vínculo a 10401A r1, sus textos, recursos, estados de temática y avance, sin ninguna modificación automática (D-013).
- **CA-INS-12.2** · Dado el mismo caso, cuando se aprueba 10401B r1, entonces el responsable académico y la colaboradora asignada reciben un aviso que identifica E1, la revisión anterior y la nueva, y ofrece el asistente de migración.
- **CA-INS-12.3** · (negativo de estado, *supuesto QN-INS-2*) Dada la entrega pendiente E1 ligada a 10401A r1 cuando ya rige 10401B r1, cuando el responsable intenta aprobarla, entonces el servidor lo rechaza; la entrega puede devolverse o retirarse y queda como origen para la migración.
- **CA-INS-12.4** · Dada una entrega aprobada ligada a 10401A r1, cuando se aprueba la corrección formal 10401A r2, entonces la entrega sigue aprobada (RN-INS-48) y vinculada a r1 hasta que el responsable académico confirme la correspondencia con r2.
- **CA-INS-12.5** · Dado ese caso, cuando el responsable académico confirma la correspondencia con r2, entonces se registran quién, cuándo (America/Bogota), revisión de origen y destino y, si lo escribe, una observación; la entrega pasa a referenciar r2 y el historial conserva el vínculo previo a r1.
- **CA-INS-12.6** · (negativo de permisos) Dada la colaboradora de insumos o un supervisor académico, cuando intenta confirmar la correspondencia, entonces el servidor lo rechaza.
- **CA-INS-12.7** · (negativo de estado) Dada una entrega ligada a 10401A r1 cuando rige 10401B r1 (cambio sustantivo), cuando se intenta «confirmar correspondencia» con 10401B r1, entonces el servidor lo rechaza: la confirmación solo procede entre revisiones de la misma versión curricular; el paso a otra versión curricular usa el asistente de migración.

**Pruebas:** PHPUnit `local_syllabus\insumos\revision_change_handler` · Behat `@local_syllabus @ins`

---

### HU-INS-13 · Migrar desarrollos temáticos entre versiones curriculares (asistente)

| Campo | Valor |
| --- | --- |
| Actor | Responsable académico |
| Historia | Como responsable académico, quiero un asistente que lleve a una nueva entrega sobre la versión curricular vigente los desarrollos de las temáticas que coinciden, marcando para revisión las nuevas o afectadas, para que el profesor no pierda su trabajo. |
| Prioridad | Debe |
| Tipo | Técnica |
| RN | RN-INS-39, RN-INS-47, RN-INS-48, RN-INS-03 |
| Decisiones | D-013, D-014 |
| Depende de | HU-INS-12, HU-CAR (claves lógicas estables de temáticas entre revisiones) |

**Precondiciones:** existe una entrega de origen (en cualquier estado) ligada a una versión curricular anterior; la carta tiene revisión vigente de otra versión curricular.

**Flujo principal:** 1. El responsable inicia el asistente desde la entrega de origen. 2. Syllabus compara el árbol temático de origen y el vigente por claves lógicas y muestra una vista previa: coincidentes, afectadas, nuevas y eliminadas (*supuesto QN-INS-5* sobre el criterio de coincidencia). 3. El responsable confirma. 4. Syllabus crea una nueva entrega en borrador sobre la revisión vigente, copia los desarrollos y recursos de las coincidentes y afectadas, deja las nuevas pendientes y conserva las eliminadas como históricas en la entrega de origen.

**Excepciones:** E1 Ninguna coincidencia: se crea la entrega vacía sobre la vigente. E2 Fallo a mitad de la copia: nada queda creado. E3 Ya existe una entrega migrada en curso desde el mismo origen: no se duplica.

**Criterios de aceptación**

- **CA-INS-13.1** · Dado el origen sobre 10401A r1 y la vigente 10401B r1, donde 1.1, 1.2, 2.1 y 2.3 conservan clave y texto, 2.2 conserva clave con texto cambiado, 1.3 se eliminó y 3.1 Desigualdades es nueva *(ficticio)*, cuando el responsable abre el asistente, entonces la vista previa clasifica 4 coincidentes, 1 afectada (2.2), 1 nueva (3.1) y 1 eliminada (1.3) sin escribir nada.
- **CA-INS-13.2** · Dado el mismo caso, cuando confirma, entonces se crea una entrega en borrador ligada a 10401B r1, con procedencia del origen; 1.1, 1.2, 2.1, 2.3 y 2.2 traen textos y recursos; 2.2 y 3.1 quedan marcadas «para revisión»; 3.1 queda pendiente; y ninguna temática se marca desarrollada sin que el colaborador o el responsable lo confirme (*supuesto QN-INS-5*).
- **CA-INS-13.3** · Dada la migración ejecutada, cuando se consulta la entrega de origen, entonces su contenido, estado, vínculo a 10401A r1 y archivos no cambiaron, y 1.3 sigue consultable como histórica.
- **CA-INS-13.4** · Dada la nueva entrega, cuando se consulta su estado, entonces no está aprobada ni hereda la rúbrica del origen; aprobarla exige el flujo completo de HU-INS-07 y HU-INS-08 (RN-INS-48).
- **CA-INS-13.5** · (atomicidad) Dado un error forzado durante la copia de recursos, cuando termina la operación, entonces no existe entrega nueva ni archivos huérfanos (transacción de base de datos y limpieza de áreas de archivos).
- **CA-INS-13.6** · (idempotencia) Dada una entrega migrada en borrador desde el mismo origen, cuando se ejecuta de nuevo el asistente, entonces el servidor lo rechaza y remite a la entrega existente.
- **CA-INS-13.7** · Dada la migración, cuando se consulta el registro de auditoría, entonces consta quién la ejecutó, cuándo (America/Bogota), origen, destino y la clasificación de cada temática.
- **CA-INS-13.8** · (negativo de permisos) Dado el responsable académico del programa receptor, un supervisor académico o un colaborador de insumos sin asignación vigente, cuando invoca el asistente, entonces el servidor lo rechaza (*supuesto QN-INS-5* sobre si el colaborador con asignación vigente puede ejecutarlo).
- **CA-INS-13.9** · (negativo de estado) Dado un origen ligado a la versión curricular vigente, cuando se invoca el asistente, entonces se rechaza: el caso se atiende con HU-INS-11 o HU-INS-12.

**Pruebas:** PHPUnit `local_syllabus\insumos\migration_assistant` (proveedor de datos con los cuatro tipos de clasificación) · Behat `@local_syllabus @ins`

---

### HU-INS-14 · Evaluar el permiso efectivo en toda operación de insumos

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico |
| Historia | Como administrador técnico, quiero que cada operación de insumos (página, AJAX, servicio web, descarga y enlace directo) evalúe en servidor el permiso efectivo completo, para que nadie actúe fuera de su asignación, ámbito o estado. |
| Prioridad | Debe |
| Tipo | Seguridad |
| RN | RN-INS-06, RN-INS-35, RN-EQU-10 (absorbe RN-INS-08) |
| Decisiones | D-001, D-002, D-012, D-028, D-035, D-036 |
| Depende de | HU-GEN (permiso efectivo y auditoría), HU-EQU (asignaciones) |

**Precondiciones:** capabilities del bloque definidas en fase 3.

**Flujo principal:** 1. Cada punto de entrada llama al evaluador común de permiso efectivo: usuario activo + capability + asignación vigente + ámbito + acción + estado del registro. 2. Ante cualquier fallo, deniega y registra el intento.

**Excepciones:** E1 Usuario suspendido: denegado aunque tenga asignación.

**Criterios de aceptación**

- **CA-INS-14.1** · Dada una matriz de pruebas actor × acción × estado (iniciar, editar, marcar desarrollada, remitir, valorar, aprobar, devolver, comentar, migrar, descargar; borrador, pendiente, aprobada), cuando se ejecuta contra cada punto de entrada (página, AJAX, servicio web, pluginfile), entonces cada combinación obtiene el resultado esperado de la matriz y ninguna operación protegida depende de que el botón esté oculto.
- **CA-INS-14.2** · (negativo) Dada la colaboradora con asignación activa pero cuenta suspendida, cuando intenta cualquier lectura o escritura, entonces se deniega.
- **CA-INS-14.3** · (negativo, D-001, D-012) Dado el responsable académico de Administración de Empresas, cuando intenta editar, remitir, aprobar o migrar insumos de 10401, entonces se deniega; *supuesto QN-INS-6*: tampoco lee borradores de insumos del departamento.
- **CA-INS-14.4** · Dado un usuario con la capacidad de Recepción CREA, cuando consulta una entrega en borrador de cualquier unidad, entonces la lee sin acciones (D-002); dado un diseñador instruccional sin proyecto asignado, cuando lo intenta, entonces se deniega (D-035).
- **CA-INS-14.5** · Dado un supervisor académico de la unidad 104, cuando consulta entregas, rúbricas e historial de la unidad, entonces los lee; cuando invoca cualquier acción de escritura, entonces se deniega.
- **CA-INS-14.6** · (negativo, RN-EQU-10) Dado un colaborador de insumos de 10401, cuando intenta acceder a cualquier entrega de otra asignatura o a funciones de aprobación, entonces se deniega: la colaboración no da autoridad ni acceso global.
- **CA-INS-14.7** · Dado cualquier acceso denegado en el bloque, cuando se consulta el registro de eventos, entonces consta usuario, acción, objeto y motivo de denegación, sin contenido de los insumos.

**Pruebas:** PHPUnit `local_syllabus\access\effective_permission` (proveedor de datos con la matriz) · Behat `@local_syllabus @ins @security`

---

### HU-INS-15 · Exponer la entrega aprobada al paquete académico y emitir eventos

| Campo | Valor |
| --- | --- |
| Actor | Administrador técnico |
| Historia | Como administrador técnico, quiero que las entregas aprobadas se expongan por la API pública de Syllabus y que los cambios de estado emitan eventos, para que Solicitudes y Virtualización las usen sin leer tablas internas. |
| Prioridad | Debe |
| Tipo | Integración |
| RN | RN-INS-37, RN-INS-40, RN-INS-42, RN-INS-49 |
| Decisiones | D-004, D-014, D-029, D-035 |
| Depende de | HU-INS-08, HU-SOL (paquete académico), HU-GEN (contrato con Virtualización) |

**Precondiciones:** contrato de API y eventos definido en fase 3.

**Flujo principal:** 1. Al remitir, aprobar, devolver, retirar o migrar, Syllabus emite el evento correspondiente. 2. La API pública devuelve, para una entrega aprobada, revisión exacta de carta, alcance, temáticas, desarrollos, recursos con condición de uso y procedencia, y aprobación.

**Excepciones:** E1 Consulta de una entrega no aprobada por la API de paquete: se rechaza.

**Criterios de aceptación**

- **CA-INS-15.1** · Dada una entrega que se remite, aprueba, devuelve, retira o migra, cuando ocurre la transición, entonces se dispara un evento de Moodle propio por transición con identificador de entrega, revisión de carta, alcance, actor y estados anterior y nuevo, sin contenido de los insumos.
- **CA-INS-15.2** · Dada una entrega aprobada parcial (1.1–1.3), cuando se consulta por la API pública, entonces devuelve solo las temáticas del alcance, la marca «parcial» y el identificador exacto de la revisión 10401A r1.
- **CA-INS-15.3** · Dada una entrega aprobada con un recurso «pendiente de verificar», cuando se consulta por la API, entonces el recurso se devuelve con esa condición explícita, para que la lista de chequeo de la solicitud lo trate (D-029, HU-SOL).
- **CA-INS-15.4** · (negativo de estado) Dada una entrega en borrador o pendiente, cuando se consulta la API de paquete, entonces se rechaza.
- **CA-INS-15.5** · Dado el código del plugin, cuando se revisa, entonces ningún componente externo lee tablas de insumos y el plugin Virtualización accede solo por la API pública y eventos (revisión explícita de código, D-004).

**Pruebas:** PHPUnit `local_syllabus\external\get_delivery`, `local_syllabus\event\delivery_*` · Behat no aplica (integración por API)

---

## Preguntas nuevas

> **Cerradas por D-043 (28 nov 2026):** Alejandro aprobó las propuestas recomendadas de esta sección (agrupadas en Q-35 a Q-54 de `../preguntas.md`); cada propuesta rige como regla.

- **QN-INS-1 · Granularidad del alcance parcial y de las temáticas afectadas** (relacionada con P-09, que sigue abierta). Actor: responsable académico. Pregunta: ¿el alcance parcial y las temáticas afectadas de la rúbrica se definen solo por temáticas finales, o también por nodos intermedios o por recursos sueltos? Propuesta recomendada: solo temáticas finales; elegir un nodo intermedio selecciona todas sus temáticas finales; los recursos entran por su asociación con temáticas del alcance. RN: RN-INS-33, RN-INS-45, RN-INS-49, RN-SOL-03. Criterio de cierre: decisión que cierre P-09.
- **QN-INS-2 · Entrega en curso cuando se aprueba una nueva versión curricular.** Actor: responsable académico. Pregunta: una entrega en borrador o pendiente ligada a la versión curricular anterior, ¿puede remitirse o aprobarse? Propuesta recomendada: no; queda consultable y editable solo para preparar la migración, no se remite ni se aprueba, y una pendiente se devuelve o se retira; así no nacen entregas aprobadas sobre revisiones no vigentes fuera de la excepción de D-014. RN: RN-INS-02, RN-INS-39; D-013, D-014. Criterio de cierre: ampliación de D-013.
- **QN-INS-3 · Advertencia de recursos pendientes y acuse de D-025.** Actor: responsable académico; decanatura. Pregunta: la advertencia por recursos «pendiente de verificar» al aprobar una entrega (D-029), ¿exige el acuse explícito y la alerta a la decanatura de D-025? Propuesta recomendada: sí, acuse por advertencia y registro; la alerta se envía como en D-025. RN: RN-INS-42, RN-APR-15. Criterio de cierre: ampliación de D-025 o D-029.
- **QN-INS-4 · Momento de la confirmación de correspondencia tras una corrección formal.** Actor: responsable académico. Pregunta: ¿cuándo es obligatoria la confirmación? Propuesta recomendada: en una entrega en curso, antes de remitirla; en una aprobada, antes de que una solicitud fije la nueva revisión; hasta entonces la entrega sigue ligada a la revisión anterior. RN: RN-INS-02, RN-INS-48; D-013. Criterio de cierre: ampliación de D-013.
- **QN-INS-5 · Criterio de coincidencia, estado de las temáticas migradas y quién ejecuta el asistente.** Actor: responsable académico; colaborador de insumos. Propuesta recomendada: coincidente = misma clave lógica, mismo texto y mismo padre; afectada = misma clave con texto, posición u objetivos relacionados cambiados; nueva = clave inexistente en el origen; eliminada = clave ausente en la vigente. Las temáticas migradas entran «en desarrollo» (las coincidentes con contenido completo pueden marcarse desarrolladas tras revisión) y las afectadas y nuevas llevan marca «para revisión». El asistente lo ejecuta el responsable académico de la unidad propietaria o el colaborador de insumos con asignación vigente. RN: RN-INS-39, RN-INS-47, RN-INS-48. Criterio de cierre: ampliación de D-013 y diseño de claves en HU-CAR.
- **QN-INS-6 · Lectura de insumos de una asignatura común por el programa receptor.** Actor: responsable académico y supervisor académico del programa receptor. Propuesta recomendada: sin acceso a borradores; lectura de entregas aprobadas y del estado y porcentaje de virtualización (D-012). RN: RN-INS-06; D-001, D-012. Criterio de cierre: ampliación de D-012.
- **QN-INS-7 · Quién inicia una entrega y unicidad de entregas en curso.** Actor: responsable académico; colaborador de insumos. Propuesta recomendada: la inicia y define su alcance el responsable académico de la unidad propietaria; solo una entrega en borrador o pendiente por asignatura, revisión y alcance solapado. RN: RN-INS-01, RN-INS-02, RN-INS-49. Criterio de cierre: decisión registrada.
- **QN-INS-8 · Justificación de ausencia de ejemplificación y aplicación.** Actor: colaborador de insumos; responsable académico. Propuesta recomendada: texto obligatorio del colaborador, valorado por el responsable en el criterio «intencionalidad pedagógica» sin aprobación separada. RN: RN-INS-17, RN-INS-31. Criterio de cierre: decisión registrada.
- **QN-INS-9 · Visibilidad de los comentarios del revisor disciplinar.** Actor: revisor disciplinar; colaborador de insumos. Propuesta recomendada: visibles para el responsable académico y el supervisor académico; el colaborador los ve solo si el responsable los incluye en la devolución. RN: RN-INS-46; D-028. Criterio de cierre: ampliación de D-028.

## Alertas normativas

Sin alertas normativas de educación superior en este bloque: ninguna RN de INS contradice, hasta donde se ha cotejado, la Ley 30/1992, la Ley 1188/2008, el Decreto 1075/2015 modificado por el 1330/2019 ni el Decreto 0529/2024 (por verificar el texto vigente antes de la Puerta 3).

Para validación jurídica, no como alerta MEN:

- **RN-INS-28 y RN-INS-42 (derechos de autor de recursos de terceros).** La etiqueta de condición de uso no comprueba licencias. El área jurídica debe validar qué comprobación exige la institución antes de que un recurso de terceros pase al paquete académico (Ley 23 de 1982 y normas concordantes, por verificar). Afecta HU-INS-04, HU-INS-08 y HU-INS-15.
- **Autoría de los insumos de colaboradores sin contrato de trabajo.** D-038 se apoya en el contrato de trabajo. Falta confirmar con jurídica que la presunción de transferencia de derechos patrimoniales (Ley 23 de 1982, art. 20, modificado por la Ley 1450 de 2011, art. 28) cubre también a colaboradores de insumos o revisores disciplinares vinculados por prestación de servicios, y qué constancia escrita se exige (por verificar). Afecta HU-INS-05.

## Cobertura RN

| RN | Estado catálogo | HU | CA |
| --- | --- | --- | --- |
| RN-INS-01 | vigente | HU-INS-01 | CA-INS-01.1, CA-INS-01.2, CA-INS-01.3 |
| RN-INS-02 | vigente | HU-INS-01, HU-INS-12 | CA-INS-01.1, CA-INS-12.1, CA-INS-12.4, CA-INS-12.5 |
| RN-INS-03 | vigente | HU-INS-01, HU-INS-02, HU-INS-13 | CA-INS-01.1, CA-INS-02.1, CA-INS-13.2 |
| RN-INS-04 | ajustada por D-024 | HU-INS-01 | CA-INS-01.5 |
| RN-INS-05 | vigente | HU-INS-03 | CA-INS-03.1, CA-INS-03.9 |
| RN-INS-06 | vigente | HU-INS-02, HU-INS-14 | CA-INS-02.1 a CA-INS-02.5, CA-INS-14.6 |
| RN-INS-07 | vigente | HU-INS-03 | CA-INS-03.2 |
| RN-INS-08 | fusionada con RN-EQU-10 | → RN-EQU-10 (HU-INS-14) | CA-INS-14.6 |
| RN-INS-09 | vigente | HU-INS-03 | CA-INS-03.5 |
| RN-INS-10 | vigente | HU-INS-05 | CA-INS-05.1 |
| RN-INS-11 | vigente | HU-INS-03 | CA-INS-03.1 |
| RN-INS-12 | vigente | HU-INS-03, HU-INS-06 | CA-INS-03.1, CA-INS-06.2 |
| RN-INS-13 | vigente | HU-INS-03, HU-INS-06 | CA-INS-03.1, CA-INS-06.2 |
| RN-INS-14 | vigente | HU-INS-03 | CA-INS-03.1 |
| RN-INS-15 | vigente | HU-INS-03 | CA-INS-03.3 |
| RN-INS-16 | vigente | HU-INS-03 | CA-INS-03.3, CA-INS-03.6 |
| RN-INS-17 | vigente | HU-INS-06 | CA-INS-06.2, CA-INS-06.3 |
| RN-INS-18 | vigente | HU-INS-03 | CA-INS-03.3 |
| RN-INS-19 | vigente | HU-INS-03 | CA-INS-03.4 |
| RN-INS-20 | vigente | HU-INS-03 | CA-INS-03.6 |
| RN-INS-21 | vigente | HU-INS-04 | CA-INS-04.2 |
| RN-INS-22 | vigente | HU-INS-04 | CA-INS-04.2 |
| RN-INS-23 | vigente | HU-INS-04, HU-INS-05 | CA-INS-04.3 |
| RN-INS-24 | vigente | HU-INS-04 | CA-INS-04.1 |
| RN-INS-25 | vigente | HU-INS-04 | CA-INS-04.1 |
| RN-INS-26 | vigente | HU-INS-04 | CA-INS-04.1 |
| RN-INS-27 | vigente | HU-INS-04 | CA-INS-04.7 |
| RN-INS-28 | vigente | HU-INS-04 | CA-INS-04.4, CA-INS-04.5 (validación jurídica pendiente) |
| RN-INS-29 | vigente | HU-INS-04 | CA-INS-04.6 |
| RN-INS-30 | vigente | HU-INS-06 | CA-INS-06.1 |
| RN-INS-31 | vigente | HU-INS-06 | CA-INS-06.2, CA-INS-06.3 |
| RN-INS-32 | vigente | HU-INS-06 | CA-INS-06.4 |
| RN-INS-33 | vigente | HU-INS-06 | CA-INS-06.5, CA-INS-06.6 |
| RN-INS-34 | vigente | HU-INS-07 | CA-INS-07.1, CA-INS-07.2 |
| RN-INS-35 | vigente | HU-INS-08, HU-INS-09, HU-INS-14 | CA-INS-08.2, CA-INS-08.8, CA-INS-09.2, CA-INS-14.3 |
| RN-INS-36 | fusionada con RN-APR-10 | → RN-APR-10 (HU-INS-07) | CA-INS-07.3 |
| RN-INS-37 | vigente | HU-INS-08, HU-INS-05, HU-INS-11, HU-INS-15 | CA-INS-08.6, CA-INS-05.5, CA-INS-11.1, CA-INS-15.4 |
| RN-INS-38 | vigente | HU-INS-11 | CA-INS-11.1, CA-INS-11.3, CA-INS-11.4 |
| RN-INS-39 | ajustada por D-013, D-014 | HU-INS-12, HU-INS-13 | CA-INS-12.1, CA-INS-13.1, CA-INS-13.2, CA-INS-13.3 |
| RN-INS-40 | vigente | HU-INS-08 | CA-INS-08.7 |
| RN-INS-41 | vigente | HU-INS-04 | CA-INS-04.8 |
| RN-INS-42 | vigente | HU-INS-04, HU-INS-08, HU-INS-15 | CA-INS-04.4, CA-INS-04.5, CA-INS-08.5, CA-INS-15.3 |
| RN-INS-43 | vigente | HU-INS-06, HU-INS-08 | CA-INS-06.6, CA-INS-08.3 |
| RN-INS-44 | vigente | HU-INS-08 | CA-INS-08.1 |
| RN-INS-45 | ajustada por D-027 | HU-INS-08, HU-INS-09 | CA-INS-08.1, CA-INS-08.3, CA-INS-09.1 a CA-INS-09.4 |
| RN-INS-46 | vigente | HU-INS-08, HU-INS-10 | CA-INS-08.4, CA-INS-10.1 a CA-INS-10.6 |
| RN-INS-47 | vigente | HU-INS-13 | CA-INS-13.1, CA-INS-13.2, CA-INS-13.3 |
| RN-INS-48 | vigente | HU-INS-11, HU-INS-12, HU-INS-13 | CA-INS-11.2, CA-INS-12.4, CA-INS-13.4 |
| RN-INS-49 | vigente | HU-INS-01, HU-INS-06, HU-INS-15 | CA-INS-01.4, CA-INS-06.5, CA-INS-15.2 |
| RN-INS-50 | nueva por D-060 | HU-INS-03 | CA-INS-03.10, CA-INS-03.11, CA-INS-03.12 |
