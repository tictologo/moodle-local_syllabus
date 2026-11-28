# Catálogo depurado · RN-EQU · Equipo académico y permisos

Fuente: `docs/fuentes/rn/equ.md` (28 RN). Prevalece `docs/requisitos/decisiones.md`. Estados y convenciones en `README.md`.

**Conteo:** 29 RN · vigente 25 · ajustada 2 · fusionada 1 · nueva 1 · descartada 0 · por decidir 0.

| ID | Estado | Texto depurado | Motivo / observación |
| --- | --- | --- | --- |
| RN-EQU-01 | vigente | Todos los integrantes del equipo son usuarios activos de Moodle. | — |
| RN-EQU-02 | vigente | El gestor curricular asigna explícitamente en Syllabus el responsable académico de cada unidad; esa asignación vigente es la fuente de autoridad del plugin. | Sustitución crítica v2.0 (ADR-09). Autoridad formal institucional: P-02 / Q-23. |
| RN-EQU-03 | vigente | La categoría o rol de Moodle puede sugerir una asignación, nunca otorgar autoridad académica automática. | — |
| RN-EQU-04 | vigente | El gestor curricular asigna uno o varios supervisores académicos por unidad, con lectura de información, borradores, historial y seguimiento. | Detalle en RN-EQU-17. |
| RN-EQU-05 | vigente | El responsable académico asigna colaboradores a las asignaturas de su unidad propietaria, separando colaborador de cartas y colaborador de insumos. | — |
| RN-EQU-06 | vigente | Las asignaciones de colaboradores se vinculan a la identidad de asignatura y al componente; son acumulables, individuales o masivas, con fecha inicial y final obligatorias. | ADR-10. |
| RN-EQU-07 | vigente | Una persona puede colaborar en varias unidades con responsabilidades distintas en cada una. | — |
| RN-EQU-08 | vigente | Acceder a una asignatura no da acceso a las demás de la unidad. | CA-09. |
| RN-EQU-09 | vigente | Los colaboradores no adquieren facultad de aprobación por participar en la elaboración. | — |
| RN-EQU-10 | vigente | Asesor, secretario o experto se modelan como colaboradores con asignaciones explícitas por asignatura y componente (incluso varias); no tienen permiso global por cargo ni sustituyen al responsable académico. | Absorbe RN-INS-08. |
| RN-EQU-11 | ajustada por D-002 | El DI accede al paquete académico autorizado de sus proyectos mediante la integración con Virtualización. Recepción CREA requiere capacidad específica y, por D-002, lee borradores y avance de planes, cartas e insumos de todas las unidades. | D-002. Si el DI tiene la misma lectura transversal: Q-26. |
| RN-EQU-12 | vigente | El gestor curricular administra unidades, responsables académicos y supervisores académicos y verifica referencias autorizadas; el administrador técnico configura Moodle. Ninguno, ni los privilegios de administración técnica de Moodle, otorgan aprobación académica por sí mismos. | Absorbe RN-APR-06. |
| RN-EQU-13 | vigente | Revocar o vencer una asignación impide nuevas operaciones y lecturas protegidas por ella; se conservan aportes, asignaciones e historial. | CA-08. |
| RN-EQU-14 | fusionada con RN-APR-07 | Integrada en RN-APR-07. | Duplicado: el cambio de responsable conserva decisiones anteriores. Usa "director". |
| RN-EQU-15 | vigente | Gestor curricular y administrador técnico se autorizan por capabilities de Moodle; supervisor académico, responsable académico y colaboradores, solo por asignaciones curriculares explícitas. | ADR-18. |
| RN-EQU-16 | ajustada por D-015, D-017 | Cada unidad tiene un responsable académico principal activo; la suplencia temporal y el reemplazo evitan autoridad simultánea contradictoria. | D-015: suplencia con fechas obligatorias. D-017: en vacancia asume el superior institucional o su delegado. |
| RN-EQU-17 | vigente | El supervisor académico lee planes, cartas, insumos, solicitudes, historial y seguimiento de su unidad; no edita, aprueba, asigna ni solicita por ese rol. | CA-02. |
| RN-EQU-18 | vigente | Un colaborador puede tener asignación de cartas, de insumos o ambas por asignatura; la de insumos incluye lectura de la carta completa aplicable, no de borradores ajenos. | CA-09. |
| RN-EQU-19 | vigente | Los colaboradores de cartas o insumos no acceden al seguimiento operativo por ese rol; el DI accede por los permisos de Virtualización. | "Experto que acompaña mediación" → DI (glosario). |
| RN-EQU-20 | vigente | La asignación registra usuario Moodle, rol, ámbito, componente cuando corresponda, inicio, fin, estado, otorgante y trazabilidad; la fecha de fin es opcional para supervisor académico y responsable académico. | Suplencias con fecha de fin: Q-22. |
| RN-EQU-21 | vigente | Una asignación programada no da acceso antes del inicio; está activa en el intervalo inclusivo de fechas; vence al terminar el último día; queda retirada al revocarse. | CA-08. |
| RN-EQU-22 | vigente | Los permisos efectivos se comprueban en servidor en cada operación protegida (consultar, editar, descargar, remitir, aprobar, enviar), no solo al entrar, con reloj del servidor y zona horaria institucional. Usuario suspendido o eliminado no opera. La autorización del responsable académico se comprueba en el momento exacto de la aprobación. | Absorbe RN-APR-05. Zona horaria: Q-27. |
| RN-EQU-23 | vigente | Ampliar el plazo o retirar una asignación conserva el historial; al vencer, un borrador incompleto queda disponible para el responsable académico, que puede reasignarlo. | — |
| RN-EQU-24 | vigente | Si una asignación vence durante la revisión, la entrega remitida se mantiene protegida y el responsable académico puede decidir sobre ella (su autoridad se verifica al decidir); para ajustar una entrega devuelta se requiere nueva asignación vigente o reasignación. | Absorbe RN-APR-25. CA-17. |
| RN-EQU-25 | vigente | Se notifica la asignación, el inicio próximo y el vencimiento próximo, con recordatorios configurables (propuesta por defecto: 7 y 1 días); la notificación no sustituye la revocación efectiva. | Valores por defecto a confirmar: Q-27. |
| RN-EQU-26 | vigente | Equipo académico es un botón destacado en la cabecera del responsable académico; centraliza integrantes, cartas e insumos, con asignaciones individuales y masivas, ampliación y retirada. | — |
| RN-EQU-27 | vigente | La navegación muestra solo módulos autorizados: el colaborador de insumos abre Insumos y consulta Cartas de su ámbito; el colaborador de cartas abre Cartas; el supervisor académico consulta sin acciones de edición. | "Experto" → colaborador de insumos. |
| RN-EQU-28 | vigente | Solo el gestor curricular gestiona permisos institucionales y solo el responsable académico de la unidad propietaria delega colaboradores; no hay escalada por autoasignación. | — |
| RN-EQU-29 | nueva por D-043 | Quien tiene la capacidad de Recepción CREA consulta en solo lectura los borradores, las revisiones de trabajo y el avance de planes de estudio, cartas descriptivas e insumos de todas las unidades, incluidos sus archivos adjuntos. Esa lectura no permite editar, comentar, aprobar, devolver ni asignar, no se extiende al diseñador instruccional (D-035) y cada consulta y descarga queda en el registro de Moodle. | D-002, D-035; texto aprobado en Q-37 (QN-EQU-1), con descarga de adjuntos registrada. Cierra V-01. |
