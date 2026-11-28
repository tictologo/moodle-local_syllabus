# Estados y transiciones

Constantes en inglés en `\local_syllabus\local\<módulo>\state`; textos en español en `lang/es`. Solo el servidor ejecuta transiciones (contratos §01, ADR-014). Estado: **propuesta para la Puerta 3**.

| Entidad (tabla) | Estados | Transiciones (acción → resultado) | Reglas |
| --- | --- | --- | --- |
| Carta (`syllabus_rev.status`) | `draft`, `pending`, `current`, `historic` | submit: draft → pending · withdraw: pending → draft (D-034) · return: pending → draft · approve / approvewarn: pending → current y la vigente anterior → historic | Una sola revisión draft o pending por carta. current e historic son inmutables. Aprobar exige acta PDF (D-016), huella igual y validaciones bloqueantes en verde (RN-CAR-44 a 47, D-021). |
| Plan (`plan_rev.status`) | `draft`, `pending`, `approved`, `superseded` | submit, withdraw, return y approve como la carta; approve deja la anterior superseded | Aprobar exige PDF y dedicación correcta en las asignaturas propias (HU-PLA-03); advertencia A2 / D-044 b. |
| Clasificación del plan (`plan.classification`) | `current`, `transition`, `historic` | current → transition → historic, con motivo | Operaciones según D-020: en transition no hay participaciones nuevas; historic es solo lectura. |
| Verificación (`plan.verification`, `catalog_item.verification`) | 0 sin verificar, 1 verificada, 2 con observaciones | La registra el gestor curricular | Independiente de la aprobación (RN-PLA-12, RN-PLA-15). Un elemento de catálogo sin verificar no se elige (Q-44). |
| RAP (`outcome_rev.status`) | `draft`, `pending`, `approved`, `superseded` | Como el plan | Solo en programa formal (D-042). |
| Entrega (`delivery.status`) | `draft`, `pending`, `approved`, `superseded` | submit, withdraw, return; approve exige rúbrica con los cinco criterios en suficiente (D-027) | Una sola entrega en curso por alcance y revisión (Q-48). Una entrega en curso sobre una revisión que dejó de ser vigente no se remite ni se aprueba. Modificar una aprobada crea otra con `originid`. |
| Temática de la entrega (`delivery_topic.status`) | `pending`, `inprogress`, `developed` | primer guardado → inprogress · marcar → developed si cumple mínimos · editar una developed → inprogress | Mínimos: pregunta orientadora, desarrollo, y ejemplo o aplicación o justificación (Q-49). |
| Asignación (calculado) | programada, activa, vencida, retirada | No se guarda; se calcula de `timestart`, `timeend`, `timerevoked` | America/Bogota, fechas inclusivas (HU-EQU-06). |
| Solicitud (`request.status`) | `draft`, `sent`, `admitted`, `returned`, `cancelled` | send: draft → sent (lista completa o excepción) · withdraw: sent → draft · admit: sent → admitted y fija `timereceived` · return: sent → returned · edit: returned → draft · cancel: draft o returned → cancelled | En agrupadas la admisibilidad es por ítem (Q-42); la solicitud queda admitted si al menos un ítem lo está y el resto se devuelve. Reenviar fija una nueva recepción. |
| Ítem de solicitud (`request_item.admissibility`) | `pending`, `admitted`, `returned` | Lo decide Recepción CREA | — |
| Solicitud de asignatura nueva (`subject_request.status`) | `draft`, `sent`, `attended`, `rejected` | send · attend (crea la asignatura) · reject con motivo | Q-39. |
| Contribución del receptor (`contribution.status`) | `proposed`, `confirmed`, `review` | Al adoptar: objetivos iguales → proposed; modificados o eliminados → review; confirmar → confirmed | La adopción no se completa hasta confirmar (Q-40). |
| Proyecto (proveedor, no se guarda en Syllabus) | `waiting`, `started`, `mediation`, `publication`, `validation`, `delivered`, más `blocked` y «no disponible» | Las informa Virtualización o el proveedor simulado | Syllabus no calcula avance ni posición (D-031). |
