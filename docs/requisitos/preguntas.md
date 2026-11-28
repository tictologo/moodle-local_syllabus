# Preguntas para Alejandro (fase 1 · Descubrimiento)

Preguntas derivadas de la depuración de las 283 RN (`catalogo-rn/`). Complementan, sin duplicar, las preguntas abiertas P-01…P-14 de `decisiones.md`: cuando una Q refina una P, lo indica. Cada respuesta se registra como decisión D-xxx en `decisiones.md` y se refleja en el catálogo.

Formato: **Q-NN** · actor que decide o se ve afectado · pregunta · propuesta recomendada · RN afectadas · impacto · criterio de cierre.

## Críticas para la Puerta 1 (1 dic)

| Q | Tema de Puerta 1 | Refina | Pregunta corta |
| --- | --- | --- | --- |
| Q-01 | Identidad compartida de asignaturas | P-04 | ¿Cuándo dos asignaturas son la misma identidad? |
| Q-02 | Identidad compartida de asignaturas | P-04 | ¿Qué es una variante autorizada y quién la crea? |
| Q-03 | Identidad compartida de asignaturas | P-04, D-001 | ¿Qué revisión fija la solicitud única del departamento si los receptores adoptaron revisiones distintas? |
| Q-13 | Insumos ante cambio de carta | P-05 | ¿Qué pasa con una entrega en curso cuando se aprueba otra revisión? |
| Q-14 | Insumos ante cambio de carta | P-05 | ¿Se preparan o usan entregas sobre una revisión no vigente? |
| Q-22 | Autoridad y suplencias | P-02 | ¿Cómo se modela la suplencia del responsable académico? |
| Q-23 | Autoridad y suplencias | P-02 | ¿La aprobación en Syllabus debe citar el órgano o acto institucional que la respalda? |
| Q-24 | Autoridad y suplencias | P-02 | ¿Qué se puede hacer en una unidad sin responsable académico vigente? |

---

## Bloque PLA · Planes de estudio

### Q-01 · Criterio de identidad única de asignatura — **CRÍTICA Puerta 1** (refina P-04) — **Cerrada por D-010**
- **Actor:** responsable académico de programa y de departamento; gestor curricular.
- **Pregunta:** ¿Cuándo dos asignaturas registradas en planes distintos son una sola identidad (propietario único, carta única, participaciones múltiples) y cuándo son asignaturas distintas? El prototipo tiene Matemáticas básicas como 10103 y 10401, y Gestión de proyectos como 10106 y 10113.
- **Propuesta recomendada:** una sola identidad cuando coinciden unidad propietaria, propósito y dedicación autorizada; las demás participaciones la incorporan por referencia. Para los datos de prueba (ficticios, D-005): Matemáticas básicas queda como asignatura común del departamento (código 104xx del prototipo) incorporada por referencia en Administración de Empresas; Gestión de proyectos queda como una identidad del programa con participación en los planes donde aparezca. Los casos dudosos los decide el responsable académico de la unidad que sería propietaria, con registro de la decisión.
- **RN afectadas:** RN-PLA-06, RN-PLA-07, RN-PLA-10, RN-PLA-19, RN-PLA-20, RN-CAR-01, RN-CAR-05, RN-CAR-32.
- **Impacto:** modelo de datos (identidad / participación), codificación, carga inicial y todos los indicadores por asignatura única (RN-PLA-18).
- **Criterio de cierre:** decisión D-xxx con la regla de identidad y el tratamiento de los dos casos del prototipo; RN-PLA-10 pasa a vigente.

### Q-02 · Variante autorizada — **CRÍTICA Puerta 1** (refina P-04) — **Cerrada por D-011**
- **Actor:** responsable académico del plan receptor y del departamento propietario.
- **Pregunta:** cuando un plan receptor necesita una asignatura común con créditos, horas o propósitos distintos, ¿qué es la "variante autorizada"? ¿Una nueva identidad con su propio código y carta, o una forma particular de la misma identidad? ¿Quién la autoriza?
- **Propuesta recomendada:** la variante es una **nueva identidad de asignatura** con código propio, unidad propietaria definida y vínculo de procedencia ("deriva de") con la original; requiere registro de la revisión de equivalencia y aprobación del responsable académico de la nueva unidad propietaria. La original nunca se edita desde el receptor. No hay motor de equivalencias automático (fuera de alcance, maestro §03).
- **RN afectadas:** RN-PLA-10, RN-PLA-25, RN-CAR-04, RN-CAR-05.
- **Impacto:** modelo de datos (relación de procedencia), permisos entre unidades, reportes de cobertura.
- **Criterio de cierre:** D-xxx con definición, propietario y aprobador de la variante; RN-PLA-25 pasa a vigente o ajustada.

### Q-05 · Electivas, prerrequisitos y correquisitos — **Cerrada por D-019**
- **Actor:** responsable académico de programa.
- **Pregunta:** la participación solo registra carácter obligatorio o electivo. ¿Se necesitan grupos de electivas (una plaza con varias opciones)? ¿Prerrequisitos y correquisitos quedan fuera de alcance?
- **Propuesta recomendada:** en el MVP, carácter electivo más un campo opcional de "grupo de electivas" sin lógica de elección; prerrequisitos y correquisitos fuera de alcance (pertenecen al sistema académico, RN-GEN-10).
- **RN afectadas:** RN-PLA-05, RN-PLA-21, RN-PLA-09.
- **Impacto:** modelo de participación y vista del plan de estudios.
- **Criterio de cierre:** D-xxx de alcance.

### Q-06 · Operaciones según el estado del plan — **Cerrada por D-020**
- **Actor:** responsable académico; gestor curricular.
- **Pregunta:** ¿qué se permite en un plan vigente, en transición o histórico (nuevas participaciones, adopción de revisiones, solicitudes de virtualización)?
- **Propuesta recomendada:** vigente: todo; en transición: adopciones y solicitudes, sin nuevas participaciones; histórico: solo lectura.
- **RN afectadas:** RN-PLA-04, RN-PLA-16, RN-PLA-23, RN-SOL-01.
- **Impacto:** máquina de estados del plan y validaciones de solicitud.
- **Criterio de cierre:** tabla estado × operación aprobada.

### Q-07 · Cambio de dedicación y excepciones a 48 horas por crédito (ver alertas normativas) — **Cerrada**: (a) por D-011, confirmado por Alejandro (otro creditaje = asignatura nueva), (b) por D-021
- **Actor:** responsable académico de la unidad propietaria; gestor curricular.
- **Pregunta:** (a) ¿Cómo se cambia la dedicación (créditos u horas) de una asignatura, si la carta no puede alterarla (RN-CAR-02) pero RN-CAR-53 la trata como cambio sustantivo? (b) ¿Qué asignaturas quedan fuera de la validación créditos × 48 ("cuando aplique")?
- **Propuesta recomendada:** (a) la dedicación solo se cambia en la identidad de asignatura, por el responsable académico propietario y con referencia al acto que modifica el plan (RN-PLA-03); el cambio genera nueva versión curricular de la carta, que la muestra en solo lectura. (b) Ninguna excepción en el MVP salvo que la Universidad indique casos con soporte normativo.
- **RN afectadas:** RN-PLA-07, RN-PLA-08, RN-PLA-25, RN-PLA-26, RN-CAR-02, RN-CAR-53, RN-CAR-55.
- **Impacto:** alerta normativa (Decreto 1075/2015 mod. 1330/2019, por verificar); flujo de versiones; validaciones bloqueantes.
- **Criterio de cierre:** D-xxx con el flujo y la lista (posiblemente vacía) de excepciones, tras verificar la norma.

## Bloque PRO · Programas y departamentos

### Q-04 · Codificación de unidades, asignaturas y versiones curriculares — **Cerrada por D-018** (A–Z sin Ñ; falta el formato del código manual)
- **Actor:** gestor curricular.
- **Pregunta:** (a) ¿Qué formato tiene un código de unidad manual autorizado? (b) ¿Qué ocurre cuando una unidad agota los 99 consecutivos de asignatura? (c) ¿Se confirma "AA" después de "Z" en la letra de versión curricular?
- **Propuesta recomendada:** (a) numérico de tres dígitos dentro del rango no automático, validado como único; (b) al agotar 99, bloquear la creación y exigir decisión registrada del gestor curricular (no ampliar la longitud automáticamente); (c) confirmar AA, AB…
- **RN afectadas:** RN-PRO-03, RN-PRO-04, RN-PLA-19, RN-CAR-51.
- **Impacto:** generador atómico de códigos (ADR-20), validaciones, pruebas de concurrencia (CA-18).
- **Criterio de cierre:** D-xxx con las tres reglas; RN-PLA-19 y RN-CAR-51 pasan a vigente.

### Q-08 · Uno o varios códigos SNIES por programa (ALERTA NORMATIVA) — **Cerrada por D-022**
- **Actor:** gestor curricular; Planeación / Registro Académico.
- **Pregunta:** ¿algún programa de la Universidad tiene más de un código SNIES (por lugar de desarrollo, modalidad o registro anterior)?
- **Propuesta recomendada:** un SNIES vigente por programa más un historial de códigos SNIES con vigencia, lugar y modalidad, hasta verificar el Decreto 0529/2024.
- **RN afectadas:** RN-PRO-05, RN-PRO-08, RN-PRO-10, RN-PRO-11.
- **Impacto:** modelo de programa y reportes.
- **Criterio de cierre:** respuesta institucional y verificación del texto vigente del decreto.

### Q-09 · Autoridad sobre catálogos y referentes — **Cerrada por D-023**
- **Actor:** gestor curricular; administrador técnico; responsable académico.
- **Pregunta:** ¿quién autoriza el contenido de los catálogos de RAI, estrategias de evaluación y tipologías, y quién aprueba los RAP y las correspondencias RAI-RAP?
- **Propuesta recomendada:** el administrador técnico carga los catálogos; el gestor curricular verifica su respaldo institucional (documento de origen registrado). Los RAP y las correspondencias RAI-RAP los registra y aprueba el responsable académico del programa, citando el documento curricular de referencia (RN-PRO-12).
- **RN afectadas:** RN-PRO-13, RN-PRO-14, RN-PRO-15, RN-CAR-08, RN-EVA-02.
- **Impacto:** capabilities, flujo de aprobación de referentes, datos de prueba (D-005).
- **Criterio de cierre:** tabla catálogo/referente × quién carga × quién autoriza.

### Q-28 · Clasificación de niveles de formación (ALERTA NORMATIVA) — **Cerrada por D-037** (falta confirmar el nombre de la opción "pregrado")
- **Actor:** gestor curricular.
- **Pregunta:** ¿la clasificación pregrado/posgrado se toma del catálogo oficial de niveles con su correspondencia SNIES?
- **Propuesta recomendada:** sí; la clasificación es un atributo del catálogo de niveles (P-03), no una regla fija del plugin.
- **RN afectadas:** RN-PRO-06.
- **Impacto:** catálogo de niveles.
- **Criterio de cierre:** catálogo de niveles recibido o confirmado como ficticio (D-005) con la clasificación verificada contra la Ley 30/1992.

## Bloque CAR · Cartas descriptivas

### Q-10 · Cambios de temática: ¿revisión o versión curricular? — **Cerrada por D-024**
- **Actor:** responsable académico.
- **Pregunta:** RN-INS-04 exige nueva versión curricular para cualquier cambio de temática. ¿Se acepta que corregir la redacción de una temática sea corrección formal (nueva revisión, misma letra)?
- **Propuesta recomendada:** sí: "los cambios de temáticas se gestionan con una nueva revisión de la carta, clasificada como corrección formal o cambio sustantivo según RN-CAR-53".
- **RN afectadas:** RN-INS-04, RN-CAR-38, RN-CAR-52, RN-CAR-53.
- **Impacto:** reglas de reutilización de insumos por claves temáticas.
- **Criterio de cierre:** texto aprobado; RN-INS-04 pasa a ajustada.

### Q-11 · Acuse de advertencias al aprobar — **Cerrada por D-025**
- **Actor:** responsable académico.
- **Pregunta:** ¿la aprobación con advertencias exige marcarlas explícitamente como revisadas?
- **Propuesta recomendada:** sí; la decisión registra la lista de advertencias vigentes y el acuse.
- **RN afectadas:** RN-CAR-44, RN-CAR-46, RN-CAR-47, RN-APR-15.
- **Impacto:** formulario de aprobación y auditoría.
- **Criterio de cierre:** D-xxx.

### Q-12 · Reutilización de cartas entre unidades — **Cerrada por D-026**
- **Actor:** responsable académico.
- **Pregunta:** ¿se puede copiar contenido de la carta de otra unidad?
- **Propuesta recomendada:** solo desde cartas que el usuario puede leer en su ámbito, conservando procedencia (RN-CAR-05); la copia nunca convierte la asignatura en común.
- **RN afectadas:** RN-CAR-04, RN-CAR-05.
- **Impacto:** permisos de lectura cruzada.
- **Criterio de cierre:** D-xxx.

### Q-31 · Trazabilidad de la evaluación hacia RAP (ALERTA NORMATIVA) — **Cerrada por D-040**
- **Actor:** responsable académico; instancia de aseguramiento de la calidad.
- **Pregunta:** ¿basta la trazabilidad indirecta (estrategia → objetivo → RAP) o se requiere mostrar la cobertura estrategia → RAP para registro calificado o autoevaluación?
- **Propuesta recomendada:** mantener la relación directa solo con objetivos y mostrar en la vista consolidada la cobertura estrategia → RAP **derivada**, sin digitación adicional.
- **RN afectadas:** RN-EVA-04, RN-CAR-24, RN-CAR-50.
- **Impacto:** vista consolidada y paquete académico.
- **Criterio de cierre:** verificación del Decreto 1075/2015 mod. 1330/2019 y D-xxx.

## Bloque INS · Insumos académicos

### Q-13 · Entrega en curso ante una nueva revisión de carta — **CRÍTICA Puerta 1** (refina P-05) — **Cerrada por D-013**
- **Actor:** responsable académico propietario; colaborador de insumos.
- **Pregunta:** si una entrega está en borrador o pendiente sobre 10106B r1 y se aprueba (a) 10106B r2 (corrección formal) o (b) 10106C r1 (cambio sustantivo), ¿qué ocurre con la entrega?
- **Propuesta recomendada:** ningún cambio automático (RN-CAR-42). (a) La entrega sigue ligada a r1; al aprobarla, o después, el responsable académico confirma de forma trazable la correspondencia con r2 (RN-INS-02, RN-INS-48). (b) La entrega sigue ligada a B r1 y puede decidirse como base histórica, pero no sirve para una solicitud sobre C; para C se crea una nueva entrega con reutilización selectiva (RN-INS-47) que marca temáticas nuevas o afectadas. El colaborador recibe aviso.
- **RN afectadas:** RN-INS-02, RN-INS-39, RN-INS-47, RN-INS-48, RN-CAR-42, RN-SOL-02, RN-SOL-12.
- **Impacto:** máquina de estados de la entrega, reutilización y validación de solicitudes.
- **Criterio de cierre:** D-xxx con los dos casos; RN-INS-39 pasa a vigente o ajustada.

### Q-14 · Entregas sobre una revisión no vigente — **CRÍTICA Puerta 1** (refina P-05) — **Cerrada por D-014**
- **Actor:** responsable académico propietario; responsable académico del plan receptor.
- **Pregunta:** RN-INS-01 exige carta vigente para iniciar insumos, pero un plan receptor o un proyecto pueden usar otra revisión autorizada (RN-CAR-32, RN-SOL-02). ¿Se pueden iniciar entregas sobre una revisión histórica? ¿Puede una solicitud fijar una revisión no vigente?
- **Propuesta recomendada:** las entregas nuevas solo se inician sobre la revisión vigente. Una solicitud puede fijar una revisión no vigente solo si ya tiene entrega aprobada sobre esa revisión y el responsable académico propietario lo confirma con motivo; en otro caso el contexto debe adoptar la vigente.
- **RN afectadas:** RN-INS-01, RN-INS-06, RN-CAR-32, RN-PLA-23, RN-SOL-02, RN-SOL-12.
- **Impacto:** reglas de admisibilidad interna y paquete académico.
- **Criterio de cierre:** D-xxx.

### Q-15 · Efecto de los criterios críticos de la rúbrica (refina P-14) — **Cerrada por D-027**
- **Actor:** responsable académico.
- **Pregunta:** si aprobar exige Suficiente en los cinco criterios, ¿qué significa que dos sean "críticos"?
- **Propuesta recomendada:** mantener los cinco Suficientes para aprobar; "crítico" obliga a que una valoración Parcial o Insuficiente en esos criterios identifique las temáticas afectadas y se informe como causa principal en la devolución y en los indicadores de devoluciones por insuficiencia.
- **RN afectadas:** RN-INS-44, RN-INS-45, RN-APR-23.
- **Impacto:** formulario de rúbrica e indicadores.
- **Criterio de cierre:** D-xxx; RN-INS-45 pasa a vigente o ajustada.

### Q-16 · Apoyo disciplinar a la revisión — **Cerrada por D-028**
- **Actor:** responsable académico.
- **Pregunta:** ¿cómo se modela a quien presta apoyo disciplinar para revisar una entrega?
- **Propuesta recomendada:** asignación temporal de solo lectura y comentarios sobre una entrega concreta, sin edición ni decisión; nuevo término canónico propuesto: "revisor disciplinar" (requiere actualizar el glosario).
- **RN afectadas:** RN-INS-46, RN-EQU-05, RN-EQU-06.
- **Impacto:** nuevo tipo de asignación y glosario.
- **Criterio de cierre:** D-xxx y glosario actualizado.

### Q-17 · Recursos con condición "pendiente de verificar" — **Cerrada por D-029**
- **Actor:** responsable académico; Recepción CREA.
- **Pregunta:** ¿se puede aprobar una entrega o enviar una solicitud con recursos marcados "pendiente de verificar"?
- **Propuesta recomendada:** la aprobación muestra una advertencia; el envío de la solicitud se bloquea hasta resolver la condición o excluir el recurso.
- **RN afectadas:** RN-INS-28, RN-INS-42, RN-SOL-11, RN-SOL-24.
- **Impacto:** validaciones de entrega y solicitud.
- **Criterio de cierre:** D-xxx (con validación jurídica sobre derechos de autor).

## Bloque SOL · Solicitudes de virtualización

### Q-03 · Solicitud única de una asignatura común con varios receptores — **CRÍTICA Puerta 1** (refina P-04; pendiente de D-001) — **Cerrada por D-012**
- **Actor:** responsable académico del departamento; responsables académicos de los planes receptores; Recepción CREA.
- **Pregunta:** el departamento formula una sola solicitud (D-001). ¿Cómo se registran los contextos de uso de los planes receptores y qué revisión se fija si los receptores adoptaron revisiones distintas?
- **Propuesta recomendada:** la solicitud fija la revisión vigente del departamento; cada plan receptor que haya adoptado esa revisión se registra como contexto de uso con su participación y contribución RAP. Los receptores con otra revisión adoptada quedan fuera de la solicitud hasta que adopten la fijada (se les avisa, RN-PLA-23). Los receptores no editan la solicitud.
- **RN afectadas:** RN-SOL-01, RN-SOL-02, RN-SOL-07, RN-SOL-12, RN-SOL-13, RN-PLA-21, RN-PLA-22, RN-PLA-23.
- **Impacto:** modelo de solicitud y paquete académico; cierra el pendiente de D-001.
- **Criterio de cierre:** D-xxx que complete D-001.

### Q-18 · Contexto de uso distinto de la modalidad autorizada (ALERTA NORMATIVA) — **Cerrada por D-030** (normativa por verificar)
- **Actor:** responsable académico; Recepción CREA; gestor curricular.
- **Pregunta:** si un programa solo tiene modalidad presencial autorizada y la solicitud indica contexto de uso virtual o híbrido, ¿el sistema bloquea, advierte o solo registra?
- **Propuesta recomendada:** advertencia visible con justificación obligatoria y registro en el paquete; sin bloqueo hasta verificar los decretos 1330/2019 y 0529/2024.
- **RN afectadas:** RN-SOL-22, RN-SOL-07, RN-PRO-05, RN-PRO-07.
- **Impacto:** validaciones de solicitud.
- **Criterio de cierre:** verificación normativa y D-xxx.

### Q-19 · Priorización extraordinaria en la cola — **Cerrada por D-031**
- **Actor:** Recepción CREA; Alejandro.
- **Pregunta:** RN-SOL-08 habla de priorización "ordinaria". ¿Existe una priorización extraordinaria? (Relacionada con P-06 y P-10.)
- **Propuesta recomendada:** no en el MVP; si se requiere, solo por decisión registrada de Recepción CREA con motivo visible en el historial.
- **RN afectadas:** RN-SOL-08, RN-SOL-26, RN-GEN-14.
- **Impacto:** orden de cola y auditoría.
- **Criterio de cierre:** D-xxx.

### Q-20 · Solicitudes agrupadas entre unidades — **Cerrada por D-032**
- **Actor:** responsable académico.
- **Pregunta:** ¿una solicitud agrupada puede incluir asignaturas de distintas unidades?
- **Propuesta recomendada:** no; solo asignaturas de la misma unidad propietaria (coherente con RN-SOL-05 y D-001).
- **RN afectadas:** RN-SOL-09, RN-SOL-10.
- **Impacto:** modelo de solicitud.
- **Criterio de cierre:** D-xxx.

## Bloque SEG · Seguimiento

### Q-21 · Complementaciones en el MVP sin Virtualización — **Cerrada por D-033**
- **Actor:** Recepción CREA; responsable académico.
- **Pregunta:** con estados simulados (D-003), ¿se incluyen en el MVP las solicitudes de complementación académica?
- **Propuesta recomendada:** sí, registradas manualmente por un usuario con capacidad CREA y rotuladas como simuladas, para ejercitar el flujo de nueva revisión y adopción explícita (RN-SEG-21).
- **RN afectadas:** RN-SEG-20, RN-SEG-21, RN-SEG-22, RN-SEG-12.
- **Impacto:** alcance del Incremento D y contrato con Virtualización (P-11).
- **Criterio de cierre:** D-xxx de alcance.

## Bloque EQU / APR · Equipo académico, autoridad y aprobaciones

### Q-22 · Modelo de suplencia — **CRÍTICA Puerta 1** (refina P-02) — **Cerrada por D-015**
- **Actor:** gestor curricular; responsable académico.
- **Pregunta:** ¿cómo se designa una suplencia temporal sin autoridad simultánea contradictoria?
- **Propuesta recomendada:** el gestor curricular crea una asignación de responsable académico suplente con fecha inicial y final obligatorias; durante ese intervalo la autoridad del principal queda suspendida para aprobar y enviar (sigue con lectura). Las decisiones registran "en calidad de suplente". Al terminar, la autoridad vuelve al principal sin intervención.
- **RN afectadas:** RN-EQU-02, RN-EQU-16, RN-EQU-20, RN-EQU-21, RN-APR-07, RN-APR-15.
- **Impacto:** modelo de asignación, servicio de permiso efectivo y pruebas de frontera de fecha.
- **Criterio de cierre:** D-xxx; RN-EQU-16 pasa a vigente o ajustada.

### Q-23 · Respaldo institucional de la aprobación — **CRÍTICA Puerta 1** (refina P-02) — **Cerrada por D-016**
- **Actor:** Alejandro; instancias curriculares de la Universidad.
- **Pregunta:** ¿la aprobación de una carta (en especial un cambio sustantivo) o de un plan en Syllabus debe registrar el órgano o acto institucional que la respalda (comité curricular, consejo de facultad)? ¿Quién, según los estatutos, es la autoridad formal de cada unidad?
- **Propuesta recomendada:** la aprobación en Syllabus la hace solo el responsable académico (RN-GEN-05); para cambios sustantivos se registra un campo opcional "acto u órgano de respaldo". Syllabus no sustituye órganos curriculares (Ley 30/1992, art. 28, autonomía; por verificar en los estatutos internos).
- **RN afectadas:** RN-GEN-05, RN-PLA-12, RN-CAR-36, RN-APR-02, RN-APR-03.
- **Impacto:** formulario de aprobación, auditoría y la autoaprobación de RN-APR-03.
- **Criterio de cierre:** D-xxx con la autoridad formal por tipo de unidad.

### Q-24 · Vacancia del responsable académico — **CRÍTICA Puerta 1** (refina P-02) — **Cerrada por D-017**
- **Actor:** gestor curricular.
- **Pregunta:** sin responsable académico vigente, ¿qué ocurre con colaboradores activos, plazos por vencer y registros pendientes?
- **Propuesta recomendada:** las asignaciones de colaboradores siguen hasta su fecha final; nadie puede aprobar, devolver, enviar, ampliar plazos ni delegar; los pendientes quedan protegidos; el gestor curricular solo puede asignar un nuevo responsable o suplente. Se notifica al gestor la vacancia.
- **RN afectadas:** RN-APR-07, RN-EQU-13, RN-EQU-16, RN-EQU-23, RN-EQU-28.
- **Impacto:** servicio de permiso efectivo y notificaciones.
- **Criterio de cierre:** D-xxx; RN-APR-07 pasa a vigente o ajustada.

### Q-25 · Retiro de revisión — **Cerrada por D-034**
- **Actor:** colaborador de cartas o de insumos; responsable académico.
- **Pregunta:** ¿quién puede retirar un registro enviado a revisión y desde qué estados?
- **Propuesta recomendada:** el autor con asignación vigente o el responsable académico, solo desde "pendiente", con motivo; el registro vuelve a borrador.
- **RN afectadas:** RN-APR-14, RN-APR-10, RN-APR-13.
- **Impacto:** máquina de estados de carta y entrega.
- **Criterio de cierre:** D-xxx; RN-APR-14 pasa a vigente.

### Q-26 · Lectura del diseñador instruccional (pendiente de D-002) — **Cerrada por D-035**
- **Actor:** Recepción CREA; DI.
- **Pregunta:** ¿el DI tiene la misma lectura transversal de borradores que Recepción CREA o solo el paquete académico de sus proyectos?
- **Propuesta recomendada:** solo el paquete académico de sus proyectos (RN-EQU-11); la lectura transversal es de la capacidad de Recepción CREA.
- **RN afectadas:** RN-EQU-11, RN-EQU-19, RN-SOL-14.
- **Impacto:** capabilities y la RN nueva de D-002 (vacío V-01).
- **Criterio de cierre:** D-xxx que complete D-002.

### Q-27 · Zona horaria y recordatorios por defecto — **Cerrada por D-036**
- **Actor:** administrador técnico; gestor curricular.
- **Pregunta:** ¿se confirma la zona horaria institucional America/Bogota y los recordatorios por defecto a 7 y 1 días?
- **Propuesta recomendada:** sí, ambos configurables.
- **RN afectadas:** RN-EQU-21, RN-EQU-22, RN-EQU-25.
- **Impacto:** tareas programadas y pruebas de frontera de fecha.
- **Criterio de cierre:** confirmación.

## Bloque GEN · Transversal

### Q-29 · Conservación íntegra frente a datos personales — **Cerrada por D-038**
- **Actor:** Alejandro; área jurídica / protección de datos.
- **Pregunta:** ¿cómo se concilia la conservación íntegra de lo aprobado (RN-GEN-07) con solicitudes de borrado de datos personales en Moodle (Privacy API)?
- **Propuesta recomendada:** exportar todo; ante borrado, conservar el contenido académico aprobado y la autoría necesaria para el registro institucional, seudonimizando lo demás. Validar con jurídica (protección de datos fuera del listado de cotejo de educación superior).
- **RN afectadas:** RN-GEN-07, RN-GEN-09, RN-APR-15, RN-APR-16.
- **Impacto:** proveedor de privacidad del plugin.
- **Criterio de cierre:** concepto jurídico y D-xxx.

### Q-30 · Carga inicial de cartas y planes existentes — **Cerrada por D-039**
- **Actor:** Alejandro; responsables académicos del caso piloto.
- **Pregunta:** ¿el MVP debe importar cartas o planes existentes?
- **Propuesta recomendada:** no; en el MVP se captura manualmente el caso piloto (D-005) y la importación se planifica después.
- **RN afectadas:** RN-PLA-13, RN-CAR-04.
- **Impacto:** alcance y plan de incrementos.
- **Criterio de cierre:** D-xxx de alcance.

## Fase 2 · Detalles menores (28 nov 2026)

### Q-32 · Acta para aprobar planes de estudio (deriva de D-016) — **Cerrada por D-016 (ampliación)**
- **Actor:** responsable académico del programa; gestor curricular.
- **Pregunta:** ¿Un plan de estudios nuevo o un cambio de su estructura exige, como las cartas, adjuntar en PDF el acta o acto que lo respalda para quedar aprobado?
- **Propuesta recomendada:** sí. PDF obligatorio del acta o acto (RN-PLA-03) para aprobar un plan nuevo o un cambio estructural; Syllabus no revisa su contenido, lo conserva como evidencia (igual que D-016).
- **RN afectadas:** RN-PLA-03, RN-PLA-12, RN-PLA-15, RN-APR-02, RN-APR-03.
- **Impacto:** HU-PLA de aprobación del plan; File API (área de archivos de evidencia).
- **Criterio de cierre:** decisión registrada (ampliación de D-016 o D-nueva).

### Q-33 · Carácter obligatorio o electivo por plan (deriva de D-019) — **Cerrada por D-019 (ampliación)**
- **Actor:** responsable académico del programa.
- **Pregunta:** ¿El carácter obligatorio o electivo es atributo de la participación en cada plan de estudios?
- **Propuesta recomendada:** sí, por plan (RN-PLA-21, glosario «Participación»). El catálogo de tipo de curso no incluye «electivo», para no duplicar el dato.
- **RN afectadas:** RN-PLA-06, RN-PLA-21; D-019.
- **Impacto:** HU-PLA de participación; catálogo de tipo de curso.
- **Criterio de cierre:** decisión registrada (ampliación de D-019).

### Q-34 · Aviso a Recepción CREA por excepción manual (deriva de D-029) — **Cerrada por D-029 (ampliación)**
- **Actor:** administrador técnico; Recepción CREA.
- **Pregunta:** ¿La excepción manual que concede el administrador técnico notifica a Recepción CREA?
- **Propuesta recomendada:** sí. Notificación a Recepción CREA con el motivo, y marca visible en el paquete académico con los criterios incumplidos.
- **RN afectadas:** RN-SOL-11, RN-SOL-24, RN-APR-18; D-029.
- **Impacto:** HU-SOL de excepción manual; catálogo de notificaciones (V-07).
- **Criterio de cierre:** decisión registrada (ampliación de D-029).

## Fase 2 · Preguntas derivadas de las historias (28 nov 2026) — **Todas cerradas por D-043**

Las historias dejaron 57 preguntas puntuales (QN-…), cada una con propuesta, impacto y criterio de cierre en la sección «Preguntas nuevas» de su archivo en `historias/`. Aquí se agrupan en 19 preguntas (Q-35 a Q-53); Q-54 se añadió después por D-042. **Prioridad Puerta 2** marca las que cambian historias o criterios de forma visible; el resto puede aceptarse con su propuesta en bloque. **Técnica** indica que la resuelve el diseño de la fase 3 con aprobación de Alejandro. QN-PLA-4 quedó cerrada por D-019 (ampliada por Q-33).

| Q | Tema | Agrupa | Propuesta resumida | Tipo | Prioridad Puerta 2 |
| --- | --- | --- | --- | --- | --- |
| Q-35 | Alerta por aprobar con advertencias (D-025): destinatarios, registro de la decanatura y lugar de consulta | QN-GEN-2, QN-GEN-3, QN-CAR-2, QN-APR-1, QN-INS-3, QN-APR-5 | El gestor curricular registra por unidad una asignación de decanatura con vigencia; la alerta llega por notificación a la decanatura de la unidad propietaria y al responsable académico del programa (en asignaturas comunes, también a los programas receptores), y se consulta en un apartado «Alertas de aprobación» de la unidad. El acuse se ata a la huella del contenido. La advertencia por recursos «pendiente de verificar» sigue el mismo acuse. | Negocio | Sí |
| Q-36 | Catálogo de notificaciones (V-07) | QN-GEN-1, QN-EQU-5, QN-PLA-10, QN-SOL-6 | Aprobar el catálogo N1–N10 de `historias/gen.md` (HU-GEN-06); el aviso a receptores sale con cada nueva revisión y cada nueva versión curricular. | Negocio | Sí |
| Q-37 | Texto de las RN nuevas pendientes | QN-PLA-3, QN-SEG-2, QN-EQU-1 | Aprobar los textos propuestos de RN-PLA-28 (tipo de curso), RN-PLA-29 (prerrequisitos y correquisitos, sin ciclos), la RN de seguimiento por el programa receptor (D-012) y RN-EQU-29 (lectura transversal de Recepción CREA, D-002). | Negocio | Sí |
| Q-38 | Cambios en un plan aprobado y estados del plan | QN-PLA-1, QN-PLA-2, QN-PLA-11, QN-PLA-13 | Agregar o retirar participaciones, o cambiar nivel o carácter, abre una revisión de trabajo del plan que se aprueba con PDF (D-016 ampliada); la verificación institucional tiene estados sin verificar · verificada · con observaciones; una asignatura con participación en un plan vigente no se archiva sin retirar antes la participación. | Negocio | Sí |
| Q-39 | Solicitud del programa al departamento por una asignatura nueva (D-011) | QN-PLA-5 | Registro con motivo, créditos, horas y propósitos deseados, asignatura de procedencia opcional y estados propios; la atiende el departamento. | Negocio | Sí |
| Q-40 | Asignaturas comunes en el plan receptor (V-04) | QN-PLA-6, QN-CAR-6, QN-INS-6 | La relación objetivo → RAP del receptor la registra y confirma el responsable académico del plan receptor sobre la revisión adoptada; al adoptar una nueva revisión se proponen las relaciones que siguen iguales y nada cambia solo. El receptor no lee borradores de cartas ni de insumos del departamento. | Negocio | Sí |
| Q-41 | Incorporación masiva de asignaturas (V-10) | QN-PLA-7 | Fuera del MVP (Posterior); formato CSV UTF-8 con validación previa y reversión total cuando entre. | Negocio | Sí |
| Q-42 | Retiro y cancelación de una solicitud antes de la admisión (V-18) | QN-SOL-1, QN-SOL-2, QN-SOL-3, QN-SOL-4, QN-SOL-5 | Retirar (solo en enviada, con motivo, vuelve a borrador, nueva fecha de recepción al reenviar) y cancelar (cierre definitivo con motivo). Decisión de admisibilidad por asignatura en solicitudes agrupadas; la excepción manual cubre solo los criterios que enumera y el aviso a Recepción CREA sale al enviar. | Negocio | Sí |
| Q-43 | Codificación | QN-PRO-1, QN-PRO-2, QN-PLA-8, QN-PLA-9 | Código manual de unidad numérico de tres dígitos y único; al agotar 99 consecutivos el gestor curricular registra el nuevo código y mientras tanto se bloquea la creación; sin excepciones a la no duplicación de código en un plan mientras P-06 siga abierta. | Negocio | No |
| Q-44 | SNIES y catálogos | QN-PRO-3, QN-PRO-4, QN-EVA-1, QN-EVA-2 | Corregir un SNIES en uso solo el gestor curricular con motivo; un elemento de catálogo sin verificar no se puede elegir; una estrategia retirada del catálogo genera advertencia en la revisión de trabajo. | Negocio | No |
| Q-45 | Evidencia para aprobar RAP y correspondencias RAI-RAP | QN-PRO-5 | Basta citar el documento curricular de referencia (D-023), sin acta en PDF adicional. Ver alerta normativa A4. | Negocio | No |
| Q-46 | Alcance: categorías Moodle (V-11) y vencimiento del registro calificado (V-14) | QN-PRO-6, QN-PRO-7 | Vinculación con categorías fuera del MVP; alerta de vencimiento del registro calificado como «Podría», con antelación configurable (alerta normativa A5). | Negocio | No |
| Q-47 | Detalles de cartas | QN-CAR-1, QN-CAR-3, QN-CAR-4, QN-CAR-5, QN-CAR-7, QN-CAR-8 | Ver propuestas en `historias/car.md`: tipo de cada validación, quién abre una nueva revisión, origen de la alerta de actualización, referencias al duplicar, advertencia por clasificación dudosa, metadatos del acta (número y fecha opcionales; tamaño según el límite de carga del sitio). | Negocio | No |
| Q-48 | Insumos ante versiones de la carta | QN-INS-2, QN-INS-4, QN-INS-5, QN-INS-7 | Una entrega en curso sobre la versión anterior no se remite ni se aprueba; la correspondencia tras corrección formal se confirma antes de remitir; el asistente migra por identidad de temática final y deja lo migrado en desarrollo; una sola entrega en curso por alcance, iniciada por el responsable académico. | Negocio | No |
| Q-49 | Detalles de insumos | QN-INS-1, QN-INS-8, QN-INS-9, QN-EQU-4 | Alcance parcial por temáticas finales (P-09); justificación obligatoria cuando falta ejemplificación; comentarios del revisor disciplinar visibles para colaboradores y responsable; revisor con fechas obligatorias. | Negocio | No |
| Q-50 | Suplencia y vacancia | QN-EQU-2, QN-EQU-3, QN-EQU-6, QN-APR-2 | Durante la suplencia el principal tampoco asigna ni amplía colaboradores; el gestor curricular puede terminarla antes con motivo; en vacancia la decanatura o su delegado amplía asignaciones; «en cola» = pendiente sin vencimiento, nada se aprueba solo. | Negocio | No |
| Q-51 | Aprobación agrupada y autoaprobación | QN-APR-3, QN-APR-4 | La aprobación agrupada solo incluye registros sin advertencias y sin acta exigida; los demás se deciden uno por uno (D-059, que sustituye la propuesta inicial de acusar en lote y acta común); la autoaprobación en insumos y solicitudes se marca como tal y queda visible. | Negocio | No |
| Q-52 | Seguimiento simulado en el MVP | QN-GEN-5, QN-SEG-1, QN-SEG-3, QN-SEG-4, QN-SEG-5, QN-PLA-12 | Proveedor de estados simulado sustituible detrás de una interfaz; cuenta como virtualizada la asignatura cuyo proyecto simulado llega a «entrega» (en una común, solo si el plan es contexto de uso del proyecto); indicadores del maestro §02 como «Podría». | Técnica | No |
| Q-53 | Privacidad: qué es un borrador no entregado (D-038) | QN-GEN-4 | Solo se borran datos personales nunca compartidos (preferencias, notificaciones, comentarios privados); revisiones de trabajo y entregas en borrador se conservan como trabajo institucional. | Técnica | No |
| Q-54 | Programa de formación no formal (D-042) | — | (a) Subtipos admitidos: educación continua, diplomados, cursos de extensión y, si aplica, programas de educación para el trabajo y el desarrollo humano. (b) Puede tener plan de estudios propio; la regla de 48 h por crédito aplica solo si usa créditos, si no se registran horas totales. (c) La carta usa RAI por referencia y no RAP. (d) La vigencia de la carta exige acta del órgano que aprueba la oferta (D-016). (e) Solicitudes de virtualización con el mismo flujo, sin criterios de SNIES, modalidad ni RAP. | Negocio | Sí |
| Q-55 | Cursos sin objetivos transversales (D-051) | — | Aún sin propuesta aprobada. La regla 80/20 supone transversales; falta precisar si el 100 % recae en los esenciales cuando no existen (decisión de Alejandro con Virtualización). Syllabus no exige transversales: solo al menos un objetivo esencial (RN-CAR-11). | Negocio | No |
| Q-56 | Clasificar el nivel cognitivo de un objetivo ya aprobado (D-049) | — | Propuesta de Syllabus (por confirmar): asignar nivel a un objetivo sin cambiar su redacción es corrección formal (RN-CAR-52); cambiar un nivel ya aprobado es cambio sustantivo (RN-CAR-53). | Negocio | No |
| Q-57 | Formato y unicidad del Código SUI (D-056) | — | Propuesta de Syllabus (por confirmar): tres letras seguidas de dígitos (el ejemplo «PSM 033» tiene tres), se normaliza a mayúsculas y un solo espacio; avisa, sin bloquear, si el formato no coincide o si otro curso de la misma unidad ya lo usa, porque un mismo código del sistema académico podría corresponder a más de una asignatura de Syllabus. | Negocio | No |
| Q-58 | Modalidad de la asignatura y desglose sincrónico y asincrónico (D-058) | — | Propuesta de Syllabus (por confirmar): la asignatura registra su modalidad de dictado del catálogo de modalidades; solo si es «virtual» se piden horas sincrónicas y asincrónicas del acompañamiento directo (suma igual a las horas de acompañamiento directo). La híbrida queda sin desglose hasta que Alejandro lo indique. Una misma asignatura en otra modalidad sería otra asignatura (D-011). | Negocio | No |
| Q-59 | Código de solicitud (D-062): momento y consecutivo | D-062 | Cerrada por Alejandro (28 nov 2026): una sola solicitud activa por asignatura y versión de la carta; se retoma la existente y no hay paralelas, tampoco en agrupadas; para abrir otra se cancela la anterior con motivo y la nueva lleva consecutivo (10106B-2); el código se asigna al primer envío y se conserva al reenviar. | Negocio | No |
| Q-60 | Cierre de una solicitud admitida que bloquea una nueva (D-062) | D-062, estados.md | Hoy solo se cancelan borradores y devueltas. Propuesta: Recepción CREA (o el administrador técnico) cierra una solicitud admitida con motivo obligatorio, pasa a cancelled, se emite `request_cancelled` y Virtualización decide sobre su proyecto. Hasta entonces una solicitud admitida cuenta como activa. | Negocio | Sí |

---

## Referencias a preguntas ya abiertas en `decisiones.md` (no duplicadas)

| P | Dónde aparece en el catálogo |
| --- | --- |
| P-01 | RN-GEN-01 (nombre, D-006 Propuesta). |
| P-02 | RN-EQU-16, RN-APR-07 → refinada por Q-22, Q-23, Q-24. |
| P-03 | RN-PRO-05/07/09, RN-PLA-05, RN-CAR-06/08, RN-EVA-02 (catálogos; mitigada por D-005). |
| P-04 | RN-PLA-06/10/25 → refinada por Q-01, Q-02, Q-03. |
| P-05 | RN-CAR-41/42, RN-INS-02/39 → refinada por Q-13, Q-14; incluye V-14. |
| P-06 | RN-PLA-09, RN-CAR-47, Q-19. |
| P-07 | RN-EVA-10. |
| P-08 | Parcial por D-001; Q-03. |
| P-09 | RN-SOL-03, RN-INS-49. |
| P-10 | RN-SOL-16/26/27; V-18. |
| P-11 | RN-GEN-12, RN-SEG-04/12; Q-21. |
| P-12 | RN-EQU-11; Q-26. |
| P-13 | RN-SOL-25. |
| P-14 | RN-INS-44/45 → refinada por Q-15. |
