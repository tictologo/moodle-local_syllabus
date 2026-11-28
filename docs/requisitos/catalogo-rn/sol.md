# Catálogo depurado · RN-SOL · Solicitudes de virtualización

Fuente: `docs/fuentes/rn/sol.md` (30 RN). Prevalece `docs/requisitos/decisiones.md`. Estados y convenciones en `README.md`.

**Conteo:** 31 RN · vigente 21 · ajustada 6 · fusionada 3 · nueva 1 · descartada 0 · por decidir 0.

| ID | Estado | Texto depurado | Motivo / observación |
| --- | --- | --- | --- |
| RN-SOL-01 | ajustada por D-001 | La solicitud se vincula a una asignatura y a un contexto curricular aprobado. Para una asignatura común la solicitud la formula el departamento propietario y registra los planes receptores como contextos de uso. | D-001. Cómo se registran los contextos receptores (pendiente de D-001): Q-03. |
| RN-SOL-02 | vigente | La solicitud exige carta vigente o revisión autorizada aplicable al contexto receptor, sin errores bloqueantes; una carta pendiente no basta. | "Sólida" se sustituye por "sin errores bloqueantes" (verificable). Revisiones distintas entre receptores: Q-03 y Q-14. |
| RN-SOL-03 | vigente | Virtualización integral y rediseño integral exigen entrega integral aprobada. Las intervenciones parciales exigen insumos aprobados de las temáticas afectadas cuando hay cambio disciplinar; si no se requieren nuevos insumos, se registra justificación y material existente aplicable, que CREA confirma. | Absorbe RN-SOL-23. Granularidad: P-09. CA-12. |
| RN-SOL-04 | vigente | La referencia institucional del plan de estudios debe estar verificada. | Verificación por el gestor curricular (RN-PLA-15, RN-EQU-12). |
| RN-SOL-05 | ajustada por D-001 | Solo el responsable académico de la unidad propietaria prepara, formaliza y envía la solicitud a CREA; los colaboradores no solicitan virtualización. | D-001 (asignaturas comunes: departamento). Absorbe RN-SOL-06. |
| RN-SOL-06 | fusionada con RN-SOL-05 | Integrada en RN-SOL-05. | Duplicado; además usa "director" (glosario: responsable académico). |
| RN-SOL-07 | vigente | La solicitud registra tipo de intervención, contexto de uso, descripción y alcance, componentes afectados, población cuando sea relevante, duración y requerimientos particulares, recuperando los datos existentes. | Contextos de uso de receptores: Q-03. |
| RN-SOL-08 | ajustada por D-031 | La fecha deseada de oferta orienta la planificación; no reserva turno ni compromete entrega. Syllabus registra la fecha de recepción completa; la priorización en la cola la gestiona el plugin de Virtualización. | D-031: la cola y su priorización son de Virtualización. |
| RN-SOL-09 | vigente | Se pueden preparar solicitudes individuales o agrupadas por asignaturas. | Agrupación entre unidades: Q-20. |
| RN-SOL-10 | vigente | Cada asignatura conserva identificación y trazabilidad propias dentro de una solicitud agrupada. | — |
| RN-SOL-11 | vigente | Antes del envío el sistema vuelve a verificar todos los requisitos. | Verificación en servidor en el momento del envío (RN-EQU-22). |
| RN-SOL-12 | vigente | Cada envío fija la revisión exacta de carta, contexto y referentes, alcance e insumos aprobados aplicables (o la justificación de no requerir nuevos insumos) y genera el paquete académico. | CA-14. |
| RN-SOL-13 | ajustada por D-001 | No se admiten solicitudes activas duplicadas de igual asignatura y contexto con alcance incompatible. Para una asignatura común hay una sola solicitud del departamento propietario, que reúne los contextos de los planes receptores. | D-001 resuelve la consolidación entre programas para asignaturas comunes; queda pendiente el registro de contextos (Q-03). |
| RN-SOL-14 | ajustada por D-002 | Recepción CREA verifica suficiencia, alcance y viabilidad, y admite o devuelve con motivo (incluida la justificación de no requerir nuevos insumos). La lectura transversal de borradores y avance que D-002 concede a CREA no implica admitir ni decidir sobre ellos. | D-002. Absorbe RN-SOL-15. |
| RN-SOL-15 | fusionada con RN-SOL-14 | Integrada en RN-SOL-14. | Duplicado (devolución con motivo). |
| RN-SOL-16 | vigente | Una solicitud devuelta exige nueva confirmación y envío del responsable académico; si faltaban requisitos indispensables, el nuevo envío completo fija el orden de llegada. | Solapa con RN-SOL-27. FIFO: P-10. |
| RN-SOL-17 | vigente | Un proyecto nace de una solicitud aceptada y siempre está asociado a ella; ingresar en cola no es iniciar producción. Crear o vincular el curso corresponde a Virtualización. | Absorbe RN-SEG-02. |
| RN-SOL-18 | vigente | Las solicitudes conservan su historial de estados, envíos, decisiones y observaciones. | — |
| RN-SOL-19 | vigente | Las solicitudes de actualización o rediseño no eliminan los antecedentes de virtualizaciones previas. | — |
| RN-SOL-20 | vigente | Los cambios posteriores no alteran retroactivamente el paquete aceptado; una modificación sustantiva solo se adopta en el proyecto por decisión explícita registrada. | ADR-12. |
| RN-SOL-21 | vigente | Tipos de intervención: virtualización integral, rediseño integral, apoyo didáctico, actualización parcial, mejora técnica/comunicativa, reutilización/adaptación. | Requisitos por tipo en contratos §04. |
| RN-SOL-22 | vigente | Se distingue la modalidad autorizada del programa del contexto de uso de la experiencia (virtual, apoyo presencial, híbrida u otro autorizado); una intervención no modifica el registro calificado. | Ver alerta normativa (abajo) y Q-18. |
| RN-SOL-23 | fusionada con RN-SOL-03 | Integrada en RN-SOL-03. | Duplicado casi literal. |
| RN-SOL-24 | vigente | El paquete académico se genera sin digitación adicional: referentes y contexto, carta y revisión, dedicación, estructura temática, insumos, fuentes y condiciones de uso, horizonte evaluativo, estrategias, alcance, condiciones especiales y aprobaciones. | Contratos §05. |
| RN-SOL-25 | vigente | El paquete fija identificadores, revisiones, relaciones y referencias a archivos disponibles históricamente; el diseño técnico decide la materialización sin duplicación innecesaria. | P-13. |
| RN-SOL-26 | vigente | El orden FIFO de la cola se fija por fecha y hora de recepción completa, una vez Recepción CREA confirma la admisibilidad; la demora interna de revisión no lo altera. | CA-13. ADR-14. |
| RN-SOL-27 | ajustada por D-031 | Una solicitud incompleta no reserva turno; al subsanar requisitos indispensables se registra la nueva recepción completa. Desempates, retiro y reinserción en la cola son del plugin de Virtualización. | D-031 traslada P-10 a Virtualización. |
| RN-SOL-28 | vigente | Se registran por separado recepción, aceptación, inicio de producción y entrega comprometida; la fecha deseada no es compromiso ni prioridad. | En el MVP, inicio y entrega comprometida llegan simulados (D-003). |
| RN-SOL-29 | vigente | Recepción CREA verifica condiciones especiales, alcance, capacidad y disponibilidad de materiales; la aceptación no implica inicio efectivo. | Solapa con RN-SOL-14/17. |
| RN-SOL-30 | vigente | Cada unidad prepara sus insumos a su ritmo; el avance previo no da prioridad ni se exige planificación anticipada para entrar. | Coherente con RN-GEN-14. |

> ALERTA NORMATIVA (por verificar): **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019** y **Decreto 0529 de 2024** (modalidades autorizadas en el registro calificado). RN-SOL-22 permite registrar un contexto de uso "virtual" o "híbrido" para asignaturas de un programa cuya modalidad autorizada puede ser solo presencial, y afirma que la intervención no modifica el registro calificado. Está **por verificar** qué grado de mediación virtual admite un programa presencial sin que se entienda como oferta en otra modalidad. **Decisión requerida (Q-18):** bloquear, advertir con justificación o solo registrar cuando el contexto de uso no coincide con la modalidad autorizada.
| RN-SOL-31 | nueva por D-062 | Cada ítem de solicitud tiene un código formado por el código de la asignatura y la letra de la versión curricular de la revisión fijada (p. ej., 10401B), que identifica el proyecto en CREA; es una etiqueta legible y no sustituye a `requestitemid`. La corrección formal (r) no lo cambia; en una solicitud agrupada hay un código por asignatura. | Asignación y consecutivo: Q-59. |
