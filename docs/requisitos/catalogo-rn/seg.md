# Catálogo depurado · RN-SEG · Seguimiento

Fuente: `docs/fuentes/rn/seg.md` (23 RN). Prevalece `docs/requisitos/decisiones.md`. Estados y convenciones en `README.md`.

**Conteo:** 25 RN · vigente 13 · ajustada 8 · fusionada 2 · nueva 2 · descartada 0 · por decidir 0.

Contexto: por D-003, en el MVP Seguimiento muestra estados de proyecto **simulados** y no incluye aceptación final real; el contrato de estados con Virtualización está pendiente (P-11, D-004).

| ID | Estado | Texto depurado | Motivo / observación |
| --- | --- | --- | --- |
| RN-SEG-01 | vigente | Seguimiento permite consultar todas las asignaturas autorizadas de la unidad, tengan o no proyecto. | "Programa" → unidad (incluye departamentos, D-001). |
| RN-SEG-02 | fusionada con RN-SOL-17 | Integrada en RN-SOL-17. | Duplicado (proyecto asociado a solicitud aceptada). |
| RN-SEG-03 | vigente | Una asignatura puede tener varios proyectos históricos de virtualización, actualización o rediseño. | — |
| RN-SEG-04 | ajustada por D-003, D-066 | Los estados operativos del proyecto provienen de Virtualización; Syllabus distingue cinco etapas (preparación, recibida, en cola, en proceso y entregado) sin duplicar el control de producción de CREA; el bloqueo es una marca, no una etapa. En el MVP los estados de proyecto son simulados y se identifican como tales, y «entregado» no es aceptación final. | D-003, D-066. Absorbe RN-SEG-05. |
| RN-SEG-05 | fusionada con RN-SEG-04 | Integrada en RN-SEG-04. | Duplicado (no duplicar la gestión de producción de CREA). |
| RN-SEG-06 | vigente | Se muestran responsables, fechas de recepción, aceptación, inicio y entrega comprometida, fase y estado según disponibilidad real. | En el MVP inicio, fase y entrega comprometida son simulados (D-003). |
| RN-SEG-07 | vigente | Cada proyecto identifica paquete académico, contexto, versión curricular y revisión de carta e insumos aplicables; sin nuevos insumos conserva la justificación. | — |
| RN-SEG-08 | vigente | Se informan las diferencias entre revisión usada por el proyecto, revisión adoptada por el plan y revisión vigente propietaria, distinguiendo corrección formal de cambio sustantivo. | — |
| RN-SEG-09 | vigente | Una nueva versión curricular no implica que toda la experiencia virtual esté desactualizada. | — |
| RN-SEG-10 | vigente | El responsable académico registra observaciones en su ámbito; el supervisor académico consulta sin modificar; los colaboradores no obtienen acceso operativo por esa condición. | Coherente con RN-EQU-17/19. |
| RN-SEG-11 | ajustada por D-065 | Las observaciones conservan autor, fecha, estado (abierta o atendida) y la respuesta de CREA, ligada a la observación sin modificar el texto original. | D-065 (QN-SEG-5): sin estado «cerrada». |
| RN-SEG-12 | vigente | La unidad no modifica manualmente desde Syllabus el avance del proyecto. | En el MVP, quién alimenta los estados simulados es decisión de diseño (P-11). |
| RN-SEG-13 | ajustada por D-003 | (Fuera del MVP) La entrega final solo se acepta cuando se cumplieron las validaciones requeridas y se resolvieron las observaciones bloqueantes. | D-003: sin aceptación final real en el MVP; se conserva para el contrato con Virtualización. |
| RN-SEG-14 | ajustada por D-003 | (Fuera del MVP) La aceptación académica de la experiencia virtual corresponde al responsable académico de la unidad propietaria. | D-003. "Director autorizado" → responsable académico. |
| RN-SEG-15 | ajustada por D-003 | (Fuera del MVP) La aceptación se asocia a la entrega específica revisada. | D-003. |
| RN-SEG-16 | vigente | Finalizar un proyecto no abre automáticamente el curso a estudiantes. | CA-16. |
| RN-SEG-17 | vigente | Se conserva el historial de proyectos y sus bases curriculares. | — |
| RN-SEG-18 | ajustada por D-003 | Si no se puede consultar el estado real del proyecto, se muestra como "no disponible", sin inventar ni inferir avance; en el MVP los estados simulados se rotulan como simulados y nunca se presentan como reales. | D-003. CA-16. |
| RN-SEG-19 | vigente | Seguimiento muestra la posición o estado de cola de las solicitudes autorizadas sin divulgar información de otras unidades fuera de ámbito. | Recepción CREA tiene lectura transversal por D-002 (no es contradicción: capacidad distinta). D-012: los planes receptores ven en lectura el estado y el porcentaje de avance de las asignaturas comunes que incorporan; falta redactar esa RN. |
| RN-SEG-20 | ajustada por D-033 | La solicitud de complementación académica que emite Virtualización identifica elemento, motivo, responsable, estado y versión; el responsable académico la atiende o habilita temporalmente a un colaborador. Pueden existir varias novedades simultáneas (colección `novelties`); el proyecto está bloqueado mientras exista alguna activa y bloqueante. | D-033: se tramita en Virtualización; en el MVP se simula como bloqueo visible en Seguimiento. Varias novedades: D-053. |
| RN-SEG-21 | ajustada por D-065 | Un complemento sustantivo aprobado genera nueva revisión de carta o nueva entrega según corresponda; el proyecto adopta explícitamente el paquete actualizado y conserva la base anterior. La adopción la registra Virtualización por la API (simulada y rotulada en el MVP). | CA-15. D-052, D-065 (QN-SEG-4). |
| RN-SEG-22 | vigente | Una decisión de mediación que no cambia el currículo pertenece a Virtualización y no obliga a actualizar la carta. | — |
| RN-SEG-23 | vigente | Los hallazgos posteriores a la entrega se registran como antecedentes de mejora o rediseño; la analítica de aprendizaje avanzada queda fuera de la primera versión. | — |
| RN-SEG-24 | nueva por D-043 | El responsable académico y el supervisor académico de un programa receptor consultan en lectura, para cada asignatura común incorporada en sus planes de estudio, la unidad propietaria, el estado del proyecto de virtualización, su porcentaje de avance y, si existe, el bloqueo por novedad académica, tal como los informa Virtualización (simulados en el MVP y rotulados así). No acceden a borradores, insumos, observaciones ni al paquete académico de la unidad propietaria, ni ejecutan acciones sobre la asignatura, su solicitud o su proyecto. | D-012; texto aprobado en Q-37 (QN-SEG-2). Complementa RN-SEG-19. |
| RN-SEG-25 | nueva por D-054 | Al activar el proveedor real, los ítems admitidos se concilian de forma idempotente por `requestitemid`; los proyectos reales solo nacen de solicitudes admitidas. Los estados simulados se conservan como antecedente del piloto, no se convierten en reales ni alimentan los indicadores de producción; un ítem no conciliado muestra «no disponible». | D-054. Complementa RN-SEG-18. |
