# Catálogo depurado · RN-PRO · Programas y departamentos

Fuente: `docs/fuentes/rn/pro.md` (19 RN). Prevalece `docs/requisitos/decisiones.md`. Estados y convenciones en `README.md`.

**Conteo:** 19 RN · vigente 12 · ajustada 7 · fusionada 0 · descartada 0 · por decidir 0.

| ID | Estado | Texto depurado | Motivo / observación |
| --- | --- | --- | --- |
| RN-PRO-01 | ajustada por D-042 | Programas y departamentos se registran como unidades; un departamento puede poseer asignaturas comunes sin crear planes de estudio ficticios. | Corrige la inconsistencia del prototipo (departamento modelado como plan, CAT-104): no reproducir. |
| RN-PRO-02 | vigente | Solo el gestor curricular crea, modifica, archiva o elimina unidades; un ámbito de consulta no concede esas facultades. | Coherente con RN-EQU-12 y RN-EQU-28. |
| RN-PRO-03 | vigente | Cada unidad tiene código Syllabus único, automático o manual autorizado; el consecutivo se parametriza con base 100 y primer código automático 101. | Formato del código manual y efecto sobre RN-PLA-19: Q-04. |
| RN-PRO-04 | vigente | La generación de códigos es atómica, sin duplicados y sin reutilizar códigos retirados; el código funcional no es clave primaria ni código SNIES. | CA-18 (concurrencia). ADR-20. |
| RN-PRO-05 | ajustada por D-022, D-042 | El programa registra nombre oficial, un único SNIES (otro SNIES es otro programa), unidad académica, nivel de formación y modalidades autorizadas; el departamento no requiere SNIES, nivel ni modalidad. | D-022: un SNIES por programa. Alerta normativa (abajo) aún por verificar. Catálogos: P-03. |
| RN-PRO-06 | ajustada por D-037, D-042 | Pregrado o posgrado se deriva del tipo de programa académico seleccionado (catálogo configurable), sin un segundo campo ni doble digitación. | D-037; alerta normativa sobre el nombre "pregrado" como opción (abajo). |
| RN-PRO-07 | vigente | Sedes y modalidades admiten selección múltiple, con la correspondencia autorizada cuando no todas las modalidades se ofrecen en todos los lugares. | Catálogos oficiales: P-03. |
| RN-PRO-08 | ajustada por D-055 | Toda unidad, sea programa académico, departamento o programa de educación continua, tiene una sede administrativa del catálogo de lugares (las cinco sedes institucionales); se distingue de los lugares de desarrollo, propios del programa académico; la oferta virtual no exige lugar físico cuando no corresponda; el registro SNIES no se duplica por sede. | Ver alerta normativa (abajo) y Q-08. |
| RN-PRO-09 | vigente | Sedes, unidades académicas y modalidades se seleccionan de catálogos institucionales con identificadores estables que preservan referencias históricas. | P-03; datos ficticios según D-005 mientras llegan los reales. |
| RN-PRO-10 | ajustada por D-042 | Resolución de registro calificado, vigencia, estado SNIES, título y observaciones se registran como referencia; no constituyen verificación automática del Ministerio. | Vacío: alertas por vencimiento del registro calificado (README, V-14; relacionado con P-05). |
| RN-PRO-11 | vigente | El estado de gestión en Syllabus es distinto del estado oficial SNIES. Solo se elimina una unidad sin dependencias ni historial que conservar; en otro caso se archiva. | CA-01. |
| RN-PRO-12 | ajustada por D-042 | Cada programa registra perfil de egreso, propósito formativo y documento curricular de referencia, con su procedencia y aplicabilidad. | — |
| RN-PRO-13 | vigente | Los RAI se gestionan en un catálogo institucional autorizado y se consultan por referencia; no se redactan de nuevo en programas ni cartas. | Quién autoriza el contenido del catálogo: Q-09. |
| RN-PRO-14 | ajustada por D-042 | Los RAP se registran una sola vez como referentes del programa y se vinculan a los planes donde aplican, conservando texto, código, fuente y revisión aprobada. | El prototipo permite editar RAP dentro de la carta: inconsistencia conocida, no reproducir. |
| RN-PRO-15 | vigente | El responsable académico consulta y gestiona los referentes del programa de su ámbito sin alterar los RAI; las correspondencias RAI-RAP se registran solo cuando estén autorizadas. | Quién autoriza las correspondencias: Q-09. |
| RN-PRO-16 | vigente | Actualizar un referente preserva las revisiones usadas por cartas, participaciones y paquetes académicos; no cambia retroactivamente textos ni relaciones. | CA-03. |
| RN-PRO-17 | vigente | Programas es visible al gestor curricular aunque exista un solo registro; supervisor académico y responsable académico la ven cuando tienen varias unidades de ámbito completo, sin CRUD salvo permiso de gestor. | CA-02. |
| RN-PRO-18 | vigente | Con una única unidad de ámbito completo se abre directamente Planes de estudio o Asignaturas comunes; los referentes curriculares siguen accesibles desde la cabecera. Los colaboradores navegan por el contexto de sus asignaciones, sin catálogo institucional. | CA-02. |
| RN-PRO-19 | vigente | El gestor curricular puede asignar supervisores académicos masivamente a unidades concretas; seleccionar todas las existentes no concede acceso a las futuras. | — |

> ALERTA NORMATIVA (por verificar): **Decreto 0529 de 2024** y **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019**, en lo relativo al registro calificado único, modalidades y lugares de desarrollo. RN-PRO-05 y RN-PRO-08 suponen un único código SNIES por programa. No está verificado si los programas de la Universidad con registros anteriores, extensiones o varias modalidades conservan más de un código SNIES (vigentes o históricos), ni cómo los trata el registro calificado único. **Decisión requerida (Q-08):** admitir un solo SNIES vigente por programa o una lista de códigos SNIES con vigencia, lugar y modalidad. Verificar con Planeación/Registro Académico y con el texto vigente de los decretos.

> ALERTA NORMATIVA (por verificar): **Ley 30 de 1992 (niveles de formación de pregrado y posgrado)** y catálogo de niveles del SNIES. RN-PRO-06 deriva pregrado/posgrado del nivel de formación; algunos niveles (p. ej. especializaciones técnicas profesionales o tecnológicas, especializaciones médico-quirúrgicas) pueden tener una clasificación que debe tomarse del catálogo oficial y no de una regla fija del plugin. **Decisión requerida (Q-28):** que la clasificación provenga del catálogo institucional (P-03) con su correspondencia SNIES, no de una lista codificada.


**Ajuste D-042 (28 nov 2026):** RN-PRO-01 admite además el programa de educación continua como tipo de unidad. RN-PRO-05, RN-PRO-06, RN-PRO-10, RN-PRO-12 y RN-PRO-14 aplican solo al programa académico de educación formal; departamentos y programas de educación continua se crean sin esos datos. Detalle pendiente en Q-54.
