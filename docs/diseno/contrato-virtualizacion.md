# Contrato entre Syllabus y Virtualización

Versión del contrato **1.0.0 (borrador)**, 28 nov 2026. Estado: **propuesta para la Puerta 3**; se comparte con el diseño del plugin Virtualización, que se hace en paralelo (D-004). Base: ADR-008, ADR-009; D-003, D-004, D-012, D-014, D-031, D-033, D-035; contratos §05; HU-GEN-08, HU-SOL-10, HU-SEG-01 a 12.

> Lema: *el programa prepara y aprueba; CREA transforma y produce.* Syllabus es dueño de lo curricular y de la solicitud hasta su admisión. Virtualización es dueño de la cola, el proyecto, la mediación, la producción, las fechas comprometidas y la aceptación final.

## 1. Dependencia

- Virtualización declara `$plugin->dependencies = ['local_syllabus' => <versión mínima>]`. Syllabus no declara dependencia ni detecta a Virtualización: solo despacha hooks y eventos.
- Ninguno de los dos lee ni escribe tablas del otro. Ambos incluyen en su CI la búsqueda de consultas a tablas ajenas (CA-GEN-08.4).
- **Por confirmar antes de la primera liberación** (pendiente de D-004): la dirección de la dependencia. Este contrato asume la propuesta (Virtualización → Syllabus).

## 2. Responsabilidades

| Tema | Syllabus | Virtualización |
| --- | --- | --- |
| Carta, insumos, aprobación, acta | Dueño | Lee por API |
| Solicitud, lista de chequeo, excepción manual | Dueño hasta el envío | — |
| Admisibilidad (Recepción CREA) | Registra la decisión y fija `timereceived` | Puede ofrecer su interfaz a Recepción CREA llamando a la API de Syllabus (fuera del MVP) |
| Cola, prioridad ordinaria o extraordinaria, desempates, retiros y reinserciones | — | Dueño (D-031) |
| Proyecto, fases, fechas comprometidas, QA, publicación | — | Dueño |
| Complementación académica | Atiende la novedad por el flujo normal de revisión y la adopción | La emite y la gestiona (D-033) |
| Adopción de un paquete actualizado | Crea la versión nueva del paquete | La pide con motivo |
| Aceptación final y apertura del curso | Fuera del MVP (HU-SEG-11) | Dueño de la oferta |
| Acceso del diseñador instruccional | Aplica la respuesta del hook | Decide quién tiene asignado cada proyecto (D-035) |

## 3. Identificadores

La solicitud (`request.id`), el ítem de solicitud (`request_item.id`), el paquete (`package.requestitemid` + `version`), el proyecto (de Virtualización) y el curso Moodle son identificadores distintos (contratos §05). La clave de integración es `requestitemid`: un proyecto corresponde a un ítem admitido; una solicitud agrupada produce un ítem por asignatura (D-032).

## 4. Syllabus → Virtualización

**Eventos públicos** (servicios-y-eventos.md §4): `request_sent`, `request_withdrawn`, `request_cancelled`, `request_admitted`, `request_returned`, `package_version_created`, `syllabus_revision_approved`, `delivery_approved`, `participation_adopted`. Cada uno lleva en `other`: `requestitemid` (si aplica), `unitid`, `subjectcode` y `apiversion`. `request_admitted` lleva además `timereceived`.

**API de lectura**: `request::get_admitted`, `request::get`, `package::get`, `subject::get`, `syllabus::get_revision` (servicios-y-eventos.md §2).

**Paquete académico** (`package::get`), por bloques de contratos §05:

| Bloque | Contenido | Origen |
| --- | --- | --- |
| Contexto | Unidad propietaria y tipo de unidad; contextos de uso (plan, participación, revisión adoptada, modalidad y advertencia D-030); perfil de egreso, propósito y RAP aplicables solo si la unidad receptora es un programa formal (D-042) | `request_context`, `participation`, `unit`, `outcome_rev` |
| Carta | Código, letra, revisión, objetivos, competencias, dedicación, metodología, condiciones especiales | `syllabus_rev`, `syllabus_item`, `subject` |
| Relaciones | Árbol temático, temática → objetivo, objetivo → RAI/RAP, fuentes → temáticas, contribuciones del receptor fijadas | `syllabus_rel`, instantánea de `contribution` |
| Evaluación | Horizonte y estrategias con sus objetivos y temáticas; cobertura derivada estrategia → RAP (D-040); sin ponderaciones | `syllabus_rev`, `syllabus_rel` |
| Insumos | Entrega aprobada del alcance: temáticas, desarrollos, ejemplos, aplicaciones, recursos con autoría, condición de uso y archivos | `delivery`, `delivery_topic`, `resource`, `source_use` |
| Solicitud | Tipo, alcance, población, duración, fecha deseada, justificación de no nuevos insumos, excepción manual y criterios incumplidos (D-029) | `request`, `request_item` |
| Trazabilidad | Identificadores y huellas fijados, autores, decisiones (actor, calidad, fecha, acuse de advertencias), recepción y admisibilidad, versiones del paquete | `decision`, `package`, `history` |

## 5. Virtualización → Syllabus

**Hook `project_status_requested`.** Respuesta por `requestitemid`:

| Campo | Tipo | Valores |
| --- | --- | --- |
| `state` | string | `waiting`, `started`, `mediation`, `publication`, `validation`, `delivered` |
| `progress` | int | 0 a 100, informado por Virtualización |
| `queueposition` | ?int | Posición en su cola |
| `timeaccepted`, `timestarted`, `timecommitted` | ?int | Fechas del proyecto (maestro §02: no son la fecha de solicitud) |
| `blocked` | bool | Bloqueo por novedad académica (D-033) |
| `novelty` | ?object | `elementtype`, `elementkey` (clave lógica), `syllabusrevid`, `reason`, `responsible`, `status` |
| `finalacceptance` | ?string | Fuera del MVP |
| `origin` | string | `real` o `simulated` |

**Hook `project_access_requested`.** Recibe `userid` y `requestitemid`; responde verdadero si el usuario tiene asignado el proyecto. Syllabus solo concede lectura del paquete y de las revisiones que contiene.

**Comando `package::adopt`.** Pide la versión siguiente del paquete con una revisión aprobada; Syllabus verifica que la revisión está aprobada y pertenece a la misma asignatura, registra quién, cuándo y por qué, y emite `package_version_created`.

## 6. MVP: proveedor simulado

- Activado con el ajuste `simulatedtracking`. Implementa `project_status_requested` dentro de Syllabus con datos de `local_syllabus_sim_state` y responde siempre `origin = simulated`.
- Un usuario con `local/syllabus:simulatetracking` cambia estado, avance, posición y bloqueo (Q-52). La interfaz rotula todo como «simulado».
- Sin proveedor, o si un callback falla, Seguimiento muestra «no disponible» y nada se infiere (HU-SEG-03).
- Una asignatura cuenta como virtualizada cuando su proyecto simulado llega a `delivered`; en una común, solo para los planes que son contexto de uso (Q-52).
- Al instalar Virtualización se desactiva el ajuste; `sim_state` queda como histórico del piloto y se elimina en una versión posterior con su paso de actualización.

## 7. Versionado y cambios

- Semver: un campo nuevo opcional sube el menor; quitar o cambiar el sentido de un campo sube el mayor y exige un periodo con ambas versiones.
- `apiversion` viaja en cada evento y en cada DTO.
- Pruebas de contrato en ambos plugins: Syllabus prueba que su API entrega el paquete esperado para el caso piloto *(ficticio)*; Virtualización prueba contra un doble de la API.
