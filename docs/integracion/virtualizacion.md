# Syllabus para el plugin Virtualización · paquete de decisiones

Documento autocontenido para el agente que diseña y desarrolla el plugin hermano **Virtualización**. Reúne lo de Syllabus (`local_syllabus`) que le afecta: qué está decidido, qué sigue abierto, el contrato, las reglas de negocio, las historias, las capabilities y los ADR aplicables.

- **Fecha de corte:** 28 nov 2026. Repositorio: `tictologo/moodle-local_syllabus`, rama `main` con el diseño técnico de la fase 3 aprobado (D-046, PR #9).
> **Actualización posterior (28 nov 2026):** Alejandro tomó las decisiones D-048 a D-054 a partir de la retroalimentación de Virtualización. Este documento describe el estado **antes** de ellas; lo vigente es el contrato **1.1.0** y [`resumen-cambios-1.1.0.md`](resumen-cambios-1.1.0.md). En particular: la dirección de la dependencia (D-004) quedó resuelta y los vacíos de la sección 11 (puntos 1 a 5) fueron cerrados.

- **Contrato:** 1.0.0 al momento de este documento; vigente 1.1.0 (`docs/diseno/contrato-virtualizacion.md`). Es la fuente de verdad técnica; este documento la resume y la contextualiza.
- **Prevalencia de fuentes en Syllabus:** `docs/requisitos/decisiones.md` > RN v2.0 (`docs/fuentes/rn/`) > documento maestro > prototipo. Si algo de este resumen discrepa de esas fuentes, gana la fuente.
- **Marcas:** **[Decidido]** aprobado por Alejandro · **[Parcial]** decidido con parte abierta · **[Abierto]** vacío detectado al preparar este documento (no es una decisión; pide resolución).

> Lema del proyecto: *el programa prepara y aprueba; CREA transforma y produce.* Syllabus es dueño de lo curricular y de la solicitud hasta su admisión. Virtualización es dueño de la cola, el proyecto, la mediación, la producción, las fechas comprometidas y la aceptación final.

---

## 1. Resumen para empezar

1. Syllabus es un plugin local de Moodle (4.5 base, verificado también en 5.3) que gestiona unidades (programas, departamentos, educación continua), planes de estudio, cartas descriptivas, insumos académicos, equipo académico, aprobaciones y **solicitudes de virtualización a CREA**.
2. La solicitud sale de Syllabus con un **paquete académico fijado e inmutable**. Recepción CREA la **admite o devuelve** dentro de Syllabus; al admitirla se fija `timereceived` (recepción completa). Desde ahí, el proyecto es de Virtualización.
3. La integración es **unidireccional por API, eventos y hooks**. Ninguno de los dos plugins lee ni escribe tablas del otro.
4. **Virtualización no se instala sin Syllabus**: se espera que declare `dependencies = ['local_syllabus' => …]`. Syllabus no sabe que Virtualización existe y funciona completo sin él.
5. En el MVP los estados de proyecto son **simulados** por un proveedor interno de Syllabus que responde al mismo hook que debe implementar Virtualización. Al instalar Virtualización se apaga el simulador y los estados pasan a `origin = real` sin cambiar pantallas.

## 2. Qué está decidido y qué sigue abierto

### 2.1 Decisiones que le afectan (registro `docs/requisitos/decisiones.md`)

| ID | Estado | Qué dice | Efecto en Virtualización |
| --- | --- | --- | --- |
| D-003 | [Decidido] | En el MVP Seguimiento muestra estados de proyecto **simulados**; no hay aceptación final real. | El contrato de estados debe cubrir también el caso real; la aceptación final queda fuera del MVP (HU-SEG-11/12). |
| D-004 | [Parcial] | Virtualización se diseña en paralelo; dependencia de instalación **probable**: Virtualización requiere Syllabus operando. | **Dirección aún por confirmar antes de la primera liberación.** El contrato asume Virtualización → Syllabus. |
| D-012 | [Decidido] | Asignaturas de **áreas comunes**: lo que define el departamento propietario es lo oficial. Una sola solicitud del departamento, con los planes receptores como **contextos de uso**. Los programas receptores solo ven estado y % de avance, en lectura. | Un proyecto corresponde a la asignatura del departamento, no a cada programa receptor. El hook de estado alimenta también la vista del receptor (RN-SEG-24). |
| D-013 / D-014 | [Decidido] | Nueva versión curricular: los insumos quedan ligados a la carta anterior; asistente de migración. Entregas nuevas solo sobre la revisión **vigente**; una solicitud puede fijar una revisión no vigente solo si ya tiene entrega aprobada y el responsable lo confirma con motivo. | El paquete puede referirse a una revisión no vigente de forma legítima; el motivo viaja en el paquete (`noncurrentreason`). Una nueva versión curricular **no** vuelve obsoleta la experiencia virtual (RN-SEG-09). |
| D-029 | [Decidido] | La solicitud **solo se envía con la lista de chequeo completa**. Excepción manual solo del **administrador técnico** (capability propia), con motivo; notifica a Recepción CREA y el paquete lleva una marca con los criterios incumplidos. No da autoridad académica. | Virtualización debe leer y mostrar la marca de excepción y los criterios incumplidos del paquete. |
| D-030 | [Decidido] | Contexto de uso virtual/híbrido en un programa solo presencial: **advertencia con justificación**, queda en el paquete, no bloquea. | La advertencia de modalidad llega en el bloque Contexto. Revisión pendiente cuando se verifique la normativa (Decreto 1330/2019 y 0529/2024). |
| D-031 | [Decidido] | **Cola, prioridad (ordinaria/extraordinaria), desempates, retiros y reinserciones son de Virtualización.** Syllabus solo registra la fecha de recepción completa. | Virtualización ordena su cola con `timereceived`. Syllabus no tiene campo de posición ni prioridad (CA-SOL-10.4). |
| D-032 | [Decidido] | Una solicitud agrupada incluye solo asignaturas de la misma unidad propietaria. | Un ítem por asignatura; la clave de integración es `requestitemid`. |
| D-033 | [Decidido] | La **complementación académica** se tramita en Virtualización y debe ser excepcional. En el MVP se simula como **bloqueo** visible. Se resuelve por el flujo normal de revisión de Syllabus (RN-SEG-21). | Virtualización emite la novedad (elemento, motivo, responsable, estado, revisión) y gestiona su ciclo; Syllabus no levanta el bloqueo a mano. |
| D-035 | [Decidido] | El **diseñador instruccional (DI)** solo consulta el paquete de los proyectos que tiene asignados. La lectura transversal de borradores es exclusiva de Recepción CREA (D-002). | El DI no tiene capability en Syllabus; Virtualización responde por él en el hook `project_access_requested`. |
| D-038 | [Decidido] | Entregables y evidencias **no se anonimizan** ni seudonimizan (decisión jurídica). | El paquete trae autoría y trazabilidad íntegras. |
| D-040 | [Decidido] | La estrategia de evaluación se relaciona con objetivos; la cobertura estrategia → RAP es derivada. Sin ponderaciones. | Bloque Evaluación del paquete. |
| D-042 / D-047 | [Decidido] | Tres tipos de unidad: **programa académico formal**, **departamento** y **programa de educación continua** (antes «formación no formal»). SNIES, registro calificado, tipo de programa, modalidades, perfil de egreso, propósito y RAP **solo** en el formal. | El paquete no trae perfil de egreso ni RAP si la unidad receptora no es un programa formal; Virtualización no debe asumir que existen. |
| D-045 | [Decidido] | Interfaz sin `data-bs-*` ni `data-toggle` fijos; módulos JS de Moodle; el renderer pasa el prefijo según la rama. | Aplica también a Virtualización si quiere ser compatible con 4.5 y 5.x (ver §9). |
| D-046 | [Decidido] | Diseño técnico de la fase 3 aprobado (15 ADR, 35 tablas, contrato 1.0.0). | El contrato quedó listo para compartirse con el diseño de Virtualización. |
| D-002 | [Decidido] | CREA (capacidad de recepción) lee borradores y avance de todas las unidades, sin decidir. | Capability `local/syllabus:receive` de Syllabus, no de Virtualización. |
| D-005 | [Decidido] | Datos de prueba ficticios pero coherentes, siempre marcados como ficticios. | Usar los casos de ejemplo (p. ej. asignatura 10401) solo como ficticios. |

### 2.2 Lo que sigue abierto (resumen; ver §11 para el detalle)

- [Parcial] **Dirección de la dependencia (D-004).** Pendiente de confirmación de Alejandro antes de la primera liberación.
- [Abierto] Vacíos detectados en el contrato 1.0.0 al preparar este documento: quién autoriza `package::adopt`, cómo se registra la asociación proyecto ↔ ítem, quién admite desde la interfaz de Virtualización, firma de `request::get_admitted` (ver §11).
- Nombre definitivo del plugin Virtualización (por definir).
- Aceptación final y apertura del curso: **fuera del MVP** (HU-SEG-11 y HU-SEG-12 «Posterior»).

## 3. Quién es dueño de qué

| Tema | Syllabus | Virtualización |
| --- | --- | --- |
| Carta, insumos, aprobación, acta | Dueño | Lee por API |
| Solicitud, lista de chequeo, excepción manual | Dueño hasta el envío | — |
| Admisibilidad (Recepción CREA) | Registra la decisión y fija `timereceived` | Puede ofrecer su interfaz a Recepción CREA llamando a la API de Syllabus (fuera del MVP) |
| Cola, prioridad, desempates, retiros y reinserciones | — | Dueño (D-031) |
| Proyecto, fases, fechas comprometidas, QA, publicación | — | Dueño |
| Crear o vincular el curso de Moodle | Nunca (RN-SOL-17, CA-SOL-10.5) | Dueño |
| Complementación académica | Atiende la novedad por el flujo normal de revisión y la adopción | La emite y la gestiona (D-033) |
| Adopción de un paquete actualizado | Crea la versión nueva del paquete | La pide, con motivo |
| Aceptación final y apertura del curso | Fuera del MVP | Dueño de la oferta |
| Acceso del diseñador instruccional | Aplica la respuesta del hook | Decide quién tiene asignado cada proyecto |

## 4. Ciclo de vida de una solicitud (lo que ve Virtualización)

```
borrador ──enviar (lista completa o excepción)──▶ enviada ──admitir (Recepción CREA)──▶ admitida ──▶ [proyecto en Virtualización]
   ▲                │retirar                         │devolver (con motivo)
   │                ▼                                ▼
   └──────────── borrador ◀──────editar──────── devuelta ──cancelar──▶ cancelada
```

- Estados (`request.status`): `draft`, `sent`, `admitted`, `returned`, `cancelled`. En solicitudes agrupadas la admisibilidad es **por ítem** (`pending`, `admitted`, `returned`); la solicitud queda `admitted` si al menos un ítem lo está y el resto se devuelve. Solo los **ítems admitidos** llegan a Virtualización.
- Reenviar tras una devolución fija una **nueva** recepción: una solicitud incompleta no reserva turno (RN-SOL-16, RN-SOL-27).
- La hora se muestra en **America/Bogota**; se almacena como epoch. Fechas de vigencia inclusivas.
- **El proyecto nace de una solicitud admitida y siempre queda asociado a ella** (RN-SOL-17). Syllabus rechaza asociar un proyecto a una solicitud que no esté admitida (CA-SOL-10.6, CA-SEG-02.5).
- Se registran por separado: entrega requerida, recepción completa, admisión, aceptación, inicio de producción y entrega comprometida; la entrega requerida **no** es compromiso ni prioridad (RN-SOL-28). Aceptación, inicio y entrega comprometida las informa Virtualización.

### Estados del proyecto (los informa Virtualización; Syllabus no los guarda ni los calcula)

`waiting` (espera), `started` (inicio), `mediation`, `publication`, `validation`, `delivered`; más el indicador `blocked` (novedad académica) y «no disponible» cuando no hay proveedor o falla el callback. Syllabus **no calcula avance ni posición** (D-031). «Entrega» simulada se rotula «entrega (simulado) · sin aceptación académica» y no cambia ningún curso de Moodle (CA-SEG-11).

## 5. Contrato técnico 1.0.0 (resumen)

Detalle completo: `docs/diseno/contrato-virtualizacion.md`, `docs/diseno/servicios-y-eventos.md`, ADR-008 y ADR-009.

### 5.1 Dependencia y aislamiento

- Virtualización declara `$plugin->dependencies = ['local_syllabus' => <versión mínima>]`. Syllabus no declara dependencia ni detecta a Virtualización: solo despacha hooks y eventos. [Parcial] dirección por confirmar (D-004).
- **Ninguno lee ni escribe tablas del otro.** Ambos incluyen en su CI la búsqueda de consultas a tablas ajenas (CA-GEN-08.4).
- Identificadores distintos (contratos §05): `request.id`, `request_item.id`, `package.requestitemid + version`, proyecto (de Virtualización) y curso Moodle. **La clave de integración es `requestitemid`**: un proyecto corresponde a un ítem admitido (D-032).

### 5.2 Syllabus → Virtualización

**Eventos públicos** (extienden `\core\event\base`, contexto de sistema, `edulevel = LEVEL_OTHER`). En `other`: `requestitemid` (si aplica), `unitid`, `subjectcode` y `apiversion`; `request_admitted` añade `timereceived`.

| Evento | Se dispara | Uso esperado en Virtualización |
| --- | --- | --- |
| `request_sent` | Solicitud enviada | Aviso informativo (la cola aún no existe) |
| `request_withdrawn`, `request_cancelled` | Retiro o cancelación antes de admisión | Descartar lo pendiente |
| `request_admitted` | Recepción CREA admite un ítem | **Ingreso a la cola** usando `timereceived` |
| `request_returned` | Recepción CREA devuelve un ítem | Informativo |
| `package_version_created` | Paquete nuevo o adoptado | Actualizar la base del proyecto |
| `syllabus_revision_approved` | Carta vigente nueva | Evaluar si afecta proyectos activos (no cambia el paquete fijado) |
| `delivery_approved` | Entrega de insumos aprobada | Ídem |
| `participation_adopted` | Un plan adopta una revisión | Contextos de uso |

**API PHP de lectura** (`\local_syllabus\api\*`, versión `\local_syllabus\api\version::CURRENT = '1.0.0'`). Devuelve objetos de datos inmutables (`classes/api/dto/`), nunca registros de BD. Cada método recibe el `userid` en cuyo nombre se consulta y aplica el permiso efectivo.

| Método | Qué entrega o hace |
| --- | --- |
| `request::get_admitted(int $since): request_summary[]` | Ítems admitidos desde una fecha, con unidad, asignatura, tipo, fecha de recepción completa y versión vigente del paquete. |
| `request::get(int $requestitemid, int $userid): request_detail` | Solicitud con su ítem, contextos de uso y admisibilidad. |
| `package::get(int $requestitemid, int $version, int $userid): package` | Paquete completo; archivos con URL que pasan por `pluginfile`. |
| `package::adopt(int $requestitemid, int $syllabusrevid, ?int $deliveryid, string $reason, int $userid): int` | Crea la **versión siguiente** del paquete con una revisión aprobada; devuelve el número de versión. |
| `subject::get(string $code, int $userid): subject_detail` | Identidad, unidad propietaria, revisión vigente y planes que la incorporan. |
| `syllabus::get_revision(int $syllabusrevid, int $userid): syllabus_revision` | Revisión exacta con componentes y relaciones. |

### 5.3 Paquete académico (`package::get`)

Fijado al enviar, **inmutable** (ni siquiera el administrador técnico lo modifica; CA-SOL-08.7). Solo una **adopción explícita** crea una versión nueva y conserva la anterior (RN-SOL-20, RN-SEG-21). Guarda referencias a revisiones inmutables más una copia de los datos aún mutables (contextos de uso, contribuciones del receptor, datos de la solicitud), con huella `contenthash` y `schemaversion`.

| Bloque | Contenido |
| --- | --- |
| Contexto | Unidad propietaria y tipo de unidad; contextos de uso (plan, participación, revisión adoptada, modalidad y advertencia D-030); perfil de egreso, propósito y RAP aplicables **solo** si la unidad receptora es un programa formal (D-042). |
| Carta | Código, letra, revisión, objetivos, competencias, dedicación, metodología, condiciones especiales. |
| Relaciones | Árbol temático, temática → objetivo, objetivo → RAI/RAP, fuentes → temáticas, contribuciones del receptor fijadas. |
| Evaluación | Horizonte y estrategias con sus objetivos y temáticas; cobertura derivada estrategia → RAP (D-040); sin ponderaciones. |
| Insumos | Entrega aprobada del alcance: temáticas, desarrollos, ejemplos, aplicaciones, recursos con autoría, condición de uso y archivos. |
| Solicitud | Tipo de intervención, alcance, población, duración, entrega requerida, justificación de no nuevos insumos, excepción manual y criterios incumplidos (D-029). |
| Trazabilidad | Identificadores y huellas fijados, autores, decisiones (actor, calidad, fecha, acuse de advertencias), recepción y admisibilidad, versiones del paquete. |

Tipos de intervención: virtualización integral, rediseño integral, apoyo didáctico, actualización parcial, mejora técnica/comunicativa, reutilización/adaptación (RN-SOL-21). Virtualización integral y rediseño exigen entrega integral aprobada (RN-SOL-03).

### 5.4 Virtualización → Syllabus

**Hook `project_status_requested`.** Syllabus lo despacha al mostrar Seguimiento, la vista por plan y los indicadores. Respuesta por `requestitemid`:

| Campo | Tipo | Valores |
| --- | --- | --- |
| `state` | string | `waiting`, `started`, `mediation`, `publication`, `validation`, `delivered` |
| `progress` | int | 0 a 100, informado por Virtualización |
| `queueposition` | ?int | Posición en su cola |
| `timeaccepted`, `timestarted`, `timecommitted` | ?int | Fechas del proyecto (no son la fecha de solicitud) |
| `blocked` | bool | Bloqueo por novedad académica (D-033) |
| `novelty` | ?object | `elementtype`, `elementkey` (clave lógica), `syllabusrevid`, `reason`, `responsible`, `status` |
| `finalacceptance` | ?string | Fuera del MVP |
| `origin` | string | `real` o `simulated` |

Sin respuesta: Seguimiento muestra «no disponible» y no infiere nada (RN-SEG-18).

**Hook `project_access_requested`.** Recibe `userid` y `requestitemid`; responde verdadero si el usuario tiene asignado el proyecto. Syllabus solo concede **lectura** del paquete y de las revisiones que contiene (D-035).

**Comando `package::adopt`.** Ver §5.2. Syllabus verifica que la revisión esté aprobada y pertenezca a la misma asignatura, registra quién, cuándo y por qué, y emite `package_version_created`.

Los hooks se descubren por la clase `\local_syllabus\hooks` (`\core\hook\discovery_agent`; verificado en 4.5 y 5.3). Virtualización registra sus callbacks en su propio `db/hooks.php`.

### 5.5 Proveedor simulado (MVP)

- Ajuste `simulatedtracking` (activo en el MVP). Implementa `project_status_requested` dentro de Syllabus con datos de `local_syllabus_sim_state` y responde siempre `origin = simulated`. La interfaz rotula todo como «simulado».
- Un usuario con `local/syllabus:simulatetracking` cambia estado, avance, posición y bloqueo.
- Una asignatura cuenta como virtualizada cuando su proyecto simulado llega a `delivered`; en una común, solo para los planes que son contexto de uso.
- **Al instalar Virtualización se desactiva el ajuste**; `sim_state` queda como histórico del piloto y se elimina en una versión posterior con su paso de actualización.

### 5.6 Versionado del contrato

- Semver: campo nuevo opcional sube el menor; quitar o cambiar el sentido de un campo sube el mayor y exige un periodo con ambas versiones.
- `apiversion` viaja en cada evento y en cada DTO.
- Pruebas de contrato en ambos plugins: Syllabus prueba que su API entrega el paquete esperado para el caso piloto *(ficticio)*; Virtualización prueba contra un doble de la API.
- **Cambiar el contrato exige subir la versión de API y avisar al hilo de Virtualización** (ADR-008).

## 6. Reglas de negocio que le afectan

Texto literal en `docs/requisitos/catalogo-rn/sol.md` y `seg.md` (y `gen.md`, `equ.md`, `ins.md`). Resumen de las que condicionan a Virtualización:

### Solicitudes (RN-SOL)

| RN | Regla en una línea |
| --- | --- |
| RN-SOL-01 / 05 / 13 | Solicita solo el responsable académico de la unidad propietaria; en asignaturas comunes, el departamento, con una sola solicitud que reúne los contextos receptores. |
| RN-SOL-02 / 03 / 04 | Exige carta vigente (o revisión autorizada) sin errores bloqueantes; entrega integral para integral/rediseño; referencia del plan verificada. |
| RN-SOL-08 / 26 / 27 / 28 | La fecha de recepción completa la fija la admisión; la cola es de Virtualización; la entrega requerida no compromete; recepción, aceptación, inicio y entrega comprometida van separadas. |
| RN-SOL-11 / 12 / 24 / 25 | Reverificación en servidor al enviar; cada envío fija revisión exacta y genera el paquete sin digitación adicional; el paquete conserva archivos disponibles históricamente. |
| RN-SOL-14 / 29 | Recepción CREA verifica suficiencia, alcance, viabilidad, condiciones y capacidad; admite o devuelve con motivo; aceptar no implica iniciar. |
| RN-SOL-16 | Una solicitud devuelta exige nueva confirmación y envío; el nuevo envío completo fija el orden de llegada. |
| RN-SOL-17 | Un proyecto nace de una solicitud aceptada; ingresar en cola no es iniciar producción; **crear o vincular el curso corresponde a Virtualización**. |
| RN-SOL-19 / 20 | Los antecedentes de virtualizaciones previas no se borran; los cambios posteriores no alteran el paquete aceptado. |
| RN-SOL-22 | Se distingue modalidad autorizada del programa y contexto de uso; una intervención no modifica el registro calificado. |

### Seguimiento (RN-SEG)

| RN | Regla en una línea |
| --- | --- |
| RN-SEG-03 / 17 | Una asignatura puede tener varios proyectos históricos; se conserva el historial y su base curricular. |
| RN-SEG-04 / 06 / 18 | Los estados operativos **provienen de Virtualización**; en el MVP son simulados y rotulados; si no se pueden consultar, «no disponible» sin inferir. |
| RN-SEG-07 / 08 / 09 | Cada proyecto identifica paquete, contexto, versión curricular y revisión; se informan las diferencias entre revisión usada, adoptada y vigente; una versión nueva no desactualiza toda la experiencia. |
| RN-SEG-12 | La unidad **no modifica manualmente** el avance desde Syllabus. |
| RN-SEG-13 a 15 | (Fuera del MVP) aceptación final por el responsable académico de la unidad propietaria, sobre la entrega específica revisada. |
| RN-SEG-16 | Finalizar un proyecto **no abre automáticamente** el curso a estudiantes. |
| RN-SEG-19 / 24 | Seguimiento no divulga datos de otras unidades; el receptor ve en lectura propietaria, estado, % de avance y bloqueo de las comunes, sin borradores, insumos ni paquete. |
| RN-SEG-20 / 21 / 22 | La complementación la emite Virtualización con elemento, motivo, responsable, estado y versión; un complemento sustantivo genera nueva revisión o entrega y el proyecto **adopta explícitamente** el paquete actualizado; una decisión de mediación sin cambio curricular no obliga a actualizar la carta. |
| RN-SEG-23 | Hallazgos posteriores a la entrega: antecedentes de mejora o rediseño; analítica avanzada fuera de la primera versión. |

### Generales y de equipo

- **RN-GEN-10, 12, 13:** sin escritura en sistemas externos ni en cursos Moodle desde Syllabus; integración solo por contrato; fechas de preparación, recepción y producción por separado.
- **RN-EQU-11, 19, 29:** lectura transversal de Recepción CREA; el DI solo ve lo asignado; toda descarga de archivos por Recepción CREA queda registrada.

## 7. Historias que hay que conocer

Archivos en `docs/requisitos/historias/` (`sol.md`, `seg.md`, `gen.md`), con sus criterios Given/When/Then.

| Historia | Por qué importa a Virtualización |
| --- | --- |
| **HU-GEN-08** Exponer a Virtualización una API PHP pública y eventos | Define la API, los eventos, el punto de extensión por hooks y la prohibición de tocar tablas ajenas. CA-GEN-08.1 a 08.7. |
| **HU-SOL-06** Enviar la solicitud con reverificación | Qué garantiza Syllabus antes de que algo llegue a CREA (lista completa o excepción, concurrencia, suplencia). |
| **HU-SOL-07** Excepción manual a la lista de chequeo | Origen y marca de excepción en el paquete. |
| **HU-SOL-08** Generar el paquete fijado sin digitación adicional | Contenido, fijación e inmutabilidad del paquete. CA-SOL-08.1 a 08.7. |
| **HU-SOL-09** Admitir o devolver una solicitud | Quién admite y qué motivo viaja. |
| **HU-SOL-10** Registrar la recepción completa y entregarla a Virtualización | `timereceived`, eventos, API y que Syllabus no modela cola. CA-SOL-10.1 a 10.9. |
| **HU-SOL-11** Controlar la lectura por ámbito | Acceso del DI (D-035) y de Recepción CREA. |
| **HU-SEG-02** Proveedor de estados simulado y sustituible | Contrato del proveedor; CA-SEG-02.2: cambiar de proveedor sin tocar pantallas. |
| **HU-SEG-03** Estados simulados o «no disponible» | Comportamiento sin proveedor. |
| **HU-SEG-04** Seguimiento de comunes desde el programa receptor | Qué ve el receptor (RN-SEG-24). |
| **HU-SEG-05** Comparar revisión del proyecto, adoptada y vigente | Diferencias entre bases. |
| **HU-SEG-07** Bloqueo por novedad académica | Estructura y resolución de la novedad. |
| **HU-SEG-08** Adopción explícita de un paquete actualizado | `package::adopt` y versionado del paquete. |
| **HU-SEG-10** Historial de proyectos | Conservación de proyectos previos. |
| **HU-SEG-11 / 12** Sin aceptación final en el MVP / Aceptación académica (Posterior) | Frontera con la aceptación final. |
| **HU-SEG-13** Indicadores operativos (Podría) | Consumen datos del hook. |

Lista completa y trazabilidad por RN: `docs/requisitos/matriz-trazabilidad.md`.

## 8. Capabilities y permisos

Regla de permiso efectivo de Syllabus (ADR-003): usuario activo → capability en contexto de sistema (`doanything = false`: el administrador del sitio **no** pasa sin la capability) → asignación vigente con ámbito → reglas de autoridad (suplencia, vacancia, comunes) → estado del registro. Se evalúa igual en páginas, AJAX, `pluginfile`, tareas, observadores y **la API pública**.

Capabilities de Syllabus relevantes para Virtualización (detalle en `docs/diseno/capabilities.md`):

| Capability | Quién | Relación con Virtualización |
| --- | --- | --- |
| `local/syllabus:receive` | Recepción CREA | Lectura transversal y decisión de admisibilidad. Virtualización podría ofrecer su interfaz a Recepción CREA, pero la decisión se ejecuta en Syllabus. |
| `local/syllabus:grantexception` | Administrador técnico | Excepción manual a la lista de chequeo. |
| `local/syllabus:simulatetracking` | Operador del piloto | Solo MVP; se retira con Virtualización. |
| `local/syllabus:viewindicators` | Recepción CREA, gestor curricular | Indicadores operativos. |
| `local/syllabus:view/lead/contribute/supervise` | Actores académicos | Sin relación directa; definen quién puede leer lo que Virtualización muestra de vuelta. |

**El DI no tiene capability en Syllabus.** Su acceso lo decide Virtualización vía `project_access_requested`. Matriz relevante: «Consultar paquete académico» — responsable académico ✓, supervisor ✓, Recepción CREA ✓; el resto denegado. El receptor de una común no consulta el paquete (RN-SEG-24).

## 9. ADR aplicables (`docs/diseno/adr/`)

| ADR | Tema | Por qué importa |
| --- | --- | --- |
| ADR-001 | Plugin local único, Moodle 4.5 a 5.3 | Reglas de compatibilidad: PHP 8.1 como sintaxis máxima, sin dependencias de terceros, nada de rutas físicas (5.1+ usa `public/`). |
| ADR-002 | Capas y servicios | Servicios de dominio como única puerta de escritura; API pública como fachada. |
| ADR-003 | Autorización híbrida | Permiso efectivo en servidor en cada operación. |
| ADR-005 | Flujo de aprobación | Aprobación, acta y huella de lo aprobado. |
| **ADR-008** | **Integración unidireccional con Virtualización** | **Dependencia, eventos, hooks, comandos, proveedor simulado.** |
| **ADR-009** | **Paquete académico como instantánea versionada** | **Estructura y reconstrucción determinista del paquete.** |
| ADR-007 | Archivos | Archivos de insumos y actas; acceso por `pluginfile`. |
| ADR-010 | Historial y privacidad | Historial inmutable; D-038. |
| ADR-011 | Notificaciones y tareas | N7 (solicitud enviada), N8 (aceptada/devuelta), N10 (bloqueo simulado). |
| ADR-012 | Interfaz | Mustache + módulos AMD de Moodle; sin `data-bs-*` fijo (D-045). |
| ADR-014 | Estados y transiciones | Solo el servidor ejecuta transiciones. |

## 10. Reglas que Virtualización debería heredar o respetar

Estas reglas son de Syllabus. Para que los dos plugins sean coherentes y compatibles, se recomienda que Virtualización las adopte, o decida explícitamente apartarse:

1. **Compatibilidad 4.5 → 5.3.** Base 4.5; cada liberación se verifica también en 5.3; lo que no funcione se anota en una hoja de ruta (en Syllabus: `docs/hoja-de-ruta-5.3.md`).
2. **Batería oficial de moodle-plugin-ci en verde** en toda la matriz 4.5 + 5.3 antes de integrar en `main`: phplint, phpcs y phpdoc sin advertencias, validate, savepoints, mustache, grunt, PHPUnit, Behat. Nunca se desactiva una prueba para obtener verde.
3. **PHP:** sintaxis compatible con 8.1 (mínimo de 4.5), probado hasta 8.4 (5.3 exige 8.3+). Tipos anulables explícitos (`?int`). Nada de `readonly class` ni constantes tipadas.
4. **Interfaz:** plantillas Mustache y JS que funcionen con Bootstrap 4.6 (4.5) y Bootstrap 5 (5.x): módulos JS de Moodle (`core/modal_form`, `core/notification`, `core/ajax`), sin `data-bs-*` ni `data-toggle` fijos; si hace falta un atributo, el renderer pasa el prefijo según la rama (D-045).
5. **Solo APIs públicas de Moodle** (DML, XMLDB, Forms, Access, File, Messaging, Task, Events, Privacy, Hooks). No modificar core. Nada que dependa de rutas físicas.
6. **Permiso efectivo evaluado en servidor en cada operación** (usuario activo + capability + asignación + ámbito + acción + estado). Pruebas negativas de permisos, vencimiento y concurrencia en cada historia.
7. **Vocabulario canónico** (`docs/requisitos/glosario.md`): «responsable académico» (nunca «director»), «versión curricular» = letra, «revisión» = número interno, «unidad», «paquete académico», «Recepción CREA», «diseñador instruccional», etc.
8. **Strings** en `lang/en` y `lang/es`; código, clases y tablas en inglés; términos del dominio en español en la interfaz.
9. **Normativa colombiana.** Toda regla de negocio u operación se coteja con la normativa vigente de educación superior (Ley 30/1992, Ley 1188/2008, Decreto 1075/2015 mod. 1330/2019, Decreto 0529/2024, resoluciones y guías del MEN). Si algo no está alineado, **alertar a Alejandro** con la norma, el punto y la decisión que debe tomar; no resolver en silencio ni afirmar contenido normativo sin verificarlo.
10. **No inventar datos oficiales.** Datos de prueba ficticios, curricularmente coherentes y marcados como ficticios.
11. **Compatibilidad en la base de datos:** solo XMLDB y DML; nombres de campo verificados contra palabras reservadas de Oracle (p. ej. `level` se renombró `planlevel`); nombres de tabla ≤ 53 caracteres incluido el prefijo según XMLDB.

Notas de compatibilidad verificadas en el código fuente de Moodle (28 nov 2026): 5.3.1+ exige PHP 8.3, PostgreSQL 17, MariaDB 11.4 o MySQL 8.4 y solo actualiza desde 4.4+; 5.1+ usa el directorio `public/`; 4.5 trae Bootstrap 4.6.2 y 5.x mantiene una capa `bs4-compat` obsoleta (retiro previsto en 6.0). Detalle en `docs/diseno/compatibilidad-5.3.md`.

## 11. Abiertos y vacíos para resolver entre los dos diseños

| # | Tema | Estado | Qué falta | Quién decide |
| --- | --- | --- | --- | --- |
| 1 | **Dirección de la dependencia** | [Parcial] D-004 | Confirmar que Virtualización depende de Syllabus (propuesta) y no al revés, antes de la primera liberación. | Alejandro |
| 2 | **Autorización de `package::adopt`** | [Abierto] | HU-SEG-08 (CA-SEG-08.4) pide denegar a quien no tenga «la capacidad de adopción», pero `capabilities.md` no define esa capability ni el mecanismo (¿qué credencial usa Virtualización al llamar?). Definir quién es el actor de adopción en MVP y en real. | Syllabus (arquitecto) con Alejandro |
| 3 | **Registro de la asociación proyecto ↔ ítem** | [Abierto] | CA-SOL-10.6 dice que Syllabus rechaza asociar un proyecto a una solicitud no admitida, pero la API 1.0.0 no tiene método de «registrar proyecto»; la asociación hoy es implícita por `requestitemid` en el hook. Decidir si basta con la clave o hace falta un comando/evento de vuelta. | Ambos diseños |
| 4 | **Admisión desde la interfaz de Virtualización** | [Abierto] | El contrato dice que Virtualización puede ofrecer su interfaz a Recepción CREA «llamando a la API de Syllabus» (fuera del MVP), pero la API 1.0.0 no tiene método de admitir/devolver. Si se quiere, hay que añadirlo en una versión menor. | Posterior al MVP |
| 5 | **Métodos «de sistema»** | [Abierto] | `request::get_admitted(int $since)` no recibe `userid` y `servicios-y-eventos.md` dice que los métodos de sistema exigen que Virtualización declare la operación en el hook de acceso; el mecanismo exacto no está especificado (¿qué usuario o contexto de tarea?). | Syllabus (esqueleto, fase 4) |
| 6 | **Nombre del plugin Virtualización** | Abierto | Por definir; afecta nombre de componente y namespace de callbacks. | Alejandro |
| 7 | **Aceptación final y apertura del curso** | Fuera del MVP | HU-SEG-12 «Posterior»: el campo `finalacceptance` queda reservado en el hook. | Alejandro, tras el MVP |
| 8 | **Retiro de `sim_state`** | Planeado | Se elimina en una versión posterior con paso de actualización cuando Virtualización esté en uso. | Syllabus |
| 9 | **Normativa de modalidad (D-030)** | Por verificar | Qué grado de mediación virtual admite un programa presencial sin entenderse como otra modalidad (Decreto 1330/2019 y 0529/2024). | Alejandro (alerta normativa) |
| 10 | **Esqueleto y CI de la fase 4** | Pendiente | Los nombres de clase definitivos de la API se fijan en el esqueleto; el contrato se prueba con un doble de Virtualización (prueba de despacho de hooks, en `compatibilidad-5.3.md` §4). | Syllabus (fase 4) |

Cada vez que Virtualización necesite algo que no está en el contrato 1.0.0, la ruta es: proponerlo (cambio de contrato) → Alejandro decide → se registra en `decisiones.md` y se sube la versión de la API.

## 12. Qué debe diseñar Virtualización por su cuenta (según el reparto de D-031/D-033)

Para evitar solapes, estos temas **no** están en Syllabus y son del diseño de Virtualización:

- Modelo de cola, prioridades ordinaria y extraordinaria, desempates, retiros, reinserciones (usando `timereceived` de Syllabus como orden de llegada).
- Proyecto de producción: fases, fechas comprometidas, asignación de diseñadores instruccionales, QA y publicación.
- Creación o vinculación del curso de Moodle (nunca Syllabus; RN-SOL-17).
- Gestión de la complementación académica (D-033): emisión, ciclo de vida y cierre; Syllabus solo muestra el bloqueo y recibe la adopción.
- Decisiones de mediación que no cambian el currículo (RN-SEG-22).
- Aceptación final y apertura del curso (posteriores al MVP).
- Quién tiene asignado cada proyecto (respuesta al hook de acceso, D-035).

## 13. Dónde leer más en el repositorio

| Necesidad | Ruta |
| --- | --- |
| Contrato 1.0.0 | `docs/diseno/contrato-virtualizacion.md` |
| API, hooks, eventos, tareas, mensajes | `docs/diseno/servicios-y-eventos.md` |
| Estados y transiciones | `docs/diseno/estados.md` |
| Capabilities y matriz de permisos | `docs/diseno/capabilities.md` |
| Modelo de datos (solo referencia; no se leen tablas ajenas) | `docs/diseno/diccionario-datos.md` (`request`, `request_item`, `request_context`, `package`, `sim_state`) |
| ADR | `docs/diseno/adr/` (ADR-008 y ADR-009 en primer lugar) |
| Compatibilidad 4.5 → 5.3 | `docs/diseno/compatibilidad-5.3.md`, `docs/hoja-de-ruta-5.3.md` |
| Decisiones | `docs/requisitos/decisiones.md` |
| RN depuradas | `docs/requisitos/catalogo-rn/sol.md`, `seg.md`, `gen.md`, `equ.md` |
| Historias | `docs/requisitos/historias/sol.md`, `seg.md`, `gen.md` |
| Glosario | `docs/requisitos/glosario.md` |
| Contratos y escenarios originales | `docs/fuentes/contratos-y-escenarios.md` (§01 estados, §05 paquete e integración) |
| Amenazas | `docs/diseno/amenazas.md` (T-10 y T-11 conciernen a la integración) |
